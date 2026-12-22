<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_report_entries', function (Blueprint $table): void {
            $table->string('signature_status', 24)->nullable()->after('responses');
            $table->uuid('signature_request_uuid')->nullable()->after('signature_status');
            $table->string('signature_nonce', 128)->nullable()->after('signature_request_uuid');
            $table->char('signature_doc_hash', 64)->nullable()->after('signature_nonce');
            $table->string('signature_tracking_code', 32)->nullable()->after('signature_doc_hash');
            $table->string('signature_verify_url', 512)->nullable()->after('signature_tracking_code');
            $table->timestamp('signed_at')->nullable()->after('signature_verify_url');
            $table->foreignId('signed_by')->nullable()->after('signed_at')->constrained('users')->nullOnDelete();

            $table->index('signature_tracking_code', 'dre_sig_tracking_code_idx');
        });
    }

    public function down(): void
    {
        Schema::table('daily_report_entries', function (Blueprint $table): void {
            $table->dropIndex('dre_sig_tracking_code_idx');
            $table->dropConstrainedForeignId('signed_by');
            $table->dropColumn([
                'signature_status',
                'signature_request_uuid',
                'signature_nonce',
                'signature_doc_hash',
                'signature_tracking_code',
                'signature_verify_url',
                'signed_at',
            ]);
        });
    }
};
