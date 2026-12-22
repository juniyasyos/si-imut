<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('table_view_signatures', function (Blueprint $table): void {
            $table->string('signer_name')->nullable()->after('signed_by');
            $table->string('signer_nip', 64)->nullable()->after('signer_name');
            $table->string('signer_position')->nullable()->after('signer_nip');
            $table->longText('ttd_image_data_uri')->nullable()->after('signer_position');
        });
    }

    public function down(): void
    {
        Schema::table('table_view_signatures', function (Blueprint $table): void {
            $table->dropColumn([
                'signer_name',
                'signer_nip',
                'signer_position',
                'ttd_image_data_uri',
            ]);
        });
    }
};
