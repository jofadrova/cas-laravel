<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('correspondencia')->create('institutions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 200)->unique();
            $table->string('full_acronym', 30)->nullable();
            $table->string('route_code', 3)->unique();
            $table->string('address', 300)->nullable();
            $table->string('phones', 150)->nullable();
            $table->string('logo_path')->nullable();
            $table->boolean('active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::connection('correspondencia')->dropIfExists('institutions');
    }
};
