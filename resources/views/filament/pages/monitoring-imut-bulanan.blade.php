<x-filament-panels::page>
    <div class="space-y-6" wire:init="loadInitialData">
        {{-- Header & Period Controls --}}
        <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-gray-200 dark:border-slate-700 p-5">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="inline-flex items-center rounded-md bg-primary-50 dark:bg-primary-500/10 px-2.5 py-1 text-xs font-semibold text-primary-700 dark:text-primary-300">
                            Periode Monitoring
                        </span>
                        <span class="text-xs text-gray-500 dark:text-gray-400">
                            Indikator Harian (Laporan Harian Unit)
                        </span>
                    </div>
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white">
                        {{ $periodLabel }}
                    </h2>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="inline-flex items-center rounded-lg bg-gray-100 dark:bg-slate-900/60 p-1 gap-1">
                        <button type="button" wire:click="previousMonth"
                            class="inline-flex items-center gap-1 rounded-md px-3 py-1.5 text-xs font-medium text-gray-700 dark:text-gray-200 hover:bg-white dark:hover:bg-slate-700 transition">
                            <x-heroicon-m-chevron-left class="w-4 h-4" />
                            <span>Sebelumnya</span>
                        </button>
                        <button type="button" wire:click="currentMonth"
                            class="inline-flex items-center rounded-md bg-white dark:bg-slate-700 px-3 py-1.5 text-xs font-semibold text-gray-900 dark:text-white shadow-sm ring-1 ring-gray-200 dark:ring-slate-600">
                            Bulan Ini
                        </button>
                        <button type="button" wire:click="nextMonth" @disabled($this->isCurrentOrFutureMonth())
                            class="inline-flex items-center gap-1 rounded-md px-3 py-1.5 text-xs font-medium text-gray-700 dark:text-gray-200 hover:bg-white dark:hover:bg-slate-700 disabled:opacity-40 disabled:cursor-not-allowed transition">
                            <span>Berikutnya</span>
                            <x-heroicon-m-chevron-right class="w-4 h-4" />
                        </button>
                    </div>

                    <input type="month"
                        wire:model.live="selectedMonth"
                        max="{{ now()->format('Y-m') }}"
                        class="rounded-lg border-gray-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500">

                    <x-filament::button wire:click="refreshData" color="gray" size="sm" icon="heroicon-o-arrow-path">
                        Refresh
                    </x-filament::button>
                </div>
            </div>
        </div>

        {{-- KPI Cards --}}
        @if (! $readyToLoad)
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 animate-pulse">
                @for ($i = 0; $i < 4; $i++)
                    <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-gray-200 dark:border-slate-700 p-5">
                        <div class="h-3 w-28 bg-gray-200 dark:bg-slate-700 rounded mb-3"></div>
                        <div class="h-7 w-16 bg-gray-300 dark:bg-slate-600 rounded mb-2"></div>
                        <div class="h-3 w-36 bg-gray-200 dark:bg-slate-700 rounded"></div>
                    </div>
                @endfor
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4" wire:loading.class="opacity-60 transition" wire:target="selectedMonth,previousMonth,currentMonth,nextMonth,refreshData">
                <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-gray-200 dark:border-slate-700 p-5">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Total IMUT Harian</p>
                            <p class="text-2xl font-bold text-gray-900 dark:text-white mt-1">{{ number_format($kpis['total_imut'] ?? 0) }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ number_format($kpis['total_reports'] ?? 0) }} laporan masuk</p>
                        </div>
                        <div class="p-3 rounded-lg bg-primary-50 dark:bg-primary-900/30 text-primary-600 dark:text-primary-400">
                            <x-heroicon-o-chart-bar class="w-6 h-6" />
                        </div>
                    </div>
                </div>

                <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-gray-200 dark:border-slate-700 p-5">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Total Keterkaitan Unit</p>
                            <p class="text-2xl font-bold text-gray-900 dark:text-white mt-1">{{ number_format($kpis['total_unit_links'] ?? 0) }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Akumulasi unit terkait semua IMUT</p>
                        </div>
                        <div class="p-3 rounded-lg bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400">
                            <x-heroicon-o-building-office-2 class="w-6 h-6" />
                        </div>
                    </div>
                </div>

                <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-green-200 dark:border-green-800/50 p-5">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wide text-green-700 dark:text-green-400">Sesuai Standard</p>
                            <p class="text-2xl font-bold text-green-700 dark:text-green-300 mt-1">{{ number_format($kpis['total_compliant_units'] ?? 0) }}</p>
                            <p class="text-xs text-green-600 dark:text-green-400 mt-1">Unit memenuhi target indikator</p>
                        </div>
                        <div class="p-3 rounded-lg bg-green-50 dark:bg-green-900/30 text-green-600 dark:text-green-400">
                            <x-heroicon-o-check-circle class="w-6 h-6" />
                        </div>
                    </div>
                </div>

                <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-red-200 dark:border-red-800/50 p-5">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wide text-red-700 dark:text-red-400">Tidak Sesuai Standard</p>
                            <p class="text-2xl font-bold text-red-700 dark:text-red-300 mt-1">{{ number_format($kpis['total_non_compliant_units'] ?? 0) }}</p>
                            <p class="text-xs text-red-600 dark:text-red-400 mt-1">
                                Termasuk {{ number_format($kpis['total_unreported_units'] ?? 0) }} unit belum input
                            </p>
                        </div>
                        <div class="p-3 rounded-lg bg-red-50 dark:bg-red-900/30 text-red-600 dark:text-red-400">
                            <x-heroicon-o-exclamation-triangle class="w-6 h-6" />
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Filter Bar & IMUT List Table --}}
        <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-gray-200 dark:border-slate-700 overflow-hidden">
            <div class="p-4 border-b border-gray-200 dark:border-slate-700 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <div class="flex flex-col sm:flex-row sm:items-center gap-3 flex-1">
                    <div class="relative w-full sm:w-72">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <x-heroicon-o-magnifying-glass class="w-4 h-4 text-gray-400" />
                        </div>
                        <input type="text"
                            wire:model.live.debounce.300ms="search"
                            placeholder="Cari indikator mutu..."
                            class="block w-full pl-9 pr-3 py-2 text-sm rounded-lg border-gray-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white focus:border-primary-500 focus:ring-primary-500">
                    </div>

                    <select wire:model.live="categoryId"
                        class="text-sm rounded-lg border-gray-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white focus:border-primary-500 focus:ring-primary-500">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $catId => $catName)
                            <option value="{{ $catId }}">{{ $catName }}</option>
                        @endforeach
                    </select>

                    <select wire:model.live="complianceFilter"
                        class="text-sm rounded-lg border-gray-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white focus:border-primary-500 focus:ring-primary-500">
                        <option value="all">Semua Status Kepatuhan</option>
                        <option value="has_non_compliant">Ada Unit Tidak Sesuai Standard</option>
                        <option value="all_compliant">Semua Unit Sesuai Standard</option>
                    </select>
                </div>

                <div class="text-xs text-gray-500 dark:text-gray-400">
                    Menampilkan <span class="font-semibold text-gray-900 dark:text-white">{{ count($pagedItems) }}</span>
                    dari <span class="font-semibold text-gray-900 dark:text-white">{{ $totalItems }}</span> indikator
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left divide-y divide-gray-200 dark:divide-slate-700">
                    <thead class="bg-gray-50 dark:bg-slate-900/50 text-xs uppercase text-gray-600 dark:text-gray-300">
                        <tr>
                            <th class="px-4 py-3 font-semibold w-12 text-center">No</th>
                            <th class="px-4 py-3 font-semibold">Indikator Mutu (IMUT)</th>
                            <th class="px-4 py-3 font-semibold text-center">Standar</th>
                            <th class="px-4 py-3 font-semibold text-center">Unit Terkait</th>
                            <th class="px-4 py-3 font-semibold text-center">Sesuai Standard</th>
                            <th class="px-4 py-3 font-semibold text-center">Tidak Sesuai Standard</th>
                            <th class="px-4 py-3 font-semibold text-center">Total Laporan</th>
                            <th class="px-4 py-3 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-slate-700" wire:loading.class="opacity-50 transition" wire:target="selectedMonth,search,categoryId,complianceFilter,goToPage,previousMonth,currentMonth,nextMonth,refreshData">
                        @if (! $readyToLoad)
                            @for ($s = 0; $s < 6; $s++)
                                <tr class="animate-pulse">
                                    <td class="px-4 py-4 text-center"><div class="h-4 w-5 mx-auto bg-gray-200 dark:bg-slate-700 rounded"></div></td>
                                    <td class="px-4 py-4">
                                        <div class="h-4 w-64 bg-gray-200 dark:bg-slate-700 rounded mb-2"></div>
                                        <div class="h-3 w-32 bg-gray-100 dark:bg-slate-700/70 rounded"></div>
                                    </td>
                                    <td class="px-4 py-4 text-center"><div class="h-5 w-16 mx-auto bg-gray-200 dark:bg-slate-700 rounded-full"></div></td>
                                    <td class="px-4 py-4 text-center"><div class="h-5 w-16 mx-auto bg-gray-200 dark:bg-slate-700 rounded-full"></div></td>
                                    <td class="px-4 py-4 text-center"><div class="h-5 w-16 mx-auto bg-gray-200 dark:bg-slate-700 rounded-full"></div></td>
                                    <td class="px-4 py-4 text-center"><div class="h-5 w-16 mx-auto bg-gray-200 dark:bg-slate-700 rounded-full"></div></td>
                                    <td class="px-4 py-4 text-center"><div class="h-4 w-10 mx-auto bg-gray-200 dark:bg-slate-700 rounded"></div></td>
                                    <td class="px-4 py-4 text-right"><div class="h-7 w-36 ml-auto bg-gray-200 dark:bg-slate-700 rounded-lg"></div></td>
                                </tr>
                            @endfor
                        @else
                            @forelse ($pagedItems as $idx => $item)
                            <tr class="hover:bg-gray-50 dark:hover:bg-slate-700/40 transition">
                                <td class="px-4 py-3.5 text-center text-gray-500 dark:text-gray-400">
                                    {{ (($page - 1) * 15) + $idx + 1 }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="font-semibold text-gray-900 dark:text-white leading-snug">
                                        {{ $item['imut_title'] }}
                                    </div>
                                    <div class="mt-1 flex flex-wrap items-center gap-2 text-xs">
                                        <span class="inline-flex items-center rounded-md bg-slate-100 dark:bg-slate-700 px-2 py-0.5 font-medium text-slate-700 dark:text-slate-300">
                                            {{ $item['category_name'] }}
                                        </span>
                                        <span class="inline-flex items-center rounded-md bg-indigo-50 dark:bg-indigo-500/10 px-2 py-0.5 font-medium text-indigo-700 dark:text-indigo-300">
                                            {{ $item['profile_version'] }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <span class="inline-flex items-center rounded-full bg-blue-50 dark:bg-blue-900/30 px-2.5 py-1 text-xs font-semibold text-blue-700 dark:text-blue-300">
                                        {{ $item['target_label'] }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <span class="inline-flex items-center rounded-full bg-gray-100 dark:bg-slate-700 px-3 py-1 text-xs font-bold text-gray-800 dark:text-gray-200">
                                        {{ number_format($item['total_units']) }} Unit
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <span class="inline-flex items-center rounded-full bg-green-100 dark:bg-green-900/40 px-3 py-1 text-xs font-bold text-green-800 dark:text-green-300">
                                        {{ number_format($item['compliant_units']) }} Unit
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <div class="inline-flex flex-col items-center">
                                        <span class="inline-flex items-center rounded-full {{ $item['non_compliant_units'] > 0 ? 'bg-red-100 dark:bg-red-900/40 text-red-800 dark:text-red-300' : 'bg-gray-100 dark:bg-slate-700 text-gray-600 dark:text-gray-300' }} px-3 py-1 text-xs font-bold">
                                            {{ number_format($item['non_compliant_units']) }} Unit
                                        </span>
                                        @if ($item['unreported_units'] > 0)
                                            <span class="text-[11px] text-amber-600 dark:text-amber-400 mt-1">
                                                {{ $item['unreported_units'] }} belum input
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-center font-semibold text-gray-700 dark:text-gray-300">
                                    {{ number_format($item['total_reports']) }}
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <button type="button"
                                            wire:click="openUnitModal({{ $item['imut_data_id'] }})"
                                            wire:loading.attr="disabled"
                                            wire:target="openUnitModal({{ $item['imut_data_id'] }})"
                                            class="inline-flex items-center gap-1 rounded-lg border border-gray-300 dark:border-slate-600 bg-white dark:bg-slate-700 px-2.5 py-1.5 text-xs font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-slate-600 disabled:opacity-60 transition">
                                            <x-heroicon-o-building-office class="w-4 h-4" />
                                            <span wire:loading.remove wire:target="openUnitModal({{ $item['imut_data_id'] }})">Detail Unit</span>
                                            <span wire:loading wire:target="openUnitModal({{ $item['imut_data_id'] }})">Memuat...</span>
                                        </button>

                                        <a href="{{ $this->getPrintAllUrl($item['imut_data_id']) }}"
                                            target="_blank"
                                            class="inline-flex items-center gap-1 rounded-lg bg-primary-600 px-2.5 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-primary-700 transition">
                                            <x-heroicon-o-printer class="w-4 h-4" />
                                            <span>Print</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-12 text-center text-gray-500 dark:text-gray-400">
                                        <x-heroicon-o-inbox class="w-12 h-12 mx-auto text-gray-400 mb-3" />
                                        <p class="font-medium text-gray-900 dark:text-white">Tidak ada data IMUT harian untuk periode ini</p>
                                        <p class="text-xs mt-1">Ubah filter bulan, kategori, atau kata kunci pencarian.</p>
                                    </td>
                                </tr>
                            @endforelse
                        @endif
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            @if ($totalPages > 1)
                <div class="px-4 py-3 border-t border-gray-200 dark:border-slate-700 flex items-center justify-between">
                    <span class="text-xs text-gray-500 dark:text-gray-400">
                        Halaman {{ $page }} dari {{ $totalPages }}
                    </span>
                    <div class="flex items-center gap-1">
                        <button type="button" wire:click="goToPage({{ $page - 1 }})" @disabled($page <= 1)
                            class="px-2.5 py-1 rounded-md border border-gray-300 dark:border-slate-600 text-xs font-medium text-gray-700 dark:text-gray-200 disabled:opacity-40">
                            Sebelumnya
                        </button>
                        @for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++)
                            <button type="button" wire:click="goToPage({{ $p }})"
                                class="px-2.5 py-1 rounded-md border text-xs font-medium {{ $p === $page ? 'border-primary-500 bg-primary-600 text-white' : 'border-gray-300 dark:border-slate-600 text-gray-700 dark:text-gray-200' }}">
                                {{ $p }}
                            </button>
                        @endfor
                        <button type="button" wire:click="goToPage({{ $page + 1 }})" @disabled($page >= $totalPages)
                            class="px-2.5 py-1 rounded-md border border-gray-300 dark:border-slate-600 text-xs font-medium text-gray-700 dark:text-gray-200 disabled:opacity-40">
                            Berikutnya
                        </button>
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Slide-Over Detail Unit & Pilih Cetak Multi-Unit --}}
    @if ($unitModalOpen && $selectedImut)
        <div class="fixed inset-0 z-50 overflow-hidden"
            aria-modal="true"
            role="dialog"
            x-data
            @keydown.escape.window="$wire.closeUnitModal()">
            {{-- Backdrop --}}
            <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm transition-opacity" wire:click="closeUnitModal"></div>

            {{-- Slide-over Panel (Right Drawer) --}}
            <div class="fixed inset-y-0 right-0 flex max-w-full pl-6 sm:pl-12 pointer-events-none">
                <div class="pointer-events-auto w-screen max-w-4xl flex flex-col h-full bg-white dark:bg-slate-800 shadow-2xl border-l border-gray-200 dark:border-slate-700">
                    {{-- Slide-Over Header --}}
                    <div class="shrink-0 px-6 py-4 border-b border-gray-200 dark:border-slate-700 flex items-start justify-between gap-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-2 text-xs mb-1">
                                <span class="rounded bg-primary-50 dark:bg-primary-500/10 px-2 py-0.5 font-semibold text-primary-700 dark:text-primary-300">
                                    {{ $periodLabel }}
                                </span>
                                <span class="rounded bg-blue-50 dark:bg-blue-900/30 px-2 py-0.5 font-semibold text-blue-700 dark:text-blue-300">
                                    Standar: {{ $selectedImut['target_label'] }}
                                </span>
                            </div>
                            <h3 class="text-lg font-bold text-gray-900 dark:text-white">
                                {{ $selectedImut['imut_title'] }}
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                Pilih 1, beberapa, atau seluruh unit kerja di bawah ini untuk dicetak dengan format laporan bulanan.
                            </p>
                        </div>
                        <button type="button" wire:click="closeUnitModal"
                            class="rounded-lg p-1.5 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-slate-700">
                            <x-heroicon-o-x-mark class="w-5 h-5" />
                        </button>
                    </div>

                    {{-- Quick Selection & Options --}}
                    <div class="shrink-0 px-6 py-3 bg-gray-50 dark:bg-slate-900/40 border-b border-gray-200 dark:border-slate-700 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="font-medium text-gray-600 dark:text-gray-300">Pilih Cepat:</span>
                            <button type="button" wire:click="selectUnitsPreset('all')"
                                class="px-2.5 py-1 rounded-md border border-gray-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-gray-700 dark:text-gray-200 hover:bg-gray-100">
                                Semua ({{ $selectedImut['total_units'] }})
                            </button>
                            <button type="button" wire:click="selectUnitsPreset('reported')"
                                class="px-2.5 py-1 rounded-md border border-blue-200 dark:border-blue-700 bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 hover:bg-blue-100">
                                Yang Sudah Input
                            </button>
                            <button type="button" wire:click="selectUnitsPreset('non_compliant')"
                                class="px-2.5 py-1 rounded-md border border-red-200 dark:border-red-700 bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-300 hover:bg-red-100">
                                Tidak Sesuai Standard
                            </button>
                            <button type="button" wire:click="selectUnitsPreset('none')"
                                class="px-2.5 py-1 rounded-md border border-gray-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-gray-600 dark:text-gray-300 hover:bg-gray-100">
                                Kosongkan
                            </button>
                        </div>

                        <label class="inline-flex items-center gap-2 text-xs text-gray-700 dark:text-gray-300 cursor-pointer">
                            <input type="checkbox" wire:model.live="includeEmptyOnPrint"
                                class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                            <span>Sertakan unit tanpa laporan saat cetak multi-unit</span>
                        </label>
                    </div>

                    {{-- Unit List Table --}}
                    <div class="flex-1 overflow-y-auto">
                        <table class="w-full text-sm divide-y divide-gray-200 dark:divide-slate-700">
                            <thead class="bg-gray-50 dark:bg-slate-900/50 text-xs uppercase text-gray-600 dark:text-gray-300 sticky top-0 z-10">
                                <tr>
                                    <th class="px-4 py-3 w-10 text-center">Pilih</th>
                                    <th class="px-4 py-3 text-left">Unit Kerja</th>
                                    <th class="px-4 py-3 text-center">Patuh (N) / Total (D)</th>
                                    <th class="px-4 py-3 text-center">Capaian</th>
                                    <th class="px-4 py-3 text-center">Status Standar</th>
                                    <th class="px-4 py-3 text-center">Validasi</th>
                                    <th class="px-4 py-3 text-right">Cetak / Export</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-slate-700">
                                @forelse ($selectedImut['units'] as $unit)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-slate-700/40">
                                        <td class="px-4 py-3 text-center">
                                            <input type="checkbox"
                                                value="{{ $unit['unit_kerja_id'] }}"
                                                wire:model.live="selectedUnitIds"
                                                class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                                        </td>
                                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">
                                            {{ $unit['unit_name'] }}
                                            @if ($unit['last_report_date'])
                                                <div class="text-[11px] text-gray-500 dark:text-gray-400">
                                                    Input terakhir: {{ \Carbon\Carbon::parse($unit['last_report_date'])->format('d M Y') }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-center text-gray-700 dark:text-gray-300">
                                            <span class="font-semibold">{{ $unit['perfect_reports'] }}</span> / {{ $unit['total_reports'] }}
                                        </td>
                                        <td class="px-4 py-3 text-center font-bold {{ $unit['meets_standard'] ? 'text-green-600 dark:text-green-400' : ($unit['total_reports'] > 0 ? 'text-red-600 dark:text-red-400' : 'text-gray-400') }}">
                                            {{ number_format($unit['percentage'], 2) }}%
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            @if ($unit['status'] === 'compliant')
                                                <span class="inline-flex items-center rounded-full bg-green-100 dark:bg-green-900/40 px-2.5 py-0.5 text-xs font-semibold text-green-800 dark:text-green-300">
                                                    Sesuai Standard
                                                </span>
                                            @elseif ($unit['status'] === 'non_compliant')
                                                <span class="inline-flex items-center rounded-full bg-red-100 dark:bg-red-900/40 px-2.5 py-0.5 text-xs font-semibold text-red-800 dark:text-red-300">
                                                    Tidak Sesuai Standard
                                                </span>
                                            @else
                                                <span class="inline-flex items-center rounded-full bg-amber-100 dark:bg-amber-900/40 px-2.5 py-0.5 text-xs font-semibold text-amber-800 dark:text-amber-300">
                                                    Belum Input
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-center text-xs">
                                            <span class="text-green-600 dark:text-green-400 font-semibold">{{ $unit['valid_count'] }}V</span> /
                                            <span class="text-amber-600 dark:text-amber-400 font-semibold">{{ $unit['pending_count'] }}P</span> /
                                            <span class="text-red-600 dark:text-red-400 font-semibold">{{ $unit['invalid_count'] }}I</span>
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            <div class="inline-flex items-center gap-1.5">
                                                <a href="{{ $this->getPrintSingleUnitUrl($selectedImut['imut_data_id'], $unit['unit_kerja_id']) }}"
                                                    target="_blank"
                                                    class="inline-flex items-center gap-1 rounded-md bg-primary-600 px-2 py-1 text-xs font-semibold text-white hover:bg-primary-700">
                                                    <x-heroicon-o-printer class="w-3.5 h-3.5" />
                                                    <span>Print</span>
                                                </a>
                                                @if ($selectedImut['form_template_id'])
                                                    <a href="{{ $this->getExportUrl($selectedImut['form_template_id'], [$unit['unit_kerja_id']]) }}"
                                                        target="_blank"
                                                        class="inline-flex items-center gap-1 rounded-md border border-emerald-300 dark:border-emerald-700 bg-emerald-50 dark:bg-emerald-900/30 px-2 py-1 text-xs font-semibold text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100">
                                                        <x-heroicon-o-arrow-down-tray class="w-3.5 h-3.5" />
                                                        <span>Excel</span>
                                                    </a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                                            Belum ada unit kerja yang terkait dengan indikator mutu ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- Slide-Over Footer --}}
                    <div class="shrink-0 px-6 py-4 bg-gray-50 dark:bg-slate-900/40 border-t border-gray-200 dark:border-slate-700 flex flex-wrap items-center justify-between gap-3">
                        <div class="text-xs text-gray-600 dark:text-gray-400">
                            <span class="font-semibold text-gray-900 dark:text-white">{{ count($selectedUnitIds) }}</span> unit dipilih
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" wire:click="closeUnitModal"
                                class="rounded-lg border border-gray-300 dark:border-slate-600 bg-white dark:bg-slate-700 px-4 py-2 text-xs font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-50">
                                Tutup
                            </button>

                            @if (count($selectedUnitIds) > 0)
                                @if ($selectedImut['form_template_id'])
                                    <a href="{{ $this->getExportUrl($selectedImut['form_template_id'], $selectedUnitIds) }}"
                                        target="_blank"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-300 dark:border-emerald-700 bg-emerald-50 dark:bg-emerald-900/30 px-4 py-2 text-xs font-semibold text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100">
                                        <x-heroicon-o-arrow-down-tray class="w-4 h-4" />
                                        <span>Export Excel ({{ count($selectedUnitIds) }} Unit)</span>
                                    </a>
                                @endif

                                <a href="{{ $this->getPrintSelectedUrl() }}"
                                    target="_blank"
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-primary-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-primary-700">
                                    <x-heroicon-o-printer class="w-4 h-4" />
                                    <span>Print Laporan Terpilih ({{ count($selectedUnitIds) }} Unit)</span>
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</x-filament-panels::page>
