<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('conta_comprobantes', function (Blueprint $t) {
            $t->id(); $t->foreignId('periodo_id')->constrained('conta_periodos');
            $t->date('fecha'); $t->string('tipo', 15); $t->string('estado', 20)->default('BORRADOR');
            $t->text('glosa'); $t->string('respaldo', 255); $t->char('moneda', 1);
            $t->decimal('tipo_cambio', 12, 5); $t->foreignId('creado_por')->constrained('users'); $t->timestamps();
        });
        Schema::create('conta_comprobante_detalles', function (Blueprint $t) {
            $t->id(); $t->foreignId('comprobante_id')->constrained('conta_comprobantes')->cascadeOnDelete();
            $t->foreignId('cuenta_id')->constrained('conta_cuentas');
            $t->string('glosa', 255)->nullable(); $t->decimal('debe', 15, 2); $t->decimal('haber', 15, 2);
        });
    }
    public function down(): void { Schema::dropIfExists('conta_comprobante_detalles'); Schema::dropIfExists('conta_comprobantes'); }
};
