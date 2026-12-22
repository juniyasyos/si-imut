<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_report_entries', function (Blueprint $table): void {
            $table->json('confirmed_responses')->nullable()->after('signature_doc_hash');
        });
    }

    public function down(): void
    {
        Schema::table('daily_report_entries', function (Blueprint $table): void {
            $table->dropColumn('confirmed_responses');
        });
    }
};
