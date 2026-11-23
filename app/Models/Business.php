<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Business extends Model
{
    protected $table = 'business';

    protected $guarded = ['id'];

    protected $casts = [
        'ref_no_prefixes' => 'array',
        'enabled_modules' => 'array',
        'email_settings' => 'array',
        'sms_settings' => 'array',
        'common_settings' => 'array',
        'weighing_scale_setting' => 'array',
    ];

    public static function date_formats()
    {
        return [
            'd-m-Y' => 'dd-mm-yyyy',
            'm-d-Y' => 'mm-dd-yyyy',
            'd/m/Y' => 'dd/mm/yyyy',
            'm/d/Y' => 'mm/dd/yyyy',
        ];
    }

    public function owner()
    {
        return $this->hasOne(\App\Models\User::class, 'id', 'owner_id');
    }

    public function currency()
    {
        return $this->belongsTo(\App\Models\Currency::class);
    }

    public function locations()
    {
        return $this->hasMany(\App\Models\BusinessLocation::class);
    }

    public function printers()
    {
        return $this->hasMany(\App\Models\Printer::class);
    }

    public function subscriptions()
    {
        return $this->hasMany('\Modules\Superadmin\Entities\Subscription');
    }

    public static function create_business($details)
    {
        $business = Business::create($details);

        return $business;
    }

    public static function update_business($business_id, $details)
    {
        if (! empty($details)) {
            Business::where('id', $business_id)
                ->update($details);
        }
    }

    public function getBusinessAddressAttribute()
    {
        $location = $this->locations->first();
        // Componentes escapados con e(); solo el <br> estructural va sin escapar (evita XSS almacenado).
        $address = e($location->landmark).', '.e($location->city).
        ', '.e($location->state).'<br>'.e($location->country).', '.e($location->zip_code);

        return $address;
    }
}
