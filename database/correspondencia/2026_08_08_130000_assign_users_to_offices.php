<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('correspondencia')->table('users', function (Blueprint $table) {
            $table->foreignId('office_id')->nullable()->after('id')->constrained()->restrictOnDelete();
        });

        if (DB::connection('correspondencia')->getDriverName() !== 'sqlite') {
            DB::connection('correspondencia')->statement('ALTER TABLE cice_users ADD CONSTRAINT cice_users_office_required_for_regular CHECK (is_admin = 1 OR office_id IS NOT NULL)');
        }
    }

    public function down(): void
    {
        if (DB::connection('correspondencia')->getDriverName() !== 'sqlite') {
            DB::connection('correspondencia')->statement('ALTER TABLE cice_users DROP CONSTRAINT cice_users_office_required_for_regular');
        }

        Schema::connection('correspondencia')->table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('office_id');
        });
    }
};
