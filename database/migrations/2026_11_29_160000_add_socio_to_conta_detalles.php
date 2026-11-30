<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('conta_comprobante_detalles', function (Blueprint $t) {
            // socios es una tabla legacy; la existencia se valida en el Request.
            $t->unsignedBigInteger('socio_id')->nullable()->index();
        });
    }
    public function down(): void
    {
        Schema::table('conta_comprobante_detalles', function (Blueprint $t) {
            $t->dropIndex(['socio_id']); $t->dropColumn('socio_id');
        });
    }
};
