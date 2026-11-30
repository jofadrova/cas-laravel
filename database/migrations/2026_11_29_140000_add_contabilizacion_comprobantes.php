<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conta_comprobantes', function (Blueprint $t) {
            $t->foreignId('gestion_id')->nullable()->constrained('conta_gestiones');
            $t->unsignedBigInteger('correlativo')->nullable();
            $t->string('numero', 80)->nullable()->unique();
            $t->foreignId('contabilizado_por')->nullable()->constrained('users');
            $t->timestamp('contabilizado_at')->nullable();
            $t->foreignId('reversion_de_id')->nullable()->unique()->constrained('conta_comprobantes');
            $t->unique(['gestion_id', 'tipo', 'correlativo'], 'conta_numero_gestion_tipo_unique');
        });
        Schema::table('conta_comprobante_detalles', function (Blueprint $t) {
            $t->string('cuenta_codigo', 30)->nullable();
            $t->string('cuenta_nombre', 180)->nullable();
            $t->decimal('debe_bs', 20, 2)->nullable();
            $t->decimal('haber_bs', 20, 2)->nullable();
        });
        Schema::create('conta_comprobante_eventos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('comprobante_id')->constrained('conta_comprobantes');
            $t->foreignId('usuario_id')->constrained('users');
            $t->string('accion', 30);
            $t->text('motivo');
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conta_comprobante_eventos');
        Schema::table('conta_comprobante_detalles', function (Blueprint $t) {
            $t->dropColumn(['cuenta_codigo', 'cuenta_nombre', 'debe_bs', 'haber_bs']);
        });
        Schema::table('conta_comprobantes', function (Blueprint $t) {
            $t->dropForeign(['gestion_id']);
            $t->dropForeign(['contabilizado_por']);
            $t->dropForeign(['reversion_de_id']);
            $t->dropUnique('conta_numero_gestion_tipo_unique');
            $t->dropColumn(['gestion_id', 'correlativo', 'numero', 'contabilizado_por', 'contabilizado_at', 'reversion_de_id']);
        });
    }
};
