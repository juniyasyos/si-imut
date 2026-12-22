<?php

namespace App\Modules\DailyReport\Models;

use App\Policies\DailyReportEntryPolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

use App\Models\FormTemplate;
use App\Models\UnitKerja;
use App\Models\User;

class DailyReportEntry extends Model
{
    use HasFactory;

    protected $table = 'daily_report_entries';

    protected $fillable = [
        'form_template_id',
        'unit_kerja_id',
        'submitted_by',
        'report_date',
        'entry_time',
        'responses',
        'signature_status',
        'signature_request_uuid',
        'signature_nonce',
        'signature_doc_hash',
        'confirmed_responses',
        'signature_tracking_code',
        'signature_verify_url',
        'signed_at',
        'signed_by',
    ];

    protected $casts = [
        'responses' => 'array',
        'confirmed_responses' => 'array',
        'report_date' => 'date',
        'entry_time' => 'datetime:H:i',
        'signed_at' => 'datetime',
    ];

    /**
     * Accessor to ensure responses is always an array
     */
    public function getResponsesAttribute($value)
    {
        if (is_null($value)) {
            return [];
        }

        if (is_array($value)) {
            return $value;
        }

        if (is_string($value)) {
            return json_decode($value, true) ?? [];
        }

        return [];
    }

    /**
     * Get the policy class for authorization.
     */
    public static function getPolicy(): string
    {
        return DailyReportEntryPolicy::class;
    }

    public function formTemplate(): BelongsTo
    {
        return $this->belongsTo(FormTemplate::class);
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class);
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function signedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signed_by');
    }

    public function computeCanonicalDocumentHash(): string
    {
        $responses = $this->responses ?? [];
        if (is_array($responses)) {
            ksort($responses);
        }

        $payload = [
            'id' => $this->id,
            'form_template_id' => $this->form_template_id,
            'unit_kerja_id' => $this->unit_kerja_id,
            'submitted_by' => $this->submitted_by,
            'report_date' => $this->report_date?->format('Y-m-d'),
            'responses' => $responses,
        ];

        return hash('sha256', json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    /**
     * Separate data already confirmed at signing time from new/modified entries added afterward.
     *
     * @return array{added: array<string, mixed>, modified: array<string, array{confirmed: mixed, current: mixed}>}
     */
    public function getPostConfirmationDiff(): array
    {
        if ($this->signature_status !== 'signed' || ! is_array($this->confirmed_responses)) {
            return ['added' => [], 'modified' => []];
        }

        $confirmed = $this->confirmed_responses;
        $current = is_array($this->responses) ? $this->responses : [];

        $added = [];
        $modified = [];

        foreach ($current as $key => $value) {
            if (! array_key_exists($key, $confirmed)) {
                $added[$key] = $value;
            } elseif ($confirmed[$key] !== $value) {
                $modified[$key] = [
                    'confirmed' => $confirmed[$key],
                    'current' => $value,
                ];
            }
        }

        return ['added' => $added, 'modified' => $modified];
    }

    public function hasPostConfirmationChanges(): bool
    {
        if ($this->signature_status !== 'signed') {
            return false;
        }

        if (is_array($this->confirmed_responses)) {
            $diff = $this->getPostConfirmationDiff();

            return $diff['added'] !== [] || $diff['modified'] !== [];
        }

        return ! empty($this->signature_doc_hash)
            && ! hash_equals($this->signature_doc_hash, $this->computeCanonicalDocumentHash());
    }

    // Query Scopes
    public function scopeForUserUnits(Builder $query, User $user): Builder
    {
        $unitKerjaIds = $user->unitKerjas()->pluck('unit_kerja.id')->toArray();
        return $query->whereIn('unit_kerja_id', $unitKerjaIds);
    }

    public function scopeForIndicator(Builder $query, int $formTemplateId): Builder
    {
        return $query->where(function ($q) use ($formTemplateId) {
            $q->where('form_template_id', $formTemplateId)
                ->orWhere('form_template_id', $formTemplateId);
        });
    }

    public function scopeForPeriod(Builder $query, string $period): Builder
    {
        [$year, $month] = explode('-', $period);
        return $query->whereYear('report_date', $year)
            ->whereMonth('report_date', $month);
    }

    public function scopeThisMonth(Builder $query): Builder
    {
        return $query->whereMonth('report_date', now()->month)
            ->whereYear('report_date', now()->year);
    }

    public function scopeThisWeek(Builder $query): Builder
    {
        return $query->whereBetween('report_date', [
            now()->startOfWeek(),
            now()->endOfWeek()
        ]);
    }

    // Helper Methods
    public function getFormattedReportDateAttribute(): string
    {
        return $this->report_date->format('d M Y');
    }

    public function getFormattedEntryTimeAttribute(): string
    {
        return $this->entry_time->format('H:i');
    }

    public function getPeriodAttribute(): string
    {
        return $this->report_date->format('Y-m');
    }
}
