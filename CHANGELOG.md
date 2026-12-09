# Changelog

Semua perubahan penting pada project ini dicatat di file ini.

Format mengikuti pola:
- **Added**: fitur baru
- **Changed**: perubahan fitur
- **Fixed**: perbaikan bug
- **Removed**: fitur yang dihapus
- **Security**: perubahan terkait keamanan
- **Deprecated**: fitur yang akan dihapus di versi mendatang

---

## [Unreleased]

### Added
- Halaman **Monitoring IMUT Bulanan** (`App\Filament\Pages\MonitoringImutBulanan`) untuk role `tim_mutu`, `super_admin`, dan `admin` tanpa perubahan schema/migration database.
- Service agregasi batch `ImutMonthlyMonitoringService` untuk menghitung jumlah unit terkait, unit sesuai standar, dan unit tidak sesuai standar per IMUT berdasarkan bulan terpilih, serta menyusun payload cetak melalui `buildPrintReportData()`.
- Endpoint & template cetak khusus `/print/monitoring-imut-bulanan` (`PrintMonitoringImutController`, `resources/views/reports/monitoring-imut-bulanan-print.blade.php`) berstruktur **Summary di atas** (KPI + tabel rekap lintas unit + TTD Mutu) dan **Detail per Unit di bawah** (tabel harian dinamis, kepatuhan, validasi, analisis/rekomendasi, TTD unit) untuk 1, banyak, atau semua unit sekaligus.
- Dukungan **Print Multi-Unit** pada `/table-view`, `/api/table-data`, dan export Excel monitoring lintas unit pada format Monitoring Bulanan Laporan Harian.
- Dokumentasi fitur di [docs/FEATURE_MONITORING_IMUT_BULANAN.md](docs/FEATURE_MONITORING_IMUT_BULANAN.md).

### Changed
- Optimasi **lazy load & paginasi ringan** pada `MonitoringImutBulanan` (`wire:init="loadInitialData"`, paginasi 15 baris tanpa menyimpan seluruh detail unit di Livewire state, dan pemuatan unit pada panel **Slide-Over** on-demand via `getImutDetail()`).
- Optimasi **lazy load per unit** pada `/print/monitoring-imut-bulanan`: summary atas langsung dimuat instan via `buildPrintSummaryShell()`, sedangkan detail multi-unit dimuat bertahap saat di-scroll via `IntersectionObserver` ke endpoint `/print/monitoring-imut-bulanan/unit-detail`, dengan mode kolom default menggunakan **Legenda** (`display_mode=legend`).

### Fixed
- Optimasi `SignatoryService::getTtdUrlLocal()` (cache hasil per user & TCP reachability probe 300ms untuk endpoint S3/MinIO) dan `TableViewService::getUsersByUnit()` agar tidak memanggil resolusi TTD untuk seluruh anggota non-penandatangan dan menghindari timeout berulang saat endpoint S3 tidak terjangkau.
- Memindahkan registrasi namespace translasi vendor (`registerTranslationNamespaces()`) ke fase `register()` di `App\Kernel\Providers\AppServiceProvider` dan menggunakan `NavigationGroup::make(fn () => ...)` di `AdminPanelProvider` agar kunci `filament-navigation::navigation.group.*` (seperti `user_access`, `quality_indicator`, `system_navigation_group`) ter-resolve sesuai locale (`id`/`en`) dan tidak ter-cache kosong oleh `Translator`.

---

## [2.1.0] — 2026-07-02

### 1. 🏗️ Architecture & Refactoring (Modular Monolith)
- Transisi struktur proyek menjadi arsitektur Modular Monolith.
- Mengganti magic method `class_alias` dengan pola inheritance dan trait composition yang jauh lebih stabil.
- Memisahkan logika API dari `routes` ke `controllers`.
- Memecah (refaktor) komponen UI Widget Analisis & Rekomendasi (Tim Mutu) ke dalam partial views untuk memudahkan maintenance.

### 2. ⚡ Performance Optimizations
- Mengatasi bottleneck (proses lambat hingga 30 detik) pada matrix data Daily Report Dashboard.
- Menghapus proses serialisasi payload `matrixData` pada Livewire untuk mencegah aplikasi lag.
- Menambahkan server-side pagination & search via Livewire untuk Daily Report.
- Memisahkan status loading pada navigasi kalender dan main content.

