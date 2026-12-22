<?php

use App\Http\Controllers\Api\UserApplicationController;
use App\Http\Controllers\DailyReportSignatureController;
use App\Http\Controllers\DebugController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\FallbackController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PrintMonitoringImutController;
use App\Http\Controllers\PrintReportController;
use App\Http\Controllers\TableViewController;
use App\Http\Controllers\TableViewSignatureController;
use App\Http\Controllers\Auth\LogoutController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

// Include Livewire report routes
require_once __DIR__ . '/livewire-report.php';

Route::middleware(['web'])->group(function () {
    // Root route redirect
    Route::get('/', HomeController::class)->name('home');

    // Unified login entrypoint (delegates to nexaid-client-v2 PKCE login when enabled)
    Route::get('/login', function () {
        if (config('nexaid.enabled', false) && Route::has('nexaid.login')) {
            return redirect()->route('nexaid.login');
        }

        if (Route::has('filament.siimut.auth.login')) {
            return redirect()->route('filament.siimut.auth.login');
        }

        return redirect('/siimut');
    })->name('login');

    // /sso/login, /sso/callback, and /sso/logout are registered by juniyasyos/nexaid-client-v2
    Route::view('/sso/status', 'auth-status')->name('sso.status');

    Route::post('/logout', LogoutController::class)->name('logout');

    // Digital Signature Popup Handshake (Laporan Harian)
    Route::post('/daily-reports/{entryId}/signature/request', [DailyReportSignatureController::class, 'requestSign'])
        ->middleware(['auth'])
        ->name('daily-reports.signature.request');
    Route::post('/daily-reports/{entryId}/signature/confirm', [DailyReportSignatureController::class, 'confirmSign'])
        ->middleware(['auth'])
        ->name('daily-reports.signature.confirm');

    // Table View Route
    Route::get('/table-view', [TableViewController::class, 'index'])
        ->middleware(['auth'])
        ->name('table-view');

    Route::get('/api/table-data', [TableViewController::class, 'getData'])
        ->middleware(['auth'])
        ->name('api.table-data');

    Route::post('/table-view/signature/request', [TableViewSignatureController::class, 'requestSign'])
        ->middleware(['auth'])
        ->name('table-view.signature.request');
    Route::post('/table-view/signature/confirm', [TableViewSignatureController::class, 'confirmSign'])
        ->middleware(['auth'])
        ->name('table-view.signature.confirm');
    Route::post('/table-view/signature/clear', [TableViewSignatureController::class, 'clearSign'])
        ->middleware(['auth'])
        ->name('table-view.signature.clear');

    // Print Rekapitulasi Capaian Unit Kerja
    Route::get('/print/unit-kerja-rekap', [PrintReportController::class, 'printUnitKerjaRekap'])
        ->middleware(['auth'])
        ->name('print.unit-kerja-rekap');

    // Print Daftar Indikator Tidak Tercapai
    Route::get('/print/imut-tidak-tercapai', [PrintReportController::class, 'printImutTidakTercapai'])
        ->middleware(['auth'])
        ->name('print.imut-tidak-tercapai');

    // Print Laporan Monitoring IMUT Bulanan (Summary + Detail Multi-Unit)
    Route::get('/print/monitoring-imut-bulanan', [PrintMonitoringImutController::class, 'show'])
        ->middleware(['auth'])
        ->name('print.monitoring-imut-bulanan');

    Route::get('/print/monitoring-imut-bulanan/unit-detail', [PrintMonitoringImutController::class, 'unitDetail'])
        ->middleware(['auth'])
        ->name('print.monitoring-imut-bulanan.unit-detail');

    // Export Monitoring Route
    Route::get('/export/monitoring/{templateId}', [ExportController::class, 'monitoringExport'])
        ->middleware(['auth'])
        ->name('export.monitoring');

    // Export Excel Rekapitulasi Capaian Unit Kerja per Jenjang Periode
    Route::get('/export/unit-kerja-rekap', [ExportController::class, 'unitKerjaRekapExport'])
        ->middleware(['auth'])
        ->name('export.unit-kerja-rekap');

    // Export Excel Daftar Indikator Mutu Tidak Tercapai per Unit Kerja
    Route::get('/export/imut-tidak-tercapai', [ExportController::class, 'imutTidakTercapaiExport'])
        ->middleware(['auth'])
        ->name('export.imut-tidak-tercapai');

    // Debug routes - available in all modes
    Route::get('/debug-session', [DebugController::class, 'session'])
        ->name('debug.session');

    // API endpoint untuk app switcher - fetch aplikasi yang bisa diakses user
    Route::get('/api/user-applications', [UserApplicationController::class, 'index'])
        ->middleware(['auth'])
        ->name('api.user-applications');

    // Fallback for legacy login URLs when SSO is enabled.
    // This prevents 404 when users hit `/siimut/login` or `/admin/login` in production.
    Route::fallback(FallbackController::class);
});
