<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('correspondencia')->create('document_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('plural_name', 140);
            $table->string('abbreviation', 15);
            $table->string('slug', 120)->unique();
            $table->string('cite_pattern', 300)->nullable();
            $table->boolean('has_own_cite')->default(false);
            $table->boolean('uses_routes')->default(false);
            $table->string('description', 500)->nullable();
            $table->string('template_path')->nullable();
            $table->string('route_template_path')->nullable();
            $table->boolean('active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        DB::connection('correspondencia')->table('permissions')->insert([
            'name' => 'Gestionar tipos de documentos',
            'slug' => 'document-types.manage',
            'group' => 'Documentos',
            'description' => 'Configurar tipos documentales, patrones CITE y plantillas.',
            'is_system' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $permissionId = DB::connection('correspondencia')->table('permissions')->where('slug', 'document-types.manage')->value('id');
        $adminRoleId = DB::connection('correspondencia')->table('roles')->where('slug', 'institutional-admin')->value('id');
        if ($permissionId && $adminRoleId) {
            DB::connection('correspondencia')->table('permission_role')->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $adminRoleId]);
        }
    }

    public function down(): void
    {
        $permissionId = DB::connection('correspondencia')->table('permissions')->where('slug', 'document-types.manage')->value('id');
        if ($permissionId) {
            DB::connection('correspondencia')->table('permission_role')->where('permission_id', $permissionId)->delete();
            DB::connection('correspondencia')->table('permissions')->where('id', $permissionId)->delete();
        }
        Schema::connection('correspondencia')->dropIfExists('document_types');
    }
};
