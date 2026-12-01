<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('correspondencia')->table('users', function (Blueprint $table) {
            $table->string('rubric', 10)->nullable()->after('name')->index();
        });
        DB::connection('correspondencia')->table('users')->select(['id', 'name'])->orderBy('id')->each(function (object $user): void {
            $words = preg_split('/\s+/u', trim((string) $user->name), -1, PREG_SPLIT_NO_EMPTY);
            $rubric = collect($words)->take(4)->map(fn (string $word): string => mb_substr($word, 0, 1))->implode('');
            DB::connection('correspondencia')->table('users')->where('id', $user->id)->update(['rubric' => mb_strtoupper(Str::ascii($rubric ?: 'USR'))]);
        });
        Schema::connection('correspondencia')->table('users', function (Blueprint $table) {
            $table->string('rubric', 10)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::connection('correspondencia')->table('users', function (Blueprint $table) {
            $table->dropIndex(['rubric']);
            $table->dropColumn('rubric');
        });
    }
};
