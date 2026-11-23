<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

class Contact extends Authenticatable
{
    use Notifiable;
    use SoftDeletes;

    /**
     * Tipos de documento de identidad usados por la integración de ventas
     * (SUNAT, Catálogo 06). Se limita la interfaz a los tipos habituales para
     * clientes domiciliados y no domiciliados.
     */
    public const SUNAT_DOCUMENT_TYPES = [
        '0' => 'Sin documento',
        '1' => 'DNI',
        '4' => 'Carné de extranjería',
        '6' => 'RUC',
        '7' => 'Pasaporte',
    ];

    protected $guarded = ['id'];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'shipping_custom_field_details' => 'array',
    ];

    public static function sunatDocumentTypeCodes(): array
    {
        return array_map('strval', array_keys(self::SUNAT_DOCUMENT_TYPES));
    }

    /**
     * Normaliza la identidad tributaria antes de validarla o persistirla.
     * Si el tipo no existe (contactos anteriores a la migración), se infiere
     * conservadoramente a partir del documento disponible.
     */
    public static function resolveSunatIdentity(?string $documentType, ?string $taxNumber): array
    {
        $taxNumber = strtoupper((string) preg_replace('/\s+/u', '', trim((string) $taxNumber)));
        $documentType = trim((string) $documentType);

        if ($documentType === '') {
            $documentType = self::inferSunatDocumentType($taxNumber);
        }

        return [
            'sunat_document_type' => $documentType,
            'tax_number' => $taxNumber === '' ? null : $taxNumber,
        ];
    }

    /**
     * Compatibilidad para contactos creados antes de persistir Catálogo 06.
     */
    public static function inferSunatDocumentType(?string $taxNumber): string
    {
        $taxNumber = strtoupper((string) preg_replace('/\s+/u', '', trim((string) $taxNumber)));

        if ($taxNumber === '') {
            return '0';
        }

        if (preg_match('/^\d{11}$/', $taxNumber) === 1) {
            return '6';
        }

        if (preg_match('/^\d{8}$/', $taxNumber) === 1) {
            return '1';
        }

        // Los documentos alfanuméricos heredados se conservan como pasaporte
        // hasta que el usuario seleccione expresamente otro tipo.
        return '7';
    }

    public static function isValidRuc(?string $ruc): bool
    {
        $ruc = (string) preg_replace('/\D/', '', (string) $ruc);
        if (preg_match('/^\d{11}$/', $ruc) !== 1) {
            return false;
        }

        $weights = [5, 4, 3, 2, 7, 6, 5, 4, 3, 2];
        $sum = 0;
        foreach ($weights as $index => $weight) {
            $sum += ((int) $ruc[$index]) * $weight;
        }

        $digit = 11 - ($sum % 11);
        $digit = $digit === 10 ? 0 : ($digit === 11 ? 1 : $digit);

        return $digit === (int) $ruc[10];
    }

    /**
     * Nombre utilizable por ventas y facturación. En empresas, la razón social
     * también se guarda en name para mantener compatibilidad con consumidores
     * existentes que todavía no leen supplier_business_name.
     */
    public static function resolveContactName(array $attributes, ?string $partyType = null): string
    {
        $businessName = trim((string) ($attributes['supplier_business_name'] ?? ''));
        $personalName = trim(implode(' ', array_filter([
            trim((string) ($attributes['prefix'] ?? '')),
            trim((string) ($attributes['first_name'] ?? '')),
            trim((string) ($attributes['middle_name'] ?? '')),
            trim((string) ($attributes['last_name'] ?? '')),
        ], static fn (string $part): bool => $part !== '')));

        $isBusiness = $partyType === 'business'
            || ($attributes['sunat_document_type'] ?? null) === '6'
            || ($personalName === '' && $businessName !== '');

        if ($isBusiness && $businessName !== '') {
            return $businessName;
        }

        return $personalName !== '' ? $personalName : $businessName;
    }

    public function getBillingNameAttribute(): string
    {
        return trim((string) ($this->supplier_business_name ?: $this->name ?: ''));
    }

    public function business()
    {
        return $this->belongsTo(\App\Models\Business::class);
    }

    public function scopeActive($query)
    {
        return $query->where('contacts.contact_status', 'active');
    }

    public function scopeOnlySuppliers($query)
    {
        $query->whereIn('contacts.type', ['supplier', 'both']);

        if (auth()->check() && ! auth()->user()->can('supplier.view') && auth()->user()->can('supplier.view_own')) {
            $query->where('contacts.created_by', auth()->user()->id);
        }

        return $query;
    }

    public function scopeOnlyCustomers($query)
    {
        $query->whereIn('contacts.type', ['customer', 'both']);

        if (auth()->check() && ! auth()->user()->can('customer.view') && auth()->user()->can('customer.view_own')) {
            $query->where('contacts.created_by', auth()->user()->id);
        }

        return $query;
    }

    public function documentsAndnote()
    {
        return $this->morphMany(\App\Models\DocumentAndNote::class, 'notable');
    }

    public static function contactDropdown($business_id, $exclude_default = false, $prepend_none = true, $append_id = true)
    {
        $query = Contact::where('business_id', $business_id)
            ->where('type', '!=', 'lead')
            ->active();

        if ($exclude_default) {
            $query->where('is_default', 0);
        }

        if ($append_id) {
            $query->select(
                DB::raw("IF(contact_id IS NULL OR contact_id='', name, CONCAT(name, ' - ', COALESCE(supplier_business_name, ''), '(', contact_id, ')')) AS supplier"),
                'id'
            );
        } else {
            $query->select(
                'id',
                DB::raw("IF (supplier_business_name IS not null, CONCAT(name, ' (', supplier_business_name, ')'), name) as supplier")
            );
        }

        if (auth()->check() && ! auth()->user()->can('supplier.view') && auth()->user()->can('supplier.view_own')) {
            $query->where('contacts.created_by', auth()->user()->id);
        }

        $contacts = $query->pluck('supplier', 'id');

        if ($prepend_none) {
            $contacts = $contacts->prepend(__('lang_v1.none'), '');
        }

        return $contacts;
    }

    public static function suppliersDropdown($business_id, $prepend_none = true, $append_id = true)
    {
        $all_contacts = Contact::where('business_id', $business_id)
            ->whereIn('type', ['supplier', 'both'])
            ->active();

        if ($append_id) {
            $all_contacts->select(
                DB::raw("IF(contact_id IS NULL OR contact_id='', name, CONCAT(name, ' - ', COALESCE(supplier_business_name, ''), '(', contact_id, ')')) AS supplier"),
                'id'
            );
        } else {
            $all_contacts->select(
                'id',
                DB::raw("CONCAT(name, ' (', supplier_business_name, ')') as supplier")
            );
        }

        if (auth()->check() && ! auth()->user()->can('supplier.view') && auth()->user()->can('supplier.view_own')) {
            $all_contacts->where('contacts.created_by', auth()->user()->id);
        }

        $suppliers = $all_contacts->pluck('supplier', 'id');

        if ($prepend_none) {
            $suppliers = $suppliers->prepend(__('lang_v1.none'), '');
        }

        return $suppliers;
    }

    public static function customersDropdown($business_id, $prepend_none = true, $append_id = true)
    {
        $all_contacts = Contact::where('business_id', $business_id)
            ->whereIn('type', ['customer', 'both'])
            ->active();

        if ($append_id) {
            $all_contacts->select(
                DB::raw("IF(contact_id IS NULL OR contact_id='', CONCAT( COALESCE(supplier_business_name, ''), ' - ', name), CONCAT(COALESCE(supplier_business_name, ''), ' - ', name, ' (', contact_id, ')')) AS customer"),
                'id'
            );
        } else {
            $all_contacts->select('id', DB::raw('name as customer'));
        }

        if (auth()->check() && ! auth()->user()->can('customer.view') && auth()->user()->can('customer.view_own')) {
            $all_contacts->where('contacts.created_by', auth()->user()->id);
        }

        $customers = $all_contacts->pluck('customer', 'id');

        if ($prepend_none) {
            $customers = $customers->prepend(__('lang_v1.none'), '');
        }

        return $customers;
    }

    public static function typeDropdown($prepend_all = false)
    {
        $types = [];

        if ($prepend_all) {
            $types[''] = __('lang_v1.all');
        }

        $types['customer'] = __('report.customer');
        $types['supplier'] = __('report.supplier');
        $types['both'] = __('lang_v1.both_supplier_customer');

        return $types;
    }

    public static function getContactTypes()
    {
        $types = [];
        if (auth()->check() && auth()->user()->can('supplier.create')) {
            $types['supplier'] = __('report.supplier');
        }
        if (auth()->check() && auth()->user()->can('customer.create')) {
            $types['customer'] = __('report.customer');
        }
        if (auth()->check() && auth()->user()->can('supplier.create') && auth()->user()->can('customer.create')) {
            $types['both'] = __('lang_v1.both_supplier_customer');
        }

        return $types;
    }

    public function getContactAddressAttribute()
    {
        // Cada componente proviene de datos del usuario, por lo que se escapa
        // con e() para evitar XSS almacenado; solo los <br> estructurales van sin escapar.
        $address_array = [];
        if (! empty($this->supplier_business_name)) {
            $address_array[] = e($this->supplier_business_name);
        }
        if (! empty($this->name)) {
            $address_array[] = ! empty($this->supplier_business_name) ? '<br>'.e($this->name) : e($this->name);
        }
        if (! empty($this->address_line_1)) {
            $address_array[] = '<br>'.e($this->address_line_1);
        }
        if (! empty($this->address_line_2)) {
            $address_array[] = '<br>'.e($this->address_line_2);
        }
        if (! empty($this->city)) {
            $address_array[] = '<br>'.e($this->city);
        }
        if (! empty($this->state)) {
            $address_array[] = e($this->state);
        }
        if (! empty($this->country)) {
            $address_array[] = e($this->country);
        }

        $address = '';
        if (! empty($address_array)) {
            $address = implode(', ', $address_array);
        }
        if (! empty($this->zip_code)) {
            $address .= ',<br>'.e($this->zip_code);
        }

        return $address;
    }

    public function getFullNameAttribute()
    {
        $name_array = [];
        if (! empty($this->prefix)) {
            $name_array[] = $this->prefix;
        }
        if (! empty($this->first_name)) {
            $name_array[] = $this->first_name;
        }
        if (! empty($this->middle_name)) {
            $name_array[] = $this->middle_name;
        }
        if (! empty($this->last_name)) {
            $name_array[] = $this->last_name;
        }

        return implode(' ', $name_array);
    }
}
