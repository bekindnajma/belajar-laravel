<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\MahasiswaApiController;
use App\Http\Controllers\Api\BukuApiController;

// Latihan: http://127.0.0.1:8000/api/mahasiswa
Route::apiResource('mahasiswa', MahasiswaApiController::class);

// Tugas: http://127.0.0.1:8000/api/buku
// GET & POST      /api/buku
// GET, PUT, DELETE /api/buku/{id}
Route::apiResource('buku', BukuApiController::class);
