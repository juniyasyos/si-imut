@php
    $headers = $tableConfig['headers'] ?? [];
    $legendGroups = $tableConfig['legend'] ?? [];
    $hasMultiLevel = collect($headers)->contains(fn ($h) => ! empty($h['children']));

    $leafColumns = [];
    $flatChildHeaders = [];
    foreach ($headers as $header) {
        if (! empty($header['children'])) {
            foreach ($header['children'] as $child) {
                $leafColumns[] = $child;
                $flatChildHeaders[] = $child;
            }
        } elseif (! empty($header['key'])) {
            $leafColumns[] = $header;
        }
    }

    $formatCell = static function ($value, array $colConfig): string {
        $key = $colConfig['key'] ?? '';
        $format = $colConfig['format'] ?? null;

        if ($value === null || $value === '') {
            return '<span class="text-slate-400">-</span>';
        }

        if ($key === 'is_validated') {
            return match ($value) {
                '✓' => '<span class="pill-check pill-valid">✓ Valid</span>',
                '✗' => '<span class="pill-check pill-invalid">✗ Tidak Valid</span>',
                default => '<span class="pill-check pill-pending">Pending</span>',
            };
        }

        switch ($format) {
            case 'checkbox':
            case 'boolean':
                $truthy = ($value === 1 || $value === true || $value === '1' || $value === 'true');
                return $truthy
                    ? '<span class="cell-check checked">✓</span>'
                    : '<span class="cell-check unchecked">✗</span>';

            case 'field_code':
                if ($value === 0 || $value === false || $value === '0') {
                    return '<span class="code-empty">-</span>';
                }
                return '<span class="code-badge">' . e((string) $value) . '</span>';

            case 'numeric_code':
                return ((int) $value === 1)
                    ? '<span class="code-badge">1</span>'
                    : '<span class="code-empty">0</span>';

            case 'percentage':
                $num = (float) $value;
                $cls = $num >= 80 ? 'text-emerald-700' : 'text-rose-700';
                return '<span class="font-semibold ' . $cls . '">' . number_format($num, 0) . '%</span>';

            case 'date':
                try {
                    return e(\Carbon\Carbon::parse($value)->translatedFormat('d M Y'));
                } catch (\Throwable) {
                    return e((string) $value);
                }

            case 'number':
                return e(number_format((float) $value, 0, ',', '.'));
        }

        return e((string) $value);
    };

    $uSummary = $unitDetail['summary'] ?? [];
    $uRows = $unitDetail['tableData'] ?? [];
    $uStats = $unitDetail['standard_stats'] ?? [];
    $uSigners = $unitDetail['usersByUnit'] ?? [];
    $pengumpul = $uSigners['pengumpul_data'][0] ?? null;
    $validator = $uSigners['validator'][0] ?? null;
    $validatedCount = (int) ($uSummary['validated_entries'] ?? 0);
    $validCount = (int) ($uSummary['valid_entries'] ?? 0);
    $validationRate = $validatedCount > 0 ? round(($validCount / $validatedCount) * 100, 2) : null;
@endphp

