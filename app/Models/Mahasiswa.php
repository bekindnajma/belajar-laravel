<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Mahasiswa extends Model
{
    protected $fillable = [
        'nim',
        'nama',
        'jurusan',
        'ipk',
    ];

    // decimal() di MySQL dikembalikan sebagai string "3.85"; cast agar JSON berisi angka 3.85
    protected function casts(): array
    {
        return [
            'ipk' => 'float',
        ];
    }
}
