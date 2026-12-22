<?php

namespace App\Http\Controllers;

use App\Modules\DailyReport\Models\DailyReportEntry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use NexaId\Client\Services\NexaIdSignatureClient;
use Throwable;

class DailyReportSignatureController extends Controller
{
    public function requestSign(
        Request $request,
        int $entryId,
        NexaIdSignatureClient $nexaidSign,
    ): JsonResponse {
        $entry = DailyReportEntry::with(['formTemplate.imutProfile.imutData', 'unitKerja'])->findOrFail($entryId);
        $user = $request->user();

        if (! $user || empty($user->nip)) {
            return response()->json([
                'message' => 'Akun Anda tidak memiliki NIP yang terdaftar untuk tanda tangan digital.',
            ], 422);
        }

        $docHash = $entry->computeCanonicalDocumentHash();
        $confirmNewData = $request->boolean('confirm_new_data', false);

        if ($entry->signature_status === 'signed') {
            if (! $entry->hasPostConfirmationChanges()) {
                return response()->json([
                    'message' => 'Laporan harian ini sudah ditandatangani dan tidak memiliki data baru.',
                ], 422);
            }

            if (! $confirmNewData) {
                return response()->json([
                    'message' => 'Laporan sudah terkonfirmasi sebelumnya. Gunakan konfirmasi data baru secara eksplisit.',
                ], 422);
            }
        }

        $nonce = Str::random(32);

        $title = $entry->formTemplate?->imutProfile?->imutData?->title
            ?? $entry->formTemplate?->title
            ?? 'Laporan Harian';
        $unitName = $entry->unitKerja?->unit_name ?? 'Unit Kerja';
        $reportDate = $entry->report_date?->format('d/m/Y') ?? '-';

        try {
            $result = $nexaidSign->createRequest([
                'signer_nip' => $user->nip,
                'external_ref' => "daily-report-{$entry->id}",
                'document_title' => "Laporan Harian: {$title}",
                'document_number' => "LPH-{$entry->id}-" . ($entry->report_date?->format('Ymd') ?? date('Ymd')),
                'document_hash' => $docHash,
                'purpose' => "Menyetujui & mengesahkan Laporan Harian ({$title}) unit {$unitName} tanggal {$reportDate}.",
                'nonce' => $nonce,
                'client_origin' => $request->getSchemeAndHttpHost(),
                'expires_in_minutes' => 15,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 502);
        }

        $entry->update([
            'signature_status' => 'pending',
            'signature_request_uuid' => $result['uuid'],
            'signature_nonce' => $nonce,
            'signature_doc_hash' => $docHash,
        ]);

        return response()->json([
            'sign_url' => $result['sign_url'],
            'nonce' => $nonce,
            'tracking_code' => $result['tracking_code'] ?? null,
        ]);
    }

    public function confirmSign(
        Request $request,
        int $entryId,
        NexaIdSignatureClient $nexaidSign,
    ): JsonResponse {
        $entry = DailyReportEntry::findOrFail($entryId);

        if (empty($entry->signature_request_uuid) || empty($entry->signature_nonce) || empty($entry->signature_doc_hash)) {
            return response()->json([
                'message' => 'Permintaan tanda tangan belum dibuat untuk laporan ini.',
            ], 422);
        }

        try {
            $receipt = $nexaidSign->fetchReceipt(
                requestUuid: $entry->signature_request_uuid,
                expectedNonce: $entry->signature_nonce,
                expectedDocHash: $entry->signature_doc_hash,
            );
        } catch (Throwable $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 502);
        }

        if (($receipt['status'] ?? '') !== 'signed') {
            return response()->json([
                'message' => 'Dokumen belum berstatus ditandatangani di NexaID.',
                'status' => $receipt['status'] ?? 'unknown',
            ], 422);
        }

        $entry->update([
            'signature_status' => 'signed',
            'confirmed_responses' => $entry->responses ?? [],
            'signature_tracking_code' => $receipt['tracking_code'],
            'signature_verify_url' => $receipt['verify_url'],
            'signed_at' => $receipt['signed_at'] ?? now(),
            'signed_by' => $request->user()?->id,
        ]);

        return response()->json([
            'status' => 'signed',
            'tracking_code' => $receipt['tracking_code'],
            'verify_url' => $receipt['verify_url'],
            'signed_at' => $receipt['signed_at'],
        ]);
    }
}
