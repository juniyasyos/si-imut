<?php

namespace App\Services\DailyReport\Monitoring;

use App\Domain\DailyReport\TableViewDomain;
use App\Models\DailyReportResponse;
use App\Models\FormTemplate;
use App\Models\ImutData;
use App\Models\ImutProfile;
use App\Models\User;
use App\Modules\DailyReport\Services\TableViewService;
use App\Services\Core\ImutCalculationService;
use App\Support\CacheKey;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Service agregasi monitoring laporan harian secara bulanan berbasis index IMUT Data.
 * Seluruh perhitungan menggunakan skema database eksisting tanpa migration baru
 * dengan query batch (anti N+1).
 */
class ImutMonthlyMonitoringService
{
    private const CACHE_TTL_SECONDS = 300;

    /**
     * Validasi dan normalisasi format bulan (Y-m), default bulan berjalan.
     */
    public function normalizeMonth(?string $month): string
    {
        if ($month && preg_match('/^\d{4}-\d{2}$/', $month)) {
            try {
                return Carbon::createFromFormat('Y-m', $month)->format('Y-m');
            } catch (\Throwable) {
                // Fallback ke bulan berjalan
            }
        }

        return now()->format('Y-m');
    }

    /**
     * Mengambil ringkasan monitoring bulanan untuk seluruh IMUT harian aktif pada bulan terpilih.
     *
     * @return array{
     *     month: string,
     *     period_label: string,
     *     kpis: array<string, int>,
     *     items: array<int, array<string, mixed>>
     * }
     */
    public function getMonthlyImutSummary(?string $month = null): array
    {
        $normalizedMonth = $this->normalizeMonth($month);

        return Cache::remember(
            CacheKey::monitoringImutMonthly($normalizedMonth),
            self::CACHE_TTL_SECONDS,
            fn (): array => $this->computeMonthlyImutSummary($normalizedMonth)
        );
    }

    /**
     * Mengambil ringkasan monitoring bulanan yang sudah difilter dan dipaginasi,
     * tanpa menyertakan payload detail unit di setiap baris (hemat memori & Livewire snapshot).
     *
     * @return array{
     *     month: string,
     *     period_label: string,
     *     kpis: array<string, int>,
     *     items: array<int, array<string, mixed>>,
     *     total_items: int,
     *     total_pages: int,
     *     current_page: int
     * }
     */
    public function getPaginatedMonthlySummary(
        ?string $month = null,
        string $search = '',
        ?int $categoryId = null,
        string $complianceFilter = 'all',
        int $page = 1,
        int $perPage = 15
    ): array {
        $summary = $this->getMonthlyImutSummary($month);
        $filtered = collect($summary['items']);

        $trimmedSearch = trim($search);
        if ($trimmedSearch !== '') {
            $needle = mb_strtolower($trimmedSearch);
            $filtered = $filtered->filter(function (array $item) use ($needle): bool {
                return str_contains(mb_strtolower((string) $item['imut_title']), $needle)
                    || str_contains(mb_strtolower((string) $item['category_name']), $needle);
            });
        }

        if ($categoryId) {
            $filtered = $filtered->filter(
                fn (array $item): bool => (int) ($item['category_id'] ?? 0) === $categoryId
            );
        }

        if ($complianceFilter === 'has_non_compliant') {
            $filtered = $filtered->filter(
                fn (array $item): bool => (int) $item['non_compliant_units'] > 0
            );
        } elseif ($complianceFilter === 'all_compliant') {
            $filtered = $filtered->filter(
                fn (array $item): bool => (int) $item['total_units'] > 0 && (int) $item['non_compliant_units'] === 0
            );
        }

        $totalItems = $filtered->count();
        $perPage = max(1, $perPage);
        $totalPages = max(1, (int) ceil($totalItems / $perPage));
        $currentPage = max(1, min($page, $totalPages));

        $pagedItems = $filtered
            ->slice(($currentPage - 1) * $perPage, $perPage)
            ->map(function (array $item): array {
                unset($item['units']);

                return $item;
            })
            ->values()
            ->all();

        return [
            'month' => $summary['month'],
            'period_label' => $summary['period_label'],
            'kpis' => $summary['kpis'],
            'items' => $pagedItems,
            'total_items' => $totalItems,
            'total_pages' => $totalPages,
            'current_page' => $currentPage,
        ];
    }

