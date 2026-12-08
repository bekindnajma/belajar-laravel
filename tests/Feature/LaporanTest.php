<?php

namespace Tests\Feature;

use Tests\TestCase;

class LaporanTest extends TestCase
{
    public function test_halaman_laporan_menampilkan_semua_transaksi(): void
    {
        $response = $this->get('/laporan');

        $response->assertStatus(200);
        $response->assertSee('TRX-001');
        $response->assertSee('TRX-005');
        // Saldo semua transaksi: 4.500.000 - 1.900.000 = 2.600.000
        $response->assertSee('2.600.000');
    }

    public function test_filter_pengeluaran_menyembunyikan_pemasukan(): void
    {
        $response = $this->get('/laporan?kategori=Pengeluaran');

        $response->assertStatus(200);
        $response->assertSee('TRX-002');
        $response->assertDontSee('TRX-001');
    }

    public function test_kategori_tidak_valid_jatuh_ke_semua(): void
    {
        $response = $this->get('/laporan?kategori=Ngawur');

        $response->assertStatus(200);
        $response->assertSee('TRX-001');
    }

    public function test_export_csv_berisi_bom_dan_rekap(): void
    {
        $response = $this->get('/laporan/excel');

        $response->assertStatus(200);
        $isi = $response->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $isi);
        $this->assertStringContainsString('SALDO AKHIR', $isi);
        $this->assertStringContainsString('2600000', $isi);
    }

    public function test_export_pdf_mengembalikan_file_pdf(): void
    {
        $response = $this->get('/laporan/pdf?kategori=Pemasukan&mode=stream');

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
    }
}
