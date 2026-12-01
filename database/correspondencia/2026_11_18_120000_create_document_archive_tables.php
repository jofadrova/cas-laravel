<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('correspondencia')->create('document_folders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->timestamps();
            $table->unique(['user_id', 'name']);
        });

        Schema::connection('correspondencia')->create('document_archives', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->foreignId('document_folder_id')->nullable()->constrained('document_folders')->nullOnDelete();
            $table->foreignId('document_derivation_id')->nullable()->constrained('document_derivations')->nullOnDelete();
            $table->timestamp('archived_at');
            $table->timestamp('unarchived_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'document_id']);
            $table->index(['user_id', 'unarchived_at', 'archived_at']);
        });

        Schema::connection('correspondencia')->create('document_relationships', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_document_id')->constrained('documents')->cascadeOnDelete();
            $table->foreignId('child_document_id')->constrained('documents')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'child_document_id']);
            $table->index(['user_id', 'parent_document_id']);
        });
    }

    public function down(): void
    {
        Schema::connection('correspondencia')->dropIfExists('document_relationships');
        Schema::connection('correspondencia')->dropIfExists('document_archives');
        Schema::connection('correspondencia')->dropIfExists('document_folders');
    }
};