    /**
     * Mengambil detail satu IMUT beserta daftar unit kerjanya pada bulan terpilih.
     */
    public function getImutDetail(?string $month, int $imutDataId): ?array
    {
        $summary = $this->getMonthlyImutSummary($month);

        foreach ($summary['items'] as $item) {
            if ((int) $item['imut_data_id'] === $imutDataId) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Menghapus cache monitoring bulanan untuk bulan tertentu.
     */
    public function invalidateMonthCache(string $month): void
    {
        Cache::forget(CacheKey::monitoringImutMonthly($this->normalizeMonth($month)));
    }

    /**
     * Membangun shell payload cetak laporan IMUT bulanan untuk mode lazy-load:
     * - Summary atas selalu dimuat instan tanpa query DailyReportResponse
     * - Jika unit detail hanya 1 (atau eager=true), detail 1 unit tersebut langsung dimuat
     * - Jika unit detail > 1, unit_details dikosongkan dan detail_units dikirim agar tiap unit di-lazy-load di browser
     *
     * @param array<int> $unitKerjaIds
     */
    public function buildPrintSummaryShell(
        User $user,
        int $imutDataId,
        ?string $month = null,
        array $unitKerjaIds = [],
        bool $allUnits = true,
        bool $includeEmpty = false,
        bool $eager = false
    ): ?array {
        $normalizedMonth = $this->normalizeMonth($month);
        $summary = $this->getMonthlyImutSummary($normalizedMonth);
        $imut = collect($summary['items'])->firstWhere('imut_data_id', $imutDataId);

        if (! $imut) {
            return null;
        }

        $selectedUnits = $this->resolveSelectedUnitsForUser($user, $imut, $unitKerjaIds, $allUnits);
        $summaryStats = $this->computeSummaryStats($selectedUnits);

        $detailUnits = $selectedUnits
            ->filter(fn (array $unit): bool => $includeEmpty || (int) ($unit['total_reports'] ?? 0) > 0)
            ->values();

        if ($eager || $detailUnits->count() <= 1) {
            $fullReport = $this->buildPrintReportData(
                $user,
                $imutDataId,
                $normalizedMonth,
                $unitKerjaIds,
                $allUnits,
                $includeEmpty
            );

            if ($fullReport) {
                $fullReport['detail_units'] = $detailUnits->all();
                $fullReport['lazy_detail'] = false;

                return $fullReport;
            }
        }

        $formTemplateId = $imut['form_template_id'] ?? null;
        $formTemplate = $formTemplateId
            ? FormTemplate::with(['formFields.options', 'imutProfile.imutData'])->find((int) $formTemplateId)
            : null;
        $tableConfig = $formTemplate
            ? app(TableViewDomain::class)->buildTableConfig($formTemplate)
            : ['headers' => [], 'legend' => []];

        return [
            'month' => $normalizedMonth,
            'period_label' => $summary['period_label'],
            'imut' => $imut,
            'summary_units' => $selectedUnits->all(),
            'summary_stats' => $summaryStats,
            'table_config' => $tableConfig,
            'detail_units' => $detailUnits->all(),
            'unit_details' => [],
            'lazy_detail' => $detailUnits->count() > 1,
        ];
    }

    /**
     * Membangun payload detail cetak untuk SATU unit kerja tertentu (dipanggil oleh endpoint lazy-load).
     */
    public function buildSingleUnitPrintDetail(
        User $user,
        int $imutDataId,
        int $unitKerjaId,
        ?string $month = null,
        bool $includeEmpty = true
    ): ?array {
        $normalizedMonth = $this->normalizeMonth($month);
        $summary = $this->getMonthlyImutSummary($normalizedMonth);
        $imut = collect($summary['items'])->firstWhere('imut_data_id', $imutDataId);

        if (! $imut) {
            return null;
        }

        $selectedUnits = $this->resolveSelectedUnitsForUser($user, $imut, [$unitKerjaId], false);
        $unitStats = $selectedUnits->firstWhere('unit_kerja_id', $unitKerjaId);
        if (! $unitStats) {
            return null;
        }

        $formTemplateId = $imut['form_template_id'] ?? null;
        if (! $formTemplateId) {
            return null;
        }

        $detailPayload = app(TableViewService::class)->buildMultiUnitTableViewData(
            $user,
            (int) $formTemplateId,
            [$unitKerjaId],
            $normalizedMonth,
            $includeEmpty
        );

        $unitDetail = $detailPayload['unitsReport'][0] ?? null;
        if (! $unitDetail) {
            return null;
        }

        $unitDetail['standard_stats'] = $unitStats;

        return [
            'month' => $normalizedMonth,
            'period_label' => $summary['period_label'],
            'imut' => $imut,
            'table_config' => $detailPayload['tableConfig'] ?? ['headers' => [], 'legend' => []],
            'unit_detail' => $unitDetail,
        ];
    }

    /**
     * Membangun payload lengkap untuk cetak laporan IMUT bulanan:
     * - Summary atas (KPI + tabel rekap per unit kerja terkait/terpilih)
     * - Detail bawah per unit kerja (format tabel harian + validasi + analisis + TTD)
     *
     * @param array<int> $unitKerjaIds
     */
    public function buildPrintReportData(
        User $user,
        int $imutDataId,
        ?string $month = null,
        array $unitKerjaIds = [],
        bool $allUnits = true,
        bool $includeEmpty = false
    ): ?array {
        $normalizedMonth = $this->normalizeMonth($month);
        $summary = $this->getMonthlyImutSummary($normalizedMonth);
        $imut = collect($summary['items'])->firstWhere('imut_data_id', $imutDataId);

        if (! $imut) {
            return null;
        }

        $selectedUnits = $this->resolveSelectedUnitsForUser($user, $imut, $unitKerjaIds, $allUnits);
        $summaryStats = $this->computeSummaryStats($selectedUnits);

        $detailPayload = [
            'tableConfig' => ['headers' => [], 'legend' => []],
            'unitsReport' => [],
        ];

        $formTemplateId = $imut['form_template_id'] ?? null;
        $detailUnitIds = $selectedUnits->pluck('unit_kerja_id')->map(fn ($id): int => (int) $id)->all();

        if ($formTemplateId && ! empty($detailUnitIds)) {
            $detailPayload = app(TableViewService::class)->buildMultiUnitTableViewData(
                $user,
                (int) $formTemplateId,
                $detailUnitIds,
                $normalizedMonth,
                $includeEmpty
            );
        }

        $unitSummaryById = $selectedUnits->keyBy('unit_kerja_id');
        $enrichedDetails = collect($detailPayload['unitsReport'] ?? [])->map(function (array $unitReport) use ($unitSummaryById): array {
            $unitStats = $unitSummaryById->get($unitReport['unit_kerja_id'], []);
            $unitReport['standard_stats'] = $unitStats;

            return $unitReport;
        })->all();

        return [
            'month' => $normalizedMonth,
            'period_label' => $summary['period_label'],
            'imut' => $imut,
            'summary_units' => $selectedUnits->all(),
            'summary_stats' => $summaryStats,
            'table_config' => $detailPayload['tableConfig'] ?? ['headers' => [], 'legend' => []],
            'unit_details' => $enrichedDetails,
        ];
    }

    /**
     * Resolve unit kerja terpilih sesuai scope akses user.
     *
     * @param array<string, mixed> $imut
     * @param array<int> $unitKerjaIds
     * @return Collection<int, array<string, mixed>>
     */
    private function resolveSelectedUnitsForUser(
        User $user,
        array $imut,
        array $unitKerjaIds,
        bool $allUnits
    ): Collection {
        $allAssignedUnits = collect($imut['units'] ?? []);
        $selectedUnits = (! $allUnits && ! empty($unitKerjaIds))
            ? $allAssignedUnits->whereIn('unit_kerja_id', $unitKerjaIds)->values()
            : $allAssignedUnits->values();

        $canViewAll = $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'tim_mutu'])
            || $user->can('view_all_data_imut::data');

        if (! $canViewAll) {
            $userUnitIds = $user->unitKerjas()->pluck('unit_kerja.id')->map(fn ($id): int => (int) $id)->all();
            $selectedUnits = $selectedUnits
                ->whereIn('unit_kerja_id', $userUnitIds)
                ->values();
        }

        return $selectedUnits;
    }

