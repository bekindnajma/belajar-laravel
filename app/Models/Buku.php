<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Buku extends Model
{
    // Keempat atribut wajib didaftarkan agar Buku::create() diizinkan (mass assignment)
    protected $fillable = [
        'kode_buku',
        'judul_buku',
        'penulis',
        'stok',
    ];

    protected function casts(): array
    {
        return [
            'stok' => 'integer',
        ];
    }
}
