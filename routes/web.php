<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\RingkasanController;
use App\Http\Controllers\SiswaController;
use App\Http\Controllers\Teams\TeamInvitationController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\AdminSaja;
use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login')->name('home');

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

    Route::get('siswa', [SiswaController::class, 'index']);
    Route::post('siswa', [SiswaController::class, 'store']);
    Route::put('siswa/{siswa}', [SiswaController::class, 'update']);
    Route::delete('siswa/{siswa}', [SiswaController::class, 'destroy'])->middleware(AdminSaja::class);

    Route::get('pembayaran', [PembayaranController::class, 'index']);
    Route::post('pembayaran', [PembayaranController::class, 'store']);
    Route::put('pembayaran/{pembayaran}', [PembayaranController::class, 'update'])->middleware(AdminSaja::class);
    Route::delete('pembayaran/{pembayaran}', [PembayaranController::class, 'destroy'])->middleware(AdminSaja::class);

    Route::get('laporan', [LaporanController::class, 'index']);
    Route::get('laporan/rekap', [LaporanController::class, 'rekapPdf']);
    Route::get('laporan/{siswa}', [LaporanController::class, 'show']);

        Route::middleware(AdminSaja::class)->group(function () {
        Route::get('users', [UserController::class, 'index']);
        Route::post('users', [UserController::class, 'store']);
        Route::put('users/{user}', [UserController::class, 'update']);
        Route::delete('users/{user}', [UserController::class, 'destroy']);

        Route::get('keringanan', [\App\Http\Controllers\KeringananController::class, 'index']);
        Route::post('keringanan', [\App\Http\Controllers\KeringananController::class, 'store']);
        Route::put('keringanan/{keringanan}', [\App\Http\Controllers\KeringananController::class, 'update']);
        Route::delete('keringanan/{keringanan}', [\App\Http\Controllers\KeringananController::class, 'destroy']);
    });
});

Route::get('laporan-ortu/{siswa}', [LaporanController::class, 'show'])
    ->middleware('signed:relative')
    ->name('laporan.ortu');

require __DIR__.'/settings.php';