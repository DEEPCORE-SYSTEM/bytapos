<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class System extends Model
{
    protected $table = 'system';

    public $timestamps = false;

    protected $guarded = ['id'];

    public static function getProperty($key)
    {
        static $properties = null;

        if ($properties === null){
            $properties = System::pluck('value', 'key')->toArray();
        }
    
        return $properties[$key] ?? null;
    }

    public static function getProperties($keys, $pluck = false)
    {
        if ($pluck == true) {
            return System::whereIn('key', $keys)
                ->pluck('value', 'key');
        } else {
            return System::whereIn('key', $keys)
                ->get()
                ->toArray();
        }
    }

    public static function getCurrency()
    {
        $c_id = System::where('key', 'app_currency_id')
            ->first()
            ->value;

        $currency = Currency::find($c_id);

        return $currency;
    }

    public static function setProperty($key, $value)
    {
        System::where('key', $key)
            ->update(['value' => $value]);
    }

    public static function removeProperty($key)
    {
        System::where('key', $key)
            ->delete();
    }

    public static function addProperty($key, $value)
    {
        System::updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
    }
}
