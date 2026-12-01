<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('correspondencia')->table('documents', function (Blueprint $table) {
            $table->foreignId('recipient_user_id')->nullable()->after('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('via_user_id')->nullable()->after('recipient_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('via2_user_id')->nullable()->after('via_user_id')->constrained('users')->restrictOnDelete();
            $table->string('via2_name', 200)->nullable()->after('via_job_title');
            $table->string('via2_job_title', 200)->nullable()->after('via2_name');
            $table->mediumText('content_html')->nullable()->after('reference');
        });

        Schema::connection('correspondencia')->create('route_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
            $table->unique(['institution_id', 'year']);
        });

        Schema::connection('correspondencia')->create('document_routes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('sequence_number');
            $table->string('route_number', 80)->unique();
            $table->string('status', 30)->default('created')->index();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::connection('correspondencia')->dropIfExists('document_routes');
        Schema::connection('correspondencia')->dropIfExists('route_sequences');
        Schema::connection('correspondencia')->table('documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('recipient_user_id');
            $table->dropConstrainedForeignId('via_user_id');
            $table->dropConstrainedForeignId('via2_user_id');
            $table->dropColumn(['via2_name', 'via2_job_title']);
            $table->dropColumn('content_html');
        });
    }
};
