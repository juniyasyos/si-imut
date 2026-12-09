# Fitur Monitoring IMUT Harian Bulanan (Tim Mutu & Super Admin)

## Ringkasan

Halaman monitoring mandiri untuk role **`tim_mutu`**, **`super_admin`**, dan **`admin`** yang menampilkan daftar Indikator Mutu (**IMUT List**) bertipe laporan harian pada bulan terpilih (default bulan berjalan), lengkap dengan jumlah unit kerja terkait, jumlah unit yang **Sesuai Standard** vs **Tidak Sesuai Standard**, detail capaian per unit, serta aksi **Print Laporan Multi-Unit** melalui template cetak baru berstruktur **Summary di atas** dan **Detail per Unit di bawah** dengan format **Monitoring Bulanan Laporan Harian**.

Fitur ini **tidak membuat migration atau schema database baru**, melainkan memanfaatkan sepenuhnya tabel, relasi, index, dan layanan pelaporan yang sudah tersedia.

---

## Hak Akses & Navigasi

- **Panel Filament:** `siimut`
- **Grup Navigasi:** `Indikator Mutu`
- **Label Menu:** `Monitoring IMUT Bulanan`
- **Slug / Route:** `/siimut/monitoring-imut-bulanan`
- **Role Diizinkan:** `super_admin`, `admin`, dan `tim_mutu` (tanpa mensyaratkan akun memiliki relasi ke `unit_kerja`).

---

## Arsitektur & Sumber Data (Tanpa Migration Baru)

| Komponen Data | Tabel & Kolom Eksisting | Keterangan |
|---|---|---|
| Indikator Mutu | `imut_data` (`status = 1`, `is_monthly = 1`) | `is_monthly = 1` menandakan indikator harian (`ImutDataSchema`). |
| Profil & Standar | `imut_profil` (`valid_from`, `valid_until`, `target_operator`, `target_value`, `version`) | Diambil profil yang periode berlakunya overlap dengan bulan `YYYY-MM` (prioritas terbaru). |
| Form Template | `form_templates` (`imut_profile_id`, `is_active`, `valid_from`, `valid_until`) | Digunakan sebagai kunci penghubung ke `daily_report_responses` dan endpoint `/table-view`. |
| Unit Terkait | `imut_data_unit_kerja` + `unit_kerja` (`deleted_at IS NULL`) | Menentukan unit yang ditugaskan untuk indikator tersebut. |
| Realisasi Harian | `daily_report_responses` (`form_template_id`, `unit_kerja_id`, `report_date`, `total_score`, `compliance_status`, `validation_status`) | Memanfaatkan index `['unit_kerja_id', 'report_date']` dan `idx_form_template_report_date`. |
| Format Print Laporan | `field_responses`, `enhanced_form_fields`, `enhanced_form_field_options` | Menggunakan `ImutMonthlyMonitoringService::buildPrintReportData`, `TableViewService`, `TableViewDomain`, `SignatoryService`, dan `resources/views/reports/monitoring-imut-bulanan-print.blade.php`. |

---

## Aturan Perhitungan & Evaluasi Standar

Untuk setiap pasangan `(IMUT, Unit Kerja Terkait)` pada bulan terpilih (`YYYY-MM`):

1. **Denominator (`D`):** Total entri `daily_report_responses` unit tersebut pada `form_template` profil terkait di rentang tanggal `startOfMonth` s.d. `endOfMonth`.
2. **Numerator (`N`):** Total entri yang patuh (`compliance_status = 1` atau `total_score >= 100`).
3. **Persentase Capaian:**
   - Jika `D > 0`: `ceil(($N / $D) * 100 * 100) / 100` (konsisten dengan `ImutCalculatorService::calculatePercentage`).
   - Jika `D = 0`: `0%` (ditandai sebagai *Belum Input*).
4. **Status Standar Unit:**
   - **Sesuai Standard:** `D > 0` dan `ImutCalculationService::meetsStandard($percentage, $targetValue, $targetOperator)` bernilai `true`.
   - **Tidak Sesuai Standard:** `D = 0` atau `meetsStandard(...)` bernilai `false`. Pada tampilan index tetap ditampilkan informasi berapa unit yang *Belum Input* agar Tim Mutu dapat membedakan unit yang sudah mengisi tapi di bawah standar vs yang belum melapor sama sekali.

---

## Alur Halaman & Fitur Print Multi-Unit

### 1. Halaman Utama (Index IMUT List — Lazy Load & Paginasi Ringan)
- **Lazy Initial Load (`wire:init="loadInitialData"`):** Shell halaman tampil instan dengan skeleton loader sebelum data KPI dan tabel dimuat asinkron.
- **Paginasi & Payload Ringan:** Hanya 15 baris indikator pada halaman aktif yang disimpan di state Livewire (tanpa menyematkan array detail unit seluruh indikator), sehingga ukuran snapshot sangat kecil.
- **Filter Bulan (`YYYY-MM`):** Default bulan berjalan (`now()->format('Y-m')`), dilengkapi tombol bulan sebelumnya, bulan ini, dan bulan berikutnya.
- **Filter Pencarian & Kategori:** Cari judul IMUT, filter `ImutCategory`, dan filter status (*Semua*, *Ada Unit Tidak Sesuai Standard*, *Semua Sesuai Standard*).
- **KPI Ringkas:** Total IMUT Harian, Total Keterkaitan Unit, Unit Sesuai Standard, dan Unit Tidak Sesuai Standard.
- **Tabel IMUT:** Menampilkan Indikator Mutu, Standar Target, Jumlah Unit Terkait, Sesuai Standard, Tidak Sesuai Standard (termasuk info belum input), Total Laporan Masuk, dan Aksi (`Detail Unit & Cetak` dan `Print Semua Unit`).

