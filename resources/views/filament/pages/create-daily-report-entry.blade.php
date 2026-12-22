<x-filament-panels::page>
    {{-- Main Container --}}
    <div class="space-y-4 sm:space-y-6 pb-24 lg:pb-6">
        {{-- Header Section --}}
        <header class="bg-gradient-to-r from-blue-500 to-blue-600 dark:from-blue-600 dark:to-blue-700 rounded-lg sm:rounded-xl shadow-lg overflow-hidden">
            <div class="px-4 sm:px-6 py-6 sm:py-8 text-white">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    {{-- Title Section --}}
                    <div class="flex-1 min-w-0">
                        <div class="flex items-start sm:items-center gap-3 mb-2">
                            <div class="flex-shrink-0 p-2 bg-white/20 dark:bg-white/30 rounded-lg backdrop-blur-sm">
                                <x-heroicon-s-document-text class="w-5 h-5 sm:w-6 sm:h-6" />
                            </div>
                            <h1 class="text-xl sm:text-2xl font-bold truncate">{{ $this->getFormTitle() }}</h1>
                        </div>
                        @if($this->getFormDescription())
                        <p class="text-sm sm:text-base text-blue-100 dark:text-blue-200 line-clamp-2 sm:line-clamp-none">
                            {{ $this->getFormDescription() }}
                        </p>
                        @endif
                    </div>

                    {{-- Meta Info --}}
                    <div class="flex flex-row sm:flex-col sm:items-end gap-3 sm:gap-2 text-sm sm:text-base">
                        <div class="flex items-center gap-2 text-blue-100 dark:text-blue-200">
                            <x-heroicon-s-calendar class="w-4 h-4 flex-shrink-0" />
                            <span class="text-xs sm:text-sm font-medium">{{ $this->getFormattedDate() }}</span>
                        </div>
                        <div class="flex items-center gap-2 text-blue-100 dark:text-blue-200">
                            <x-heroicon-s-user class="w-4 h-4 flex-shrink-0" />
                            <span class="text-xs sm:text-sm truncate max-w-[150px] sm:max-w-none">{{ auth()->user()->name }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        {{-- Main Content Grid --}}
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-4 sm:gap-6">
            {{-- Form Section --}}
            <div class="lg:col-span-3 space-y-4 sm:space-y-6">
                <article class="bg-white dark:bg-slate-800 rounded-lg sm:rounded-xl shadow-sm border border-gray-200 dark:border-slate-700 overflow-hidden">
                    <header class="px-4 sm:px-6 py-3 sm:py-4 border-b border-gray-200 dark:border-slate-700 bg-gray-50/50 dark:bg-slate-700/50">
                        <div class="flex items-center justify-between">
                            <h2 class="text-base sm:text-lg font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                                <x-heroicon-s-clipboard-document-check class="w-5 h-5 text-blue-500 dark:text-blue-400" />
                                Form Laporan
                            </h2>
                            <div class="hidden sm:flex items-center gap-2">
                                <x-heroicon-s-shield-check class="w-5 h-5 text-green-500 dark:text-green-400" />
                                <span class="text-sm text-gray-600 dark:text-gray-400">Auto-save</span>
                            </div>
                        </div>
                    </header>
                    <div class="p-4 sm:p-6">
                        {{ $this->form }}
                    </div>
                </article>

                @if(isset($this->record) && $this->record?->exists)
                    @php
                        $sigRecord = $this->record;
                        $isSigned = $sigRecord->signature_status === 'signed';
                        $currentHash = $sigRecord->computeCanonicalDocumentHash();
                        $hasPostChanges = $sigRecord->hasPostConfirmationChanges();
                        $postDiff = $sigRecord->getPostConfirmationDiff();
                        $integrityMatch = $isSigned && ! $hasPostChanges;
                        $verifyUrlWithHash = $sigRecord->signature_verify_url
                            ? $sigRecord->signature_verify_url . (str_contains($sigRecord->signature_verify_url, '?') ? '&' : '?') . 'document_hash=' . $currentHash
                            : null;
                    @endphp
                    <article id="nexaid-signature-card" class="bg-white dark:bg-slate-800 rounded-lg sm:rounded-xl shadow-sm border border-gray-200 dark:border-slate-700 overflow-hidden">
                        <div class="px-4 sm:px-6 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                            <div class="space-y-1.5 flex-1 min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <x-heroicon-s-shield-check class="w-5 h-5 {{ $integrityMatch ? 'text-emerald-500' : ($isSigned ? 'text-amber-500' : 'text-blue-500') }}" />
                                    <h3 class="text-sm sm:text-base font-semibold text-gray-900 dark:text-white">
                                        Tanda Tangan Digital (NexaID)
                                    </h3>
                                    @if($isSigned)
                                        <span id="nexaid-sig-badge" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">
                                            Data Awal Terkonfirmasi
                                        </span>
                                        @if($hasPostChanges)
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">
                                                Ada Data Baru Belum Dikonfirmasi
                                            </span>
                                        @endif
                                    @else
                                        <span id="nexaid-sig-badge" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-700 dark:bg-slate-700 dark:text-gray-300">
                                            Belum Ditandatangani
                                        </span>
                                    @endif
                                </div>

                                <div id="nexaid-sig-meta" class="text-xs text-gray-500 dark:text-gray-400">
                                    @if($integrityMatch)
                                        Kode Pelacakan: <span class="font-mono font-semibold text-gray-800 dark:text-gray-200">{{ $sigRecord->signature_tracking_code }}</span>
                                        @if($sigRecord->signed_at)
                                            · Disahkan {{ $sigRecord->signed_at->format('d/m/Y H:i') }}
                                        @endif
                                    @elseif($isSigned)
                                        <div>
                                            TTD sah berlaku untuk data yang dikonfirmasi pada
                                            <span class="font-semibold">{{ $sigRecord->signed_at?->format('d/m/Y H:i') }}</span>
                                            (Kode: <span class="font-mono font-semibold">{{ $sigRecord->signature_tracking_code }}</span>).
                                        </div>
                                    @else
                                        Konfirmasi persetujuan laporan harian menggunakan PIN TTD 6 digit via popup NexaID tanpa keluar dari halaman ini.
                                    @endif
                                </div>

                                @if($hasPostChanges && (count($postDiff['added']) > 0 || count($postDiff['modified']) > 0))
                                    <div class="mt-2 rounded-lg border border-amber-200 dark:border-amber-700/40 bg-amber-50/70 dark:bg-amber-900/20 p-3 text-xs space-y-1.5">
                                        <p class="font-semibold text-amber-800 dark:text-amber-200">
                                            Rincian Data Masuk / Berubah Setelah Konfirmasi:
                                        </p>
                                        <ul class="space-y-1 text-amber-700 dark:text-amber-300">
                                            @foreach($postDiff['added'] as $fieldKey => $newVal)
                                                <li>
                                                    <span class="font-semibold">[Baru]</span>
                                                    <span class="font-mono">{{ $fieldKey }}</span>:
                                                    <span>{{ is_array($newVal) ? json_encode($newVal) : (string) $newVal }}</span>
                                                </li>
                                            @endforeach
                                            @foreach($postDiff['modified'] as $fieldKey => $pair)
                                                <li>
                                                    <span class="font-semibold">[Diubah]</span>
                                                    <span class="font-mono">{{ $fieldKey }}</span>:
                                                    <span class="line-through opacity-70">{{ is_array($pair['confirmed']) ? json_encode($pair['confirmed']) : (string) $pair['confirmed'] }}</span>
                                                    →
                                                    <span class="font-semibold">{{ is_array($pair['current']) ? json_encode($pair['current']) : (string) $pair['current'] }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif

                                <p id="nexaid-sig-error" class="hidden text-xs text-rose-600 dark:text-rose-400 font-medium"></p>
                            </div>

                            <div id="nexaid-sig-actions" class="flex flex-wrap items-center gap-2 shrink-0">
                                @if($integrityMatch && $verifyUrlWithHash)
                                    <a href="{{ $verifyUrlWithHash }}" target="_blank" rel="noopener noreferrer"
                                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-emerald-300 dark:border-emerald-700 bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300 text-xs font-semibold hover:bg-emerald-100 transition-colors">
                                        Cek Keabsahan
                                    </a>
                                    <button type="button" id="siimut-print-btn"
                                            onclick="window.print()"
                                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 dark:bg-slate-700 dark:hover:bg-slate-600 text-white text-xs font-semibold shadow-sm transition-colors cursor-pointer">
                                        Cetak Laporan
                                    </button>
                                @else
                                    @if($isSigned && $sigRecord->signature_verify_url)
                                        <a href="{{ $sigRecord->signature_verify_url }}" target="_blank" rel="noopener noreferrer"
                                           class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-emerald-300 dark:border-emerald-700 bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300 text-xs font-semibold hover:bg-emerald-100 transition-colors">
                                            Cek TTD Awal
                                        </a>
                                    @endif
                                    <button type="button" id="nexaid-sign-btn"
                                            onclick="window.siimutSignDailyReport({{ $sigRecord->id }}, {{ $isSigned ? 'true' : 'false' }})"
                                            class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-sm transition-colors cursor-pointer">
                                        {{ $isSigned ? 'Konfirmasi Data Baru (PIN 6 Digit)' : 'Tandatangani (PIN 6 Digit)' }}
                                    </button>
                                    <button type="button" id="siimut-print-btn" disabled
                                            title="Kunci cetak: konfirmasi tanda tangan terlebih dahulu"
                                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-gray-200 dark:border-slate-700 bg-gray-100 dark:bg-slate-800 text-gray-400 dark:text-gray-500 text-xs font-semibold cursor-not-allowed">
                                        Cetak Terkunci
                                    </button>
                                @endif
                            </div>
                        </div>
                    </article>

                    {{-- Print Lock Overlay & Rules --}}
                    <div id="siimut-print-locked-notice" class="hidden print:block p-8 text-center border-2 border-dashed border-rose-400 rounded-xl">
                        <h2 class="text-lg font-bold text-rose-700">Pencetakan Diblokir</h2>
                        <p class="mt-2 text-sm text-gray-700">
                            Laporan harian ini belum memiliki Tanda Tangan Digital (NexaID) yang terverifikasi.
                            Silakan selesaikan tanda tangan menggunakan PIN 6 digit terlebih dahulu sebelum mencetak.
                        </p>
                    </div>

                    @once
                    <style>
                        @media print {
                            body.siimut-print-locked .fi-main > *:not(#siimut-print-locked-root),
                            body.siimut-print-locked header,
                            body.siimut-print-locked aside,
                            body.siimut-print-locked article {
                                display: none !important;
                            }
                            body.siimut-print-locked #siimut-print-locked-notice {
                                display: block !important;
                            }
                        }
                    </style>
                    <script>
                        (function () {
                            const setPrintLock = (verified) => {
                                window.__siimutSignatureVerified = verified;
                                document.body.classList.toggle('siimut-print-locked', !verified);
                            };

                            setPrintLock(@json($integrityMatch));

                            window.addEventListener('keydown', (e) => {
                                if (!window.__siimutSignatureVerified && (e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'p') {
                                    e.preventDefault();
                                    alert('Cetak terkunci: silakan tandatangani laporan harian terlebih dahulu melalui popup PIN 6 digit.');
                                }
                            });

                            window.__siimutUnlockPrint = () => setPrintLock(true);
                        })();
                    </script>
                    @endonce

                    @once
                    <script>
                        window.siimutSignDailyReport = async function (entryId, confirmNewData = false) {
                            const btn = document.getElementById('nexaid-sign-btn');
                            const errEl = document.getElementById('nexaid-sig-error');
                            const badgeEl = document.getElementById('nexaid-sig-badge');
                            const metaEl = document.getElementById('nexaid-sig-meta');
                            const actionsEl = document.getElementById('nexaid-sig-actions');
                            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

                            const setError = (msg) => {
                                if (!errEl) return;
                                errEl.textContent = msg;
                                errEl.classList.toggle('hidden', !msg);
                            };

                            setError('');
                            if (btn) {
                                btn.disabled = true;
                                btn.textContent = 'Menyiapkan popup...';
                            }

                            try {
                                const reqRes = await fetch(`/daily-reports/${entryId}/signature/request`, {
                                    method: 'POST',
                                    headers: {
                                        'X-CSRF-TOKEN': csrf,
                                        'Content-Type': 'application/json',
                                        'Accept': 'application/json',
                                    },
                                    body: JSON.stringify({ confirm_new_data: Boolean(confirmNewData) }),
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
                                    throw new Error('Popup diblokir oleh browser. Izinkan popup untuk situs ini lalu coba lagi.');
                                }

                                if (btn) btn.textContent = 'Menunggu konfirmasi PIN...';

                                const cleanup = () => {
                                    window.removeEventListener('message', onMessage);
                                    window.clearInterval(timer);
                                };

                                const onMessage = async (event) => {
                                    if (event.origin !== expectedOrigin) return;
                                    const data = event.data;
                                    if (!data || data.source !== 'nexaid-signature' || data.nonce !== reqData.nonce) return;

                                    cleanup();

                                    if (data.type === 'signed') {
                                        const confirmRes = await fetch(`/daily-reports/${entryId}/signature/confirm`, {
                                            method: 'POST',
                                            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                                        });
                                        const confirmData = await confirmRes.json();
                                        if (!confirmRes.ok) {
                                            throw new Error(confirmData.message || 'Verifikasi receipt gagal.');
                                        }

                                        if (badgeEl) {
                                            badgeEl.textContent = 'Sah & Data Utuh';
                                            badgeEl.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300';
                                        }
                                        if (metaEl) {
                                            metaEl.innerHTML = `Kode Pelacakan: <span class="font-mono font-semibold text-gray-800 dark:text-gray-200">${confirmData.tracking_code}</span> · Baru saja disahkan`;
                                        }
                                        if (actionsEl) {
                                            actionsEl.innerHTML = `<a href="${confirmData.verify_url}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-emerald-300 dark:border-emerald-700 bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300 text-xs font-semibold hover:bg-emerald-100 transition-colors">Cek Keabsahan</a><button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 dark:bg-slate-700 dark:hover:bg-slate-600 text-white text-xs font-semibold shadow-sm transition-colors cursor-pointer">Cetak Laporan</button>`;
                                        }
                                        if (typeof window.__siimutUnlockPrint === 'function') {
                                            window.__siimutUnlockPrint();
                                        }
                                    } else if (data.type === 'rejected') {
                                        setError('Permintaan tanda tangan ditolak.');
                                        if (btn) { btn.disabled = false; btn.textContent = 'Tandatangani (PIN 6 Digit)'; }
                                    } else {
                                        if (btn) { btn.disabled = false; btn.textContent = 'Tandatangani (PIN 6 Digit)'; }
                                    }
                                };

                                window.addEventListener('message', onMessage);

                                const timer = window.setInterval(() => {
                                    if (popup.closed) {
                                        cleanup();
                                        if (btn && btn.disabled) {
                                            btn.disabled = false;
                                            btn.textContent = 'Tandatangani (PIN 6 Digit)';
                                        }
                                    }
                                }, 400);
                            } catch (err) {
                                setError(err instanceof Error ? err.message : 'Terjadi kesalahan.');
                                if (btn) {
                                    btn.disabled = false;
                                    btn.textContent = 'Tandatangani (PIN 6 Digit)';
                                }
                            }
                        };
                    </script>
                    @endonce
                @endif
            </div>

            {{-- Desktop Sidebar (Sticky) --}}
            <aside class="hidden lg:block lg:col-span-1">
                <div class="sticky top-0 space-y-4 sm:space-y-6">
                    {{-- Help Card --}}
                    <div class="bg-gradient-to-br from-yellow-50 to-orange-50 dark:from-yellow-900/20 dark:to-orange-900/20 rounded-xl shadow-sm border border-yellow-200 dark:border-yellow-700/30 overflow-hidden">
                        <div class="p-4 sm:p-6">
                            <div class="flex items-start gap-3">
                                <div class="flex-shrink-0 p-2 bg-yellow-100 dark:bg-yellow-800/30 rounded-lg">
                                    <x-heroicon-s-light-bulb class="w-5 h-5 text-yellow-600 dark:text-yellow-400" />
                                </div>
                                <div class="flex-1 min-w-0">
                                    <h3 class="font-semibold text-yellow-800 dark:text-yellow-200 mb-2">Tips Pengisian</h3>
                                    <ul class="text-sm text-yellow-700 dark:text-yellow-300 space-y-1.5">
                                        <li class="flex items-start gap-2">
                                            <span class="text-yellow-600 dark:text-yellow-400 mt-0.5">•</span>
                                            <span>Isi semua field yang wajib</span>
                                        </li>
                                        <li class="flex items-start gap-2">
                                            <span class="text-yellow-600 dark:text-yellow-400 mt-0.5">•</span>
                                            <span>Periksa data sebelum submit</span>
                                        </li>
                                        <li class="flex items-start gap-2">
                                            <span class="text-yellow-600 dark:text-yellow-400 mt-0.5">•</span>
                                            <span>Data tersimpan otomatis</span>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Action Card --}}
                    <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-gray-200 dark:border-slate-700 overflow-hidden">
                        <div class="p-4 sm:p-6 space-y-4">
                            <button type="button"
                                wire:click="create"
                                class="w-full inline-flex items-center justify-center gap-2 px-4 py-3 bg-gradient-to-r from-blue-500 to-blue-600 dark:from-blue-600 dark:to-blue-700 text-white font-semibold rounded-lg shadow-lg hover:from-blue-600 hover:to-blue-700 dark:hover:from-blue-700 dark:hover:to-blue-800 transition-all duration-200 hover:shadow-xl focus:outline-none focus:ring-2 focus:ring-blue-500 dark:focus:ring-blue-400 focus:ring-offset-2 dark:focus:ring-offset-slate-800 active:scale-95">
                                <x-heroicon-s-paper-airplane class="w-5 h-5" />
                                Simpan Laporan
                            </button>

                            <a href="{{ $this->getResource()::getUrl('index') }}"
                                class="block text-center text-sm text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 transition-colors py-2 rounded-lg hover:bg-gray-50 dark:hover:bg-slate-700/50">
                                ← Kembali ke daftar
                            </a>
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </div>

    {{-- Mobile Fixed Action Bar --}}
    <div class="lg:hidden fixed bottom-0 left-0 right-0 z-40 bg-white dark:bg-slate-800 border-t border-gray-200 dark:border-slate-700 shadow-lg backdrop-blur-lg bg-white/95 dark:bg-slate-800/95">
        <div class="px-4 py-3 safe-bottom">
            <div class="flex items-center gap-3">
                <button type="button"
                    wire:click="create"
                    class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-3 bg-gradient-to-r from-blue-500 to-blue-600 dark:from-blue-600 dark:to-blue-700 text-white font-semibold rounded-lg shadow-lg hover:from-blue-600 hover:to-blue-700 dark:hover:from-blue-700 dark:hover:to-blue-800 transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-blue-500 dark:focus:ring-blue-400 active:scale-95">
                    <x-heroicon-s-paper-airplane class="w-5 h-5" />
                    <span>Simpan</span>
                </button>
                <a href="{{ $this->getResource()::getUrl('index') }}"
                    class="inline-flex items-center justify-center px-4 py-3 border-2 border-gray-300 dark:border-slate-600 text-gray-700 dark:text-gray-300 font-medium rounded-lg hover:bg-gray-50 dark:hover:bg-slate-700 transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-gray-400 dark:focus:ring-slate-500 active:scale-95">
                    <x-heroicon-s-arrow-left class="w-5 h-5" />
                </a>
            </div>
        </div>
    </div>

    <style>
        /* Safe area for mobile devices with notch/home indicator */
        .safe-bottom {
            padding-bottom: max(0.75rem, env(safe-area-inset-bottom));
        }

        /* Smooth scrollbar styling */
        .overflow-auto::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        .overflow-auto::-webkit-scrollbar-track {
            @apply bg-gray-100 dark:bg-slate-700 rounded;
        }

        .overflow-auto::-webkit-scrollbar-thumb {
            @apply bg-gray-300 dark:bg-slate-600 rounded hover:bg-gray-400 dark:hover:bg-slate-500;
        }

        /* Form field focus enhancements */
        .fi-fo-field-wrp:focus-within {
            @apply ring-1 ring-blue-500 dark:ring-blue-400 rounded-lg;
        }

        /* Prevent layout shift on mobile */
        @media (max-width: 1023px) {
            .fi-main {
                padding-bottom: 0 !important;
            }
        }

        /* Optimize sticky positioning */
        @supports (position: sticky) {
            .sticky {
                position: -webkit-sticky;
                position: sticky;
            }
        }

        /* Loading state styling */
        [wire\:loading] {
            @apply opacity-70 pointer-events-none;
        }

        /* Touch-friendly interactive elements */
        @media (hover: none) and (pointer: coarse) {

            button,
            a {
                min-height: 44px;
                min-width: 44px;
            }
        }
    </style>
</x-filament-panels::page>