    /**
     * Hitung statistik ringkas lintas unit terpilih.
     *
     * @param Collection<int, array<string, mixed>> $selectedUnits
     * @return array<string, int|float>
     */
    private function computeSummaryStats(Collection $selectedUnits): array
    {
        $summaryStats = [
            'total_units' => $selectedUnits->count(),
            'compliant_units' => $selectedUnits->where('status', 'compliant')->count(),
            'non_compliant_units' => $selectedUnits->where('status', 'non_compliant')->count(),
            'unreported_units' => $selectedUnits->where('status', 'unreported')->count(),
            'total_reports' => (int) $selectedUnits->sum('total_reports'),
            'total_perfect' => (int) $selectedUnits->sum('perfect_reports'),
            'overall_percentage' => 0.0,
        ];

        $summaryStats['overall_percentage'] = ImutCalculationService::calculatePercentage(
            $summaryStats['total_perfect'],
            $summaryStats['total_reports']
        );

        return $summaryStats;
    }

    /**
     * Komputasi batch monitoring IMUT harian bulanan tanpa N+1 query.
     */
    private function computeMonthlyImutSummary(string $month): array
    {
        $date = Carbon::createFromFormat('Y-m', $month);
        $startDate = $date->copy()->startOfMonth()->startOfDay();
        $endDate = $date->copy()->endOfMonth()->endOfDay();
        $periodLabel = $date->copy()->locale('id')->translatedFormat('F Y');

        $imutDataList = $this->fetchActiveDailyImutData();

        if ($imutDataList->isEmpty()) {
            return $this->emptySummary($month, $periodLabel);
        }

        $imutIds = $imutDataList->pluck('id')->all();

        $profilesByImut = $this->fetchValidProfilesByImut($imutIds, $startDate, $endDate);
        if ($profilesByImut->isEmpty()) {
            return $this->emptySummary($month, $periodLabel);
        }

        $profileIds = $profilesByImut->pluck('id')->all();
        $templatesByProfile = $this->fetchTemplatesByProfile($profileIds);
        $unitsByImut = $this->fetchUnitsByImut($imutIds);
        $responseStats = $this->fetchResponseStatsByProfileAndUnit($profileIds, $startDate, $endDate);

        $items = [];
        $kpis = [
            'total_imut' => 0,
            'total_unit_links' => 0,
            'total_compliant_units' => 0,
            'total_non_compliant_units' => 0,
            'total_unreported_units' => 0,
            'total_reports' => 0,
        ];

        foreach ($imutDataList as $imutData) {
            /** @var ImutProfile|null $profile */
            $profile = $profilesByImut->get($imutData->id);
            if (! $profile) {
                continue;
            }

            $templateGroup = $templatesByProfile->get($profile->id);
            $activeTemplate = $templateGroup ? $this->resolvePrimaryTemplate($templateGroup) : null;

            $targetOperator = $profile->target_operator ?: '>=';
            $targetValue = $profile->target_value !== null ? (int) $profile->target_value : 100;

            /** @var Collection<int, object> $assignedUnits */
            $assignedUnits = $unitsByImut->get($imutData->id, collect());

            $unitDetails = [];
            $compliantCount = 0;
            $reportedNonCompliantCount = 0;
            $unreportedCount = 0;
            $totalImutReports = 0;

            foreach ($assignedUnits as $unit) {
                $statKey = $profile->id . '-' . $unit->id;
                $stat = $responseStats->get($statKey);

                $totalReports = (int) ($stat->total_reports ?? 0);
                $perfectReports = (int) ($stat->perfect_reports ?? 0);
                $validCount = (int) ($stat->valid_count ?? 0);
                $pendingCount = (int) ($stat->pending_count ?? 0);
                $invalidCount = (int) ($stat->invalid_count ?? 0);
                $lastReportDate = $stat->last_report_date ?? null;

                $percentage = ImutCalculationService::calculatePercentage($perfectReports, $totalReports);
                $meetsStandard = $totalReports > 0
                    && ImutCalculationService::meetsStandard($percentage, (float) $targetValue, $targetOperator);

                if ($totalReports === 0) {
                    $status = 'unreported';
                    $unreportedCount++;
                } elseif ($meetsStandard) {
                    $status = 'compliant';
                    $compliantCount++;
                } else {
                    $status = 'non_compliant';
                    $reportedNonCompliantCount++;
                }

                $totalImutReports += $totalReports;

                $unitDetails[] = [
                    'unit_kerja_id' => (int) $unit->id,
                    'unit_name' => (string) $unit->unit_name,
                    'total_reports' => $totalReports,
                    'perfect_reports' => $perfectReports,
                    'percentage' => $percentage,
                    'meets_standard' => $meetsStandard,
                    'status' => $status,
                    'valid_count' => $validCount,
                    'pending_count' => $pendingCount,
                    'invalid_count' => $invalidCount,
                    'last_report_date' => $lastReportDate,
                ];
            }

            $totalUnits = count($unitDetails);
            $nonCompliantTotal = $reportedNonCompliantCount + $unreportedCount;

            $items[] = [
                'imut_data_id' => (int) $imutData->id,
                'imut_title' => (string) $imutData->title,
                'imut_slug' => (string) $imutData->slug,
                'category_id' => $imutData->imut_kategori_id ? (int) $imutData->imut_kategori_id : null,
                'category_name' => (string) ($imutData->categories?->category_name ?? 'Tanpa Kategori'),
                'category_short_name' => (string) ($imutData->categories?->short_name ?? $imutData->categories?->category_name ?? '-'),
                'imut_profile_id' => (int) $profile->id,
                'profile_version' => (string) ($profile->version ?? 'v1'),
                'target_operator' => $targetOperator,
                'target_value' => $targetValue,
                'target_label' => trim("{$targetOperator} {$targetValue}%"),
                'form_template_id' => $activeTemplate?->id ? (int) $activeTemplate->id : null,
                'form_template_title' => $activeTemplate?->title,
                'total_units' => $totalUnits,
                'compliant_units' => $compliantCount,
                'non_compliant_units' => $nonCompliantTotal,
                'reported_non_compliant_units' => $reportedNonCompliantCount,
                'unreported_units' => $unreportedCount,
                'total_reports' => $totalImutReports,
                'units' => $unitDetails,
            ];

            $kpis['total_imut']++;
            $kpis['total_unit_links'] += $totalUnits;
            $kpis['total_compliant_units'] += $compliantCount;
            $kpis['total_non_compliant_units'] += $nonCompliantTotal;
            $kpis['total_unreported_units'] += $unreportedCount;
            $kpis['total_reports'] += $totalImutReports;
        }

        return [
            'month' => $month,
            'period_label' => $periodLabel,
            'kpis' => $kpis,
            'items' => $items,
        ];
    }

