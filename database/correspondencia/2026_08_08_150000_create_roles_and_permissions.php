<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('correspondencia')->create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 100)->unique();
            $table->string('description', 300)->nullable();
            $table->boolean('active')->default(true)->index();
            $table->boolean('is_system')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::connection('correspondencia')->create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 120)->unique();
            $table->string('group', 80)->index();
            $table->string('description', 300)->nullable();
            $table->boolean('is_system')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::connection('correspondencia')->create('permission_role', function (Blueprint $table) {
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->primary(['permission_id', 'role_id']);
        });

        Schema::connection('correspondencia')->create('role_user', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['role_id', 'user_id']);
        });

        $now = now();
        $permissions = [
            ['name' => 'Acceder a administración', 'slug' => 'admin.access', 'group' => 'Administración', 'description' => 'Permite ingresar al panel administrativo.'],
            ['name' => 'Gestionar usuarios', 'slug' => 'users.manage', 'group' => 'Administración', 'description' => 'Crear, editar y desactivar usuarios.'],
            ['name' => 'Gestionar instituciones', 'slug' => 'institutions.manage', 'group' => 'Organización', 'description' => 'Administrar instituciones y su identidad.'],
            ['name' => 'Gestionar oficinas', 'slug' => 'offices.manage', 'group' => 'Organización', 'description' => 'Administrar dependencias y organigramas.'],
            ['name' => 'Gestionar roles y permisos', 'slug' => 'roles.manage', 'group' => 'Seguridad', 'description' => 'Configurar roles, permisos y asignaciones.'],
            ['name' => 'Consultar documentos', 'slug' => 'documents.view', 'group' => 'Documentos', 'description' => 'Consultar documentos permitidos.'],
            ['name' => 'Gestionar documentos', 'slug' => 'documents.manage', 'group' => 'Documentos', 'description' => 'Crear, derivar y actualizar documentos.'],
        ];

        foreach ($permissions as &$permission) {
            $permission += ['is_system' => true, 'created_at' => $now, 'updated_at' => $now];
        }
        DB::connection('correspondencia')->table('permissions')->insert($permissions);

        $adminRole = DB::connection('correspondencia')->table('roles')->insertGetId(['name' => 'Administrador institucional', 'slug' => 'institutional-admin', 'description' => 'Administra la configuración institucional sin ser administrador del sistema.', 'active' => true, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now]);
        $userRole = DB::connection('correspondencia')->table('roles')->insertGetId(['name' => 'Usuario documental', 'slug' => 'document-user', 'description' => 'Opera y consulta documentos dentro de su oficina.', 'active' => true, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now]);

        $permissionIds = DB::connection('correspondencia')->table('permissions')->pluck('id', 'slug');
        DB::connection('correspondencia')->table('permission_role')->insert($permissionIds->map(fn ($id) => ['permission_id' => $id, 'role_id' => $adminRole])->values()->all());
        DB::connection('correspondencia')->table('permission_role')->insert([
            ['permission_id' => $permissionIds['documents.view'], 'role_id' => $userRole],
            ['permission_id' => $permissionIds['documents.manage'], 'role_id' => $userRole],
        ]);
    }

    public function down(): void
    {
        Schema::connection('correspondencia')->dropIfExists('role_user');
        Schema::connection('correspondencia')->dropIfExists('permission_role');
        Schema::connection('correspondencia')->dropIfExists('permissions');
        Schema::connection('correspondencia')->dropIfExists('roles');
    }
};