### 3. ✨ New Features & UI/UX
- **Redesign Total**: Desain ulang widget capaian rumah sakit secara keseluruhan (overall hospital achievement).
- **Triwulan View**: Menambahkan mode tampilan Triwulan (Q1, Q2, Q3, Q4) untuk `ImutCapaianWidget` lengkap dengan service chart data.
- Penambahan data global footer pada dashboard.
- Integrasi ekstensi (extends) `unit kerja` yang dihubungkan langsung dari modul klien `nexaid-client` (update v1.2.13).

### 4. 🐛 Bug Fixes & Adjustments
- Memperbaiki error UI state, isu modular namespace, dan akurasi pada data monitoring pasca migrasi modular.
- Memperbaiki tampilan tabel pada `report category` dan mengoptimalkan logika untuk proses pemuatan (load) cepat.
- Mengatasi error `Uncaught ReferenceError` di AlpineJS dengan membuang nested x-data.
- Memperbaiki bug reset paginasi Livewire saat bulan diubah, dan menghapus filter action yang redundan di header Daily Report.

### 5. 🧠 AI & Developer Experience
- Implementasi `codebase-memory-mcp` untuk pemetaan arsitektur proyek berbasis AI.
- Pemisahan source code Python dengan penyimpan knowledge RAG.
- Menambahkan dan merapikan panduan khusus AI (`RAG_USAGE_FOR_AGENT.md` dan integrasi GraphRAG metadata).

---

## [2.0.0] — 2026-06-15

### Added
- **Widget**: Implementasi tampilan Triwulan untuk `ImutCapaianWidget`.
- **Docs**: Menambahkan panduan `RAG_USAGE_FOR_AGENT.md` untuk penggunaan AI agent.

### Changed
- **GraphRAG**: Refactor struktur RAG dengan memisahkan source code Python dengan data penyimpanan.
- **GraphRAG**: Pembaruan *knowledge base* dengan grafik multi-domain yang baru.
- **GraphRAG**: Optimasi RAG metadata dan pembaruan *entity topics*.
- **Docs**: Membersihkan duplikasi dokumen pada input RAG dan memperbarui dokumentasi *agent RAG project*.

### Fixed
- **Widget**: Memperbaiki tampilan *line chart* pada `ImutCapaianWidget` dengan membatasi kategori yang ditampilkan secara default (menambahkan filter).

### Removed
- **Docs**: Menghapus direktori/file development AI agent yang tidak diperlukan.

---

## [1.4.0-rc.1] — 2026-06-14

### Added
- **RAG Schema & Metadata**: Pembuatan `docs/RAG_SCHEMA.md`, `docs/MODULES.md`, dan `docs/SERVICES.md` untuk melengkapi struktur entitas GraphRAG.
- **Git History Summary**: Pembuatan `docs/CHANGE_SUMMARY.md` dan `docs/PROJECT_TIMELINE.md` yang merangkum perubahan besar dan fase iterasi sejak awal 2026.
- **RAG Ingestion Engine**: Modifikasi `rag/scripts/ingest.py` agar dapat memparsing metadata berbasis *heading* dan *key-value* secara dinamis, serta mengoptimalkan pembuatan relasi *edge*.
- **RAG Refactor**: Folder `rag/` di-refactor menjadi Python module lokal (`rag_project`) dengan CLI terintegrasi (`rag-project sync`, `ingest`, `query`, dll) untuk mempermudah penggunaan oleh AI agent tanpa mengubah dependensi aplikasi utama.

### Changed
- **Doc Metadata**: Penambahan blok `RAG Metadata` di akhir dokumen `COMMANDS.md`, `KNOWN_ISSUES.md`, dan `DECISIONS.md` agar mudah diekstrak oleh sistem RAG.
- Persiapan dokumentasi dan knowledge base optimal untuk prerelease SI-IMUT v1.4.0.
## [0.3.0] — 2026-06-13

### Added
- Menambahkan proof-of-concept GraphRAG ringan berbasis Python.
- Menambahkan folder `rag/` untuk sync, ingest, dan query dokumentasi project.
- Menambahkan output `chunks.json` dan `graph.json` sebagai project knowledge base awal.
- Menambahkan skrip `rag/scripts/sync_docs.py` untuk sync dokumentasi dari `docs/`.
- Menambahkan skrip `rag/scripts/ingest.py` untuk chunking dan graph extraction.
- Menambahkan skrip `rag/scripts/query.py` untuk query CLI dengan keyword scoring dan LLM opsional.

