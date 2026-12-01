<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('correspondencia')->create('offices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained()->restrictOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('offices')->restrictOnDelete();
            $table->string('name', 180);
            $table->string('acronym', 30)->nullable();
            $table->string('document_code', 12);
            $table->string('document_header', 200)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('active')->default(true)->index();
            $table->unsignedTinyInteger('root_guard')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['institution_id', 'document_code']);
            $table->unique(['institution_id', 'root_guard'], 'one_root_office_per_institution');
            $table->index(['institution_id', 'parent_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::connection('correspondencia')->dropIfExists('offices');
    }
};
