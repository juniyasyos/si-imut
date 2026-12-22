<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TableViewSignature extends Model
{
    protected $table = 'table_view_signatures';

    protected $fillable = [
        'form_template_id',
        'unit_kerja_id',
        'period',
        'signatory_role',
        'signature_status',
        'signature_request_uuid',
        'signature_nonce',
        'signature_doc_hash',
        'confirmed_row_hashes',
        'signature_tracking_code',
        'signature_verify_url',
        'signed_at',
        'signed_by',
        'signer_name',
        'signer_nip',
        'signer_position',
        'ttd_image_data_uri',
    ];

    protected $casts = [
        'confirmed_row_hashes' => 'array',
        'signed_at' => 'datetime',
    ];

    public function signedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signed_by');
    }

    /**
     * Compute deterministic per-row hashes and overall table hash from tableData.
     *
     * @param  array<int, array<string, mixed>>  $tableData
     * @return array{table_hash: string, row_hashes: array<string, string>}
     */
    public static function computeTableHashes(int $formTemplateId, int $unitKerjaId, string $period, array $tableData): array
    {
        $rowHashes = [];

        foreach ($tableData as $idx => $row) {
            $normalizedRow = is_array($row) ? $row : (array) $row;
            ksort($normalizedRow);
            $rowKey = (string) ($normalizedRow['id'] ?? $normalizedRow['entry_id'] ?? ($normalizedRow['tanggal'] ?? $normalizedRow['report_date'] ?? $idx) . '#' . $idx);
            $rowHashes[$rowKey] = hash('sha256', json_encode($normalizedRow, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        }

        $overallPayload = [
            'form_template_id' => $formTemplateId,
            'unit_kerja_id' => $unitKerjaId,
            'period' => $period,
            'row_hashes' => $rowHashes,
        ];

        return [
            'table_hash' => hash('sha256', json_encode($overallPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)),
            'row_hashes' => $rowHashes,
        ];
    }
}
