<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountType extends Model
{
    protected $guarded = ['id'];

    public function sub_types()
    {
        return $this->hasMany(\App\Models\AccountType::class, 'parent_account_type_id');
    }

    public function parent_account()
    {
        return $this->belongsTo(\App\Models\AccountType::class, 'parent_account_type_id');
    }
}