### 2. Slide-Over Detail Unit & Pilihan Cetak (On-Demand)
- Daftar unit kerja suatu indikator baru dimuat (*lazy-load*) ke dalam panel **Slide-Over** sebelah kanan saat tombol **Detail Unit** diklik melalui `getImutDetail()`.
- Menampilkan daftar seluruh unit terkait untuk IMUT + bulan terpilih: `Unit Kerja`, `N`, `D`, `Capaian (%)`, `Status Standar`, dan `Status Validasi` (`valid`, `pending`, `invalid`).
- Pengguna dapat memilih **1, beberapa, atau seluruh unit** melalui checkbox untuk dicetak sekaligus (**Print Laporan Terpilih**) atau mencetak 1 unit tertentu serta mengunduh Excel monitoring.

### 3. Print Laporan Resmi Multi-Unit (`/print/monitoring-imut-bulanan`)
- Endpoint baru `route('print.monitoring-imut-bulanan')` (`PrintMonitoringImutController@show`) merender template khusus [`resources/views/reports/monitoring-imut-bulanan-print.blade.php`](../resources/views/reports/monitoring-imut-bulanan-print.blade.php) dengan parameter `imut_data_id`, `period` (`YYYY-MM`), `unit_kerja_ids` / `unit_kerja_id`, `all_units`, `include_empty`, `show_detail`, `orientation` (`landscape`/`portrait`), dan `display_mode` (`legend` secara default, atau `full`).
- **Lazy Load Detail Multi-Unit:**
  - Bagian atas (**Summary Lintas Unit**) langsung dimuat instan tanpa query `daily_report_responses`.
  - Jika unit detail lebih dari 1, setiap kartu detail unit di bawah menggunakan placeholder skeleton yang dimuat bertahap (*lazy-load*) saat di-scroll via `IntersectionObserver` (maksimal 2 request paralel) ke endpoint `route('print.monitoring-imut-bulanan.unit-detail')`, lengkap dengan tombol **Muat Semua Detail** dan proteksi auto-load sebelum `window.print()`.
- Struktur dokumen menggunakan desain dua bagian utama:
  1. **Bagian Atas — Summary Lintas Unit:**
     - Kop resmi `<x-basic-report-header>` (judul IMUT, kategori, standar target, periode, tanggal cetak).
     - Kartu KPI ringkas (Unit Terkait, Sesuai Standard, Tidak Sesuai Standard, Belum Input, Total Entri Harian & Rata-rata Capaian).
     - Tabel rekapitulasi seluruh unit terpilih (`Unit Kerja`, `N / D`, `Capaian (%)`, `Status Standar`, `Status Validasi`) serta blok tanda tangan Tim Mutu / Penanggung Jawab.
  2. **Bagian Bawah — Detail Harian per Unit (`show_detail=1`):**
     - Dipisahkan `page-break` per unit dengan format laporan harian bulanan (identitas unit, legenda kode field, tabel entri harian multi-level header, ringkasan kepatuhan & rumus validasi, analisis & rekomendasi, serta tanda tangan `Pengumpul Data` & `Validator` masing-masing unit).
- Endpoint `/table-view`, `/api/table-data`, dan `/export/monitoring` juga tetap mendukung parameter `unit_kerja_ids` dan `all_units=1` secara *backward-compatible*.

---

## Komponen Kode Utama

- `app/Services/DailyReport/Monitoring/ImutMonthlyMonitoringService.php` (`getMonthlyImutSummary`, `getPaginatedMonthlySummary`, `getImutDetail`, `buildPrintSummaryShell`, `buildSingleUnitPrintDetail`, `buildPrintReportData`)
- `app/Http/Controllers/PrintMonitoringImutController.php` (`show`, `unitDetail`)
- `resources/views/reports/monitoring-imut-bulanan-print.blade.php` & `resources/views/reports/partials/monitoring-imut-unit-detail.blade.php`
- `routes/web.php` (`print.monitoring-imut-bulanan`, `print.monitoring-imut-bulanan.unit-detail`)
- `app/Filament/Pages/MonitoringImutBulanan.php`
- `resources/views/filament/pages/monitoring-imut-bulanan.blade.php`
- `app/Repositories/DailyReportResponseRepository.php`
- `app/Modules/DailyReport/Services/TableViewService.php`
- `app/Http/Controllers/TableViewController.php`
- `resources/views/table-view.blade.php`
- `app/Http/Controllers/ExportController.php` & `app/Exports/MonitoringExport.php`
