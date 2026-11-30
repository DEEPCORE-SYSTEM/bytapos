<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;

return new class extends Migration
{
    public function up(): void
    {
        // Atención (bandeja, toma de chat, catálogo interno) y administración
        // (número, credenciales, sucursal, listas de precios) van separados.
        Permission::findOrCreate('whatsapp.attend');
        Permission::findOrCreate('whatsapp.configure');
    }

    public function down(): void
    {
        Permission::whereIn('name', ['whatsapp.attend', 'whatsapp.configure'])->delete();
    }
};