{{-- Legenda Kode Field (jika mode legenda) --}}
@if ($displayMode === 'legend' && ! empty($legendGroups))
    <div class="legend-box">
        <div style="font-weight: 700; font-size: 8.5pt; color: #0369a1; margin-bottom: 8px; text-transform: uppercase;">
            Legenda Kode Field
        </div>
        <div class="legend-grid">
            @foreach ($legendGroups as $legend)
                <div class="legend-item">
                    <div style="font-weight: 700; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; margin-bottom: 4px;">
                        {{ $legend['field_label'] }}
                    </div>
                    @foreach ($legend['options'] ?? [] as $opt)
                        <div style="margin-bottom: 2px;">
                            <span class="code-badge">{{ $opt['code'] }}</span>
                            <span style="margin-left: 4px;">{{ $opt['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>
@endif

{{-- Tabel Detail Entri Harian Unit --}}
@if (! empty($uRows))
    <table class="formal-table">
        <thead>
            <tr>
                <th rowspan="{{ $hasMultiLevel ? 2 : 1 }}" style="width: 36px;">No</th>
                @foreach ($headers as $header)
                    @if (! empty($header['children']))
                        <th colspan="{{ count($header['children']) }}">{{ $header['label'] }}</th>
                    @else
                        <th rowspan="{{ $hasMultiLevel ? 2 : 1 }}"
                            style="{{ ! empty($header['width']) ? 'width:' . $header['width'] . ';' : '' }}">
                            {{ $header['label'] }}
                        </th>
                    @endif
                @endforeach
            </tr>
            @if ($hasMultiLevel)
                <tr class="sub-header">
                    @foreach ($flatChildHeaders as $child)
                        <th>
                            {{ $displayMode === 'full' && ! empty($child['full_label']) ? $child['full_label'] : $child['label'] }}
                        </th>
                    @endforeach
                </tr>
            @endif
        </thead>
        <tbody>
            @foreach ($uRows as $rIdx => $row)
                <tr>
                    <td style="text-align: center;">{{ $rIdx + 1 }}</td>
                    @foreach ($leafColumns as $col)
                        @php
                            $colKey = $col['key'] ?? '';
                            $align = $col['align'] ?? 'left';
                        @endphp
                        <td style="text-align: {{ $align }};">
                            {!! $formatCell($row[$colKey] ?? null, $col) !!}
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="{{ count($leafColumns) + 1 }}" style="padding: 8px 10px;">
                    <div style="display: flex; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
                        <span>Total Entri Data: <strong>{{ $uSummary['total_entries'] ?? 0 }}</strong></span>
                        <span>
                            Kepatuhan: <strong style="color: #166534;">{{ $uSummary['compliance_entries'] ?? 0 }} sesuai</strong>,
                            <strong style="color: #991b1b;">{{ $uSummary['non_compliance_entries'] ?? 0 }} tidak sesuai</strong>
                        </span>
                    </div>
                </td>
            </tr>
        </tfoot>
    </table>
@else
    <div style="border: 1px dashed #cbd5e1; border-radius: 6px; padding: 20px; text-align: center; color: #64748b; margin-bottom: 12px;">
        Tidak ada entri laporan harian untuk unit ini pada periode {{ $periodLabel }}.
    </div>
@endif

{{-- Ringkasan Validasi --}}
<div class="validation-box">
    <div style="font-weight: 700; margin-bottom: 4px;">HASIL VALIDASI DATA</div>
    <div>
        Valid: <strong>{{ $validCount }}</strong> / Tervalidasi: <strong>{{ $validatedCount }}</strong>
        &rarr; Tingkat Validasi:
        <strong>{{ $validationRate !== null ? number_format($validationRate, 2) . '%' : 'N/A (Belum divalidasi)' }}</strong>
    </div>
</div>

{{-- Analisis & Rekomendasi Unit --}}
<table class="formal-table">
    <tbody>
        <tr>
            <td style="width: 140px; font-weight: 700; background: #f1f5f9;">Analisis</td>
            <td>
                @if (! empty(trim((string) ($unitDetail['analysis'] ?? ''))))
                    {{ $unitDetail['analysis'] }}
                @elseif (($uSummary['total_entries'] ?? 0) > 0)
                    Capaian unit {{ $unitDetail['unit_kerja_name'] }} pada periode {{ $periodLabel }} adalah {{ number_format((float) ($uStats['percentage'] ?? 0), 2) }}% ({{ $uStats['perfect_reports'] ?? 0 }}/{{ $uStats['total_reports'] ?? 0 }} entri patuh) terhadap standar {{ $imut['target_label'] }}.
                @else
                    Belum ada data laporan harian yang diinput pada periode ini.
                @endif
            </td>
        </tr>
        <tr>
            <td style="width: 140px; font-weight: 700; background: #f1f5f9;">Rekomendasi</td>
            <td>
                @if (! empty(trim((string) ($unitDetail['recommendations'] ?? ''))))
                    {{ $unitDetail['recommendations'] }}
                @elseif (($uStats['status'] ?? '') === 'compliant')
                    Pertahankan konsistensi pencatatan dan kepatuhan pengisian laporan harian sesuai standar indikator mutu.
                @elseif (($uStats['status'] ?? '') === 'non_compliant')
                    Perlu pembinaan dan evaluasi kepatuhan pengisian indikator harian agar unit kerja dapat mencapai standar {{ $imut['target_label'] }}.
                @else
                    Segera lakukan pengisian dan monitoring harian indikator mutu pada unit kerja terkait.
                @endif
            </td>
        </tr>
    </tbody>
</table>

{{-- TTD Pengumpul Data & Validator Unit --}}
<div class="signature-row">
    <div class="signature-col">
        <div style="font-weight: 700;">Pengumpul Data</div>
        @if (! empty($pengumpul['ttd_url']))
            <img src="{{ $pengumpul['ttd_url'] }}" alt="TTD Pengumpul Data" class="signature-img">
        @else
            <div class="signature-spacer"></div>
        @endif
        <div style="font-weight: 700; text-decoration: underline;">
            {{ $pengumpul['name'] ?? '( ............................................... )' }}
        </div>
        <div style="color: #64748b; font-size: 7.5pt;">{{ $unitDetail['unit_kerja_name'] }}</div>
    </div>

    <div class="signature-col">
        <div>Jember, {{ now()->translatedFormat('d F Y') }}</div>
        <div style="font-weight: 700;">Validator Data / PIC Unit Kerja</div>
        @if (! empty($validator['ttd_url']))
            <img src="{{ $validator['ttd_url'] }}" alt="TTD Validator" class="signature-img">
        @else
            <div class="signature-spacer"></div>
        @endif
        <div style="font-weight: 700; text-decoration: underline;">
            {{ $validator['name'] ?? '( ............................................... )' }}
        </div>
        <div style="color: #64748b; font-size: 7.5pt;">{{ $unitDetail['unit_kerja_name'] }}</div>
    </div>
</div>
