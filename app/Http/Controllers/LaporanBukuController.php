<?php

namespace App\Http\Controllers;

use App\Models\Buku;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class LaporanBukuController extends Controller
{
    // Whitelist filter status stok
    private const STATUS = ['Semua', 'Tersedia', 'Habis'];

    private function ambilStatus(Request $request): string
    {
        $status = $request->query('status', 'Semua');

        return in_array($status, self::STATUS, true) ? $status : 'Semua';
    }

    private function tanggalCetak(): string
    {
        return now()->locale('id')->translatedFormat('d F Y');
    }

    // Sumber data: tabel bukus (diisi lewat halaman /perpus/katalog-api atau API Pertemuan 15)
    private function ambilBuku(string $status)
    {
        $query = Buku::query()->orderBy('kode_buku');

        if ($status === 'Tersedia') {
            $query->where('stok', '>', 0);
        } elseif ($status === 'Habis') {
            $query->where('stok', 0);
        }

        return $query->get();
    }

    // Baris rekapitulasi total
    private function hitungRekap($bukus): array
    {
        return [
            'total_judul'     => $bukus->count(),
            'total_eksemplar' => (int) $bukus->sum('stok'),
            'judul_habis'     => $bukus->where('stok', 0)->count(),
        ];
    }

    // Mencegah CSV/Formula Injection: sel berawalan = + - @ akan dieksekusi sebagai rumus oleh Excel
    private function amanCsv($nilai)
    {
        if (is_string($nilai) && $nilai !== '' && in_array($nilai[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $nilai;
        }

        return $nilai;
    }

    // Halaman laporan: /perpus/laporan-buku
    public function index(Request $request)
    {
        $status = $this->ambilStatus($request);
        $bukus  = $this->ambilBuku($status);

        return view('laporan_buku_index', [
            'bukus'        => $bukus,
            'status_aktif' => $status,
            'rekap'        => $this->hitungRekap($bukus),
        ]);
    }

    // Export PDF: /perpus/laporan-buku/pdf?status=...&mode=stream|download
    public function exportPdf(Request $request)
    {
        $status = $this->ambilStatus($request);
        $mode   = $request->query('mode', 'download');
        $bukus  = $this->ambilBuku($status);

        $pdf = Pdf::loadView('laporan_buku_pdf', [
            'bukus'         => $bukus,
            'status_aktif'  => $status,
            'rekap'         => $this->hitungRekap($bukus),
            'tanggal_cetak' => $this->tanggalCetak(),
        ])->setPaper('a4', 'portrait');

        $nama_file = 'Laporan-Katalog-Buku-' . $status . '-' . date('Ymd') . '.pdf';

        return $mode === 'stream' ? $pdf->stream($nama_file) : $pdf->download($nama_file);
    }

    // Export Excel/CSV: /perpus/laporan-buku/excel?status=...
    public function exportExcel(Request $request)
    {
        $status = $this->ambilStatus($request);
        $bukus  = $this->ambilBuku($status);
        $rekap  = $this->hitungRekap($bukus);

        $nama_file = 'Laporan-Katalog-Buku-' . $status . '-' . date('Ymd') . '.csv';

        return response()->streamDownload(function () use ($bukus, $rekap) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM agar terbuka rapi di Excel dan Google Sheets
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['No', 'Kode Buku', 'Judul Buku', 'Penulis', 'Stok', 'Status'], ';', '"', '');

            $no = 1;
            foreach ($bukus as $buku) {
                fputcsv($handle, [
                    $no++,
                    $this->amanCsv($buku->kode_buku),
                    $this->amanCsv($buku->judul_buku),
                    $this->amanCsv($buku->penulis),
                    $buku->stok,
                    $buku->stok > 0 ? 'Tersedia' : 'Habis',
                ], ';', '"', '');
            }

            fputcsv($handle, [], ';', '"', '');
            fputcsv($handle, ['', '', '', 'TOTAL JUDUL BUKU', '', $rekap['total_judul']], ';', '"', '');
            fputcsv($handle, ['', '', '', 'TOTAL EKSEMPLAR (STOK)', '', $rekap['total_eksemplar']], ';', '"', '');
            fputcsv($handle, ['', '', '', 'JUDUL STOK HABIS', '', $rekap['judul_habis']], ';', '"', '');

            fclose($handle);
        }, $nama_file, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
