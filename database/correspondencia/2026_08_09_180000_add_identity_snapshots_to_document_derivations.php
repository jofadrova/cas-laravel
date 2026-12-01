<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('correspondencia')->table('document_derivations', function (Blueprint $table): void {
            $table->foreignId('source_office_id')->nullable()->after('created_by')->constrained('offices')->nullOnDelete();
            $table->string('sender_name')->nullable()->after('source_office_id');
            $table->string('sender_job_title')->nullable()->after('sender_name');
            $table->string('sender_office_name')->nullable()->after('sender_job_title');
            $table->string('sender_office_acronym', 50)->nullable()->after('sender_office_name');
            $table->string('sender_institution_name')->nullable()->after('sender_office_acronym');
            $table->string('recipient_name')->nullable()->after('derived_to');
            $table->string('recipient_job_title')->nullable()->after('recipient_name');
            $table->string('recipient_office_name')->nullable()->after('target_office_id');
            $table->string('recipient_office_acronym', 50)->nullable()->after('recipient_office_name');
            $table->string('recipient_institution_name')->nullable()->after('recipient_office_acronym');
            $table->timestamp('received_at')->nullable()->after('status');
            $table->foreignId('received_by')->nullable()->after('received_at')->constrained('users')->nullOnDelete();
        });

        DB::connection('correspondencia')->table('document_derivations')->orderBy('id')->chunkById(100, function ($derivations): void {
            foreach ($derivations as $derivation) {
                $sender = DB::connection('correspondencia')->table('users')->where('id', $derivation->created_by)->first();
                $recipient = DB::connection('correspondencia')->table('users')->where('id', $derivation->derived_to)->first();
                $senderOffice = $sender?->office_id ? DB::connection('correspondencia')->table('offices')->where('id', $sender->office_id)->first() : null;
                $recipientOffice = $derivation->target_office_id ? DB::connection('correspondencia')->table('offices')->where('id', $derivation->target_office_id)->first() : null;
                $senderInstitution = $senderOffice?->institution_id ? DB::connection('correspondencia')->table('institutions')->where('id', $senderOffice->institution_id)->value('name') : null;
                $recipientInstitution = $recipientOffice?->institution_id ? DB::connection('correspondencia')->table('institutions')->where('id', $recipientOffice->institution_id)->value('name') : null;

                DB::connection('correspondencia')->table('document_derivations')->where('id', $derivation->id)->update([
                    'source_office_id' => $sender?->office_id,
                    'sender_name' => $sender?->name,
                    'sender_job_title' => $sender?->job_title,
                    'sender_office_name' => $senderOffice?->name,
                    'sender_office_acronym' => $senderOffice?->acronym,
                    'sender_institution_name' => $senderInstitution,
                    'recipient_name' => $recipient?->name,
                    'recipient_job_title' => $recipient?->job_title,
                    'recipient_office_name' => $recipientOffice?->name,
                    'recipient_office_acronym' => $recipientOffice?->acronym,
                    'recipient_institution_name' => $recipientInstitution,
                    'received_at' => in_array($derivation->status, ['pending', 'forwarded'], true) ? $derivation->updated_at : null,
                    'received_by' => in_array($derivation->status, ['pending', 'forwarded'], true) ? $derivation->derived_to : null,
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::connection('correspondencia')->table('document_derivations', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('received_by');
            $table->dropConstrainedForeignId('source_office_id');
            $table->dropColumn(['sender_name', 'sender_job_title', 'sender_office_name', 'sender_office_acronym', 'sender_institution_name', 'recipient_name', 'recipient_job_title', 'recipient_office_name', 'recipient_office_acronym', 'recipient_institution_name', 'received_at']);
        });
    }
};