### Notes
- GraphRAG awal hanya memakai folder `docs` sebagai sumber knowledge.
- Source code aplikasi utama belum diindeks.
- Graph extraction masih sederhana berbasis pattern/keyword.
- LLM bersifat opsional — query tetap berjalan tanpa API key.

---

## [1.4.0] — 2026-06-13

### Added
- **Refactor Modular Monolith**: Migrasi arsitektur ke modular monolith dengan 7 modul independen (Authorization, Benchmarking, DailyReport, FormEngine, ImutMaster, Laporan, Reporting) menggunakan `nwidart/laravel-modules`.
- **Form Builder Engine**: Form template versioning, validity window, field config, compliance scoring, SyncFormTemplateDates command.
- **Daily Report Livewire**: Server-side pagination, search filter, matrix snapshot synchronization, polling interval reduction.
- **Repository Pattern**: Refactor Daily Report Services ke Repository Pattern dengan Unified Compliance Service.
- **Backup System**: Integrasi `juniyasyos/filament-backup` v3.0.1, backup configuration table, scheduler columns.
- **IAM/SSO**: Integrasi `nexaid-client`, IAM Application Switcher, LogoutController untuk SSO & local logout, session expiration fix.
- **Export Data**: Export JSON data Unit Kerja, command TestTtdUrlResolver.
- **Licensing**: Proprietary license, SBOM license audit workflow, third-party licenses documentation.
- **Performance Tests**: Phase 4 Benchmark and Consolidation Tests, compliance scoring optimization.
- **Database Index**: Composite index on `(form_template_id, report_date)` untuk `daily_report_responses`.

### Changed
- **Daily Report**: Auto-generation schedule dari monthly ke daily, matrix data loading enhancement, date navigation layout improvement.
- **Service Layer**: ImutReportService dipindah ke Reporting namespace, ImutSqlExpressionBuilder diganti dengan ImutCalculationService.
- **UI Components**: Refactor dashboard components untuk state management, loading indicators, date legend component untuk mobile.
- **Asset Management**: Old theme assets dihapus, manifest diperbarui, compressed CSS files.
- **Permissions**: Dynamic data permissions berdasarkan user authentication context.
- **ToggleIconColumn**: Diganti dengan IconColumn di ImutCategoryResourceTable dan ImutDataRelationManager.

### Fixed
- **Performance**: 30-second loading bottleneck di daily report dashboard (matrixData payload serialization dihapus).
- **Livewire**: Nested Alpine x-data causing Uncaught ReferenceError, reset pagination ke 1 saat selected date berubah.
- **UI**: Separate loading states untuk date nav dan main content, filter action di header list daily report.
- **Validation**: Indicator not found saat menggunakan filter search, disabled state logic di buildAnalysisSchemaForAction.
- **Dependencies**: Auth-bridge-client update ke nexaid-client, ToggleIconColumn dihapus.

### Removed
- FormBuilder dan ManageFormBuilder pages (digantikan FormTemplateVersionsRelationManager).
- ToggleIconColumn package dan referensi terkait.
- Exporter dan form classes yang tidak dipakai.
- Auth-bridge-client (digantikan nexaid-client).
- Cache files dan asset lama.

### Security
- Proprietary license enforcement.
- User authentication context untuk dynamic data permissions.

---

## [0.1.0] — 2026-06-13

### Added
- Inisialisasi dokumentasi project.
- Struktur dokumentasi `docs/` dengan panduan lengkap.
- README utama yang ringkas sebagai pintu masuk dokumentasi.
- CHANGELOG untuk tracking perubahan per versi.
- Panduan instalasi, konfigurasi, penggunaan, development, deployment.
- Dokumentasi struktur folder project.
- Aturan versioning (semantic versioning).
- Template release notes.
- Roadmap pengembangan project.
- Catatan teknis (NOTES.md).

### Changed
- README utama dirapikan — fokus sebagai pintu masuk, detail dipindah ke `docs/`.

### Fixed
- -

### Notes
- Versi awal dokumentasi. Belum ada perubahan logic aplikasi.
- Project masih dalam tahap active development.

---

## [0.0.0] — Pra-rilis

Project sebelum dokumentasi resmi. Semua perubahan sebelum versi 0.1.0 tidak dicatat secara terstruktur.
