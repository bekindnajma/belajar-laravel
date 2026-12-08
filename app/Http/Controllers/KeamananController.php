<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Anggota;
use App\Models\Komentar;

class KeamananController extends Controller
{
    public function index(Request $request)
    {
        // Mengisi 3 data awal jika tabel masih kosong (khusus lab; sebaiknya memakai Seeder di aplikasi sungguhan)
        if (Anggota::count() === 0) {
            $dataAwal = [
                ['kode_anggota' => 'AGT-001', 'nama' => 'Rizky Pratama', 'email' => 'rizky@kampus.ac.id', 'status' => 'Aktif'],
                ['kode_anggota' => 'AGT-002', 'nama' => 'Siti Nabila',   'email' => 'siti@kampus.ac.id',  'status' => 'Aktif'],
                ['kode_anggota' => 'AGT-003', 'nama' => 'Budi Hartono',  'email' => 'budi@kampus.ac.id',  'status' => 'Aktif'],
            ];

            foreach ($dataAwal as $row) {
                Anggota::firstOrCreate(['kode_anggota' => $row['kode_anggota']], $row);
            }
        }

        // 1. WHITELIST KOLOM PENGURUTAN: binding tidak bisa mengikat nama kolom,
        //    jadi nilai ?sort= HARUS dicocokkan dengan daftar putih.
        $kolomDiizinkan = ['kode_anggota', 'nama'];
        $sortInput = $request->query('sort', 'kode_anggota');
        $sort = in_array($sortInput, $kolomDiizinkan, true) ? $sortInput : 'kode_anggota';

        // 2. Ambil keyword hanya jika berupa string. ?q[]=x menghasilkan array dan
        //    akan memicu "Array to string conversion" (error 500) pada kode tanpa pemeriksaan ini.
        $mentah  = $request->query('q');
        $keyword = is_string($mentah) ? mb_substr(trim($mentah), 0, 50) : '';

        $query = Anggota::query();

        if ($keyword !== '') {
            // Eloquent memakai PDO parameter binding -> aman dari SQL Injection.
            // addcslashes: karakter % dan _ pada input diperlakukan sebagai teks biasa, bukan wildcard LIKE (MySQL).
            $like = '%' . addcslashes($keyword, '\\%_') . '%';

            $query->where(function ($subQuery) use ($like) {
                $subQuery->where('kode_anggota', 'like', $like)
                         ->orWhere('nama', 'like', $like);
            });
        }

        $anggota = $query->orderBy($sort, 'asc')->get();

        // 3. Komentar terbaru
        $komentar = Komentar::latest()->get();

        return view('keamanan_lab', [
            'anggota'  => $anggota,
            'komentar' => $komentar,
            'keyword'  => $keyword,
            'sort'     => $sort,
        ]);
    }

    public function simpanKomentar(Request $request)
    {
        // Validasi server-side sebelum menyimpan
        $validated = $request->validate([
            'pengirim'     => 'required|string|max:60',
            'isi_komentar' => 'required|string|max:300',
        ]);

        // Hanya data tervalidasi yang disimpan (anti Mass Assignment)
        Komentar::create($validated);

        return redirect('/lab-keamanan')
            ->with('sukses', 'Komentar berhasil disimpan dan ditampilkan aman dengan Blade Escaping!');
    }
}
