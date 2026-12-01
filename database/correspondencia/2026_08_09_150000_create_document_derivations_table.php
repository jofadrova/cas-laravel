<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('correspondencia')->create('document_derivations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('derived_to')->constrained('users')->restrictOnDelete();
            $table->foreignId('target_office_id')->nullable()->constrained('offices')->restrictOnDelete();
            $table->string('type', 20)->index();
            $table->string('action', 80);
            $table->text('instructions');
            $table->boolean('urgent')->default(false)->index();
            $table->date('response_due_at')->nullable();
            $table->string('status', 20)->default('sent')->index();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['document_id', 'status', 'type']);
        });
    }

    public function down(): void
    {
        Schema::connection('correspondencia')->dropIfExists('document_derivations');
    }
};
