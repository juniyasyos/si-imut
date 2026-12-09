<?php

namespace App\Modules\DailyReport\Services;

use App\Domain\DailyReport\TableViewDomain;
use App\Modules\FormEngine\Models\FormTemplate;
use App\Models\UnitKerja;
use App\Models\User;
use App\Repositories\Interfaces\DailyReportResponseRepositoryInterface;
use App\Repositories\Interfaces\ImutPenilaianRepositoryInterface;
use App\Services\Support\SignatoryService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

class TableViewService
{
    public function __construct(
        protected TableViewDomain $domain,
        protected SignatoryService $signatoryService,
        protected DailyReportResponseRepositoryInterface $dailyReportRepository,
        protected ImutPenilaianRepositoryInterface $penilaianRepository
    ) {
    }

    public function buildTableViewData(User $user, ?int $formTemplateId, ?int $unitKerjaId, string $period): array
    {
        [$year, $month] = explode('-', $period);
        $date = Carbon::createFromDate((int) $year, (int) $month, 1);
        $startDate = $date->copy()->startOfMonth()->startOfDay();
        $endDate = $date->copy()->endOfMonth()->endOfDay();

        $entries = $this->dailyReportRepository->getTableViewEntries(
            $user,
            $formTemplateId,
            $unitKerjaId,
            $startDate,
            $endDate
        );

        if ($entries->isEmpty()) {
            $fallbackTemplate = $formTemplateId
                ? \App\Models\FormTemplate::with(['formFields.options', 'imutProfile.imutData'])->find($formTemplateId)
                : null;
            $fallbackUnit = $unitKerjaId ? UnitKerja::find($unitKerjaId) : null;
            $fallbackMetadata = $this->domain->buildMetadata(
                $unitKerjaId,
                $period,
                $startDate,
                $endDate,
                $fallbackTemplate,
                $fallbackUnit
            );

            return [
                'tableTitle' => $fallbackMetadata['imut_data'] ?? 'Data Laporan Harian',
                'tableDescription' => 'Tidak ada data untuk periode yang dipilih',
                'tableConfig' => $fallbackTemplate ? $this->domain->buildTableConfig($fallbackTemplate) : null,
                'tableData' => [],
                'metadata' => $fallbackMetadata,
                'summary' => [
                    'total_entries' => 0,
                    'compliance_entries' => 0,
                    'non_compliance_entries' => 0,
                    'valid_entries' => 0,
                    'validated_entries' => 0,
                ],
                'analysis' => '',
                'recommendations' => '',
                'user' => $this->domain->getUserInfo($user),
                'usersByUnit' => $this->getUsersByUnit($fallbackUnit),
            ];
        }

        $formTemplate = $entries->first()->formTemplate;
        $tableConfig = $this->domain->buildTableConfig($formTemplate, $entries);
        $tableData = $this->domain->transformEntriesToTableData($entries, $formTemplate);
        $metadata = $this->domain->buildMetadata(
            $unitKerjaId,
            $period,
            $startDate,
            $endDate,
            $formTemplate,
            $entries->first()->unitKerja
        );
        $summary = $this->domain->buildSummary($tableData, $entries, $formTemplate);

        [$analysis, $recommendations] = $this->buildAnalysis($formTemplate, $unitKerjaId, $startDate, $endDate, $entries);

        return [
            'tableTitle' => $metadata['imut_data'] ?? 'Data Laporan Harian',
            'tableDescription' => sprintf(
                'Menampilkan %d data laporan harian %s periode %s',
                $entries->count(),
                $metadata['unit_kerja'] ?? '',
                $metadata['period_label'] ?? $period
            ),
            'tableConfig' => $tableConfig,
            'tableData' => $tableData,
            'metadata' => $metadata,
            'summary' => $summary,
            'analysis' => $analysis,
            'recommendations' => $recommendations,
            'user' => $this->domain->getUserInfo($user),
            'usersByUnit' => $this->getUsersByUnit($entries->first()->unitKerja, $entries),
        ];
    }

