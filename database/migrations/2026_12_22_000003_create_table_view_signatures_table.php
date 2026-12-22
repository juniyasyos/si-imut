<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('table_view_signatures', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('form_template_id');
            $table->unsignedBigInteger('unit_kerja_id');
            $table->string('period', 7);
            $table->string('signature_status', 24)->default('pending');
            $table->uuid('signature_request_uuid')->nullable();
            $table->string('signature_nonce', 128)->nullable();
            $table->char('signature_doc_hash', 64)->nullable();
            $table->json('confirmed_row_hashes')->nullable();
            $table->string('signature_tracking_code', 32)->nullable();
            $table->string('signature_verify_url', 512)->nullable();
            $table->timestamp('signed_at')->nullable();
            $table->foreignId('signed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['form_template_id', 'unit_kerja_id', 'period'], 'tvs_template_unit_period_uq');
            $table->index('signature_tracking_code', 'tvs_tracking_code_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('table_view_signatures');
    }
};
