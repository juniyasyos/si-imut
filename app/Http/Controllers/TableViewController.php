<?php

namespace App\Http\Controllers;

use App\Models\FormTemplate;
use App\Models\TableViewSignature;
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

        $unitKerjaId = $request->integer('unit_kerja_id') ?: null;
        $payload = $this->tableViewService->buildTableViewData(
            $user,
            $formTemplateId,
            $unitKerjaId,
            $period
        );

        $payload['signature'] = $this->buildSignatureMetadata(
            $user,
            $formTemplateId,
            $unitKerjaId,
            $period,
            is_array($payload['tableData'] ?? null) ? $payload['tableData'] : [],
            is_array($payload['usersByUnit'] ?? null) ? $payload['usersByUnit'] : [],
        );

        return response()->json($payload);
    }

    /**
     * @param  array<int, array<string, mixed>>  $tableData
     * @return array<string, mixed>
     */
    /**
     * @param  array<int, array<string, mixed>>  $tableData
     * @param  array<string, mixed>  $usersByUnit
     * @return array<string, mixed>
     */
    private function buildSignatureMetadata($currentUser, ?int $formTemplateId, ?int $unitKerjaId, string $period, array $tableData, array $usersByUnit = []): array
    {
        $emptySlot = [
            'status' => 'unsigned',
            'can_sign' => false,
            'can_clear' => false,
            'assigned_name' => null,
            'has_new_or_changed_data' => false,
            'new_count' => 0,
            'confirmed_count' => 0,
            'tracking_code' => null,
            'verify_url' => null,
            'verify_url_initial' => null,
            'signed_at' => null,
            'signer_name' => null,
            'signer_nip' => null,
            'signer_position' => null,
            'ttd_image_data_uri' => null,
            'unconfirmed_indices' => [],
        ];

        if (! $formTemplateId || ! $unitKerjaId) {
            return [
                'pengumpul_data' => $emptySlot,
                'validator' => $emptySlot,
                'can_print' => false,
                'unconfirmed_indices' => [],
            ];
        }

        $hashes = TableViewSignature::computeTableHashes($formTemplateId, $unitKerjaId, $period, $tableData);
        $records = TableViewSignature::query()
            ->where('form_template_id', $formTemplateId)
            ->where('unit_kerja_id', $unitKerjaId)
            ->where('period', $period)
            ->get()
            ->keyBy('signatory_role');

        $currentUserId = $currentUser?->id;
        $isAdmin = $currentUser && method_exists($currentUser, 'hasAnyRole')
            && $currentUser->hasAnyRole(['super_admin', 'superadmin', 'admin']);

        $formatSlot = function (string $role, ?TableViewSignature $record) use ($hashes, $emptySlot, $usersByUnit, $currentUserId, $isAdmin): array {
            $assignedUsers = is_array($usersByUnit[$role] ?? null) ? $usersByUnit[$role] : [];
            $assignedIds = array_values(array_filter(array_map(
                static fn ($u): ?int => isset($u['id']) ? (int) $u['id'] : null,
                $assignedUsers,
            )));
            $assignedName = $assignedUsers[0]['name'] ?? null;
            $isAssignedUser = $currentUserId !== null && in_array((int) $currentUserId, $assignedIds, true);

            if ($record === null || $record->signature_status !== 'signed') {
                return array_merge($emptySlot, [
                    'status' => $record?->signature_status ?? 'unsigned',
                    'can_sign' => $isAssignedUser,
                    'assigned_name' => $assignedName,
                ]);
            }

            $confirmedMap = is_array($record->confirmed_row_hashes) ? $record->confirmed_row_hashes : [];
            $unconfirmedIndices = [];
            $confirmedCount = 0;

            $idx = 0;
            foreach ($hashes['row_hashes'] as $rowKey => $rowHash) {
                if (! array_key_exists($rowKey, $confirmedMap) || ! hash_equals((string) $confirmedMap[$rowKey], $rowHash)) {
                    $unconfirmedIndices[] = $idx;
                } else {
                    $confirmedCount++;
                }
                $idx++;
            }

            $hasChanges = $unconfirmedIndices !== []
                || (! empty($record->signature_doc_hash) && ! hash_equals($record->signature_doc_hash, $hashes['table_hash']));

            $verifyUrl = $record->signature_verify_url
                ? $record->signature_verify_url . (str_contains($record->signature_verify_url, '?') ? '&' : '?') . 'document_hash=' . $hashes['table_hash']
                : null;

            return [
                'status' => 'signed',
                'can_sign' => $isAssignedUser && $hasChanges,
                'can_clear' => $isAssignedUser || ($currentUserId !== null && (int) $record->signed_by === (int) $currentUserId) || $isAdmin,
                'assigned_name' => $assignedName,
                'has_new_or_changed_data' => $hasChanges,
                'new_count' => count($unconfirmedIndices),
                'confirmed_count' => $confirmedCount,
                'tracking_code' => $record->signature_tracking_code,
                'verify_url' => $verifyUrl,
                'verify_url_initial' => $record->signature_verify_url,
                'signed_at' => $record->signed_at?->toIso8601String(),
                'signer_name' => $record->signer_name,
                'signer_nip' => $record->signer_nip,
                'signer_position' => $record->signer_position,
                'ttd_image_data_uri' => $record->ttd_image_data_uri,
                'unconfirmed_indices' => $unconfirmedIndices,
            ];
        };

        $left = $formatSlot('pengumpul_data', $records->get('pengumpul_data'));
        $right = $formatSlot('validator', $records->get('validator'));

        $hasLeftAssigned = ! empty($usersByUnit['pengumpul_data']);
        $hasRightAssigned = ! empty($usersByUnit['validator']);

        $leftOk = ! $hasLeftAssigned || ($left['status'] === 'signed' && ! $left['has_new_or_changed_data']);
        $rightOk = ! $hasRightAssigned || ($right['status'] === 'signed' && ! $right['has_new_or_changed_data']);
        $canPrint = ($hasLeftAssigned || $hasRightAssigned) && $leftOk && $rightOk;

        $unionIndices = array_values(array_unique(array_merge(
            $left['unconfirmed_indices'],
            $right['unconfirmed_indices'],
        )));
        sort($unionIndices);

        return [
            'pengumpul_data' => $left,
            'validator' => $right,
            'can_print' => $canPrint,
            'unconfirmed_indices' => $unionIndices,
        ];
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