    /**
     * Build payload TableView untuk mencetak satu atau banyak unit kerja sekaligus
     * dengan format laporan identik per unit.
     *
     * @param array<int> $unitKerjaIds
     */
    public function buildMultiUnitTableViewData(
        User $user,
        ?int $formTemplateId,
        array $unitKerjaIds,
        string $period,
        bool $includeEmpty = false
    ): array {
        [$year, $month] = explode('-', $period);
        $date = Carbon::createFromDate((int) $year, (int) $month, 1);
        $startDate = $date->copy()->startOfMonth()->startOfDay();
        $endDate = $date->copy()->endOfMonth()->endOfDay();

        $formTemplate = $formTemplateId
            ? \App\Models\FormTemplate::with(['formFields.options', 'imutProfile.imutData'])->find($formTemplateId)
            : null;

        if (! $formTemplate) {
            return [
                'isMultiUnit' => true,
                'tableTitle' => 'Data Laporan Harian',
                'tableDescription' => 'Template indikator tidak ditemukan',
                'tableConfig' => null,
                'metadata' => $this->domain->buildMetadata(null, $period, $startDate, $endDate),
                'user' => $this->domain->getUserInfo($user),
                'unitsReport' => [],
            ];
        }

        $canViewAll = $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'tim_mutu']) || $user->can('view_all_data_imut::data');
        if (! $canViewAll) {
            $userUnitIds = $user->unitKerjas()->pluck('unit_kerja.id')->toArray();
            $unitKerjaIds = array_values(array_intersect($unitKerjaIds, $userUnitIds));
        }

        $units = empty($unitKerjaIds)
            ? collect()
            : UnitKerja::query()
                ->whereIn('id', $unitKerjaIds)
                ->orderBy('unit_name')
                ->get();

        $entries = $units->isEmpty()
            ? new Collection()
            : $this->dailyReportRepository->getTableViewEntriesForUnits(
                $user,
                $formTemplateId,
                $units->pluck('id')->all(),
                $startDate,
                $endDate
            );

        $groupedEntries = $entries->groupBy('unit_kerja_id');
        $tableConfig = $this->domain->buildTableConfig($formTemplate, $entries);
        $baseMetadata = $this->domain->buildMetadata(null, $period, $startDate, $endDate, $formTemplate, null);

        $unitsReport = [];

        foreach ($units as $unit) {
            $grouped = $groupedEntries->get($unit->id);
            $unitEntries = $grouped ? new Collection($grouped->all()) : new Collection();

            if (! $includeEmpty && $unitEntries->isEmpty() && $entries->isNotEmpty()) {
                continue;
            }

            if (! $includeEmpty && $entries->isEmpty()) {
                continue;
            }

            $unitTableData = $unitEntries->isNotEmpty()
                ? $this->domain->transformEntriesToTableData($unitEntries, $formTemplate)
                : [];
            $unitMetadata = $this->domain->buildMetadata($unit->id, $period, $startDate, $endDate, $formTemplate, $unit);
            $unitSummary = $this->domain->buildSummary($unitTableData, $unitEntries, $formTemplate);
            [$analysis, $recommendations] = $this->buildAnalysis($formTemplate, $unit->id, $startDate, $endDate, $unitEntries);

            $unitsReport[] = [
                'unit_kerja_id' => $unit->id,
                'unit_kerja_name' => $unit->unit_name,
                'tableData' => $unitTableData,
                'metadata' => $unitMetadata,
                'summary' => $unitSummary,
                'analysis' => $analysis,
                'recommendations' => $recommendations,
                'usersByUnit' => $this->getUsersByUnit($unit, $unitEntries),
            ];
        }

        return [
            'isMultiUnit' => true,
            'tableTitle' => $baseMetadata['imut_data'] ?? 'Data Laporan Harian',
            'tableDescription' => sprintf(
                'Menampilkan %d unit kerja periode %s',
                count($unitsReport),
                $baseMetadata['period_label'] ?? $period
            ),
            'tableConfig' => $tableConfig,
            'metadata' => $baseMetadata,
            'user' => $this->domain->getUserInfo($user),
            'unitsReport' => $unitsReport,
        ];
    }

    protected function buildAnalysis(FormTemplate $formTemplate, ?int $unitKerjaId, Carbon $startDate, Carbon $endDate, Collection $entries): array
    {
        $profileId = $formTemplate->imut_profile_id;
        if (! $profileId) {
            return ['', ''];
        }

        $penilaianRec = $this->penilaianRepository->findLatestAnalysisForProfile(
            $profileId,
            $startDate,
            $endDate,
            $unitKerjaId ?: $entries->first()?->unitKerja?->id
        );

        return [
            $penilaianRec?->analysis ?? '',
            $penilaianRec?->recommendations ?? '',
        ];
    }

    protected function getUsersByUnit(?UnitKerja $unitKerja, ?Collection $entries = null): array
    {
        if (! $unitKerja) {
            return ['pengumpul_data' => [], 'validator' => [], 'unit_kerja_id' => null, 'unit_kerja_name' => null, 'unit_users' => []];
        }

        $signatories = $this->signatoryService->pickForUnit($unitKerja, $entries);
        $unitUsers = $signatories['unit_users'];

        $formatUser = function ($user, bool $withTtd = false) {
            if (! $user) {
                return null;
            }

            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->roles->pluck('name')->toArray(),
                'ttd_url' => $withTtd ? trim($this->signatoryService->getTtdUrl($user) ?? '') : '',
            ];
        };

        return [
            'pengumpul_data' => $signatories['pengumpul'] ? [$formatUser($signatories['pengumpul'], true)] : [],
            'validator' => $signatories['validator'] ? [$formatUser($signatories['validator'], true)] : [],
            'unit_kerja_id' => $unitKerja->id,
            'unit_kerja_name' => $unitKerja->unit_name,
            'unit_users' => $unitUsers->map(fn ($u) => $formatUser($u, false))->values()->toArray(),
        ];
    }
}
