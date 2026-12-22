<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Tabel Data - SIIMUT</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/qrcode@1.5.3/build/qrcode.min.js"></script>
    <!-- KaTeX for Mathematical Formulas -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.16.8/dist/katex.min.css">
    <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.8/dist/katex.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.8/dist/contrib/auto-render.min.js" onload="renderMathInElement(document.body, {delimiters: [{left: '$$', right: '$$', display: true}, {left: '$', right: '$', display: false}]});"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        @import url('https://fonts.googleapis.com/css2?family=Libre+Barcode+128&family=Roboto:wght@300;400;500;700&display=swap');

        body {
            font-family: 'Roboto', 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .report-header {
            font-family: 'Roboto', sans-serif;
            letter-spacing: 0.5px;
        }

        @page {
            margin: 1cm;
        }

        @page: landscape {
            size: A4 landscape;
        }

        @page: portrait {
            size: A4 portrait;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            body {
                margin: 0;
                padding: 0;
                background: white !important;
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
                print-color-adjust: exact;
            }

            .print-container {
                max-width: 100% !important;
                padding: 0 !important;
                margin: 0 !important;
                box-shadow: none !important;
                border: none !important;
            }

            .legend-container {
                page-break-before: always;
                margin-top: 20px;
            }

            .print-page-break {
                page-break-after: always;
                break-after: page;
            }

            body.siimut-table-print-locked .print-container {
                display: none !important;
            }

            body.siimut-table-print-locked #siimut-table-print-locked-notice {
                display: block !important;
            }
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        [x-cloak] {
            display: none !important;
        }

        /* Checkbox style for table cells */
        .cell-check {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 20px;
            height: 20px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }

        .cell-check.checked {
            background-color: #dcfce7;
            color: #166534;
        }

        .cell-check.unchecked {
            background-color: #fee2e2;
            color: #991b1b;
        }

        /* Print orientation */
        body.print-landscape {
            margin: 0;
            padding: 1cm;
        }

        body.print-portrait {
            margin: 0;
            padding: 1cm;
        }

        @media print {
            body.print-landscape {
                width: 100%;
                height: 100%;
            }

            body.print-portrait {
                width: 100%;
                height: 100%;
            }
        }

        /* Legend styling */
        .legend-container {
            background: linear-gradient(135deg, #f0f7ff 0%, #e0f2fe 100%);
            border-left: 4px solid #0369a1;
        }

        .legend-header {
            background: linear-gradient(90deg, #0369a1 0%, #0284c7 100%);
            color: white;
        }

        .legend-field-group {
            background: white;
            border: 1px solid #cbd5e1;
            transition: box-shadow 0.2s;
        }

        .legend-field-group:hover {
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
        }

        .legend-code {
            font-family: 'Monaco', 'Courier New', monospace;
            font-weight: 600;
            letter-spacing: 0.5px;
        }

        /* KaTeX Math Rendering Styles */
        .katex {
            font-size: 1rem;
            white-space: normal;
        }

        .katex-display {
            margin: 1em 0;
            display: block !important;
        }

        @media print {
            .katex {
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
                print-color-adjust: exact;
            }

            .katex-display {
                margin: 0.5em 0;
            }
        }
    </style>
</head>

<body class="bg-gray-50 p-4 md:p-6" x-data="dynamicTable()">

    <!-- Action Buttons -->
    <div class="no-print my-6 max-w-full mx-auto space-y-3">
        <!-- Print Options & NexaID Digital Signature Status -->
        <div class="p-4 bg-amber-50 border border-amber-200 rounded-lg flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div class="flex items-center gap-4">
                <div class="text-sm font-medium text-amber-900">🖨️ Opsi Print:</div>
                <div class="flex items-center gap-2">
                    <input type="radio" id="orientation-landscape" name="printOrientation" value="landscape" checked @change="printOrientation = $event.target.value">
                    <label for="orientation-landscape" class="text-sm text-amber-800 cursor-pointer">Landscape</label>
                </div>
                <div class="flex items-center gap-2">
                    <input type="radio" id="orientation-portrait" name="printOrientation" value="portrait" @change="printOrientation = $event.target.value">
                    <label for="orientation-portrait" class="text-sm text-amber-800 cursor-pointer">Portrait</label>
                </div>
            </div>

            <div x-show="!isMultiUnit && !loading" x-cloak class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold border"
                      :class="signature.pengumpul_data.status === 'signed' && !signature.pengumpul_data.has_new_or_changed_data ? 'bg-emerald-100 text-emerald-800 border-emerald-200' : (signature.pengumpul_data.has_new_or_changed_data ? 'bg-amber-100 text-amber-900 border-amber-300' : 'bg-gray-100 text-gray-700 border-gray-300')">
                    <span x-text="signature.pengumpul_data.status === 'signed' && !signature.pengumpul_data.has_new_or_changed_data ? ('✓ Pengumpul Data' + (signature.pengumpul_data.signer_name ? ' (' + signature.pengumpul_data.signer_name + ')' : '')) : (signature.pengumpul_data.has_new_or_changed_data ? '⚠ Pengumpul Data (Ada Data Baru)' : ('⏳ Menunggu TTD ' + (signature.pengumpul_data.assigned_name || 'Pengumpul Data')))"></span>
                </span>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold border"
                      :class="signature.validator.status === 'signed' && !signature.validator.has_new_or_changed_data ? 'bg-emerald-100 text-emerald-800 border-emerald-200' : (signature.validator.has_new_or_changed_data ? 'bg-amber-100 text-amber-900 border-amber-300' : 'bg-gray-100 text-gray-700 border-gray-300')">
                    <span x-text="signature.validator.status === 'signed' && !signature.validator.has_new_or_changed_data ? ('✓ Validator' + (signature.validator.signer_name ? ' (' + signature.validator.signer_name + ')' : '')) : (signature.validator.has_new_or_changed_data ? '⚠ Validator (Ada Data Baru)' : ('⏳ Menunggu TTD ' + (signature.validator.assigned_name || 'Validator')))"></span>
                </span>
                <span x-show="signError" class="text-xs font-medium text-rose-600" x-text="signError"></span>
            </div>
        </div>

        <!-- Control Panel -->
        <div class="flex flex-col gap-4">

            <div x-data="{ open: false }" class="relative inline-block text-left">

                <!-- Trigger Button -->
                <button @click="open = !open"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-gray-300 rounded-xl shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50 transition">

                    <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="2"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M3 4a1 1 0 011-1h16a1 1 0 011 1M4 8h16M4 12h16M4 16h16M4 20h16" />
                    </svg>

                    Pengaturan Kolom

                    <svg class="w-4 h-4 transition-transform"
                        :class="{ 'rotate-180': open }"
                        fill="none" stroke="currentColor" stroke-width="2"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M19 9l-7 7-7-7" />
                    </svg>
                </button>

                <!-- Dropdown Panel -->
                <div x-show="open"
                    @click.outside="open = false"
                    x-transition
                    class="absolute left-10 mt-3 w-[520px] bg-white border border-gray-200 rounded-2xl shadow-xl z-50">

                    <div class="p-6">

                        <!-- Header -->
                        <div class="flex items-center justify-between mb-5">
                            <h3 class="text-sm font-semibold text-gray-800">
                                Pengaturan Tampilan Kolom
                            </h3>
                            <button @click="open = false"
                                class="text-gray-400 hover:text-gray-600 text-sm">
                                Tutup
                            </button>
                        </div>

                        <!-- Scrollable Grid -->
                        <div class="max-h-72 overflow-y-auto pr-2">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">

                                <template x-for="col in allColumns" :key="col.key">
                                    <label
                                        :for="'col-' + col.key"
                                        class="flex items-start gap-3 p-3 rounded-xl border border-gray-200 bg-gray-50 hover:bg-gray-100 hover:border-gray-300 transition cursor-pointer text-sm">

                                        <input type="checkbox"
                                            class="mt-1 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                            :id="'col-' + col.key"
                                            :value="col.key"
                                            x-model="showColumns[col.key]"
                                            @change="calculateDisplayColumns()">

                                        <span class="text-gray-700 leading-snug"
                                            x-text="displayMode === 'full' && col.full_label ? col.full_label : col.label">
                                        </span>
                                    </label>
                                </template>

                            </div>
                        </div>

                    </div>
                </div>
            </div>

            <!-- Bottom Action Bar -->
            <div class="flex flex-wrap items-center justify-between gap-4">

                <!-- Display Mode -->
                <div class="flex items-center bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">

                    <label class="relative cursor-pointer">
                        <input type="radio" name="displayMode" value="legend" x-model="displayMode" class="sr-only peer">
                        <div class="px-4 py-2 text-sm font-medium text-gray-600 
                            peer-checked:bg-blue-600 
                            peer-checked:text-white 
                            transition">
                            Legenda
                        </div>
                    </label>

                    <label class="relative cursor-pointer">
                        <input type="radio" name="displayMode" value="full" x-model="displayMode" class="sr-only peer">
                        <div class="px-4 py-2 text-sm font-medium text-gray-600 
                            peer-checked:bg-blue-600 
                            peer-checked:text-white 
                            transition">
                            Label Lengkap
                        </div>
                    </label>

                </div>

                <!-- Action Buttons -->
                <div class="flex items-center gap-3">

                    <a href="{{ $returnUrl ?? url('/siimut/daily-report-entries') }}"
                        class="px-5 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 
                       border border-gray-200 rounded-xl 
                       hover:bg-gray-200 transition">
                        Kembali
                    </a>

                    <button @click="fetchData()"
                        class="px-5 py-2.5 text-sm font-medium text-white 
                       bg-blue-600 rounded-xl 
                       hover:bg-blue-700 transition shadow-sm">
                        Refresh
                    </button>

                    <template x-if="!isMultiUnit && signature.pengumpul_data.status === 'signed' && (signature.pengumpul_data.verify_url_initial || signature.pengumpul_data.verify_url)">
                        <a :href="signature.pengumpul_data.has_new_or_changed_data ? signature.pengumpul_data.verify_url_initial : signature.pengumpul_data.verify_url"
                           target="_blank" rel="noopener noreferrer"
                           class="px-3.5 py-2.5 text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-xl hover:bg-emerald-100 transition">
                            Cek Keabsahan Pengumpul
                        </a>
                    </template>

                    <template x-if="!isMultiUnit && signature.pengumpul_data.status === 'signed' && signature.pengumpul_data.can_clear">
                        <button type="button"
                            @click="clearTableSignature('pengumpul_data')"
                            :disabled="signing"
                            class="px-3.5 py-2.5 text-xs font-semibold text-rose-700 bg-rose-50 border border-rose-200 rounded-xl hover:bg-rose-100 transition disabled:opacity-60">
                            Clear TTD Pengumpul
                        </button>
                    </template>

                    <template x-if="!isMultiUnit && signature.validator.status === 'signed' && (signature.validator.verify_url_initial || signature.validator.verify_url)">
                        <a :href="signature.validator.has_new_or_changed_data ? signature.validator.verify_url_initial : signature.validator.verify_url"
                           target="_blank" rel="noopener noreferrer"
                           class="px-3.5 py-2.5 text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-xl hover:bg-emerald-100 transition">
                            Cek Keabsahan Validator
                        </a>
                    </template>

                    <template x-if="!isMultiUnit && signature.validator.status === 'signed' && signature.validator.can_clear">
                        <button type="button"
                            @click="clearTableSignature('validator')"
                            :disabled="signing"
                            class="px-3.5 py-2.5 text-xs font-semibold text-rose-700 bg-rose-50 border border-rose-200 rounded-xl hover:bg-rose-100 transition disabled:opacity-60">
                            Clear TTD Validator
                        </button>
                    </template>

                    <template x-if="!isMultiUnit && signature.pengumpul_data.can_sign">
                        <button type="button"
                            @click="signTableReport('pengumpul_data', signature.pengumpul_data.status === 'signed' && signature.pengumpul_data.has_new_or_changed_data)"
                            :disabled="signing"
                            class="px-4 py-2.5 text-sm font-medium text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 transition shadow-sm disabled:opacity-60">
                            <span x-text="signing ? 'Menunggu PIN...' : (signature.pengumpul_data.status === 'signed' ? 'Konfirmasi Baru (Pengumpul)' : 'TTD Pengumpul Data')"></span>
                        </button>
                    </template>

                    <template x-if="!isMultiUnit && signature.validator.can_sign">
                        <button type="button"
                            @click="signTableReport('validator', signature.validator.status === 'signed' && signature.validator.has_new_or_changed_data)"
                            :disabled="signing"
                            class="px-4 py-2.5 text-sm font-medium text-white bg-violet-600 rounded-xl hover:bg-violet-700 transition shadow-sm disabled:opacity-60">
                            <span x-text="signing ? 'Menunggu PIN...' : (signature.validator.status === 'signed' ? 'Konfirmasi Baru (Validator)' : 'TTD Validator')"></span>
                        </button>
                    </template>

                    <button @click="handlePrint()"
                        :disabled="!isMultiUnit && !signature.can_print"
                        :title="(!isMultiUnit && !signature.can_print) ? 'Kunci cetak: tandatangani laporan terlebih dahulu' : 'Cetak laporan'"
                        class="px-5 py-2.5 text-sm font-medium rounded-xl transition shadow-sm"
                        :class="(!isMultiUnit && !signature.can_print) ? 'bg-gray-200 text-gray-400 cursor-not-allowed' : 'bg-green-600 text-white hover:bg-green-700'">
                        <span x-text="(!isMultiUnit && !signature.can_print) ? 'Cetak Terkunci' : 'Cetak'"></span>
                    </button>

                </div>

            </div>

        </div>
    </div>

    <!-- Print Blocked Notice (only visible on print when unlocked=false) -->
    <div id="siimut-table-print-locked-notice" class="hidden max-w-2xl mx-auto my-12 p-8 text-center border-2 border-dashed border-rose-400 rounded-xl bg-white">
        <h2 class="text-lg font-bold text-rose-700">Pencetakan Laporan Diblokir</h2>
        <p class="mt-2 text-sm text-gray-700">
            Laporan ini belum memiliki Tanda Tangan Digital (NexaID) yang terverifikasi, atau terdapat data baru/perubahan yang belum dikonfirmasi.
            Silakan lakukan konfirmasi PIN 6 digit terlebih dahulu sebelum mencetak.
        </p>
    </div>

    <!-- Loading State -->
    <div x-show="loading" x-cloak class="fixed inset-0 bg-gray-900 bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white p-8 rounded-lg shadow-xl">
            <div class="rounded-full h-12 w-12 border-b-4 border-blue-600 mx-auto mb-4" style="animation: spin 1s linear infinite;"></div>
            <p class="text-gray-700 font-medium">Memuat data...</p>
        </div>
    </div>

    <!-- Error State -->
    <div x-show="error" x-cloak class="max-w-7xl mx-auto mb-6">
        <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded">
            <div class="flex">
                <div class="flex-shrink-0">
                    <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                    </svg>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-red-700 font-medium" x-text="errorMessage"></p>
                    <p class="text-xs text-red-600 mt-1">URL: <code class="bg-red-100 px-1 rounded" x-text="window.location.href"></code></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Multi-Unit Print Summary Banner -->
    <div x-show="!loading && !error && isMultiUnit" x-cloak class="no-print max-w-full mx-auto mb-4">
        <div class="p-3 bg-blue-50 border border-blue-200 rounded-lg flex flex-wrap items-center justify-between gap-2 text-sm text-blue-900">
            <div>
                <span class="font-semibold">Mode Cetak Multi-Unit:</span>
                <span x-text="unitsReport.length"></span> unit kerja ditampilkan
                (<span x-text="metadata.period_label || ''"></span>).
                Setiap unit dipisahkan halaman saat dicetak.
            </div>
        </div>
    </div>

    <!-- Empty Multi-Unit State -->
    <div x-show="!loading && !error && renderUnits.length === 0" x-cloak class="max-w-full mx-auto bg-white p-12 shadow-sm border border-gray-200 rounded-lg text-center">
        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
        </svg>
        <p class="mt-4 text-gray-600 font-medium">Tidak ada data laporan harian untuk unit kerja pada periode yang dipilih.</p>
    </div>

    <template x-for="(unitReport, unitIdx) in renderUnits" :key="'unit-report-' + (unitReport.unit_kerja_id || unitIdx)">
    <div class="max-w-full mx-auto bg-white p-6 md:p-8 shadow-xl border border-gray-200 print-container"
        :class="unitIdx < renderUnits.length - 1 ? 'print-page-break mb-10' : ''">

        <!-- Header dengan Logo -->
        <div class="report-header border-b-2 border-gray-800 pb-4 mb-6">
            <div class="flex items-start justify-between gap-4 md:gap-6 mb-3">
                <!-- Logo Kiri -->
                <div class="w-32 h-32 flex-shrink-0">
                    <img src="{{ asset('images/assets/logo-rs.webp') }}"
                        alt="Logo RS Citra Husada Jember" class="w-full h-full object-contain">
                </div>

                <!-- Text Content -->
                <div class="flex-1 text-center">
                    <h1 class="text-lg md:text-xl font-bold text-gray-900 mb-1" style="letter-spacing: 1px;">RUMAH SAKIT CITRA HUSADA JEMBER</h1>
                    <div class="text-xs text-gray-600 mb-2" style="letter-spacing: 0.5px;">Jl. Teratai No. 22, Kab. Jember, Provinsi Jawa Timur</div>
                    <div class="text-xs text-gray-600 mb-2" style="letter-spacing: 0.5px;">Telp. (0331) 486200 | Fax. (0331) 427088</div>
                    <div class="h-px bg-gray-400 my-2"></div>
                    <h2 class="text-sm md:text-base font-bold text-gray-800 uppercase" style="letter-spacing: 1.5px;" x-text="tableTitle"></h2>
                    <div class="text-xs text-gray-600 mt-1" style="letter-spacing: 0.5px;">Sistem Informasi Indikator Mutu (SI-IMUT)</div>
                </div>

                <!-- Logo Kanan -->
                <div class="w-14 h-14 md:w-16 md:h-16 mr-5 mt-4">
                    <x-logo-report />
                </div>
            </div>

            <!-- Document Info Bar -->
            <div class="bg-gray-100 border border-gray-300 rounded px-3 md:px-4 py-2 flex flex-wrap justify-between items-center text-xs gap-2">
                <div><span class="font-semibold text-gray-700">Unit Kerja:</span> <span class="text-gray-600" x-text="(unitReport.metadata && unitReport.metadata.unit_kerja) || unitReport.unit_kerja_name || '-'"></span></div>
                <div><span class="font-semibold text-gray-700">Periode:</span> <span class="text-gray-600" x-text="(unitReport.metadata && unitReport.metadata.period_label) || metadata.period_label || '-'"></span></div>
                <div><span class="font-semibold text-gray-700">Tanggal Cetak:</span> <span class="text-gray-600" x-text="new Date().toLocaleDateString('id-ID', {day: '2-digit', month: 'long', year: 'numeric'})"></span></div>
            </div>
        </div>

        <!-- Legend Panel - Professional Design -->
        <div x-show="!loading && !error && showLegend && tableConfig.legend" class="mb-4">
            <div class="legend-container rounded-lg border border-sky-200 overflow-hidden">
                <!-- Legend Header -->
                <div class="legend-header px-6 py-2 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M9 2a1 1 0 000 2h2a1 1 0 100-2H9z"></path>
                            <path fill-rule="evenodd" d="M4 5a2 2 0 012-2 1 1 0 000-2A4 4 0 000 5v10a4 4 0 004 4h12a4 4 0 004-4V5a4 4 0 00-4-4 1 1 0 000 2 2 2 0 012 2v10a2 2 0 01-2 2H4a2 2 0 01-2-2V5z" clip-rule="evenodd"></path>
                        </svg>
                        <h3 class="text-lg font-bold">LEGENDA KODE FIELD</h3>
                    </div>
                    <div class="text-sm font-medium opacity-90">Panduan Interpretasi Data</div>
                </div>

                <!-- Field Groups -->
                <div class="p-2">
                    <div class="grid grid-cols-3 gap-6">
                        <template x-for="(legend, fieldKey) in tableConfig.legend" :key="'legend-' + unitIdx + '-' + fieldKey">
                            <div class="legend-field-group rounded-lg p-3">
                                <!-- Field Title -->
                                <div class="mb-3 pb-2 border-b-2 border-blue-300">
                                    <h4 class="text-sm font-bold text-slate-900" x-text="legend.field_label"></h4>
                                </div>

                                <!-- Options List -->
                                <div class="space-y-2">
                                    <template x-for="(option, index) in legend.options" :key="'option-' + index">
                                        <div class="flex items-start gap-3">
                                            <span class="inline-block min-w-max legend-code px-2 py-1 bg-blue-100 text-blue-800 rounded text-xs font-mono border border-blue-300" x-text="option.code"></span>
                                            <span class="text-xs text-slate-700 mt-1" x-text="option.label"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- Dynamic Table -->
        <div x-show="!loading && !error && unitReport.tableData && unitReport.tableData.length > 0" class="rounded-lg shadow-sm border border-gray-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-sm">
                    <!-- Table Header -->
                    <thead>
                        <!-- Row 1: Parent Headers -->
                        <tr class="bg-blue-700">
                            <template x-for="(header, index) in tableConfig.headers" :key="'parent-' + unitIdx + '-' + index">
                                <template x-if="isColumnVisible(header)">
                                    <th :colspan="header.children ? visibleChildCount(header) : 1"
                                        :rowspan="header.children ? 1 : (hasMultiLevelHeaders ? 2 : 1)"
                                        class="border border-gray-300 px-2 py-2 text-center font-semibold text-white text-xs"
                                        :class="header.bgColor || 'bg-blue-700'"
                                        :style="header.width ? 'width: ' + header.width : ''"
                                        x-text="header.label">
                                    </th>
                                </template>
                            </template>
                        </tr>

                        <!-- Row 2: Child Headers (only if multi-level) -->
                        <template x-if="hasMultiLevelHeaders">
                            <tr class="bg-blue-600">
                                <!-- Render flat child headers array - no nested loops to avoid browser reflow -->
                                <template x-for="(child, idx) in flatChildHeaders" :key="'child-' + unitIdx + '-' + idx">
                                    <template x-if="displayColumns.includes(child.key)">
                                        <th class="border border-gray-300 px-2 py-1.5 text-center text-xs font-semibold text-white"
                                            :class="child.bgColor || 'bg-blue-600'"
                                            :style="child.width ? 'width: ' + child.width : ''"
                                            :title="child.parent_label + ' → ' + child.label + ' (Key: ' + child.key + ')'"
                                            x-text="useFullLabels && child.full_label ? child.full_label : child.label">
                                        </th>
                                    </template>
                                </template>
                            </tr>
                        </template>
                    </thead>

                    <!-- Table Body -->
                    <tbody>
                        <template x-for="(row, rowIndex) in unitReport.tableData" :key="'row-' + unitIdx + '-' + rowIndex">
                            <tr class="hover:bg-gray-50 transition"
                                :class="(!isMultiUnit && isRowUnconfirmed(rowIndex)) ? 'bg-amber-50/90' : (rowIndex % 2 === 0 ? 'bg-white' : 'bg-gray-50')"
                                :title="(!isMultiUnit && isRowUnconfirmed(rowIndex)) ? 'Data baru / berubah setelah TTD terakhir — belum dikonfirmasi' : ''">
                                <template x-for="(column, colIndex) in displayColumns" :key="'cell-' + unitIdx + '-' + rowIndex + '-' + colIndex">
                                    <td class="border border-gray-300 px-2 py-1.5 text-xs"
                                        :class="getCellAlignment(column, row[column])"
                                        :style="getColumnWidth(column)">
                                        <span x-html="formatCellValue(row[column], column, row)"></span>
                                        <template x-if="!isMultiUnit && colIndex === 0 && isRowUnconfirmed(rowIndex)">
                                            <span class="ml-1 inline-block px-1.5 py-0.5 text-[10px] font-semibold rounded bg-amber-200 text-amber-900">Baru/Diubah</span>
                                        </template>
                                    </td>
                                </template>
                            </tr>
                        </template>
                    </tbody>

                    <!-- Summary Row -->
                    <tfoot x-show="unitReport.summary && unitReport.summary.total_entries > 0">
                        <tr class="bg-slate-100 border-t border-slate-300">
                            <td :colspan="displayColumns.length" class="border border-slate-300 px-4 py-3 text-sm">
                                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                                    <!-- Total Data Section -->
                                    <div class="flex items-center gap-3">
                                        <div>
                                            <span class="text-slate-600 font-medium text-xs uppercase tracking-wide">Total Entri Data</span>
                                            <span class="text-slate-900 font-bold text-lg ml-2" x-text="unitReport.summary.total_entries"></span>
                                        </div>
                                    </div>

                                    <!-- Compliance Data Section -->
                                    <div x-show="unitReport.summary.compliance_entries !== undefined" class="flex items-center gap-3">
                                        <div>
                                            <span class="text-slate-600 font-medium text-xs uppercase tracking-wide">Jumlah Data Sesuai/Patuh</span>
                                            <span class="font-bold text-lg ml-2 text-green-700" x-text="unitReport.summary.compliance_entries"></span>
                                            <span class="text-xs text-slate-500 ml-2">
                                                (<span class="text-green-600 font-semibold" x-text="unitReport.summary.compliance_entries"></span> sesuai,
                                                <span class="text-red-600 font-semibold" x-text="unitReport.summary.non_compliance_entries"></span> tidak sesuai,
                                                dari <span class="text-slate-700 font-semibold" x-text="unitReport.summary.total_entries"></span> total)
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- No Data State -->
        <div x-show="!loading && !error && (!unitReport.tableData || unitReport.tableData.length === 0)" class="rounded-lg shadow-sm border border-gray-200 p-12 text-center">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
            </svg>
            <p class="mt-4 text-gray-600">Tidak ada data untuk periode yang dipilih</p>
        </div>

        <!-- Validation Formula & Analysis Section -->
        <div x-show="!loading && !error" class="mt-8">

            <!-- Validation Formula -->
            <div class="border border-gray-300 p-6 mb-6">
                <div class="text-center">
                    <div class="text-sm font-semibold text-gray-800 mb-4">RUMUS VALIDASI</div>

                    <!-- Main Formula -->
                    <div class="my-3 text-base">
                        $$\text{VALIDASI} = \frac{\sum \text{YANG VALID}}{\sum \text{YANG TERVALIDASI}} \times 100\%$$
                    </div>

                    <!-- Calculation Result -->
                    <div class="mt-3 text-sm text-gray-700">
                        VALIDASI = <span x-text="unitReport.summary.valid_entries || 0"></span>/<span x-text="unitReport.summary.validated_entries || 0"></span> X 100% = <span class="font-semibold" x-text="unitReport.summary.validated_entries > 0 ? ((unitReport.summary.valid_entries / unitReport.summary.validated_entries) * 100).toFixed(2) + '%' : 'N/A'"></span>
                    </div>

                    <!-- Interpretation -->
                    <div class="text-center text-sm text-gray-700 mt-1">
                        Dari <span class="font-semibold" x-text="unitReport.summary.validated_entries || 0"></span> data yang telah divalidasi, sebanyak <span class="font-semibold" x-text="unitReport.summary.valid_entries || 0"></span> data menunjukkan hasil yang valid dengan tingkat validasi <span class="font-semibold" x-text="unitReport.summary.validated_entries > 0 ? ((unitReport.summary.valid_entries / unitReport.summary.validated_entries) * 100).toFixed(2) + '%' : 'N/A'"></span>
                    </div>
                </div>
            </div>

            <!-- Analysis & Recommendation Table -->
            <div class="border border-gray-300 overflow-hidden">
                <table class="w-full border-collapse text-sm">
                    <tbody>
                        <!-- Analysis Row -->
                        <tr class="border-b border-gray-300">
                            <td class="border-r border-gray-300 px-4 py-3 font-semibold text-gray-800 bg-gray-100" style="width: 120px; vertical-align: top;">
                                Analisis
                            </td>
                            <td class="px-4 py-3 text-gray-800">
                                <div x-show="unitReport.analysis && unitReport.analysis.trim() !== ''" x-text="unitReport.analysis"></div>
                                <div x-show="!unitReport.analysis && unitReport.summary.total_entries > 0" x-text="getAnalysisText(unitReport)"></div>
                                <div x-show="!unitReport.analysis && (!unitReport.summary || unitReport.summary.total_entries === 0)">
                                    Tidak ada data untuk periode yang dipilih.
                                </div>
                            </td>
                        </tr>

                        <!-- Recommendation Row -->
                        <tr>
                            <td class="border-r border-gray-300 px-4 py-3 font-semibold text-gray-800 bg-gray-100" style="width: 120px; vertical-align: top;">
                                Rekomendasi
                            </td>
                            <td class="px-4 py-3 text-gray-800">
                                <div x-show="unitReport.recommendations && unitReport.recommendations.trim() !== ''" x-text="unitReport.recommendations"></div>
                                <div x-show="!unitReport.recommendations" x-text="getRecommendationText(unitReport)"></div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

        </div>

        <!-- Footer & Signature -->
        <x-report-footer-data-collector-alpine
            :leftUsersAlpine="'unitReport.usersByUnit.pengumpul_data'"
            :leftDigitalSigAlpine="'signature.pengumpul_data'"
            :rightUsersAlpine="'unitReport.usersByUnit.validator'"
            :rightDigitalSigAlpine="'signature.validator'"
            :marginTop="'mt-8'" />
    </div>
    </template>

    <script>
        function dynamicTable() {
            return {
                loading: true,
                error: false,
                errorMessage: '',
                tableTitle: 'Data Laporan Harian',
                tableDescription: '',
                tableConfig: {
                    headers: []
                },
                hasMultiLevelHeaders: false,
                tableData: [],
                displayColumns: [],
                flatChildHeaders: [], // Flatten array of {label, key, parent, bgColor, width, full_label}
                metadata: {},
                summary: {},
                analysis: '',
                recommendations: '',
                userData: null,
                usersByUnit: {},
                isMultiUnit: false,
                unitsReport: [],
                signing: false,
                signError: '',
                signature: {
                    pengumpul_data: { status: 'unsigned', can_sign: false, assigned_name: null, has_new_or_changed_data: false, tracking_code: null, ttd_image_data_uri: null },
                    validator: { status: 'unsigned', can_sign: false, assigned_name: null, has_new_or_changed_data: false, tracking_code: null, ttd_image_data_uri: null },
                    can_print: false,
                    unconfirmed_indices: [],
                },

                get renderUnits() {
                    if (this.isMultiUnit) {
                        return this.unitsReport || [];
                    }

                    return [{
                        unit_kerja_id: this.metadata?.unit_kerja_id || 0,
                        unit_kerja_name: this.metadata?.unit_kerja || '-',
                        tableData: this.tableData || [],
                        metadata: this.metadata || {},
                        summary: this.summary || {},
                        analysis: this.analysis || '',
                        recommendations: this.recommendations || '',
                        usersByUnit: this.usersByUnit || { pengumpul_data: [], validator: [] },
                    }];
                },
                // state for controlling column visibility
                allColumns: [], // array of { key, label, parent_label?, full_label? }
                showColumns: {}, // map key -> boolean

                // dropdown for mutually-exclusive display modes (radio buttons)
                displayMode: 'full', // '', 'legend', 'full'

                showLegend: false,
                useFullLabels: false,
                printOrientation: 'landscape',

                async init() {
                    // react to radio button changes
                    this.$watch('displayMode', value => {
                        this.showLegend = value === 'legend';
                        this.useFullLabels = value === 'full';
                    });

                    // ensure watchers pick up initial value
                    this.showLegend = this.displayMode === 'legend';
                    this.useFullLabels = this.displayMode === 'full';

                    await this.fetchData();

                    window.addEventListener('keydown', (e) => {
                        if (!this.isMultiUnit && !this.signature.can_print && (e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'p') {
                            e.preventDefault();
                            alert('Cetak terkunci: silakan tandatangani laporan terlebih dahulu melalui popup PIN 6 digit.');
                        }
                    });
                },

                getUrlParams() {
                    const params = new URLSearchParams(window.location.search);
                    const result = {
                        form_template_id: params.get('form_template_id'),
                        unit_kerja_id: params.get('unit_kerja_id'),
                        unit_kerja_ids: params.get('unit_kerja_ids'),
                        all_units: params.get('all_units'),
                        include_empty: params.get('include_empty'),
                        imut_profile_id: params.get('imut_profile_id'),
                        period: params.get('period') || new Date().toISOString().slice(0, 7),
                    };

                    const arrayUnitIds = params.getAll('unit_kerja_ids[]');
                    if (arrayUnitIds && arrayUnitIds.length > 0 && !result.unit_kerja_ids) {
                        result.unit_kerja_ids = arrayUnitIds.join(',');
                    }

                    return result;
                },

                async fetchData() {
                    this.loading = true;
                    this.error = false;
                    this.errorMessage = '';

                    try {
                        const params = this.getUrlParams();

                        // Remove null/undefined values from params
                        const cleanParams = Object.fromEntries(
                            Object.entries(params).filter(([_, v]) => v != null && v !== '')
                        );

                        const queryString = new URLSearchParams(cleanParams).toString();
                        const url = '{{ route("api.table-data") }}' + (queryString ? '?' + queryString : '');

                        const response = await fetch(url);

                        if (!response.ok) {
                            if (response.status === 401) {
                                throw new Error('Sesi Anda telah berakhir. Silakan login kembali.');
                            }
                            throw new Error('Error loading data (HTTP ' + response.status + ')');
                        }

                        const jsonData = await response.json();

                        // Set metadata
                        this.isMultiUnit = Boolean(jsonData.isMultiUnit);
                        this.unitsReport = jsonData.unitsReport || [];
                        this.metadata = jsonData.metadata || {};
                        this.summary = jsonData.summary || {};
                        this.analysis = jsonData.analysis || '';
                        this.recommendations = jsonData.recommendations || '';
                        this.userData = jsonData.user || null;
                        this.usersByUnit = jsonData.usersByUnit || {};

                        // Set table config
                        if (jsonData.tableConfig && jsonData.tableConfig.headers) {
                            this.tableConfig = jsonData.tableConfig;
                            this.hasMultiLevelHeaders = jsonData.tableConfig.headers.some(h => h.children && h.children.length > 0);
                            this.updateAllColumns(); // compute allColumns + default showColumns
                            this.calculateDisplayColumns();
                            this.buildFlatChildHeaders(); // Build flat array untuk row 2
                        } else {
                            this.tableConfig = {
                                headers: []
                            };
                            this.hasMultiLevelHeaders = false;
                            this.displayColumns = [];
                            this.allColumns = [];
                            this.showColumns = {};
                        }

                        // Set table data
                        this.tableData = jsonData.tableData || [];

                        // Auto-detect columns if no config but have data
                        if (this.displayColumns.length === 0) {
                            const sampleRows = this.isMultiUnit
                                ? ((this.unitsReport.find(u => u.tableData && u.tableData.length > 0) || {}).tableData || [])
                                : this.tableData;
                            if (sampleRows.length > 0) {
                                this.displayColumns = Object.keys(sampleRows[0]);
                            }
                        }

                        // Set title and description
                        this.tableTitle = jsonData.tableTitle || 'Data Laporan Harian';
                        this.tableDescription = jsonData.tableDescription || '';

                        // Set digital signature status & update print lock
                        if (jsonData.signature) {
                            this.signature = jsonData.signature;
                            this.$nextTick(() => this.renderSignatureQr());
                        }
                        document.body.classList.toggle('siimut-table-print-locked', !this.isMultiUnit && !this.signature.can_print);

                        console.log('✓ Data loaded:', {
                            title: this.tableTitle,
                            rows: this.tableData.length,
                            columns: this.displayColumns.length,
                            multiLevel: this.hasMultiLevelHeaders
                        });

                        // Log EXACT headers structure untuk debug visual mismatch
                        console.log('🔍 Headers structure detail:', this.tableConfig.headers.map((h, idx) => ({
                            index: idx,
                            label: h.label,
                            key: h.key || 'N/A',
                            children_count: (h.children || []).length,
                            children_labels: (h.children || []).map(c => c.label).join(', '),
                            children_keys: (h.children || []).map(c => c.key).join(', '),
                        })));

                        // Log displayColumns urutan
                        console.log('📊 displayColumns order:', this.displayColumns);

                    } catch (error) {
                        console.error('✗ Error:', error);
                        this.error = true;
                        this.errorMessage = error.message;
                    } finally {
                        this.loading = false;
                        // Re-render KaTeX formulas after data loaded
                        setTimeout(() => {
                            if (typeof renderMathInElement !== 'undefined') {
                                renderMathInElement(document.body, {
                                    delimiters: [{
                                            left: '$$',
                                            right: '$$',
                                            display: true
                                        },
                                        {
                                            left: '$',
                                            right: '$',
                                            display: false
                                        }
                                    ]
                                });
                            }
                        }, 100);
                    }
                },

                // rebuild `displayColumns` array based on visibility toggles
                calculateDisplayColumns() {
                    this.displayColumns = [];
                    if (!this.tableConfig || !this.tableConfig.headers) return;

                    this.tableConfig.headers.forEach(header => {
                        if (header.children && Array.isArray(header.children)) {
                            header.children.forEach(child => {
                                if (this.showColumns[child.key]) {
                                    this.displayColumns.push(child.key);
                                }
                            });
                        } else if (header.key) {
                            if (this.showColumns[header.key]) {
                                this.displayColumns.push(header.key);
                            }
                        }
                    });
                },

                buildFlatChildHeaders() {
                    this.flatChildHeaders = [];
                    if (!this.tableConfig || !this.tableConfig.headers) return;

                    // Loop semua headers dan flatten children-nya ke single array
                    // (visibility filtering done later in template)
                    this.tableConfig.headers.forEach(header => {
                        if (header.children && Array.isArray(header.children)) {
                            header.children.forEach(child => {
                                this.flatChildHeaders.push({
                                    label: child.label,
                                    full_label: child.full_label,
                                    key: child.key,
                                    parent_label: header.label,
                                    bgColor: child.bgColor || 'bg-blue-600',
                                    width: child.width,
                                });
                            });
                        }
                    });

                    console.log('📋 Flat child headers count:', this.flatChildHeaders.length);
                    console.log('📋 Flat child headers:', this.flatChildHeaders.map(c => c.label).join(', '));
                },

                getHeaderConfig(columnKey) {
                    if (!this.tableConfig || !this.tableConfig.headers) return {};

                    for (let header of this.tableConfig.headers) {
                        if (header.key === columnKey) return header;
                        if (header.children) {
                            for (let child of header.children) {
                                if (child.key === columnKey) return child;
                            }
                        }
                    }
                    return {};
                },

                // generate list of all individual columns and ensure showColumns defaults
                updateAllColumns() {
                    this.allColumns = [];
                    if (!this.tableConfig || !this.tableConfig.headers) return;

                    this.tableConfig.headers.forEach(header => {
                        if (header.children && Array.isArray(header.children)) {
                            header.children.forEach(child => {
                                this.allColumns.push({
                                    key: child.key,
                                    label: child.label,
                                    full_label: child.full_label,
                                    parent_label: header.label
                                });
                                if (this.showColumns[child.key] === undefined) {
                                    this.showColumns[child.key] = true;
                                }
                            });
                        } else if (header.key) {
                            this.allColumns.push({
                                key: header.key,
                                label: header.label,
                                full_label: header.full_label
                            });
                            if (this.showColumns[header.key] === undefined) {
                                this.showColumns[header.key] = true;
                            }
                        }
                    });
                },

                // visibility helper used in templates
                isColumnVisible(header) {
                    if (header.children && Array.isArray(header.children)) {
                        return header.children.some(child => this.showColumns[child.key]);
                    }
                    if (header.key) {
                        return this.showColumns[header.key];
                    }
                    return false;
                },

                visibleChildCount(header) {
                    if (!header.children) return 0;
                    return header.children.filter(child => this.showColumns[child.key]).length;
                },

                getCellAlignment(column, value) {
                    const config = this.getHeaderConfig(column);
                    if (config.align) return 'text-' + config.align;

                    if (typeof value === 'number') return 'text-center';

                    const centerColumns = ['no', 'id', 'status', 'score', 'skor'];
                    if (centerColumns.some(col => column.toLowerCase().includes(col))) {
                        return 'text-center';
                    }

                    return 'text-left';
                },

                isRowUnconfirmed(rowIndex) {
                    return Array.isArray(this.signature.unconfirmed_indices) && this.signature.unconfirmed_indices.includes(rowIndex);
                },

                renderSignatureQr() {
                    if (typeof QRCode === 'undefined') return;
                    const leftCanvas = document.getElementById('nexaid-qr-left');
                    const leftUrl = this.signature?.pengumpul_data?.verify_url_initial || this.signature?.pengumpul_data?.verify_url;
                    if (leftCanvas && leftUrl) {
                        QRCode.toCanvas(leftCanvas, leftUrl, { width: 52, margin: 1 }, () => {});
                    }
                    const rightCanvas = document.getElementById('nexaid-qr-right');
                    const rightUrl = this.signature?.validator?.verify_url_initial || this.signature?.validator?.verify_url;
                    if (rightCanvas && rightUrl) {
                        QRCode.toCanvas(rightCanvas, rightUrl, { width: 52, margin: 1 }, () => {});
                    }
                },

                async clearTableSignature(signatoryRole) {
                    const label = signatoryRole === 'validator' ? 'Validator' : 'Pengumpul Data';
                    if (!confirm(`Hapus / bersihkan tanda tangan ${label} pada laporan periode ini?`)) {
                        return;
                    }
                    const params = this.getUrlParams();
                    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    this.signError = '';
                    this.signing = true;
                    try {
                        const res = await fetch('{{ route("table-view.signature.clear") }}', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': csrf,
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({
                                form_template_id: Number(params.form_template_id),
                                unit_kerja_id: Number(params.unit_kerja_id),
                                period: params.period,
                                signatory_role: signatoryRole,
                            }),
                        });
                        const data = await res.json();
                        if (!res.ok) {
                            throw new Error(data.message || 'Gagal membersihkan tanda tangan.');
                        }
                        await this.fetchData();
                    } catch (err) {
                        this.signError = err instanceof Error ? err.message : 'Gagal membersihkan tanda tangan.';
                    } finally {
                        this.signing = false;
                    }
                },

                async signTableReport(signatoryRole = 'pengumpul_data', confirmNewData = false) {
                    const params = this.getUrlParams();
                    if (!params.form_template_id || !params.unit_kerja_id) {
                        this.signError = 'Parameter template dan unit kerja tidak lengkap.';
                        return;
                    }

                    this.signError = '';
                    this.signing = true;
                    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

                    try {
                        const reqRes = await fetch('{{ route("table-view.signature.request") }}', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': csrf,
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({
                                form_template_id: Number(params.form_template_id),
                                unit_kerja_id: Number(params.unit_kerja_id),
                                period: params.period,
                                signatory_role: signatoryRole,
                                confirm_new_data: Boolean(confirmNewData),
                            }),
                        });

                        const reqData = await reqRes.json();
                        if (!reqRes.ok) {
                            throw new Error(reqData.message || 'Gagal membuat permintaan tanda tangan.');
                        }

                        const targetUrl = new URL(reqData.sign_url);
                        targetUrl.searchParams.set('mode', 'popup');
                        targetUrl.searchParams.set('nonce', reqData.nonce);

                        const expectedOrigin = targetUrl.origin;
                        const w = 460, h = 640;
                        const left = Math.max(0, Math.round(window.screenX + (window.outerWidth - w) / 2));
                        const top = Math.max(0, Math.round(window.screenY + (window.outerHeight - h) / 2));
                        const popup = window.open(
                            targetUrl.toString(),
                            'nexaid_signature_popup',
                            `width=${w},height=${h},left=${left},top=${top},resizable=yes,scrollbars=yes`
                        );

                        if (!popup) {
                            throw new Error('Popup diblokir browser. Izinkan popup untuk situs ini lalu coba lagi.');
                        }

                        await new Promise((resolve, reject) => {
                            let settled = false;
                            const cleanup = () => {
                                window.removeEventListener('message', onMessage);
                                window.clearInterval(timer);
                            };

                            const onMessage = async (event) => {
                                if (event.origin !== expectedOrigin) return;
                                const data = event.data;
                                if (!data || data.source !== 'nexaid-signature' || data.nonce !== reqData.nonce) return;

                                settled = true;
                                cleanup();

                                if (data.type === 'signed') {
                                    try {
                                        const confirmRes = await fetch('{{ route("table-view.signature.confirm") }}', {
                                            method: 'POST',
                                            headers: {
                                                'X-CSRF-TOKEN': csrf,
                                                'Content-Type': 'application/json',
                                                'Accept': 'application/json',
                                            },
                                            body: JSON.stringify({
                                                form_template_id: Number(params.form_template_id),
                                                unit_kerja_id: Number(params.unit_kerja_id),
                                                period: params.period,
                                                signatory_role: signatoryRole,
                                            }),
                                        });
                                        const confirmData = await confirmRes.json();
                                        if (!confirmRes.ok) {
                                            throw new Error(confirmData.message || 'Gagal mengonfirmasi receipt TTD.');
                                        }
                                        await this.fetchData();
                                        resolve();
                                    } catch (err) {
                                        reject(err);
                                    }
                                } else if (data.type === 'rejected') {
                                    reject(new Error('Permintaan tanda tangan ditolak oleh pengguna.'));
                                } else {
                                    resolve();
                                }
                            };

                            window.addEventListener('message', onMessage);

                            const timer = window.setInterval(() => {
                                if (popup.closed) {
                                    cleanup();
                                    if (!settled) resolve();
                                }
                            }, 400);
                        });
                    } catch (err) {
                        this.signError = err instanceof Error ? err.message : 'Terjadi kesalahan saat menandatangani.';
                    } finally {
                        this.signing = false;
                    }
                },

                handlePrint() {
                    if (!this.isMultiUnit && !this.signature.can_print) {
                        alert('Cetak terkunci: silakan tandatangani laporan terlebih dahulu melalui popup PIN 6 digit.');
                        return;
                    }
                    // Create style element for page orientation
                    let printStyle = document.getElementById('print-orientation-style');
                    if (printStyle) {
                        printStyle.remove();
                    }

                    printStyle = document.createElement('style');
                    printStyle.id = 'print-orientation-style';

                    if (this.printOrientation === 'landscape') {
                        printStyle.textContent = '@page { size: A4 landscape; margin: 1cm; }';
                        document.body.classList.add('print-landscape');
                        document.body.classList.remove('print-portrait');
                    } else {
                        printStyle.textContent = '@page { size: A4 portrait; margin: 1cm; }';
                        document.body.classList.add('print-portrait');
                        document.body.classList.remove('print-landscape');
                    }

                    document.head.appendChild(printStyle);

                    // Re-render KaTeX before printing
                    if (typeof renderMathInElement !== 'undefined') {
                        renderMathInElement(document.body, {
                            delimiters: [{
                                    left: '$$',
                                    right: '$$',
                                    display: true
                                },
                                {
                                    left: '$',
                                    right: '$',
                                    display: false
                                }
                            ]
                        });
                    }

                    // Trigger print dialog
                    setTimeout(() => {
                        window.print();
                    }, 300);
                },

                getColumnWidth(column) {
                    const config = this.getHeaderConfig(column);
                    if (config.width) return 'width: ' + config.width + '; min-width: ' + config.width;
                    return '';
                },

                formatCellValue(value, column, rowData = {}) {
                    const config = this.getHeaderConfig(column);

                    // Handle null/undefined
                    if (value === null || value === undefined || value === '') {
                        return '<span class="text-gray-400">-</span>';
                    }

                    // Format based on config
                    if (config.format) {
                        switch (config.format) {
                            case 'checkbox':
                                if (value === 1 || value === true || value === '1') {
                                    return '<span class="cell-check checked">✓</span>';
                                } else {
                                    return '<span class="cell-check unchecked">✗</span>';
                                }

                            case 'field_code':
                                // Render field code (A1, A2, A3) dengan visual indicator
                                if (value === 0 || value === false || value === '0') {
                                    return '<span class="inline-block w-6 h-6 bg-gray-100 text-gray-500 border border-gray-300 rounded text-center leading-6 font-medium text-xs" title="Tidak dipilih">-</span>';
                                } else {
                                    // value adalah kode seperti "A1", "A2", "B1", dll
                                    return '<span class="inline-block px-1.5 py-0.5 bg-green-100 text-green-800 border border-green-300 rounded text-center leading-5 font-mono font-bold text-xs" title="Dipilih: ' + value + '">' + value + '</span>';
                                }

                            case 'numeric_code':
                                const numericValue = parseInt(value);
                                if (numericValue === 1) {
                                    return '<span class="inline-block w-6 h-6 bg-green-100 text-green-800 border border-green-300 rounded text-center leading-6 font-medium text-xs" title="Dipilih">1</span>';
                                } else {
                                    return '<span class="inline-block w-6 h-6 bg-gray-100 text-gray-500 border border-gray-300 rounded text-center leading-6 font-medium text-xs" title="Tidak dipilih">0</span>';
                                }

                            case 'percentage':
                                const numVal = parseFloat(value);
                                if (isNaN(numVal)) return '<span class="text-gray-400">-</span>';
                                const color = numVal >= 80 ? 'text-green-600' : 'text-red-600';
                                return '<span class="font-semibold ' + color + '">' + numVal.toFixed(0) + '%</span>';

                            case 'date':
                                try {
                                    const date = new Date(value);
                                    if (!isNaN(date.getTime())) {
                                        return date.toLocaleDateString('id-ID', {
                                            day: '2-digit',
                                            month: 'short',
                                            year: 'numeric'
                                        });
                                    }
                                } catch (e) {}
                                return value;

                            case 'boolean':
                                if (value === true || value === 1 || value === '1' || value === 'true') {
                                    return '<span class="cell-check checked">✓</span>';
                                }
                                return '<span class="cell-check unchecked">✗</span>';

                            case 'number':
                                return parseFloat(value).toLocaleString('id-ID');
                        }
                    }

                    // Auto-detect: Boolean values (0/1)
                    if ((value === 0 || value === 1) && column.includes('_')) {
                        if (value === 1) {
                            return '<span class="cell-check checked">✓</span>';
                        }
                        return '<span class="cell-check unchecked">✗</span>';
                    }

                    // Auto-detect: Date
                    if (typeof value === 'string' && /^\d{4}-\d{2}-\d{2}/.test(value)) {
                        try {
                            const date = new Date(value);
                            if (!isNaN(date.getTime())) {
                                return date.toLocaleDateString('id-ID', {
                                    day: '2-digit',
                                    month: 'short',
                                    year: 'numeric'
                                });
                            }
                        } catch (e) {}
                    }

                    // Auto-detect: Status kepatuhan
                    if (column === 'status_kepatuhan') {
                        const lower = value.toString().toLowerCase();
                        if (lower === 'patuh' || lower === 'ya' || lower === 'sesuai') {
                            return '<span class="px-2 py-0.5 bg-green-100 text-green-800 rounded text-xs font-medium">✓ ' + value + '</span>';
                        }
                        return '<span class="px-2 py-0.5 bg-red-100 text-red-800 rounded text-xs font-medium">✗ ' + value + '</span>';
                    }

                    return value;
                },

                getAnalysisText(unitReport = null) {
                    const summary = unitReport?.summary || this.summary || {};
                    const metadata = unitReport?.metadata || this.metadata || {};
                    if (!summary.total_entries) {
                        return 'Tidak ada data untuk periode yang dipilih.';
                    }
                    const compliance = summary.validation_compliance !== undefined ? summary.validation_compliance + '%' : '0%';
                    const period = metadata.period_label || 'periode ini';
                    return `Capaian indikator pada bulan ${period} sebesar ${compliance}.`;
                },

                getRecommendationText(unitReport = null) {
                    const summary = unitReport?.summary || this.summary || {};
                    if (!summary.total_entries) {
                        return 'Tidak ada rekomendasi - data kosong';
                    }

                    const compliance = summary.validation_compliance || 0;

                    if (compliance >= 80) {
                        return 'Pertahankan kepatuhan pengisian dan pelaporan indikator mutu sesuai standar.';
                    } else if (compliance > 0) {
                        return 'Perlu peningkatan monitoring dan evaluasi kepatuhan pengisian indikator mutu agar mencapai standar.';
                    } else {
                        return 'Tidak ada rekomendasi - data kosong';
                    }
                }
            }
        }
    </script>
</body>

</html>