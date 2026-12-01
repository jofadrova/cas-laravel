<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('correspondencia')->table('document_derivations', function (Blueprint $table): void {
            $table->timestamp('attended_at')->nullable()->after('received_by');
            $table->foreignId('attended_by')->nullable()->after('attended_at')->constrained('users')->nullOnDelete();
            $table->text('final_response')->nullable()->after('attended_by');
            $table->foreignId('response_document_id')->nullable()->after('final_response')->constrained('documents')->nullOnDelete();
            $table->unique('response_document_id');
            $table->timestamp('responded_at')->nullable()->after('response_document_id');
            $table->foreignId('responded_by')->nullable()->after('responded_at')->constrained('users')->nullOnDelete();
            $table->timestamp('concluded_at')->nullable()->after('responded_by');
            $table->foreignId('concluded_by')->nullable()->after('concluded_at')->constrained('users')->nullOnDelete();
            $table->index(['derived_to', 'status', 'response_due_at'], 'derivations_workflow_index');
        });

        Schema::connection('correspondencia')->table('document_archives', function (Blueprint $table): void {
            $table->string('previous_derivation_status', 20)->nullable()->after('document_derivation_id');
        });
    }

    public function down(): void
    {
        Schema::connection('correspondencia')->table('document_archives', function (Blueprint $table): void {
            $table->dropColumn('previous_derivation_status');
        });

        Schema::connection('correspondencia')->table('document_derivations', function (Blueprint $table): void {
            $table->dropIndex('derivations_workflow_index');
            $table->dropUnique(['response_document_id']);
            $table->dropConstrainedForeignId('attended_by');
            $table->dropConstrainedForeignId('response_document_id');
            $table->dropConstrainedForeignId('responded_by');
            $table->dropConstrainedForeignId('concluded_by');
            $table->dropColumn(['attended_at', 'final_response', 'responded_at', 'concluded_at']);
        });
    }
};
