@php
    $imut = $report['imut'];
    $summaryUnits = $report['summary_units'];
    $summaryStats = $report['summary_stats'];
    $tableConfig = $report['table_config'];
    $unitDetails = $report['unit_details'] ?? [];
    $detailUnits = $report['detail_units'] ?? [];
    $isLazyDetail = (bool) ($report['lazy_detail'] ?? false);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Monitoring Bulanan - {{ $imut['imut_title'] }} ({{ $report['period_label'] }})</title>
    @vite(['resources/css/app.css'])
    <style>
        @page {
            size: {{ $orientation === 'portrait' ? 'A4 portrait' : 'A4 landscape' }};
            margin: 10mm 12mm 12mm 12mm;
        }

        body {
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 9.5pt;
            color: #1e293b;
            background: #f1f5f9;
            margin: 0;
            padding: 0;
        }

        .toolbar {
            position: sticky;
            top: 0;
            z-index: 50;
            background: #0f172a;
            color: #f8fafc;
            padding: 10px 20px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            box-shadow: 0 4px 10px rgba(15, 23, 42, 0.25);
        }

        .toolbar-group {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .tbtn {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            border: 1px solid #334155;
            color: #cbd5e1;
            background: #1e293b;
            cursor: pointer;
            transition: all 0.15s;
        }

        .tbtn:hover {
            background: #334155;
            color: #ffffff;
        }

        .tbtn-active {
            background: #0284c7;
            border-color: #38bdf8;
            color: #ffffff;
        }

        .tbtn-print {
            background: #16a34a;
            border-color: #22c55e;
            color: #ffffff;
        }

        .tbtn-print:hover {
            background: #15803d;
        }

        .paper-container {
            max-width: {{ $orientation === 'portrait' ? '210mm' : '297mm' }};
            margin: 20px auto;
            background: #ffffff;
            padding: 14mm 16mm;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
            border-radius: 6px;
            box-sizing: border-box;
        }

        .section-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-left: 4px solid #1d4ed8;
            background: #f8fafc;
            padding: 8px 12px;
            margin: 16px 0 12px 0;
            border-radius: 0 6px 6px 0;
        }

        .section-heading h3 {
            margin: 0;
            font-size: 11pt;
            font-weight: 700;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 16px;
        }

        .kpi-card {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 10px 12px;
            text-align: center;
            background: #ffffff;
        }

        .kpi-card .val {
            font-size: 15pt;
            font-weight: 800;
            line-height: 1.2;
        }

        .kpi-card .lbl {
            font-size: 7.5pt;
            font-weight: 600;
            text-transform: uppercase;
            color: #64748b;
            margin-top: 4px;
        }

        .formal-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
            margin-bottom: 16px;
        }

        .formal-table th,
        .formal-table td {
            border: 1px solid #94a3b8;
            padding: 5px 7px;
            vertical-align: middle;
        }

        .formal-table thead th {
            background: #1e3a8a;
            color: #ffffff;
            font-weight: 700;
            text-align: center;
            font-size: 8pt;
        }

        .formal-table thead tr.sub-header th {
            background: #2563eb;
            font-size: 7.5pt;
        }

        .formal-table tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        .formal-table tfoot th,
        .formal-table tfoot td {
            background: #e2e8f0;
            font-weight: 700;
            color: #0f172a;
        }

        .status-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 9999px;
            font-size: 7.5pt;
            font-weight: 700;
        }

        .status-compliant { background: #dcfce7; color: #166534; }
        .status-non_compliant { background: #fee2e2; color: #991b1b; }
        .status-unreported { background: #fef3c7; color: #92400e; }

        .cell-check {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 18px;
            height: 18px;
            border-radius: 4px;
            font-weight: 700;
            font-size: 10px;
        }

        .cell-check.checked { background: #dcfce7; color: #166534; }
        .cell-check.unchecked { background: #fee2e2; color: #991b1b; }

        .code-badge {
            display: inline-block;
            padding: 1px 6px;
            border-radius: 4px;
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-weight: 700;
            font-size: 7.5pt;
        }

        .code-empty {
            color: #94a3b8;
            font-weight: 600;
        }

        .pill-check {
            display: inline-block;
            padding: 1px 6px;
            border-radius: 4px;
            font-size: 7.5pt;
            font-weight: 600;
        }

        .pill-valid { background: #dcfce7; color: #166534; }
        .pill-invalid { background: #fee2e2; color: #991b1b; }
        .pill-pending { background: #f1f5f9; color: #475569; }

        .unit-banner {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-left: 5px solid #1d4ed8;
            border-radius: 6px;
            padding: 10px 14px;
            margin-bottom: 12px;
        }

        .legend-box {
            border: 1px solid #bae6fd;
            background: #f0f9ff;
            border-radius: 6px;
            padding: 10px 12px;
            margin-bottom: 12px;
        }

        .legend-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
        }

        .legend-item {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 8px;
            font-size: 8pt;
        }

        .validation-box {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 10px 14px;
            background: #f8fafc;
            margin-bottom: 12px;
            text-align: center;
            font-size: 8.5pt;
        }

        .signature-row {
            display: flex;
            justify-content: space-between;
            gap: 24px;
            margin-top: 24px;
            page-break-inside: avoid;
        }

        .signature-col {
            flex: 1;
            text-align: center;
            font-size: 8.5pt;
        }

        .signature-img {
            height: 60px;
            width: auto;
            margin: 6px auto;
            object-fit: contain;
        }

        .signature-spacer {
            height: 66px;
        }

        .page-break-before {
            page-break-before: always;
            break-before: page;
        }

        .lazy-skeleton {
            border: 1px dashed #cbd5e1;
            border-radius: 8px;
            padding: 24px 16px;
            text-align: center;
            background: #f8fafc;
            color: #475569;
            margin-bottom: 12px;
        }

        .lazy-bar {
            height: 12px;
            background: #e2e8f0;
            border-radius: 6px;
            margin: 8px auto;
            max-width: 480px;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            body {
                background: #ffffff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .paper-container {
                box-shadow: none !important;
                margin: 0 !important;
                padding: 0 !important;
                max-width: 100% !important;
                border-radius: 0 !important;
            }

            .formal-table thead th,
            .formal-table thead tr.sub-header th,
            .status-badge,
            .cell-check,
            .code-badge,
            .pill-check,
            .unit-banner,
            .section-heading {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>

    {{-- Toolbar Kontrol Cetak --}}
    <div class="toolbar no-print">
        <div class="toolbar-group">
            <span style="font-weight: 700; font-size: 13px;">Laporan Monitoring IMUT Bulanan</span>
            <span style="font-size: 12px; color: #94a3b8;">({{ $report['period_label'] }})</span>
        </div>

        <div class="toolbar-group">
            <span style="font-size: 11px; color: #94a3b8;">Orientasi:</span>
            <a href="{{ request()->fullUrlWithQuery(['orientation' => 'landscape']) }}"
                class="tbtn {{ $orientation === 'landscape' ? 'tbtn-active' : '' }}">Landscape</a>
            <a href="{{ request()->fullUrlWithQuery(['orientation' => 'portrait']) }}"
                class="tbtn {{ $orientation === 'portrait' ? 'tbtn-active' : '' }}">Portrait</a>

            <span style="font-size: 11px; color: #94a3b8; margin-left: 6px;">Isi Laporan:</span>
            <a href="{{ request()->fullUrlWithQuery(['show_detail' => '1']) }}"
                class="tbtn {{ $showDetail ? 'tbtn-active' : '' }}">Summary + Detail Unit</a>
            <a href="{{ request()->fullUrlWithQuery(['show_detail' => '0']) }}"
                class="tbtn {{ ! $showDetail ? 'tbtn-active' : '' }}">Summary Saja</a>

            @if ($showDetail)
                <span style="font-size: 11px; color: #94a3b8; margin-left: 6px;">Kolom:</span>
                <a href="{{ request()->fullUrlWithQuery(['display_mode' => 'legend']) }}"
                    class="tbtn {{ $displayMode === 'legend' ? 'tbtn-active' : '' }}">Legenda</a>
                <a href="{{ request()->fullUrlWithQuery(['display_mode' => 'full']) }}"
                    class="tbtn {{ $displayMode === 'full' ? 'tbtn-active' : '' }}">Label Lengkap</a>
            @endif

            @if ($showDetail && $isLazyDetail)
                <span id="lazy-progress-badge" style="font-size: 11px; color: #38bdf8; font-weight: 600; margin-left: 6px;">
                    Detail: <span id="lazy-loaded-count">0</span> / {{ count($detailUnits) }} unit
                </span>
                <button type="button" id="load-all-units-btn" onclick="loadAllRemainingUnits()" class="tbtn">
                    Muat Semua Detail
                </button>
            @endif

            <button type="button" id="print-report-btn" onclick="handlePrintClick()" class="tbtn tbtn-print" style="margin-left: 8px;">
                Cetak Laporan
            </button>
            <a href="{{ url('/siimut/monitoring-imut-bulanan?month=' . $report['month']) }}" class="tbtn">
                Kembali
            </a>
        </div>
    </div>

    {{-- BAGIAN 1: SUMMARY ATAS (RINGKASAN INDIKATOR & REKAP UNIT KERJA) --}}
    <div class="paper-container">
        <x-basic-report-header
            title="Laporan Monitoring Bulanan Indikator Mutu"
            subtitle="{{ $imut['imut_title'] }}"
            :additionalInfo="[
                ['label' => 'Kategori', 'value' => $imut['category_name']],
                ['label' => 'Periode', 'value' => $report['period_label']],
                ['label' => 'Standar Target', 'value' => $imut['target_label'] . ' (' . $imut['profile_version'] . ')'],
                ['label' => 'Tanggal Cetak', 'value' => now()->translatedFormat('d F Y, H:i') . ' WIB'],
            ]" />

        <div class="section-heading">
            <h3>1. Ringkasan Capaian Unit Kerja (Summary)</h3>
            <span style="font-size: 8.5pt; color: #475569;">
                Menampilkan {{ $summaryStats['total_units'] }} dari {{ $imut['total_units'] }} unit terkait
            </span>
        </div>

        {{-- KPI Cards --}}
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="val" style="color: #0f172a;">{{ number_format($summaryStats['total_units']) }}</div>
                <div class="lbl">Unit Dicetak</div>
            </div>
            <div class="kpi-card">
                <div class="val" style="color: #166534;">{{ number_format($summaryStats['compliant_units']) }}</div>
                <div class="lbl">Sesuai Standard</div>
            </div>
            <div class="kpi-card">
                <div class="val" style="color: #991b1b;">{{ number_format($summaryStats['non_compliant_units']) }}</div>
                <div class="lbl">Tidak Sesuai</div>
            </div>
            <div class="kpi-card">
                <div class="val" style="color: #b45309;">{{ number_format($summaryStats['unreported_units']) }}</div>
                <div class="lbl">Belum Input</div>
            </div>
            <div class="kpi-card">
                <div class="val" style="color: #1d4ed8;">{{ number_format($summaryStats['overall_percentage'], 2) }}%</div>
                <div class="lbl">Capaian ({{ $summaryStats['total_perfect'] }}/{{ $summaryStats['total_reports'] }})</div>
            </div>
        </div>

        {{-- Tabel Rekapitulasi Unit --}}
        <table class="formal-table">
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 32%; text-align: left;">Unit Kerja</th>
                    <th style="width: 11%;">Patuh (N)</th>
                    <th style="width: 11%;">Total (D)</th>
                    <th style="width: 11%;">Capaian (%)</th>
                    <th style="width: 15%;">Status Standar</th>
                    <th style="width: 15%;">Validasi (V / P / I)</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($summaryUnits as $index => $unit)
                    <tr>
                        <td style="text-align: center;">{{ $index + 1 }}</td>
                        <td>
                            <strong>{{ $unit['unit_name'] }}</strong>
                            @if (! empty($unit['last_report_date']))
                                <div style="font-size: 7.5pt; color: #64748b;">
                                    Input terakhir: {{ \Carbon\Carbon::parse($unit['last_report_date'])->translatedFormat('d M Y') }}
                                </div>
                            @endif
                        </td>
                        <td style="text-align: center; font-weight: 600;">{{ number_format($unit['perfect_reports']) }}</td>
                        <td style="text-align: center;">{{ number_format($unit['total_reports']) }}</td>
                        <td style="text-align: center; font-weight: 700;">{{ number_format($unit['percentage'], 2) }}%</td>
                        <td style="text-align: center;">
                            @if ($unit['status'] === 'compliant')
                                <span class="status-badge status-compliant">Sesuai Standard</span>
                            @elseif ($unit['status'] === 'non_compliant')
                                <span class="status-badge status-non_compliant">Tidak Sesuai Standard</span>
                            @else
                                <span class="status-badge status-unreported">Belum Input</span>
                            @endif
                        </td>
                        <td style="text-align: center; font-size: 8pt;">
                            <span style="color: #166534; font-weight: 700;">{{ $unit['valid_count'] }}</span> /
                            <span style="color: #b45309; font-weight: 700;">{{ $unit['pending_count'] }}</span> /
                            <span style="color: #991b1b; font-weight: 700;">{{ $unit['invalid_count'] }}</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 20px; color: #64748b;">
                            Tidak ada unit kerja terkait pada periode ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2" style="text-align: center;">TOTAL / RATA-RATA KESELURUHAN</td>
                    <td style="text-align: center;">{{ number_format($summaryStats['total_perfect']) }}</td>
                    <td style="text-align: center;">{{ number_format($summaryStats['total_reports']) }}</td>
                    <td style="text-align: center;">{{ number_format($summaryStats['overall_percentage'], 2) }}%</td>
                    <td style="text-align: center;">
                        {{ $summaryStats['compliant_units'] }} Sesuai / {{ $summaryStats['non_compliant_units'] + $summaryStats['unreported_units'] }} Tidak
                    </td>
                    <td style="text-align: center;">-</td>
                </tr>
            </tfoot>
        </table>

        {{-- Pengesahan Summary Mutu --}}
        <div class="signature-row">
            <div class="signature-col">
                <div>Mengetahui,</div>
                <div style="color: #475569;">Ketua Tim Mutu / Penanggung Jawab IMUT</div>
                <div class="signature-spacer"></div>
                <div style="font-weight: 700; text-decoration: underline;">( ............................................... )</div>
            </div>
            <div class="signature-col">
                <div>Jember, {{ now()->translatedFormat('d F Y') }}</div>
                <div style="color: #475569;">Dicetak Oleh</div>
                <div class="signature-spacer"></div>
                <div style="font-weight: 700; text-decoration: underline;">{{ auth()->user()?->name ?? '( ............................................... )' }}</div>
            </div>
        </div>
    </div>

    {{-- BAGIAN 2: DETAIL LAPORAN HARIAN PER UNIT DI BAWAH SUMMARY --}}
    @if ($showDetail)
        @if ($isLazyDetail)
            @foreach ($detailUnits as $idx => $dUnit)
                @php
                    $dStatus = $dUnit['status'] ?? 'unreported';
                    $unitDetailUrl = route('print.monitoring-imut-bulanan.unit-detail', [
                        'imut_data_id' => $imut['imut_data_id'],
                        'unit_kerja_id' => $dUnit['unit_kerja_id'],
                        'period' => $report['month'],
                        'include_empty' => $includeEmpty ? 1 : 0,
                        'display_mode' => $displayMode,
                    ]);
                @endphp

                <div class="paper-container page-break-before" data-unit-card="{{ $dUnit['unit_kerja_id'] }}">
                    <x-basic-report-header
                        title="Detail Laporan Harian Indikator Mutu"
                        subtitle="{{ $imut['imut_title'] }}"
                        :additionalInfo="[
                            ['label' => 'Unit Kerja', 'value' => $dUnit['unit_name'] ?? '-'],
                            ['label' => 'Periode', 'value' => $report['period_label']],
                            ['label' => 'Standar Target', 'value' => $imut['target_label']],
                            ['label' => 'Detail Unit', 'value' => ($idx + 1) . ' dari ' . count($detailUnits)],
                        ]" />

                    <div class="unit-banner">
                        <div>
                            <div style="font-size: 11pt; font-weight: 800; color: #0f172a;">
                                Unit Kerja: {{ $dUnit['unit_name'] }}
                            </div>
                            <div style="font-size: 8.5pt; color: #334155; margin-top: 2px;">
                                Patuh: <strong>{{ $dUnit['perfect_reports'] ?? 0 }}</strong>
                                dari <strong>{{ $dUnit['total_reports'] ?? 0 }}</strong> laporan
                                &bull; Capaian: <strong>{{ number_format((float) ($dUnit['percentage'] ?? 0), 2) }}%</strong>
                            </div>
                        </div>
                        <div>
                            @if ($dStatus === 'compliant')
                                <span class="status-badge status-compliant">Sesuai Standard</span>
                            @elseif ($dStatus === 'non_compliant')
                                <span class="status-badge status-non_compliant">Tidak Sesuai Standard</span>
                            @else
                                <span class="status-badge status-unreported">Belum Input</span>
                            @endif
                        </div>
                    </div>

                    <div class="lazy-unit-body"
                        data-lazy-unit-url="{{ $unitDetailUrl }}"
                        data-unit-id="{{ $dUnit['unit_kerja_id'] }}"
                        data-status="pending">
                        <div class="lazy-skeleton no-print">
                            <div style="font-weight: 700; color: #1e293b; margin-bottom: 4px;">
                                Detail unit {{ $dUnit['unit_name'] }} siap dimuat secara lazy-load...
                            </div>
                            <div style="font-size: 8pt; color: #64748b; margin-bottom: 10px;">
                                Konten akan dimuat otomatis saat Anda scroll ke bagian ini.
                            </div>
                            <div class="lazy-bar" style="width: 75%;"></div>
                            <div class="lazy-bar" style="width: 55%;"></div>
                            <button type="button"
                                onclick="enqueueLazyContainer(this.closest('.lazy-unit-body'), true)"
                                class="tbtn"
                                style="margin-top: 10px; background: #1d4ed8; border-color: #1d4ed8; color: #ffffff;">
                                Muat Detail Unit Ini
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach
        @elseif (empty($unitDetails))
            <div class="paper-container page-break-before" style="text-align: center; padding: 36px;">
                <p style="font-weight: 700; color: #0f172a; margin-bottom: 6px;">Detail Laporan Harian Unit</p>
                <p style="color: #64748b; margin: 0;">
                    Belum ada entri laporan harian untuk unit terpilih pada periode {{ $report['period_label'] }}.
                </p>
            </div>
        @else
            @foreach ($unitDetails as $idx => $unitDetail)
                @php
                    $uMeta = $unitDetail['metadata'] ?? [];
                    $uSummary = $unitDetail['summary'] ?? [];
                    $uStats = $unitDetail['standard_stats'] ?? [];
                @endphp

                <div class="paper-container page-break-before">
                    <x-basic-report-header
                        title="Detail Laporan Harian Indikator Mutu"
                        subtitle="{{ $imut['imut_title'] }}"
                        :additionalInfo="[
                            ['label' => 'Unit Kerja', 'value' => $unitDetail['unit_kerja_name'] ?? '-'],
                            ['label' => 'Periode', 'value' => $uMeta['period_label'] ?? $report['period_label']],
                            ['label' => 'Standar Target', 'value' => $imut['target_label']],
                            ['label' => 'Detail Unit', 'value' => ($idx + 1) . ' dari ' . count($unitDetails)],
                        ]" />

                    <div class="unit-banner">
                        <div>
                            <div style="font-size: 11pt; font-weight: 800; color: #0f172a;">
                                Unit Kerja: {{ $unitDetail['unit_kerja_name'] }}
                            </div>
                            <div style="font-size: 8.5pt; color: #334155; margin-top: 2px;">
                                Patuh: <strong>{{ $uStats['perfect_reports'] ?? ($uSummary['compliance_entries'] ?? 0) }}</strong>
                                dari <strong>{{ $uStats['total_reports'] ?? ($uSummary['total_entries'] ?? 0) }}</strong> laporan
                                &bull; Capaian: <strong>{{ number_format((float) ($uStats['percentage'] ?? 0), 2) }}%</strong>
                            </div>
                        </div>
                        <div>
                            @php $uStatus = $uStats['status'] ?? 'unreported'; @endphp
                            @if ($uStatus === 'compliant')
                                <span class="status-badge status-compliant">Sesuai Standard</span>
                            @elseif ($uStatus === 'non_compliant')
                                <span class="status-badge status-non_compliant">Tidak Sesuai Standard</span>
                            @else
                                <span class="status-badge status-unreported">Belum Input</span>
                            @endif
                        </div>
                    </div>

                    @include('reports.partials.monitoring-imut-unit-detail', [
                        'imut' => $imut,
                        'periodLabel' => $report['period_label'],
                        'tableConfig' => $tableConfig,
                        'unitDetail' => $unitDetail,
                        'displayMode' => $displayMode,
                    ])
                </div>
            @endforeach
        @endif
    @endif

    <script>
        (function () {
            const containers = Array.from(document.querySelectorAll('.lazy-unit-body[data-lazy-unit-url]'));
            const totalCount = containers.length;
            const loadedEl = document.getElementById('lazy-loaded-count');
            const loadAllBtn = document.getElementById('load-all-units-btn');
            const printBtn = document.getElementById('print-report-btn');
            const MAX_CONCURRENT = 2;

            let activeCount = 0;
            const queue = [];
            let printWhenDone = false;

            function updateProgress() {
                const loadedCount = containers.filter((el) => el.dataset.status === 'loaded').length;
                if (loadedEl) {
                    loadedEl.textContent = String(loadedCount);
                }
                if (loadAllBtn && loadedCount >= totalCount && totalCount > 0) {
                    loadAllBtn.textContent = 'Semua Detail Dimuat';
                    loadAllBtn.disabled = true;
                    loadAllBtn.style.opacity = '0.6';
                }
                if (printWhenDone && loadedCount >= totalCount) {
                    printWhenDone = false;
                    if (printBtn) {
                        printBtn.textContent = 'Cetak Laporan';
                        printBtn.disabled = false;
                    }
                    setTimeout(() => window.print(), 120);
                }
            }

            async function fetchUnit(container) {
                if (!container || container.dataset.status === 'loaded' || container.dataset.status === 'loading') {
                    return;
                }
                container.dataset.status = 'loading';
                const statusTitle = container.querySelector('.lazy-skeleton div');
                if (statusTitle) {
                    statusTitle.textContent = 'Sedang memuat detail laporan unit...';
                }

                try {
                    const response = await fetch(container.dataset.lazyUnitUrl, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }
                    const html = await response.text();
                    container.innerHTML = html;
                    container.dataset.status = 'loaded';
                } catch (err) {
                    container.dataset.status = 'error';
                    container.innerHTML = '<div class="lazy-skeleton no-print" style="border-color:#fca5a5;background:#fef2f2;color:#991b1b;">'
                        + '<div style="font-weight:700;margin-bottom:6px;">Gagal memuat detail unit.</div>'
                        + '<button type="button" onclick="enqueueLazyContainer(this.closest(\'.lazy-unit-body\'), true)" class="tbtn" style="background:#dc2626;border-color:#dc2626;color:#fff;">Coba Lagi</button>'
                        + '</div>';
                } finally {
                    activeCount = Math.max(0, activeCount - 1);
                    updateProgress();
                    drainQueue();
                }
            }

            function drainQueue() {
                while (activeCount < MAX_CONCURRENT && queue.length > 0) {
                    const next = queue.shift();
                    if (!next || next.dataset.status === 'loaded' || next.dataset.status === 'loading') {
                        continue;
                    }
                    activeCount++;
                    fetchUnit(next);
                }
            }

            window.enqueueLazyContainer = function (container, prioritize) {
                if (!container || container.dataset.status === 'loaded' || container.dataset.status === 'loading') {
                    return;
                }
                if (container.dataset.status === 'error') {
                    container.dataset.status = 'pending';
                }
                if (!queue.includes(container)) {
                    if (prioritize) {
                        queue.unshift(container);
                    } else {
                        queue.push(container);
                    }
                }
                drainQueue();
            };

            window.loadAllRemainingUnits = function () {
                if (loadAllBtn) {
                    loadAllBtn.textContent = 'Memuat Detail...';
                    loadAllBtn.disabled = true;
                }
                containers.forEach((c) => {
                    if (c.dataset.status !== 'loaded') {
                        window.enqueueLazyContainer(c, false);
                    }
                });
            };

            window.handlePrintClick = function () {
                if (totalCount === 0) {
                    window.print();
                    return;
                }
                const remaining = containers.filter((el) => el.dataset.status !== 'loaded');
                if (remaining.length === 0) {
                    window.print();
                    return;
                }
                printWhenDone = true;
                if (printBtn) {
                    printBtn.textContent = 'Menyiapkan Detail (' + (totalCount - remaining.length) + '/' + totalCount + ')...';
                    printBtn.disabled = true;
                }
                window.loadAllRemainingUnits();
            };

            if (totalCount > 0 && 'IntersectionObserver' in window) {
                const observer = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            window.enqueueLazyContainer(entry.target, false);
                            observer.unobserve(entry.target);
                        }
                    });
                }, { rootMargin: '350px 0px' });

                containers.forEach((c) => observer.observe(c));
            } else if (totalCount > 0) {
                window.loadAllRemainingUnits();
            }
        })();
    </script>

</body>
</html>
