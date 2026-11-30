<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conta_gestiones', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100)->unique();
            $table->date('inicio');
            $table->date('fin');
            $table->foreignId('creado_por')->constrained('users');
            $table->timestamps();
        });
        Schema::create('conta_periodos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gestion_id')->constrained('conta_gestiones')->restrictOnDelete();
            $table->date('inicio');
            $table->date('fin');
            $table->boolean('habilitado')->default(false);
            $table->text('motivo')->nullable();
            $table->foreignId('actualizado_por')->nullable()->constrained('users');
            $table->timestamps();
            $table->unique(['gestion_id', 'inicio']);
        });
        Schema::create('conta_periodo_cambios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periodo_id')->constrained('conta_periodos')->restrictOnDelete();
            $table->boolean('habilitado');
            $table->text('motivo');
            $table->foreignId('usuario_id')->constrained('users');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conta_periodo_cambios');
        Schema::dropIfExists('conta_periodos');
        Schema::dropIfExists('conta_gestiones');
    }
};
