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
            $table->decimal('tipo_cambio', 10, 5)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('solicitudes', 'tipo_cambio')) {
            Schema::table('solicitudes', function (Blueprint $table) {
                $table->dropColumn('tipo_cambio');
            });
        }
    }
};
