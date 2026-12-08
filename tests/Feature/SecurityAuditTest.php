<?php

namespace Tests\Feature;

use Illuminate\Database\Eloquent\Model;
use Tests\TestCase;

/**
 * Audit statis otomatis untuk Tugas Pertemuan 19.
 * Tidak menyentuh database, jadi aman dijalankan kapan saja:
 *   php artisan test --filter SecurityAuditTest
 *
 * Batasan: ini pemeriksaan pola teks. Lolos di sini BUKAN bukti proyek bebas celah;
 * tes ini hanya menangkap kesalahan umum yang disebut di modul.
 */
class SecurityAuditTest extends TestCase
{
    // File view bawaan Laravel yang bukan buatan kita
    private const ABAIKAN_VIEW = ['welcome.blade.php'];

    private function berkas(string $folder, string $akhiran): array
    {
        if (!is_dir($folder)) {
            return [];
        }

        $hasil = [];
        $iter = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($folder, \FilesystemIterator::SKIP_DOTS));
        foreach ($iter as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), $akhiran)) {
                $hasil[] = $file->getPathname();
            }
        }

        return $hasil;
    }

    public function test_tidak_ada_output_mentah_pada_view_blade(): void
    {
        $temuan = [];
        foreach ($this->berkas(resource_path('views'), '.blade.php') as $f) {
            if (in_array(basename($f), self::ABAIKAN_VIEW, true)) {
                continue;
            }
            if (str_contains(file_get_contents($f), '{!!')) {
                $temuan[] = $f;
            }
        }

        $this->assertSame([], $temuan, "Ditemukan sintaks output mentah pada:\n" . implode("\n", $temuan));
    }

    public function test_tidak_ada_raw_query_berbahaya_di_app(): void
    {
        $pola = [
            // Method raw: wajib ditinjau manual & memakai binding
            '/\b(whereRaw|orderByRaw|selectRaw|havingRaw|groupByRaw)\s*\(/',
            '/DB::unprepared\s*\(/',
            // DB::select/statement dengan string berkutip ganda yang menyisipkan variabel
            '/DB::(select|statement|insert|update|delete)\s*\(\s*"[^"]*\$/',
        ];

        $temuan = [];
        foreach ($this->berkas(app_path(), '.php') as $f) {
            $isi = file_get_contents($f);
            foreach ($pola as $p) {
                if (preg_match($p, $isi)) {
                    $temuan[] = $f;
                    break;
                }
            }
        }

        $this->assertSame([], $temuan, "Periksa manual kueri raw pada:\n" . implode("\n", $temuan));
    }

    public function test_setiap_form_post_memiliki_csrf(): void
    {
        $temuan = [];
        foreach ($this->berkas(resource_path('views'), '.blade.php') as $f) {
            $isi = file_get_contents($f);
            $adaFormTulis = preg_match('/<form[^>]*method\s*=\s*["\']?(post|put|patch|delete)/i', $isi);
            if ($adaFormTulis && !str_contains($isi, '@csrf')) {
                $temuan[] = $f;
            }
        }

        $this->assertSame([], $temuan, "Form tulis tanpa @csrf pada:\n" . implode("\n", $temuan));
    }

    public function test_model_eloquent_mendefinisikan_fillable(): void
    {
        $temuan = [];
        foreach ($this->berkas(app_path('Models'), '.php') as $f) {
            $kelas = 'App\\Models\\' . basename($f, '.php');

            if (!class_exists($kelas) || !is_subclass_of($kelas, Model::class)) {
                continue; // kelas statis biasa (mis. MataKuliah) dilewati
            }

            $m = new $kelas();
            if ($m->getFillable() === [] || $m->getGuarded() === []) {
                $temuan[] = $kelas;
            }
        }

        $this->assertSame([], $temuan, "Model tanpa \$fillable / dengan \$guarded=[] :\n" . implode("\n", $temuan));
    }

    public function test_cookie_sesi_httponly_dan_samesite(): void
    {
        $this->assertTrue((bool) config('session.http_only'), "session.http_only harus true");
        $this->assertContains(config('session.same_site'), ['lax', 'strict'], "session.same_site harus lax/strict");
    }
}
