<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('correspondencia')->create('document_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_type_id')->constrained()->restrictOnDelete();
            $table->foreignId('office_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
            $table->unique(['document_type_id', 'office_id', 'year']);
        });

        Schema::connection('correspondencia')->create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_type_id')->constrained()->restrictOnDelete();
            $table->foreignId('office_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('sequence_number')->nullable();
            $table->string('cite', 300)->unique();
            $table->date('document_date');
            $table->string('recipient_name', 200);
            $table->string('recipient_job_title', 200)->nullable();
            $table->string('via_name', 200)->nullable();
            $table->string('via_job_title', 200)->nullable();
            $table->string('reference', 500);
            $table->string('attachment_description', 500)->nullable();
            $table->unsignedSmallInteger('page_count')->nullable();
            $table->text('copy_to')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 30)->default('draft')->index();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['office_id', 'document_date']);
        });

        Schema::connection('correspondencia')->create('document_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('original_name');
            $table->string('path');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::connection('correspondencia')->dropIfExists('document_files');
        Schema::connection('correspondencia')->dropIfExists('documents');
        Schema::connection('correspondencia')->dropIfExists('document_sequences');
    }
};
