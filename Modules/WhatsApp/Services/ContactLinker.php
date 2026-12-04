<?php

namespace Modules\WhatsApp\Services;

use App\Models\Contact;
use App\Utils\ContactUtil;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\WhatsApp\Entities\WhatsAppConnection;
use Modules\WhatsApp\Entities\WhatsAppConversation;

/**
 * Permiso "Registrar clientes": vincula el chat con un cliente de Contactos.
 *  - Busca primero el cliente ya vinculado y luego por número de celular.
 *  - Si no existe, lo crea (tipo cliente, celular = número de WhatsApp).
 *  - En clientes existentes solo COMPLETA campos vacíos: la IA nunca
 *    sobrescribe el nombre, documento o dirección que ya registró el personal.
 */
class ContactLinker
{
    public function __construct(private readonly ContactUtil $contactUtil) {}

    /** Cliente vinculado al chat (o encontrado por su número), sin crear nada. */
    public function find(WhatsAppConnection $connection, WhatsAppConversation $conversation): ?Contact
    {
        $businessId = (int) $connection->business_id;

        if (! empty($conversation->contact_id)) {
            $linked = Contact::where('business_id', $businessId)->whereKey($conversation->contact_id)->first();
            if ($linked) {
                return $linked;
            }
        }

        $digits = substr(preg_replace('/\D/', '', (string) $conversation->wa_id), -9);
        if (strlen($digits) < 7) {
            return null;
        }

        return Contact::where('business_id', $businessId)
            ->whereIn('type', ['customer', 'both'])
            ->whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(mobile, ' ', ''), '+', ''), '-', ''), '.', '') LIKE ?", ['%'.$digits])
            ->orderBy('id')
            ->first();
    }

    /**
     * @param  array{nombre?: string, documento?: string, direccion?: string, email?: string}  $data
     * @return array{contact: Contact, created: bool, updated: list<string>, ignored: list<string>}
     */
    public function save(WhatsAppConnection $connection, WhatsAppConversation $conversation, array $data): array
    {
        $businessId = (int) $connection->business_id;
        $name = Str::limit(trim(strip_tags((string) ($data['nombre'] ?? ''))), 150, '');
        $address = Str::limit(trim(strip_tags((string) ($data['direccion'] ?? ''))), 250, '');
        $email = trim((string) ($data['email'] ?? ''));
        $email = filter_var($email, FILTER_VALIDATE_EMAIL) ? Str::limit($email, 150, '') : '';
        $identity = $this->identity((string) ($data['documento'] ?? ''));

        return DB::transaction(function () use ($connection, $conversation, $businessId, $name, $address, $email, $identity) {
            $contact = $this->find($connection, $conversation);
            $created = false;
            $updated = [];
            $ignored = [];

            if (! $contact) {
                $fallbackName = trim((string) $conversation->contact_name) ?: '+'.$conversation->wa_id;
                $input = [
                    'business_id' => $businessId,
                    'type' => 'customer',
                    'name' => $name !== '' ? $name : Str::limit($fallbackName, 150, ''),
                    'mobile' => '+'.$conversation->wa_id,
                    'created_by' => $connection->orderUserId(),
                    'sunat_document_type' => $identity['type'] ?? '0',
                    'tax_number' => $identity['number'] ?? null,
                    'shipping_address' => $address !== '' ? $address : null,
                    'address_line_1' => $address !== '' ? $address : null,
                    'email' => $email !== '' ? $email : null,
                ];
                $contact = $this->contactUtil->createNewContact($input)['data'];
                $created = true;
            } else {
                $fill = [
                    'name' => $name,
                    'tax_number' => $identity['number'] ?? '',
                    'shipping_address' => $address,
                    'address_line_1' => $address,
                    'email' => $email,
                ];
                foreach ($fill as $field => $value) {
                    if ($value === '') {
                        continue;
                    }
                    $current = trim((string) $contact->{$field});
                    // Se completa lo vacío o el nombre automático (número / nombre de perfil).
                    $isPlaceholder = $field === 'name' && in_array($current, ['+'.$conversation->wa_id, trim((string) $conversation->contact_name)], true);
                    if ($current === '' || $isPlaceholder) {
                        $contact->{$field} = $value;
                        $updated[] = $field;
                        if ($field === 'tax_number') {
                            $contact->sunat_document_type = $identity['type'];
                        }
                    } elseif ($current !== $value) {
                        $ignored[] = $field;
                    }
                }
                if ($updated) {
                    $contact->save();
                }
            }

            if ((int) $conversation->contact_id !== (int) $contact->id) {
                WhatsAppConversation::whereKey($conversation->id)->update(['contact_id' => $contact->id]);
                $conversation->contact_id = $contact->id;
            }

            return ['contact' => $contact, 'created' => $created, 'updated' => array_values(array_unique($updated)), 'ignored' => array_values(array_unique($ignored))];
        });
    }

    /** Resumen del cliente para el asistente (solo datos de contacto, nada de saldos). */
    public function summary(?Contact $contact): ?string
    {
        if (! $contact) {
            return null;
        }

        $parts = ['nombre: '.$contact->name];
        if (! empty($contact->tax_number)) {
            $parts[] = (Contact::SUNAT_DOCUMENT_TYPES[(string) $contact->sunat_document_type] ?? 'documento').': '.$contact->tax_number;
        }
        $address = trim((string) ($contact->shipping_address ?: $contact->address_line_1));
        if ($address !== '') {
            $parts[] = 'dirección de envío: '.Str::limit($address, 200, '');
        }

        return implode('; ', $parts);
    }

    /** DNI (8 dígitos) o RUC válido; cualquier otro valor se descarta. */
    private function identity(string $document): array
    {
        $document = preg_replace('/\D/', '', $document);
        if (preg_match('/^\d{8}$/', $document)) {
            return ['type' => '1', 'number' => $document];
        }
        if (strlen($document) === 11 && Contact::isValidRuc($document)) {
            return ['type' => '6', 'number' => $document];
        }

        return [];
    }
}
