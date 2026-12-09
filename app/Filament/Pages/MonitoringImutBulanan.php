<?php

namespace App\Filament\Pages;

use App\Models\ImutCategory;
use App\Services\DailyReport\Monitoring\ImutMonthlyMonitoringService;
use Carbon\Carbon;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;

class MonitoringImutBulanan extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-presentation-chart-bar';

    protected static ?string $navigationLabel = 'Monitoring IMUT Bulanan';

    protected static ?string $title = 'Monitoring IMUT Laporan Harian Bulanan';

    protected static ?string $slug = 'monitoring-imut-bulanan';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.pages.monitoring-imut-bulanan';

    private const PER_PAGE = 15;

    #[Url(as: 'month')]
    public string $selectedMonth = '';

    #[Url]
    public string $search = '';

    #[Url(as: 'category')]
    public ?int $categoryId = null;

    #[Url(as: 'status')]
    public string $complianceFilter = 'all';

    public int $page = 1;

    public bool $readyToLoad = false;

    public string $periodLabel = '';

    public array $kpis = [];

    public array $pagedItems = [];

    public int $totalItems = 0;

    public int $totalPages = 1;

    public array $categories = [];

    // Modal state untuk Detail Unit & Multi-Unit Print
    public bool $unitModalOpen = false;

    public ?array $selectedImut = null;

    /** @var array<int> */
    public array $selectedUnitIds = [];

    public bool $includeEmptyOnPrint = false;

    public static function getNavigationGroup(): ?string
    {
        return __('filament-navigation::navigation.group.quality_indicator');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return (bool) ($user && (
            $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'tim_mutu'])
            || $user->can('page_MonitoringImutBulanan')
        ));
    }

    public function mount(): void
    {
        $service = app(ImutMonthlyMonitoringService::class);
        $this->selectedMonth = $service->normalizeMonth($this->selectedMonth);
        $this->periodLabel = Carbon::createFromFormat('Y-m', $this->selectedMonth)
            ->locale('id')
            ->translatedFormat('F Y');

        $this->categories = ImutCategory::query()
            ->orderBy('category_name')
            ->pluck('category_name', 'id')
            ->toArray();
    }

    public function loadInitialData(): void
    {
        if ($this->readyToLoad) {
            return;
        }

        $this->loadSummaryData();
        $this->readyToLoad = true;
    }

    public function updatedSelectedMonth(): void
    {
        $service = app(ImutMonthlyMonitoringService::class);
        $this->selectedMonth = $service->normalizeMonth($this->selectedMonth);
        $this->page = 1;
        $this->closeUnitModal();
        $this->loadSummaryData();
        $this->readyToLoad = true;
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
        $this->loadSummaryData();
        $this->readyToLoad = true;
    }

    public function updatedCategoryId(): void
    {
        $this->page = 1;
        $this->loadSummaryData();
        $this->readyToLoad = true;
    }

    public function updatedComplianceFilter(): void
    {
        $this->page = 1;
        $this->loadSummaryData();
        $this->readyToLoad = true;
    }

    public function previousMonth(): void
    {
        $this->selectedMonth = Carbon::createFromFormat('Y-m', $this->selectedMonth)
            ->subMonth()
            ->format('Y-m');
        $this->updatedSelectedMonth();
    }

    public function currentMonth(): void
    {
        $this->selectedMonth = now()->format('Y-m');
        $this->updatedSelectedMonth();
    }

    public function nextMonth(): void
    {
        $next = Carbon::createFromFormat('Y-m', $this->selectedMonth)->addMonth();
        if ($next->gt(now()->endOfMonth())) {
            return;
        }

        $this->selectedMonth = $next->format('Y-m');
        $this->updatedSelectedMonth();
    }

    public function isCurrentOrFutureMonth(): bool
    {
        $selected = Carbon::createFromFormat('Y-m', $this->selectedMonth)->startOfMonth();

        return $selected->gte(now()->startOfMonth());
    }

    public function refreshData(): void
    {
        $service = app(ImutMonthlyMonitoringService::class);
        $service->invalidateMonthCache($this->selectedMonth);
        $this->loadSummaryData();
        $this->readyToLoad = true;
    }

    public function goToPage(int $page): void
    {
        $this->page = max(1, min($page, $this->totalPages));
        $this->loadSummaryData();
        $this->readyToLoad = true;
    }

    public function openUnitModal(int $imutDataId): void
    {
        $service = app(ImutMonthlyMonitoringService::class);
        $item = $service->getImutDetail($this->selectedMonth, $imutDataId);

        if (! $item) {
            return;
        }

        $this->selectedImut = $item;
        $this->includeEmptyOnPrint = false;

        $reportedIds = collect($item['units'])
            ->filter(fn (array $unit): bool => $unit['total_reports'] > 0)
            ->pluck('unit_kerja_id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();

        $this->selectedUnitIds = ! empty($reportedIds)
            ? $reportedIds
            : collect($item['units'])
                ->pluck('unit_kerja_id')
                ->map(fn ($id): int => (int) $id)
                ->values()
                ->all();

        $this->unitModalOpen = true;
    }

    public function closeUnitModal(): void
    {
        $this->unitModalOpen = false;
        $this->selectedImut = null;
        $this->selectedUnitIds = [];
        $this->includeEmptyOnPrint = false;
    }

    public function selectUnitsPreset(string $preset): void
    {
        if (! $this->selectedImut) {
            return;
        }

        $units = collect($this->selectedImut['units']);

        $this->selectedUnitIds = match ($preset) {
            'all' => $units->pluck('unit_kerja_id')->map(fn ($id): int => (int) $id)->values()->all(),
            'reported' => $units->where('total_reports', '>', 0)->pluck('unit_kerja_id')->map(fn ($id): int => (int) $id)->values()->all(),
            'non_compliant' => $units->where('meets_standard', false)->pluck('unit_kerja_id')->map(fn ($id): int => (int) $id)->values()->all(),
            'none' => [],
            default => $this->selectedUnitIds,
        };
    }

    public function getPrintAllUrl(int $imutDataId): string
    {
        return route('print.monitoring-imut-bulanan', [
            'imut_data_id' => $imutDataId,
            'all_units' => 1,
            'period' => $this->selectedMonth,
            'include_empty' => $this->includeEmptyOnPrint ? 1 : 0,
            'show_detail' => 1,
        ]);
    }

    public function getPrintSelectedUrl(): ?string
    {
        if (! $this->selectedImut || empty($this->selectedUnitIds)) {
            return null;
        }

        $unitIds = array_values(array_unique(array_map('intval', $this->selectedUnitIds)));

        return route('print.monitoring-imut-bulanan', [
            'imut_data_id' => $this->selectedImut['imut_data_id'],
            'unit_kerja_ids' => implode(',', $unitIds),
            'all_units' => 0,
            'period' => $this->selectedMonth,
            'include_empty' => $this->includeEmptyOnPrint ? 1 : 0,
            'show_detail' => 1,
        ]);
    }

    public function getPrintSingleUnitUrl(int $imutDataId, int $unitKerjaId): string
    {
        return route('print.monitoring-imut-bulanan', [
            'imut_data_id' => $imutDataId,
            'unit_kerja_ids' => (string) $unitKerjaId,
            'all_units' => 0,
            'period' => $this->selectedMonth,
            'include_empty' => 1,
            'show_detail' => 1,
        ]);
    }

    public function getExportUrl(int $formTemplateId, array $unitKerjaIds = []): string
    {
        $params = ['month' => $this->selectedMonth];

        if (! empty($unitKerjaIds)) {
            $params['unit_kerja_ids'] = implode(',', array_values(array_unique(array_map('intval', $unitKerjaIds))));
        }

        return route('export.monitoring', ['templateId' => $formTemplateId]) . '?' . http_build_query($params);
    }

    protected function loadSummaryData(): void
    {
        $service = app(ImutMonthlyMonitoringService::class);
        $summary = $service->getPaginatedMonthlySummary(
            $this->selectedMonth,
            $this->search,
            $this->categoryId,
            $this->complianceFilter,
            $this->page,
            self::PER_PAGE
        );

        $this->periodLabel = $summary['period_label'];
        $this->kpis = $summary['kpis'];
        $this->pagedItems = $summary['items'];
        $this->totalItems = $summary['total_items'];
        $this->totalPages = $summary['total_pages'];
        $this->page = $summary['current_page'];
    }
}
