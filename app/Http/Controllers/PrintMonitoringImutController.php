<?php

namespace App\Http\Controllers;

use App\Services\DailyReport\Monitoring\ImutMonthlyMonitoringService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PrintMonitoringImutController extends Controller
{
    public function __construct(
        protected ImutMonthlyMonitoringService $monitoringService
    ) {}

    public function show(Request $request)
    {
        $user = $this->authorizePrintAccess();

        $imutDataId = $request->integer('imut_data_id');
        if ($imutDataId <= 0) {
            abort(404, 'Indikator mutu tidak ditemukan.');
        }

        $period = $this->monitoringService->normalizeMonth($request->query('period'));
        $unitKerjaIds = $this->parseUnitIds($request);
        $allUnits = $request->has('all_units')
            ? $request->boolean('all_units')
            : empty($unitKerjaIds);
        $includeEmpty = $request->boolean('include_empty', false);
        $showDetail = $request->boolean('show_detail', true);
        $eager = $request->boolean('eager', false);
        $orientation = $request->query('orientation', 'landscape') === 'portrait' ? 'portrait' : 'landscape';
        $displayMode = $this->resolveDisplayMode($request);

        $report = $this->monitoringService->buildPrintSummaryShell(
            $user,
            $imutDataId,
            $period,
            $unitKerjaIds,
            $allUnits,
            $includeEmpty,
            $eager
        );

        if (! $report) {
            abort(404, 'Data monitoring IMUT untuk periode tersebut tidak ditemukan.');
        }

        return view('reports.monitoring-imut-bulanan-print', [
            'report' => $report,
            'orientation' => $orientation,
            'showDetail' => $showDetail,
            'displayMode' => $displayMode,
            'includeEmpty' => $includeEmpty,
        ]);
    }

    public function unitDetail(Request $request)
    {
        $user = $this->authorizePrintAccess();

        $imutDataId = $request->integer('imut_data_id');
        $unitKerjaId = $request->integer('unit_kerja_id');
        if ($imutDataId <= 0 || $unitKerjaId <= 0) {
            abort(404, 'Parameter indikator atau unit kerja tidak valid.');
        }

        $period = $this->monitoringService->normalizeMonth($request->query('period'));
        $includeEmpty = $request->boolean('include_empty', true);
        $displayMode = $this->resolveDisplayMode($request);

        $payload = $this->monitoringService->buildSingleUnitPrintDetail(
            $user,
            $imutDataId,
            $unitKerjaId,
            $period,
            $includeEmpty
        );

        if (! $payload) {
            abort(404, 'Detail laporan unit kerja tidak ditemukan.');
        }

        return view('reports.partials.monitoring-imut-unit-detail', [
            'imut' => $payload['imut'],
            'periodLabel' => $payload['period_label'],
            'tableConfig' => $payload['table_config'],
            'unitDetail' => $payload['unit_detail'],
            'displayMode' => $displayMode,
        ]);
    }

    private function resolveDisplayMode(Request $request): string
    {
        return $request->query('display_mode', 'legend') === 'full' ? 'full' : 'legend';
    }

    private function authorizePrintAccess()
    {
        $user = Auth::user();

        if (! $user || (! $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'tim_mutu']) && ! $user->can('view_all_data_imut::data'))) {
            abort(403, 'Anda tidak memiliki akses untuk mencetak laporan monitoring IMUT.');
        }

        return $user;
    }

    /**
     * @return array<int>
     */
    private function parseUnitIds(Request $request): array
    {
        $ids = [];

        if ($request->filled('unit_kerja_id')) {
            $singleId = $request->integer('unit_kerja_id');
            if ($singleId > 0) {
                $ids[] = $singleId;
            }
        }

        $raw = $request->query('unit_kerja_ids');
        if (is_string($raw)) {
            $raw = explode(',', $raw);
        }

        if (is_array($raw)) {
            foreach ($raw as $val) {
                $id = (int) $val;
                if ($id > 0) {
                    $ids[] = $id;
                }
            }
        }

        return array_values(array_unique($ids));
    }
}
