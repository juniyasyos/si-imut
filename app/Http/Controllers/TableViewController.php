<?php

namespace App\Http\Controllers;

use App\Models\FormTemplate;
use App\Services\DailyReport\TableViewService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TableViewController extends Controller
{
    public function __construct(protected TableViewService $tableViewService)
    {
    }

    /**
     * Display the table view page.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $returnUrl = $request->query('return_url');

        // Hanya izinkan relative URL lokal untuk keamanan open-redirect
        if (! is_string($returnUrl) || ! str_starts_with($returnUrl, '/') || str_starts_with($returnUrl, '//')) {
            $returnUrl = ($user && $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'tim_mutu']) && ! $user->hasUnitKerjaCached())
                ? url('/siimut/monitoring-imut-bulanan')
                : url('/siimut/daily-report-entries');
        }

        return view('table-view', [
            'returnUrl' => $returnUrl,
        ]);
    }

    /**
     * Return table data for the selected period, template, and unit(s).
     */
    public function getData(Request $request)
    {
        $user = Auth::user();
        $formTemplateId = $request->integer('form_template_id') ?: null;
        $period = $this->normalizePeriod($request->input('period'));
        $unitKerjaIds = $this->parseUnitIds($request);
        $allUnits = $request->boolean('all_units');
        $includeEmpty = $request->boolean('include_empty');

        if ($allUnits && $formTemplateId) {
            $template = FormTemplate::with('imutProfile.imutData.unitKerja')->find($formTemplateId);
            $unitKerjaIds = $template?->imutProfile?->imutData?->unitKerja()
                ->whereNull('unit_kerja.deleted_at')
                ->pluck('unit_kerja.id')
                ->map(fn ($id): int => (int) $id)
                ->all() ?? [];
        }

        if ($allUnits || $request->has('unit_kerja_ids')) {
            $payload = $this->tableViewService->buildMultiUnitTableViewData(
                $user,
                $formTemplateId,
                $unitKerjaIds,
                $period,
                $includeEmpty
            );

            return response()->json($payload);
        }

        $payload = $this->tableViewService->buildTableViewData(
            $user,
            $formTemplateId,
            $request->integer('unit_kerja_id') ?: null,
            $period
        );

        return response()->json($payload);
    }

    private function normalizePeriod(?string $period): string
    {
        if (is_string($period) && preg_match('/^\d{4}-\d{2}$/', $period)) {
            return $period;
        }

        return now()->format('Y-m');
    }

    /**
     * @return array<int>
     */
    private function parseUnitIds(Request $request): array
    {
        $raw = $request->input('unit_kerja_ids');

        if (is_string($raw)) {
            $raw = explode(',', $raw);
        }

        if (! is_array($raw)) {
            return [];
        }

        return array_values(array_unique(array_filter(
            array_map('intval', $raw),
            fn (int $id): bool => $id > 0
        )));
    }
}
