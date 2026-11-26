<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('solicitudes')) {
            return;
        }

        Schema::table('solicitudes', function (Blueprint $table) {

            $table->boolean('editable')
                ->default(true)
                ->after('estado');

        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('solicitudes', 'editable')) {
            Schema::table('solicitudes', function (Blueprint $table) {
                $table->dropColumn('editable');
            });
        }
    }
};
