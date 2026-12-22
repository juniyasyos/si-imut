<?php

namespace App\Http\Controllers;

use App\Models\FormTemplate;
use App\Models\TableViewSignature;
use App\Models\UnitKerja;
use App\Services\DailyReport\TableViewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use NexaId\Client\Services\NexaIdSignatureClient;
use Throwable;

class TableViewSignatureController extends Controller
{
    public function __construct(protected TableViewService $tableViewService)
    {
    }

    public function requestSign(Request $request, NexaIdSignatureClient $nexaidSign): JsonResponse
    {
        $validated = $request->validate([
            'form_template_id' => ['required', 'integer', 'min:1'],
            'unit_kerja_id' => ['required', 'integer', 'min:1'],
            'period' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'signatory_role' => ['required', 'in:pengumpul_data,validator'],
            'confirm_new_data' => ['sometimes', 'boolean'],
        ]);

        $user = $request->user();
        if (! $user || empty($user->nip)) {
            return response()->json([
                'message' => 'Akun Anda tidak memiliki NIP yang terdaftar untuk tanda tangan digital.',
            ], 422);
        }

        $formTemplateId = (int) $validated['form_template_id'];
        $unitKerjaId = (int) $validated['unit_kerja_id'];
        $period = $validated['period'];
        $signatoryRole = $validated['signatory_role'];
        $roleLabel = $signatoryRole === 'validator' ? 'Validator Data / PIC Unit Kerja' : 'Pengumpul Data';
        $confirmNewData = (bool) ($validated['confirm_new_data'] ?? false);

        $payload = $this->tableViewService->buildTableViewData($user, $formTemplateId, $unitKerjaId, $period);
        $usersByUnit = is_array($payload['usersByUnit'] ?? null) ? $payload['usersByUnit'] : [];
        if (! $this->isUserAuthorizedForSlot($user->id, $usersByUnit, $signatoryRole)) {
            return response()->json([
                'message' => "Anda bukan {$roleLabel} yang ditugaskan untuk laporan ini. Tanda tangan tidak dapat diwakilkan.",
            ], 403);
        }

        $tableData = is_array($payload['tableData'] ?? null) ? $payload['tableData'] : [];

        $hashes = TableViewSignature::computeTableHashes($formTemplateId, $unitKerjaId, $period, $tableData);
        $existing = TableViewSignature::query()
            ->where('form_template_id', $formTemplateId)
            ->where('unit_kerja_id', $unitKerjaId)
            ->where('period', $period)
            ->where('signatory_role', $signatoryRole)
            ->first();

        if ($existing !== null && $existing->signature_status === 'signed') {
            $hasChanges = ! empty($existing->signature_doc_hash)
                ? ! hash_equals($existing->signature_doc_hash, $hashes['table_hash'])
                : true;

            if (! $hasChanges) {
                return response()->json([
                    'message' => 'Laporan periode ini sudah ditandatangani dan tidak memiliki data baru.',
                ], 422);
            }

            if (! $confirmNewData) {
                return response()->json([
                    'message' => 'Laporan sudah terkonfirmasi sebelumnya. Gunakan konfirmasi data baru secara eksplisit.',
                ], 422);
            }
        }

        $template = FormTemplate::with('imutProfile.imutData')->find($formTemplateId);
        $unit = UnitKerja::find($unitKerjaId);
        $title = $template?->imutProfile?->imutData?->title ?? $template?->title ?? 'Laporan Harian';
        $unitName = $unit?->unit_name ?? "Unit #{$unitKerjaId}";
        $nonce = Str::random(32);

        try {
            $result = $nexaidSign->createRequest([
                'signer_nip' => $user->nip,
                'external_ref' => "table-view-{$formTemplateId}-{$unitKerjaId}-{$period}-{$signatoryRole}",
                'document_title' => "Rekap Laporan Harian ({$roleLabel}): {$title}",
                'document_number' => "LPH-{$formTemplateId}-{$unitKerjaId}-{$period}",
                'document_hash' => $hashes['table_hash'],
                'purpose' => "Mengesahkan rekap laporan harian ({$title}) unit {$unitName} periode {$period} sebagai {$roleLabel} (" . count($tableData) . ' entri).',
                'nonce' => $nonce,
                'client_origin' => $request->getSchemeAndHttpHost(),
                'expires_in_minutes' => 15,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 502);
        }

        TableViewSignature::updateOrCreate(
            [
                'form_template_id' => $formTemplateId,
                'unit_kerja_id' => $unitKerjaId,
                'period' => $period,
                'signatory_role' => $signatoryRole,
            ],
            [
                // Preserve previous signed_at/confirmed_row_hashes until new signature is actually confirmed
                'signature_status' => $existing?->signature_status === 'signed' ? 'signed' : 'pending',
                'signature_request_uuid' => $result['uuid'],
                'signature_nonce' => $nonce,
                'signature_doc_hash' => $existing?->signature_status === 'signed' ? $existing->signature_doc_hash : $hashes['table_hash'],
            ],
        );

        return response()->json([
            'sign_url' => $result['sign_url'],
            'nonce' => $nonce,
            'pending_table_hash' => $hashes['table_hash'],
        ]);
    }

    public function confirmSign(Request $request, NexaIdSignatureClient $nexaidSign): JsonResponse
    {
        $validated = $request->validate([
            'form_template_id' => ['required', 'integer', 'min:1'],
            'unit_kerja_id' => ['required', 'integer', 'min:1'],
            'period' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'signatory_role' => ['required', 'in:pengumpul_data,validator'],
        ]);

        $formTemplateId = (int) $validated['form_template_id'];
        $unitKerjaId = (int) $validated['unit_kerja_id'];
        $period = $validated['period'];
        $signatoryRole = $validated['signatory_role'];

        $record = TableViewSignature::query()
            ->where('form_template_id', $formTemplateId)
            ->where('unit_kerja_id', $unitKerjaId)
            ->where('period', $period)
            ->where('signatory_role', $signatoryRole)
            ->first();

        if ($record === null || empty($record->signature_request_uuid) || empty($record->signature_nonce)) {
            return response()->json([
                'message' => 'Permintaan tanda tangan belum dibuat untuk laporan ini.',
            ], 422);
        }

        $user = $request->user();
        $payload = $this->tableViewService->buildTableViewData($user, $formTemplateId, $unitKerjaId, $period);
        $usersByUnit = is_array($payload['usersByUnit'] ?? null) ? $payload['usersByUnit'] : [];
        if (! $user || ! $this->isUserAuthorizedForSlot($user->id, $usersByUnit, $signatoryRole)) {
            return response()->json([
                'message' => 'Anda tidak berwenang mengonfirmasi slot tanda tangan ini.',
            ], 403);
        }

        $tableData = is_array($payload['tableData'] ?? null) ? $payload['tableData'] : [];
        $hashes = TableViewSignature::computeTableHashes($formTemplateId, $unitKerjaId, $period, $tableData);

        try {
            $receipt = $nexaidSign->fetchReceipt(
                requestUuid: $record->signature_request_uuid,
                expectedNonce: $record->signature_nonce,
            );
        } catch (Throwable $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 502);
        }

        if (($receipt['status'] ?? '') !== 'signed') {
            return response()->json([
                'message' => 'Dokumen belum berstatus ditandatangani di NexaID.',
            ], 422);
        }

        $signer = $receipt['signer'] ?? [];
        if (! empty($signer['nip']) && ! empty($user->nip) && $signer['nip'] !== $user->nip) {
            return response()->json([
                'message' => 'NIP penandatangan pada receipt NexaID tidak sesuai dengan akun yang login.',
            ], 403);
        }

        $record->update([
            'signature_status' => 'signed',
            'signature_doc_hash' => $receipt['document_hash'] ?? $hashes['table_hash'],
            'confirmed_row_hashes' => $hashes['row_hashes'],
            'signature_tracking_code' => $receipt['tracking_code'],
            'signature_verify_url' => $receipt['verify_url'],
            'signed_at' => $receipt['signed_at'] ?? now(),
            'signed_by' => $user?->id,
            'signer_name' => $signer['name'] ?? $user?->name,
            'signer_nip' => $signer['nip'] ?? $user?->nip,
            'signer_position' => $signer['position'] ?? null,
            'ttd_image_data_uri' => $receipt['ttd_image_data_uri'] ?? null,
        ]);

        return response()->json([
            'status' => 'signed',
            'tracking_code' => $receipt['tracking_code'],
            'verify_url' => $receipt['verify_url'],
            'signed_at' => $receipt['signed_at'],
        ]);
    }

