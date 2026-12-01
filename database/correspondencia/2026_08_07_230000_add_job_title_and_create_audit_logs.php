<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('correspondencia')->table('users', function (Blueprint $table) {
            $table->string('job_title', 150)->nullable()->after('name');
        });

        Schema::connection('correspondencia')->create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('subject_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 64)->index();
            $table->json('changes')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::connection('correspondencia')->dropIfExists('audit_logs');

        Schema::connection('correspondencia')->table('users', function (Blueprint $table) {
            $table->dropColumn('job_title');
        });
    }
};
