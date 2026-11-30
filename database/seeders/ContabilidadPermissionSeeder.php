<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class ContabilidadPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $admin = Role::where('name', 'Administrador')->where('guard_name', 'web')->first();
        foreach (['ver', 'editar', 'contabilizar', 'revertir'] as $accion) {
            $permiso = Permission::findOrCreate('contabilidad.comprobantes.'.$accion, 'web');
            $admin?->givePermissionTo($permiso);
        }
        foreach (['ver', 'configurar', 'generar'] as $accion) {
            $permiso = Permission::findOrCreate('contabilidad.integracion.'.$accion, 'web');
            $admin?->givePermissionTo($permiso);
        }
        foreach (['diario', 'mayor', 'auxiliares', 'balance'] as $libro) {
            $permiso = Permission::findOrCreate('contabilidad.libros.'.$libro, 'web');
            $admin?->givePermissionTo($permiso);
        }
        foreach (['balance-general', 'resultados'] as $estado) {
            $permiso = Permission::findOrCreate('contabilidad.estados.'.$estado, 'web');
            $admin?->givePermissionTo($permiso);
        }
        foreach (['ver', 'ejecutar'] as $accion) {
            $permiso = Permission::findOrCreate('contabilidad.cierres.'.$accion, 'web');
            $admin?->givePermissionTo($permiso);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
