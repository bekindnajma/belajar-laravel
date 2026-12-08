<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class LaporanController extends Controller
{
    // Daftar filter yang diizinkan (whitelist)
    private const KATEGORI = ['Semua', 'Pemasukan', 'Pengeluaran'];

    // Nilai ?kategori= berasal dari pengguna. Hanya nilai di whitelist yang dipakai,
    // sisanya jatuh ke 'Semua' (mencegah nama file / header berisi karakter berbahaya).
    private function ambilKategori(Request $request): string
    {
        $kategori = $request->query('kategori', 'Semua');

        return in_array($kategori, self::KATEGORI, true) ? $kategori : 'Semua';
    }

    // Tanggal berbahasa Indonesia, contoh: 24 November 2026 (date('F') menghasilkan "November" versi Inggris)
    private function tanggalCetak(): string
    {
        return now()->locale('id')->translatedFormat('d F Y');
    }

    // Data sumber simulasi transaksi kas himpunan mahasiswa
    private function ambilDataTransaksi(string $kategori = 'Semua'): array
    {
        $semua_data = [
            ['kode' => 'TRX-001', 'tanggal' => '2026-11-01', 'keterangan' => 'Iuran Kas Anggota Bulan November', 'kategori' => 'Pemasukan', 'nominal' => 1500000],
            ['kode' => 'TRX-002', 'tanggal' => '2026-11-05', 'keterangan' => 'Pembelian Spanduk & ATK Workshop Laravel', 'kategori' => 'Pengeluaran', 'nominal' => 450000],
            ['kode' => 'TRX-003', 'tanggal' => '2026-11-10', 'keterangan' => 'Dana Sponsorship Seminar Nasional IT', 'kategori' => 'Pemasukan', 'nominal' => 3000000],
            ['kode' => 'TRX-004', 'tanggal' => '2026-11-14', 'keterangan' => 'Konsumsi Pemateri dan Panitia Workshop', 'kategori' => 'Pengeluaran', 'nominal' => 850000],
            ['kode' => 'TRX-005', 'tanggal' => '2026-11-18', 'keterangan' => 'Sewa Peralatan Sound System & Dokumentasi', 'kategori' => 'Pengeluaran', 'nominal' => 600000],
        ];

        if ($kategori !== 'Semua') {
            return array_values(array_filter($semua_data, fn ($item) => $item['kategori'] === $kategori));
        }

        return $semua_data;
    }

    // Rekap pemasukan, pengeluaran, dan saldo
    private function hitungRekap(array $transaksi): array
    {
        $total_masuk = 0;
        $total_keluar = 0;

        foreach ($transaksi as $item) {
            if ($item['kategori'] === 'Pemasukan') {
                $total_masuk += $item['nominal'];
            } else {
                $total_keluar += $item['nominal'];
            }
        }

        return [
            'total_masuk'  => $total_masuk,
            'total_keluar' => $total_keluar,
            'saldo_akhir'  => $total_masuk - $total_keluar,
        ];
    }

    // 1. Halaman laporan di web: /laporan
    public function index(Request $request)
    {
        $kategori  = $this->ambilKategori($request);
        $transaksi = $this->ambilDataTransaksi($kategori);

        return view('laporan_index', [
            'transaksi'      => $transaksi,
            'kategori_aktif' => $kategori,
            'rekap'          => $this->hitungRekap($transaksi),
        ]);
    }

    // 2. Export PDF (DomPDF): /laporan/pdf?kategori=...&mode=stream|download
    public function exportPdf(Request $request)
    {
        $kategori  = $this->ambilKategori($request);
        $mode      = $request->query('mode', 'download');
        $transaksi = $this->ambilDataTransaksi($kategori);

        $pdf = Pdf::loadView('laporan_pdf', [
            'transaksi'      => $transaksi,
            'kategori_aktif' => $kategori,
            'rekap'          => $this->hitungRekap($transaksi),
            'tanggal_cetak'  => $this->tanggalCetak(),
        ])->setPaper('a4', 'portrait');

        $nama_file = 'Laporan-Kas-' . $kategori . '-' . date('Ymd') . '.pdf';

        if ($mode === 'stream') {
            return $pdf->stream($nama_file);
        }

        return $pdf->download($nama_file);
    }

    // 3. Export Excel/CSV (UTF-8 BOM): /laporan/excel?kategori=...
    public function exportExcel(Request $request)
    {
        $kategori  = $this->ambilKategori($request);
        $transaksi = $this->ambilDataTransaksi($kategori);
        $rekap     = $this->hitungRekap($transaksi);

        $nama_file = 'Laporan-Kas-' . $kategori . '-' . date('Ymd') . '.csv';

        return response()->streamDownload(function () use ($transaksi, $rekap) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM agar Excel membaca karakter dengan benar
            fwrite($handle, "\xEF\xBB\xBF");

            // Argumen ke-5 ('') = parameter $escape. PHP 8.4 menandai pemakaian nilai bawaannya sebagai deprecated.
            fputcsv($handle, ['No', 'Kode Transaksi', 'Tanggal', 'Keterangan', 'Kategori', 'Nominal (Rp)'], ';', '"', '');

            $no = 1;
            foreach ($transaksi as $row) {
                fputcsv($handle, [
                    $no++,
                    $row['kode'],
                    $row['tanggal'],
                    $row['keterangan'],
                    $row['kategori'],
                    $row['nominal'],
                ], ';', '"', '');
            }

            fputcsv($handle, [], ';', '"', '');
            fputcsv($handle, ['', '', '', 'TOTAL PEMASUKAN', '', $rekap['total_masuk']], ';', '"', '');
            fputcsv($handle, ['', '', '', 'TOTAL PENGELUARAN', '', $rekap['total_keluar']], ';', '"', '');
            fputcsv($handle, ['', '', '', 'SALDO AKHIR', '', $rekap['saldo_akhir']], ';', '"', '');

            fclose($handle);
        }, $nama_file, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
