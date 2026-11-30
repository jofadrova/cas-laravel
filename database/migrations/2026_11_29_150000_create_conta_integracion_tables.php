<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('conta_integracion_cuentas', function (Blueprint $t) {
            $t->id();
            $t->string('operacion', 30);
            $t->char('moneda', 1);
            $t->string('concepto', 40);
            $t->foreignId('cuenta_id')->constrained('conta_cuentas');
            $t->foreignId('actualizado_por')->constrained('users');
            $t->timestamps();
            $t->unique(['operacion', 'moneda', 'concepto'], 'conta_integracion_config_unique');
        });
        // Esta fila InnoDB serializa la generación incluso si el origen es una tabla legacy MyISAM.
        Schema::create('conta_integracion_operaciones', function (Blueprint $t) {
            $t->id();
            $t->string('operacion', 30);
            $t->unsignedBigInteger('origen_id');
            $t->foreignId('comprobante_id')->nullable()->constrained('conta_comprobantes');
            $t->unique(['operacion', 'origen_id'], 'conta_integracion_origen_unique');
            $t->timestamps();
        });
        Schema::table('conta_comprobantes', function (Blueprint $t) {
            $t->foreignId('integracion_id')->nullable()->constrained('conta_integracion_operaciones');
            $t->json('origen_datos')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('conta_comprobantes', function (Blueprint $t) {
            $t->dropConstrainedForeignId('integracion_id');
            $t->dropColumn('origen_datos');
        });
        Schema::dropIfExists('conta_integracion_operaciones');
        Schema::dropIfExists('conta_integracion_cuentas');
    }
};
