<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Katalog Buku</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 12px; color: #222; }
        .kop-surat { text-align: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 20px; }
        .kop-surat h2 { margin: 0; font-size: 18px; text-transform: uppercase; }
        .kop-surat h4 { margin: 4px 0; font-size: 13px; font-weight: normal; }
        .kop-surat p { margin: 2px 0; font-size: 10px; color: #555; }
        .meta-info { width: 100%; margin-bottom: 15px; }
        .meta-info td { padding: 3px 0; border: none; }
        .data-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .data-table th, .data-table td { border: 1px solid #333; padding: 7px; text-align: left; }
        .data-table th { background-color: #2c3e50; color: #ffffff; text-align: center; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .total-row { background-color: #f2f2f2; font-weight: bold; }
        .ttd-table { width: 100%; margin-top: 40px; }
        .ttd-table td { border: none; text-align: center; width: 50%; vertical-align: top; }
        .ruang-ttd { height: 65px; }
    </style>
</head>
<body>
    <div class="kop-surat">
        <h2>Perpustakaan Digital Universitas</h2>
        <h4>Laporan Rekapitulasi Koleksi Buku</h4>
        <p>Gedung Rektorat Lantai 2 | Sistem Informasi E-Perpustakaan Kampus</p>
    </div>

    <table class="meta-info">
        <tr>
            <td style="width: 20%;"><b>Filter Status</b></td>
            <td style="width: 30%;">: {{ $status_aktif }}</td>
            <td style="width: 20%;"><b>Tanggal Cetak</b></td>
            <td style="width: 30%;">: {{ $tanggal_cetak }}</td>
        </tr>
        <tr>
            <td><b>Jumlah Data</b></td>
            <td>: {{ $rekap['total_judul'] }} Judul</td>
            <td><b>Status Dokumen</b></td>
            <td>: Resmi (Otomatis dari Sistem)</td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 6%;">No</th>
                <th style="width: 14%;">Kode</th>
                <th style="width: 34%;">Judul Buku</th>
                <th style="width: 22%;">Penulis</th>
                <th style="width: 10%;">Stok</th>
                <th style="width: 14%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($bukus as $buku)
            <tr>
                <td class="text-center">{{ $loop->iteration }}</td>
                <td class="text-center">{{ $buku->kode_buku }}</td>
                <td>{{ $buku->judul_buku }}</td>
                <td>{{ $buku->penulis }}</td>
                <td class="text-center">{{ $buku->stok }}</td>
                <td class="text-center">{{ $buku->stok > 0 ? 'Tersedia' : 'Habis' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="text-center">Tidak ada data buku untuk filter ini.</td>
            </tr>
            @endforelse
            <tr class="total-row">
                <td colspan="4" class="text-right">Total Judul Buku</td>
                <td colspan="2" class="text-center">{{ $rekap['total_judul'] }} judul</td>
            </tr>
            <tr class="total-row">
                <td colspan="4" class="text-right">Total Eksemplar (Stok)</td>
                <td colspan="2" class="text-center">{{ $rekap['total_eksemplar'] }} eksemplar</td>
            </tr>
            <tr class="total-row" style="background-color: #f8d7da;">
                <td colspan="4" class="text-right">Judul dengan Stok Habis</td>
                <td colspan="2" class="text-center">{{ $rekap['judul_habis'] }} judul</td>
            </tr>
        </tbody>
    </table>

    <table class="ttd-table">
        <tr>
            <td>
                Mengetahui,<br>
                <b>Kepala Perpustakaan</b>
                <div class="ruang-ttd"></div>
                <u><b>( ........................................ )</b></u>
            </td>
            <td>
                Tangerang Selatan, {{ $tanggal_cetak }}<br>
                <b>Pustakawan</b>
                <div class="ruang-ttd"></div>
                <u><b>( ........................................ )</b></u>
            </td>
        </tr>
    </table>
</body>
</html>