    public function clearSign(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'form_template_id' => ['required', 'integer', 'min:1'],
            'unit_kerja_id' => ['required', 'integer', 'min:1'],
            'period' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'signatory_role' => ['required', 'in:pengumpul_data,validator'],
        ]);

        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $formTemplateId = (int) $validated['form_template_id'];
        $unitKerjaId = (int) $validated['unit_kerja_id'];
        $period = $validated['period'];
        $signatoryRole = $validated['signatory_role'];

        $record = TableViewSignature::query()
            ->where('form_template_id', $formTemplateId)
            ->where('unit_kerja_id', $unitKerjaId)
            ->where('period', $period)
            ->where('signatory_role', $signatoryRole)
            ->first();

        if ($record === null) {
            return response()->json(['status' => 'cleared']);
        }

        $payload = $this->tableViewService->buildTableViewData($user, $formTemplateId, $unitKerjaId, $period);
        $usersByUnit = is_array($payload['usersByUnit'] ?? null) ? $payload['usersByUnit'] : [];
        $isAdmin = method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['super_admin', 'superadmin', 'admin']);
        $isOwner = $record->signed_by === $user->id || $this->isUserAuthorizedForSlot($user->id, $usersByUnit, $signatoryRole);

        if (! $isOwner && ! $isAdmin) {
            return response()->json([
                'message' => 'Anda tidak berwenang menghapus tanda tangan pada slot ini.',
            ], 403);
        }

        $record->delete();

        return response()->json([
            'status' => 'cleared',
            'message' => 'Tanda tangan berhasil dibersihkan.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $usersByUnit
     */
    private function isUserAuthorizedForSlot(int $userId, array $usersByUnit, string $signatoryRole): bool
    {
        $assigned = is_array($usersByUnit[$signatoryRole] ?? null) ? $usersByUnit[$signatoryRole] : [];
        foreach ($assigned as $u) {
            if (isset($u['id']) && (int) $u['id'] === $userId) {
                return true;
            }
        }

        return false;
    }
}
