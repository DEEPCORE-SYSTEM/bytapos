<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permiso para Catalogue QR. Antes cualquier usuario del negocio veía el menú;
 * ahora solo superadmin, el rol Admin (Gate::before) y los roles a los que se
 * les marque este permiso en el editor de roles. No se asigna automáticamente.
 */
return new class extends Migration
{
    public function up(): void
    {
        Permission::findOrCreate('productcatalogue.generate_qr', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::where('name', 'productcatalogue.generate_qr')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