    /**
     * Mengambil semua IMUT Data aktif bertipe harian (is_monthly = true).
     *
     * @return Collection<int, ImutData>
     */
    private function fetchActiveDailyImutData(): Collection
    {
        return ImutData::query()
            ->with(['categories:id,category_name,short_name'])
            ->where('status', true)
            ->where('is_monthly', true)
            ->orderBy('title')
            ->get(['id', 'title', 'slug', 'imut_kategori_id', 'status', 'is_monthly']);
    }

    /**
     * Mengambil satu profil IMUT yang paling relevan untuk periode bulan terpilih per imut_data_id.
     *
     * @param array<int> $imutIds
     * @return Collection<int, ImutProfile>
     */
    private function fetchValidProfilesByImut(array $imutIds, Carbon $startDate, Carbon $endDate): Collection
    {
        $profiles = ImutProfile::query()
            ->whereIn('imut_data_id', $imutIds)
            ->validForPeriod($startDate, $endDate)
            ->orderByDesc('valid_from')
            ->orderByDesc('id')
            ->get([
                'id',
                'imut_data_id',
                'version',
                'valid_from',
                'valid_until',
                'target_operator',
                'target_value',
            ]);

        return $profiles->unique('imut_data_id')->keyBy('imut_data_id');
    }

    /**
     * Mengambil form templates per imut_profile_id.
     *
     * @param array<int> $profileIds
     * @return Collection<int, Collection<int, FormTemplate>>
     */
    private function fetchTemplatesByProfile(array $profileIds): Collection
    {
        return FormTemplate::query()
            ->whereIn('imut_profile_id', $profileIds)
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->get(['id', 'imut_profile_id', 'title', 'is_active'])
            ->groupBy('imut_profile_id');
    }

