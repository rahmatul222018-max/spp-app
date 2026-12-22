<?php

use App\Http\Controllers\CicilanController;
use App\Http\Controllers\KeringananController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\RingkasanController;
use App\Http\Controllers\RiwayatController;
use App\Http\Controllers\SiswaController;
use App\Http\Controllers\SiswaImportController;
use App\Http\Controllers\Teams\TeamInvitationController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\AdminSaja;
use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Halaman depan (deskripsi + sejarah sekolah) sebelum login
Route::get('/', fn () => Inertia::render('Beranda'))->name('home');

// Register publik ditutup
Route::get('register', fn () => redirect('/login'))->name('register');
Route::post('register', fn () => abort(403))->name('register.store');

Route::prefix('{current_team}')
    ->middleware(['auth', 'verified', EnsureTeamMembership::class])
    ->group(function () {
        Route::get('dashboard', RingkasanController::class)->name('dashboard');
    });

Route::middleware('auth')->group(function () {
    Route::post('invitations/{invitation}/accept', [TeamInvitationController::class, 'accept'])->name('invitations.accept');
    Route::delete('invitations/{invitation}', [TeamInvitationController::class, 'decline'])->name('invitations.decline');

    // ===== Admin dan Pengurus Keuangan =====
    Route::get('pembayaran', [PembayaranController::class, 'index']);
    Route::post('pembayaran', [PembayaranController::class, 'store']);
    Route::post('pembayaran/{siswa}/kirim-wa', [PembayaranController::class, 'kirimWa']);

    Route::get('cicilan', [CicilanController::class, 'index']);
    Route::post('cicilan', [CicilanController::class, 'store']);
    Route::delete('cicilan/{cicilan}', [CicilanController::class, 'destroy']);

    Route::get('riwayat', [RiwayatController::class, 'index']);
    Route::get('riwayat-siswa/{siswa}', [RiwayatController::class, 'siswa']);

    Route::get('laporan', [LaporanController::class, 'index']);
    Route::get('laporan/rekap', [LaporanController::class, 'rekapPdf']);
    Route::get('laporan/{siswa}', [LaporanController::class, 'show']);

    // ===== Khusus Admin =====
    Route::middleware(AdminSaja::class)->group(function () {
        Route::put('pembayaran/{pembayaran}', [PembayaranController::class, 'update']);
        Route::delete('pembayaran/{pembayaran}', [PembayaranController::class, 'destroy']);

        Route::post('siswa/hapus-terpilih', [SiswaController::class, 'hapusTerpilih']);
        Route::post('siswa/hapus-semua', [SiswaController::class, 'hapusSemua']);
        Route::get('siswa/pdf', [SiswaController::class, 'pdf']);
        Route::get('siswa/template', [SiswaImportController::class, 'template']);
        Route::post('siswa/import', [SiswaImportController::class, 'store']);
        Route::get('siswa', [SiswaController::class, 'index']);
        Route::post('siswa', [SiswaController::class, 'store']);
        Route::put('siswa/{siswa}', [SiswaController::class, 'update']);
        Route::delete('siswa/{siswa}', [SiswaController::class, 'destroy']);

        Route::get('users', [UserController::class, 'index']);
        Route::post('users', [UserController::class, 'store']);
        Route::put('users/{user}', [UserController::class, 'update']);
        Route::delete('users/{user}', [UserController::class, 'destroy']);

        Route::get('keringanan', [KeringananController::class, 'index']);
        Route::post('keringanan', [KeringananController::class, 'store']);
        Route::put('keringanan/{keringanan}', [KeringananController::class, 'update']);
        Route::delete('keringanan/{keringanan}', [KeringananController::class, 'destroy']);
    });
});

Route::get('laporan-ortu/{siswa}', [LaporanController::class, 'show'])
    ->middleware('signed:relative')
    ->name('laporan.ortu');

require __DIR__.'/settings.php';
