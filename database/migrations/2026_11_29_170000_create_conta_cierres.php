<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('conta_gestiones', function (Blueprint $t) { $t->timestamp('cerrada_at')->nullable(); });
        Schema::create('conta_cierres', function (Blueprint $t) {
            $t->id();
            $t->foreignId('gestion_id')->unique()->constrained('conta_gestiones');
            $t->foreignId('gestion_siguiente_id')->unique()->constrained('conta_gestiones');
            $t->foreignId('usuario_id')->constrained('users');
            $t->text('motivo'); $t->json('configuracion'); $t->timestamps();
        });
        Schema::table('conta_comprobantes', function (Blueprint $t) { $t->foreignId('cierre_id')->nullable()->constrained('conta_cierres'); });
    }
    public function down(): void {
        Schema::table('conta_comprobantes', fn (Blueprint $t) => $t->dropConstrainedForeignId('cierre_id'));
        Schema::dropIfExists('conta_cierres');
        Schema::table('conta_gestiones', fn (Blueprint $t) => $t->dropColumn('cerrada_at'));
    }
};
