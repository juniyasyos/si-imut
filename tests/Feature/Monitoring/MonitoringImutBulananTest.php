<?php

namespace Tests\Feature\Monitoring;

use App\Filament\Pages\MonitoringImutBulanan;
use App\Models\DailyReportResponse;
use App\Models\EnhancedFormField;
use App\Models\FieldResponse;
use App\Models\FormTemplate;
use App\Models\ImutCategory;
use App\Models\ImutData;
use App\Models\ImutProfile;
use App\Models\UnitKerja;
use App\Models\User;
use App\Services\DailyReport\Monitoring\ImutMonthlyMonitoringService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MonitoringImutBulananTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['iam.app_env' => 'local']);
        $this->withoutMiddleware(\App\Http\Middleware\EnsureUserIsActive::class);

        Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'tim_mutu', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'pengumpul_data', 'guard_name' => 'web']);
    }

    public function test_access_is_restricted_to_tim_mutu_and_super_admin_without_requiring_unit_kerja(): void
    {
        $timMutu = User::factory()->create(['status' => 'active']);
        $timMutu->assignRole('tim_mutu');

        $superAdmin = User::factory()->create(['status' => 'active']);
        $superAdmin->assignRole('super_admin');

        $admin = User::factory()->create(['status' => 'active']);
        $admin->assignRole('admin');

        $unitUser = User::factory()->create(['status' => 'active']);
        $unitUser->assignRole('pengumpul_data');

        $this->actingAs($timMutu)
            ->get(MonitoringImutBulanan::getUrl())
            ->assertOk()
            ->assertSee('Indikator Mutu')
            ->assertDontSee('filament-navigation::navigation.group');

        $this->assertSame('Pengguna & Hak Akses', __('filament-navigation::navigation.group.user_access'));
        $this->assertSame('Indikator Mutu', MonitoringImutBulanan::getNavigationGroup());

        $this->actingAs($superAdmin)
            ->get(MonitoringImutBulanan::getUrl())
            ->assertOk();

        $this->actingAs($admin)
            ->get(MonitoringImutBulanan::getUrl())
            ->assertOk();

        $this->actingAs($unitUser)
            ->get(MonitoringImutBulanan::getUrl())
            ->assertForbidden();
    }

    public function test_monthly_service_calculates_related_compliant_and_non_compliant_units_accurately(): void
    {
        $creator = User::factory()->create(['status' => 'active']);
        $category = ImutCategory::factory()->create(['category_name' => 'Sasaran Keselamatan Pasien']);

        $unitCompliant = UnitKerja::factory()->create(['unit_name' => 'IGD']);
        $unitNonCompliant = UnitKerja::factory()->create(['unit_name' => 'ICU']);
        $unitUnreported = UnitKerja::factory()->create(['unit_name' => 'Poli Anak']);
        $unitDeleted = UnitKerja::factory()->create(['unit_name' => 'Unit Terhapus']);
        $unitDeleted->delete();

        $imutDaily = ImutData::factory()->create([
            'title' => 'Kepatuhan Cuci Tangan',
            'imut_kategori_id' => $category->id,
            'status' => true,
            'is_monthly' => true,
            'created_by' => $creator->id,
        ]);

        // Indikator bulanan (is_monthly = false) tidak boleh ikut dalam index monitoring harian
        ImutData::factory()->create([
            'title' => 'Indikator Bulanan Non-Harian',
            'imut_kategori_id' => $category->id,
            'status' => true,
            'is_monthly' => false,
            'created_by' => $creator->id,
        ]);

        $profile = ImutProfile::factory()->create([
            'imut_data_id' => $imutDaily->id,
            'valid_from' => '2026-01-01',
            'valid_until' => null,
            'target_operator' => '>=',
            'target_value' => 80,
        ]);

        $template = FormTemplate::factory()->create([
            'imut_profile_id' => $profile->id,
            'is_active' => true,
            'valid_from' => '2026-01-01',
        ]);

        $imutDaily->unitKerja()->attach([
            $unitCompliant->id,
            $unitNonCompliant->id,
            $unitUnreported->id,
            $unitDeleted->id,
        ]);

        $currentMonth = now()->format('Y-m');
        $lastMonth = now()->subMonth()->format('Y-m');
        $reportDateThisMonth = now()->startOfMonth()->toDateString();
        $reportDateLastMonth = now()->subMonth()->startOfMonth()->toDateString();

        // Unit IGD: 2 laporan patuh (100% >= 80%) -> Sesuai Standard
        foreach ([1, 2] as $i) {
            DailyReportResponse::create([
                'form_template_id' => $template->id,
                'unit_kerja_id' => $unitCompliant->id,
                'submitted_by' => $creator->id,
                'report_date' => $reportDateThisMonth,
                'total_score' => 100,
                'compliance_status' => true,
                'responses' => json_encode([]),
                'validation_status' => 'valid',
            ]);
        }

        // Unit ICU: 1 patuh, 1 tidak patuh (50% < 80%) -> Tidak Sesuai Standard
        DailyReportResponse::create([
            'form_template_id' => $template->id,
            'unit_kerja_id' => $unitNonCompliant->id,
            'submitted_by' => $creator->id,
            'report_date' => $reportDateThisMonth,
            'total_score' => 100,
            'compliance_status' => true,
            'responses' => json_encode([]),
            'validation_status' => 'valid',
        ]);
        DailyReportResponse::create([
            'form_template_id' => $template->id,
            'unit_kerja_id' => $unitNonCompliant->id,
            'submitted_by' => $creator->id,
            'report_date' => $reportDateThisMonth,
            'total_score' => 0,
            'compliance_status' => false,
            'responses' => json_encode([]),
            'validation_status' => 'pending',
        ]);

        // Data bulan lalu tidak boleh tercampur ke bulan ini, tapi muncul saat filter bulan lalu
        DailyReportResponse::create([
            'form_template_id' => $template->id,
            'unit_kerja_id' => $unitUnreported->id,
            'submitted_by' => $creator->id,
            'report_date' => $reportDateLastMonth,
            'total_score' => 100,
            'compliance_status' => true,
            'responses' => json_encode([]),
            'validation_status' => 'valid',
        ]);

        $service = app(ImutMonthlyMonitoringService::class);
        $summaryThisMonth = $service->getMonthlyImutSummary($currentMonth);

        $this->assertSame($currentMonth, $summaryThisMonth['month']);
        $this->assertCount(1, $summaryThisMonth['items']);

        $item = $summaryThisMonth['items'][0];
        $this->assertSame(3, $item['total_units']);
        $this->assertSame(1, $item['compliant_units']);
        $this->assertSame(2, $item['non_compliant_units']);
        $this->assertSame(1, $item['reported_non_compliant_units']);
        $this->assertSame(1, $item['unreported_units']);
        $this->assertSame(4, $item['total_reports']);

        // Cek filter bulan lalu: hanya unit Poli Anak yang terisi
        $summaryLastMonth = $service->getMonthlyImutSummary($lastMonth);
        $lastItem = $summaryLastMonth['items'][0];
        $this->assertSame(1, $lastItem['compliant_units']);
        $this->assertSame(2, $lastItem['non_compliant_units']);
        $this->assertSame(2, $lastItem['unreported_units']);
        $this->assertSame(1, $lastItem['total_reports']);

        // Tambah laporan patuh di bulan ini untuk Poli Anak -> cache otomatis terinvalidasi via Observer
        DailyReportResponse::create([
            'form_template_id' => $template->id,
            'unit_kerja_id' => $unitUnreported->id,
            'submitted_by' => $creator->id,
            'report_date' => $reportDateThisMonth,
            'total_score' => 100,
            'compliance_status' => true,
            'responses' => json_encode([]),
            'validation_status' => 'valid',
        ]);

        $refreshed = $service->getMonthlyImutSummary($currentMonth)['items'][0];
        $this->assertSame(2, $refreshed['compliant_units']);
        $this->assertSame(1, $refreshed['non_compliant_units']);
        $this->assertSame(0, $refreshed['unreported_units']);
    }

    public function test_multi_unit_table_data_and_print_view_work_for_tim_mutu(): void
    {
        $timMutu = User::factory()->create(['status' => 'active']);
        $timMutu->assignRole('tim_mutu');

        $submitter = User::factory()->create(['status' => 'active', 'name' => 'Pelapor A']);
        $unitA = UnitKerja::factory()->create(['unit_name' => 'Unit Alpha']);
        $unitB = UnitKerja::factory()->create(['unit_name' => 'Unit Beta']);
        $unitEmpty = UnitKerja::factory()->create(['unit_name' => 'Unit Kosong']);

        $imutData = ImutData::factory()->create([
            'title' => 'Kepatuhan Identifikasi Pasien',
            'status' => true,
            'is_monthly' => true,
            'created_by' => $timMutu->id,
        ]);

        $profile = ImutProfile::factory()->create([
            'imut_data_id' => $imutData->id,
            'valid_from' => '2026-01-01',
            'valid_until' => null,
            'target_operator' => '>=',
            'target_value' => 100,
        ]);

        $template = FormTemplate::factory()->create([
            'imut_profile_id' => $profile->id,
            'is_active' => true,
        ]);

        $field = EnhancedFormField::create([
            'form_template_id' => $template->id,
            'field_key' => 'patuh',
            'field_label' => 'Patuh Identifikasi',
            'field_type' => 'boolean',
            'order_index' => 1,
        ]);

        $imutData->unitKerja()->attach([$unitA->id, $unitB->id, $unitEmpty->id]);

        $period = now()->format('Y-m');
        $date = now()->startOfMonth()->toDateString();

        foreach ([$unitA, $unitB] as $unit) {
            $resp = DailyReportResponse::create([
                'form_template_id' => $template->id,
                'unit_kerja_id' => $unit->id,
                'submitted_by' => $submitter->id,
                'report_date' => $date,
                'total_score' => 100,
                'compliance_status' => true,
                'responses' => json_encode([]),
                'validation_status' => 'valid',
            ]);

            FieldResponse::create([
                'daily_report_response_id' => $resp->id,
                'form_field_id' => $field->id,
                'field_value' => ['value' => true],
                'compliance_score' => 100,
            ]);
        }

        // 1. Cetak pilihan beberapa unit
        $response = $this->actingAs($timMutu)->getJson(route('api.table-data', [
            'form_template_id' => $template->id,
            'unit_kerja_ids' => "{$unitA->id},{$unitB->id}",
            'period' => $period,
        ]));

        $response->assertOk()
            ->assertJsonPath('isMultiUnit', true)
            ->assertJsonCount(2, 'unitsReport')
            ->assertJsonPath('unitsReport.0.unit_kerja_name', 'Unit Alpha')
            ->assertJsonPath('unitsReport.1.unit_kerja_name', 'Unit Beta')
            ->assertJsonPath('unitsReport.0.summary.total_entries', 1)
            ->assertJsonPath('unitsReport.1.summary.total_entries', 1);

        // 2. Cetak semua unit (all_units=1, include_empty=0 melewatkan Unit Kosong)
        $allFilledResponse = $this->actingAs($timMutu)->getJson(route('api.table-data', [
            'form_template_id' => $template->id,
            'all_units' => 1,
            'include_empty' => 0,
            'period' => $period,
        ]));

        $allFilledResponse->assertOk()
            ->assertJsonPath('isMultiUnit', true)
            ->assertJsonCount(2, 'unitsReport');

        // 3. Cetak semua unit dengan include_empty=1 menyertakan Unit Kosong
        $allWithEmptyResponse = $this->actingAs($timMutu)->getJson(route('api.table-data', [
            'form_template_id' => $template->id,
            'all_units' => 1,
            'include_empty' => 1,
            'period' => $period,
        ]));

        $allWithEmptyResponse->assertOk()
            ->assertJsonPath('isMultiUnit', true)
            ->assertJsonCount(3, 'unitsReport');

        // 4. Halaman /table-view render sukses dan returnUrl aman mengarah ke monitoring-imut-bulanan
        $this->actingAs($timMutu)
            ->get(route('table-view', [
                'form_template_id' => $template->id,
                'all_units' => 1,
                'period' => $period,
            ]))
            ->assertOk()
            ->assertSee('monitoring-imut-bulanan');

        // 5. Export Excel monitoring multi-unit untuk tim_mutu berhasil
        $this->actingAs($timMutu)
            ->get(route('export.monitoring', [
                'templateId' => $template->id,
                'month' => $period,
                'unit_kerja_ids' => "{$unitA->id},{$unitB->id}",
            ]))
            ->assertOk();

        // 6. Livewire Page MonitoringImutBulanan: lazy load initial data, modal detail unit on-demand, dan preset unit cetak
        \Livewire\Livewire::actingAs($timMutu)
            ->test(MonitoringImutBulanan::class)
            ->assertSet('readyToLoad', false)
            ->assertDontSee('Kepatuhan Identifikasi Pasien')
            ->call('loadInitialData')
            ->assertSet('readyToLoad', true)
            ->assertSee('Kepatuhan Identifikasi Pasien')
            ->assertSet('selectedMonth', $period)
            ->call('openUnitModal', $imutData->id)
            ->assertSet('unitModalOpen', true)
            ->assertSee('inset-y-0 right-0')
            ->assertSet('selectedUnitIds', [$unitA->id, $unitB->id])
            ->call('selectUnitsPreset', 'all')
            ->assertCount('selectedUnitIds', 3);

        // 7. Print route baru (/print/monitoring-imut-bulanan): Summary di atas + Lazy Detail per unit di bawah
        $superAdmin = User::factory()->create(['status' => 'active']);
        $superAdmin->assignRole('super_admin');

        $admin = User::factory()->create(['status' => 'active']);
        $admin->assignRole('admin');

        $unitUser = User::factory()->create(['status' => 'active']);
        $unitUser->assignRole('pengumpul_data');

        $this->actingAs($unitUser)
            ->get(route('print.monitoring-imut-bulanan', [
                'imut_data_id' => $imutData->id,
                'period' => $period,
                'all_units' => 1,
            ]))
            ->assertForbidden();

        $this->actingAs($unitUser)
            ->get(route('print.monitoring-imut-bulanan.unit-detail', [
                'imut_data_id' => $imutData->id,
                'unit_kerja_id' => $unitA->id,
                'period' => $period,
            ]))
            ->assertForbidden();

        // Multi-unit print (Unit Alpha & Unit Beta) menampilkan Summary instan + placeholder lazy-load untuk tiap unit
        $multiPrint = $this->actingAs($timMutu)
            ->get(route('print.monitoring-imut-bulanan', [
                'imut_data_id' => $imutData->id,
                'period' => $period,
                'unit_kerja_ids' => "{$unitA->id},{$unitB->id}",
            ]));

        $multiPrint->assertOk()
            ->assertViewHas('displayMode', 'legend')
            ->assertSee('Laporan Monitoring Bulanan Indikator Mutu')
            ->assertSee('1. Ringkasan Capaian Unit Kerja (Summary)')
            ->assertSee('Kepatuhan Identifikasi Pasien')
            ->assertSee('Detail Laporan Harian Indikator Mutu')
            ->assertSee('Unit Kerja: Unit Alpha')
            ->assertSee('Unit Kerja: Unit Beta')
            ->assertSee('data-lazy-unit-url')
            ->assertSee('display_mode=legend')
            ->assertDontSee('Unit Kerja: Unit Kosong');

        // Endpoint partial lazy-load per unit juga default ke mode legend, dan tetap mendukung display_mode=full
        $lazyUnitResponse = $this->actingAs($timMutu)
            ->get(route('print.monitoring-imut-bulanan.unit-detail', [
                'imut_data_id' => $imutData->id,
                'unit_kerja_id' => $unitA->id,
                'period' => $period,
            ]));

        $lazyUnitResponse->assertOk()
            ->assertViewHas('displayMode', 'legend')
            ->assertSee('Patuh Identifikasi')
            ->assertSee('Pelapor A')
            ->assertSee('HASIL VALIDASI DATA');

        $this->actingAs($timMutu)
            ->get(route('print.monitoring-imut-bulanan.unit-detail', [
                'imut_data_id' => $imutData->id,
                'unit_kerja_id' => $unitA->id,
                'period' => $period,
                'display_mode' => 'full',
            ]))
            ->assertOk()
            ->assertViewHas('displayMode', 'full');

        // Summary-only mode (show_detail=0) menyembunyikan detail per unit, namun summary tetap tampil
        $summaryOnlyPrint = $this->actingAs($superAdmin)
            ->get(route('print.monitoring-imut-bulanan', [
                'imut_data_id' => $imutData->id,
                'period' => $period,
                'all_units' => 1,
                'include_empty' => 1,
                'show_detail' => 0,
            ]));

        $summaryOnlyPrint->assertOk()
            ->assertSee('1. Ringkasan Capaian Unit Kerja (Summary)')
            ->assertSee('Unit Kosong')
            ->assertDontSee('Detail Laporan Harian Indikator Mutu');

        // Role admin juga dapat mencetak 1 unit tertentu beserta detailnya langsung (tanpa perlu lazy partial)
        $singlePrint = $this->actingAs($admin)
            ->get(route('print.monitoring-imut-bulanan', [
                'imut_data_id' => $imutData->id,
                'period' => $period,
                'unit_kerja_id' => $unitA->id,
                'all_units' => 0,
            ]));

        $singlePrint->assertOk()
            ->assertSee('Unit Kerja: Unit Alpha')
            ->assertSee('Pelapor A')
            ->assertDontSee('Unit Kerja: Unit Beta');
    }
}
