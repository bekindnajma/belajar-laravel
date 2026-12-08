<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MataKuliahController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\NilaiAkademikController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LaporanBukuController;
use App\Http\Controllers\KeamananController;

Route::get('/', function () {
    return view('welcome');
});

/* ===== Pertemuan 13: MVC ===== */
Route::prefix('matakuliah')->group(function () {
    Route::get('/', [MataKuliahController::class, 'index']);
    Route::get('/{kode}', [MataKuliahController::class, 'detail']);
});

/* ===== Pertemuan 14: Autentikasi & Otorisasi Role ===== */
Route::get('/register', [AuthController::class, 'tampilRegister']);
Route::post('/register', [AuthController::class, 'prosesRegister']);
Route::get('/login', [AuthController::class, 'tampilLogin'])->name('login');
Route::post('/login', [AuthController::class, 'prosesLogin']);

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [AuthController::class, 'dashboard']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/panel-admin', function () {
        return "<h1>Panel Ruang Server Admin</h1><p>Halo Admin! Kamu memiliki hak akses penuh di halaman ini.</p><a href='/dashboard'>Kembali ke Dashboard</a>";
    })->middleware('role:admin');

    Route::get('/krs-mahasiswa', function () {
        return "<h1>Halaman Pengisian KRS Mahasiswa</h1><p>Silakan pilih mata kuliah sesuai peminatan kamu semester ini.</p><a href='/dashboard'>Kembali ke Dashboard</a>";
    })->middleware('role:mahasiswa');
});

/* ===== Pertemuan 15: Halaman Client pengonsumsi RESTful API ===== */
Route::get('/client-mahasiswa', function () {
    return view('client_mahasiswa');
});

/* ===== Tugas Pertemuan 15: Web Client Katalog Buku ===== */
Route::prefix('perpus')->group(function () {
    Route::get('/katalog-api', function () {
        return view('perpus_katalog_api');
    });

    /* ===== Tugas Pertemuan 17: Laporan Katalog Buku ===== */
    Route::prefix('laporan-buku')->group(function () {
        Route::get('/', [LaporanBukuController::class, 'index']);
        Route::get('/pdf', [LaporanBukuController::class, 'exportPdf']);
        Route::get('/excel', [LaporanBukuController::class, 'exportExcel']);
    });
});

/* ===== Pertemuan 17: Laporan Kas Himpunan (Filter, Print, PDF, CSV) ===== */
Route::prefix('laporan')->group(function () {
    Route::get('/', [LaporanController::class, 'index']);
    Route::get('/pdf', [LaporanController::class, 'exportPdf']);
    Route::get('/excel', [LaporanController::class, 'exportExcel']);
});

/* ===== Pertemuan 19: Laboratorium Keamanan Web (Anti-XSS & Anti-SQLi) ===== */
Route::prefix('lab-keamanan')->group(function () {
    Route::get('/', [KeamananController::class, 'index']);
    // throttle: maks. 10 komentar per menit per IP (lapisan tambahan terhadap spam/brute force)
    Route::post('/komentar', [KeamananController::class, 'simpanKomentar'])->middleware('throttle:10,1');
});

/* ===== Pertemuan 16: Error Handling, Debugging, Testing ===== */
Route::prefix('uji-nilai')->group(function () {
    Route::get('/', [NilaiAkademikController::class, 'index']);
    Route::get('/hitung/{nim}', [NilaiAkademikController::class, 'hitungIp']);
});
