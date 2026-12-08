<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Buku;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class BukuApiController extends Controller
{
    // GET /api/buku -> seluruh koleksi buku (200 OK)
    public function index()
    {
        $bukus = Buku::orderBy('id', 'asc')->get();

        return response()->json([
            'status'      => true,
            'pesan'       => 'Daftar koleksi buku berhasil diambil',
            'jumlah_data' => $bukus->count(),
            'data'        => $bukus
        ], 200);
    }

    // POST /api/buku -> tambah buku (201 Created / 422 Unprocessable)
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'kode_buku'  => 'required|string|max:30|unique:bukus,kode_buku',
            'judul_buku' => 'required|string|max:200',
            'penulis'    => 'required|string|max:100',
            'stok'       => 'required|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'pesan'  => 'Validasi gagal! Periksa kembali data buku yang dikirim.',
                'errors' => $validator->errors()
            ], 422);
        }

        $buku = Buku::create($request->only(['kode_buku', 'judul_buku', 'penulis', 'stok']));

        return response()->json([
            'status' => true,
            'pesan'  => 'Buku baru berhasil ditambahkan ke katalog',
            'data'   => $buku
        ], 201);
    }

    // GET /api/buku/{id} -> detail satu buku (200 OK / 404 Not Found)
    public function show(string $id)
    {
        $buku = Buku::find($id);

        if (!$buku) {
            return response()->json([
                'status' => false,
                'pesan'  => 'Buku dengan ID tersebut tidak ditemukan!'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'pesan'  => 'Detail buku ditemukan',
            'data'   => $buku
        ], 200);
    }

    // PUT /api/buku/{id} -> perbarui buku (200 OK / 404 / 422)
    public function update(Request $request, string $id)
    {
        $buku = Buku::find($id);

        if (!$buku) {
            return response()->json([
                'status' => false,
                'pesan'  => 'Buku yang akan diperbarui tidak ditemukan!'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'kode_buku'  => ['required', 'string', 'max:30', Rule::unique('bukus', 'kode_buku')->ignore($buku->id)],
            'judul_buku' => 'required|string|max:200',
            'penulis'    => 'required|string|max:100',
            'stok'       => 'required|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'pesan'  => 'Validasi gagal saat memperbarui data buku!',
                'errors' => $validator->errors()
            ], 422);
        }

        $buku->update($request->only(['kode_buku', 'judul_buku', 'penulis', 'stok']));

        return response()->json([
            'status' => true,
            'pesan'  => 'Data buku berhasil diperbarui',
            'data'   => $buku
        ], 200);
    }

    // DELETE /api/buku/{id} -> hapus buku (200 OK / 404 Not Found)
    public function destroy(string $id)
    {
        $buku = Buku::find($id);

        if (!$buku) {
            return response()->json([
                'status' => false,
                'pesan'  => 'Buku yang akan dihapus tidak ditemukan!'
            ], 404);
        }

        $buku->delete();

        return response()->json([
            'status' => true,
            'pesan'  => 'Buku berhasil dihapus dari katalog'
        ], 200);
    }
}
