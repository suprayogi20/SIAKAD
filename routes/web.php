<?php

use App\Http\Controllers\Master\DosenController;
use App\Http\Controllers\Master\FakultasController;
use App\Http\Controllers\Master\GedungController;
use App\Http\Controllers\Master\KalenderAkademikController;
use App\Http\Controllers\Master\PeriodeController;
use App\Http\Controllers\Master\ProgramStudiController;
use App\Http\Controllers\Master\RuangController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('auth')->group(function () {
    Route::view('/dashboard', 'dashboard')->name('dashboard');

    // Master data — hanya pemegang izin master.kelola (BAAK & admin)
    Route::middleware('permission:master.kelola')->prefix('master')->name('master.')->group(function () {
        Route::resource('fakultas', FakultasController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['fakultas' => 'fakultas']);
        Route::resource('program-studi', ProgramStudiController::class)
            ->only(['index', 'store', 'update', 'destroy']);
        Route::resource('periode', PeriodeController::class)
            ->only(['index', 'store', 'update', 'destroy']);
        Route::patch('periode/{periode}/aktifkan', [PeriodeController::class, 'aktifkan'])
            ->name('periode.aktifkan');
        Route::resource('kalender-akademik', KalenderAkademikController::class)
            ->only(['index', 'store', 'update', 'destroy']);
        Route::resource('gedung', GedungController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['gedung' => 'gedung']);
        Route::resource('ruang', RuangController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['ruang' => 'ruang']);
        Route::resource('dosen', DosenController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['dosen' => 'dosen']);
    });
});
