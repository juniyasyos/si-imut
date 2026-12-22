<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('table_view_signatures', function (Blueprint $table): void {
            $table->string('signatory_role', 24)->default('pengumpul_data')->after('period');
            $table->dropUnique('tvs_template_unit_period_uq');
            $table->unique(
                ['form_template_id', 'unit_kerja_id', 'period', 'signatory_role'],
                'tvs_template_unit_period_role_uq',
            );
        });
    }

    public function down(): void
    {
        Schema::table('table_view_signatures', function (Blueprint $table): void {
            $table->dropUnique('tvs_template_unit_period_role_uq');
            $table->dropColumn('signatory_role');
            $table->unique(['form_template_id', 'unit_kerja_id', 'period'], 'tvs_template_unit_period_uq');
        });
    }
};
