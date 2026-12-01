<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('correspondencia')->table('route_sequences', function (Blueprint $table): void {
            $table->string('kind', 20)->default('internal')->after('year');
        });

        Schema::connection('correspondencia')->table('route_sequences', function (Blueprint $table): void {
            $table->unique(['institution_id', 'year', 'kind']);
        });

        Schema::connection('correspondencia')->table('route_sequences', function (Blueprint $table): void {
            $table->dropUnique(['institution_id', 'year']);
        });

        Schema::connection('correspondencia')->table('document_routes', function (Blueprint $table): void {
            $table->string('kind', 20)->default('internal')->after('route_number')->index();
        });

        Schema::connection('correspondencia')->create('document_route_identifiers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('document_route_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20);
            $table->string('identifier', 100);
            $table->string('source', 80)->default('legacy');
            $table->timestamp('issued_at')->nullable();
            $table->json('metadata')->nullable();
            $table->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['kind', 'identifier']);
            $table->index(['document_route_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::connection('correspondencia')->dropIfExists('document_route_identifiers');
        Schema::connection('correspondencia')->table('document_routes', fn (Blueprint $table) => $table->dropColumn('kind'));

        Schema::connection('correspondencia')->table('route_sequences', function (Blueprint $table): void {
            $table->unique(['institution_id', 'year']);
        });

        Schema::connection('correspondencia')->table('route_sequences', function (Blueprint $table): void {
            $table->dropUnique(['institution_id', 'year', 'kind']);
        });

        Schema::connection('correspondencia')->table('route_sequences', function (Blueprint $table): void {
            $table->dropColumn('kind');
        });
    }
};