    private function resolvePrimaryTemplate(Collection $templates): ?FormTemplate
    {
        return $templates->firstWhere('is_active', true) ?? $templates->first();
    }

    /**
     * Mengambil daftar unit kerja aktif yang terkait dengan tiap IMUT Data.
     *
     * @param array<int> $imutIds
     * @return Collection<int, Collection<int, object>>
     */
    private function fetchUnitsByImut(array $imutIds): Collection
    {
        return DB::table('imut_data_unit_kerja')
            ->join('unit_kerja', 'imut_data_unit_kerja.unit_kerja_id', '=', 'unit_kerja.id')
            ->whereIn('imut_data_unit_kerja.imut_data_id', $imutIds)
            ->whereNull('unit_kerja.deleted_at')
            ->select([
                'imut_data_unit_kerja.imut_data_id',
                'unit_kerja.id',
                'unit_kerja.unit_name',
            ])
            ->orderBy('unit_kerja.unit_name')
            ->get()
            ->groupBy('imut_data_id');
    }

    /**
     * Agregasi jumlah laporan harian, kepatuhan, dan status validasi per (imut_profile_id, unit_kerja_id).
     *
     * @param array<int> $profileIds
     * @return Collection<string, object>
     */
    private function fetchResponseStatsByProfileAndUnit(array $profileIds, Carbon $startDate, Carbon $endDate): Collection
    {
        $rows = DailyReportResponse::query()
            ->join('form_templates', 'daily_report_responses.form_template_id', '=', 'form_templates.id')
            ->whereIn('form_templates.imut_profile_id', $profileIds)
            ->whereBetween('daily_report_responses.report_date', [
                $startDate->toDateString(),
                $endDate->toDateString(),
            ])
            ->groupBy('form_templates.imut_profile_id', 'daily_report_responses.unit_kerja_id')
            ->select([
                'form_templates.imut_profile_id as imut_profile_id',
                'daily_report_responses.unit_kerja_id as unit_kerja_id',
                DB::raw('COUNT(*) as total_reports'),
                DB::raw('SUM(CASE WHEN daily_report_responses.compliance_status = 1 OR daily_report_responses.total_score >= 100 THEN 1 ELSE 0 END) as perfect_reports'),
                DB::raw("SUM(CASE WHEN daily_report_responses.validation_status = 'valid' THEN 1 ELSE 0 END) as valid_count"),
                DB::raw("SUM(CASE WHEN daily_report_responses.validation_status = 'pending' OR daily_report_responses.validation_status IS NULL THEN 1 ELSE 0 END) as pending_count"),
                DB::raw("SUM(CASE WHEN daily_report_responses.validation_status = 'invalid' THEN 1 ELSE 0 END) as invalid_count"),
                DB::raw('MAX(daily_report_responses.report_date) as last_report_date'),
            ])
            ->get();

        return $rows->keyBy(fn ($row): string => $row->imut_profile_id . '-' . $row->unit_kerja_id);
    }

    private function emptySummary(string $month, string $periodLabel): array
    {
        return [
            'month' => $month,
            'period_label' => $periodLabel,
            'kpis' => [
                'total_imut' => 0,
                'total_unit_links' => 0,
                'total_compliant_units' => 0,
                'total_non_compliant_units' => 0,
                'total_unreported_units' => 0,
                'total_reports' => 0,
            ],
            'items' => [],
        ];
    }
}
