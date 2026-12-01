<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('correspondencia')->create('external_correspondences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('document_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('registered_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('external_cite', 300)->nullable()->index();
            $table->date('external_document_date')->nullable();
            $table->string('sender_name', 200);
            $table->string('sender_job_title', 200)->nullable();
            $table->string('sender_organization', 250);
            $table->string('origin', 250);
            $table->string('sender_contact', 250)->nullable();
            $table->dateTime('received_at')->index();
            $table->string('status', 20)->default('pending')->index();
            $table->dateTime('dispatched_at')->nullable();
            $table->foreignId('dispatched_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'received_at']);
        });

        $now = now();
        $permissionId = DB::connection('correspondencia')->table('permissions')->where('slug', 'external-correspondence.manage')->value('id');
        if (! $permissionId) {
            $permissionId = DB::connection('correspondencia')->table('permissions')->insertGetId([
                'name' => 'Gestionar ventanilla',
                'slug' => 'external-correspondence.manage',
                'group' => 'Documentos',
                'description' => 'Registrar, corregir y despachar correspondencia externa.',
                'is_system' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
        $adminRoleId = DB::connection('correspondencia')->table('roles')->where('slug', 'institutional-admin')->value('id');
        if ($adminRoleId) {
            DB::connection('correspondencia')->table('permission_role')->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $adminRoleId]);
        }
    }

    public function down(): void
    {
        $permissionId = DB::connection('correspondencia')->table('permissions')->where('slug', 'external-correspondence.manage')->value('id');
        if ($permissionId) {
            DB::connection('correspondencia')->table('permission_role')->where('permission_id', $permissionId)->delete();
            DB::connection('correspondencia')->table('permissions')->where('id', $permissionId)->delete();
        }
        Schema::connection('correspondencia')->dropIfExists('external_correspondences');
    }
};
