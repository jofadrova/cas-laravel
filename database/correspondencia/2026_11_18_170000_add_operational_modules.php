<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('correspondencia')->table('users', function (Blueprint $table): void {
            $table->json('preferences')->nullable()->after('must_change_password');
        });

        Schema::connection('correspondencia')->create('user_frequent_recipients', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recipient_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['user_id', 'recipient_id']);
        });

        Schema::connection('correspondencia')->create('system_settings', function (Blueprint $table): void {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->string('type', 20)->default('string');
            $table->string('group', 40)->default('operational')->index();
            $table->timestamps();
        });

        DB::connection('correspondencia')->table('system_settings')->insert([
            ['key' => 'deadline_warning_days', 'value' => '3', 'type' => 'integer', 'group' => 'alerts', 'created_at' => now(), 'updated_at' => now()],
        ]);

        Schema::connection('correspondencia')->table('audit_logs', function (Blueprint $table): void {
            $table->foreignId('document_id')->nullable()->after('subject_user_id')->constrained()->nullOnDelete();
            $table->index(['document_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::connection('correspondencia')->table('audit_logs', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('document_id');
        });
        Schema::connection('correspondencia')->dropIfExists('system_settings');
        Schema::connection('correspondencia')->dropIfExists('user_frequent_recipients');
        Schema::connection('correspondencia')->table('users', fn (Blueprint $table) => $table->dropColumn('preferences'));
    }
};
