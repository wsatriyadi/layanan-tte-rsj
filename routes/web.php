<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PengajuanController;
use App\Http\Controllers\Admin\PengaturanController;
use App\Http\Controllers\Admin\SuratController;
use App\Http\Controllers\PublikController;
use App\Http\Controllers\SetupController;
use Illuminate\Support\Facades\Route;

// ---------- Publik ----------
Route::get('/', [PublikController::class, 'beranda'])->name('beranda');
Route::get('/usul/{jenis}', [PublikController::class, 'form'])->name('usul.form');
Route::post('/usul/{jenis}', [PublikController::class, 'kirim'])
    ->middleware('throttle:10,1')->name('usul.kirim');
Route::get('/terima-kasih', [PublikController::class, 'terimaKasih'])->name('terima-kasih');
Route::get('/cek-status', [PublikController::class, 'cekStatusForm'])->name('cek-status.form');
Route::post('/cek-status', [PublikController::class, 'cekStatus'])
    ->middleware('throttle:20,1')->name('cek-status');

// ---------- Setup admin pertama (terkunci setelah ada admin) ----------
Route::get('/setup', [SetupController::class, 'form'])->name('setup');
Route::post('/setup', [SetupController::class, 'simpan'])
    ->middleware('throttle:5,1')->name('setup.simpan');

// ---------- Admin ----------
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AuthController::class, 'formLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1')->name('login.kirim');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware(['auth', 'sesi-admin'])->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/pengajuan', [PengajuanController::class, 'index'])->name('pengajuan.index');
        Route::get('/pengajuan/ekspor', [PengajuanController::class, 'ekspor'])->name('pengajuan.ekspor');
        Route::get('/pengajuan/{pengajuan}', [PengajuanController::class, 'show'])->name('pengajuan.show');
        Route::put('/pengajuan/{pengajuan}', [PengajuanController::class, 'update'])->name('pengajuan.update');
        Route::post('/pengajuan/{pengajuan}/status', [PengajuanController::class, 'ubahStatus'])->name('pengajuan.status');
        Route::post('/pengajuan/{pengajuan}/lampiran', [PengajuanController::class, 'gantiLampiran'])->name('pengajuan.lampiran');
        Route::get('/lampiran/{lampiran}/unduh', [PengajuanController::class, 'unduhLampiran'])->name('lampiran.unduh');

        Route::get('/surat', [SuratController::class, 'index'])->name('surat.index');
        Route::get('/surat/buat', [SuratController::class, 'buat'])->name('surat.buat');
        Route::post('/surat', [SuratController::class, 'simpan'])->name('surat.simpan');
        Route::get('/surat/{surat}', [SuratController::class, 'pratinjau'])->name('surat.pratinjau');
        Route::get('/surat/{surat}/unduh/{format}', [SuratController::class, 'unduh'])->name('surat.unduh');

        Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan');
        Route::put('/pengaturan', [PengaturanController::class, 'simpan'])->name('pengaturan.simpan');
        Route::post('/pengaturan/telegram-tes', [PengaturanController::class, 'telegramTes'])->name('pengaturan.telegram-tes');
        Route::put('/pengaturan/kata-sandi', [PengaturanController::class, 'gantiKataSandi'])->name('pengaturan.kata-sandi');
        Route::delete('/pengaturan/reset-data', [PengaturanController::class, 'resetData'])
            ->middleware('throttle:5,1')->name('pengaturan.reset-data');
    });
});
