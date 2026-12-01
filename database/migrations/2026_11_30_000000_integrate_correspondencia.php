<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach ($this->files() as $file) {
            (require $file)->up();
        }
        Schema::connection('correspondencia')->table('users', function (Blueprint $table) {
            // The identity belongs to SCAS; documentary permissions never modify it.
            $table->unsignedBigInteger('scas_user_id')->nullable()->unique();
        });
    }

    public function down(): void
    {
        $schema = Schema::connection('correspondencia');
        $schema->withoutForeignKeyConstraints(function () use ($schema): void {
            foreach (['document_route_identifiers', 'system_settings', 'user_frequent_recipients', 'external_correspondences', 'document_relationships', 'document_archives', 'document_folders', 'document_type_user', 'document_derivations', 'document_routes', 'route_sequences', 'document_files', 'documents', 'document_sequences', 'document_types', 'role_user', 'permission_role', 'permissions', 'roles', 'offices', 'institutions', 'audit_logs', 'authentication_events', 'sessions', 'password_reset_tokens', 'users'] as $table) {
                $schema->dropIfExists($table);
            }
        });
    }

    private function files(): array
    {
        $files = glob(database_path('correspondencia/*.php'));
        sort($files);
        return $files;
    }
};
