<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Halaman publik /v/{kode}: memeriksa berkas PDF RME (resume, asesmen IGD, formulir KFR) lewat API RME di LAN.
 * TTE tidak menyimpan data berkas; semua jawaban berasal dari RME.
 */
class RmeBerkasVerifikasiTest extends TestCase
{
    private const API = 'http://192.168.10.20/api/verifikasi/3Q0RDB8645CJ';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'tte.rme_verifikasi_enabled' => true,
            'tte.rme.url' => 'http://192.168.10.20',
            'tte.rme.kunci' => 'rahasia-uji',
            'tte.rme.timeout' => 3,
        ]);
    }

    private function jawaban(string $status, array $ubah = []): array
    {
        return array_merge([
            'status' => $status,
            'jenis' => 'Resume Medis Rawat Jalan',
            'pasien' => 'I*** A*** N***, TN',
            'no_rm' => '****70',
            'tgl_pelayanan' => '2026-09-10',
            'tgl_pelayanan_akhir' => null,
            'unit' => 'Poli Rehabilitasi Medik',
            'dokter' => 'dr. Sulistyo Rinny, Sp.M',
            'label_tanda' => 'Diverifikasi dokter',
            'ditandai_pada' => '2026-09-10T11:42:00+08:00',
            'dicetak_pada' => '2026-09-10T11:45:00+08:00',
            'versi_baru_dicetak_pada' => $status === 'diganti' ? '2026-09-12T08:05:00+08:00' : null,
            'kode' => '3Q0R-DB86-45CJ',
        ], $ubah);
    }

    private function assertHeaderKeamanan($response): void
    {
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $response->assertHeader('Referrer-Policy', 'no-referrer');
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_saklar_mati_halaman_404(): void
    {
        config(['tte.rme_verifikasi_enabled' => false]);
        Http::fake();

        $this->get('/v/3Q0RDB8645CJ')->assertNotFound();
        $this->get('/v')->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_kode_dinormalkan_dan_dikirim_dengan_kunci(): void
    {
        Http::fake([self::API => Http::response($this->jawaban('berlaku'))]);

        $this->get('/v/3q0r-db86-45cj')->assertOk();

        Http::assertSent(fn (Request $r) => $r->url() === self::API
            && $r->method() === 'GET'
            && $r->header('X-Kunci-Verifikasi') === ['rahasia-uji']);
    }

    public function test_berlaku_menampilkan_identitas_tersamar_dan_dokter(): void
    {
        Http::fake([self::API => Http::response($this->jawaban('berlaku'))]);

        $res = $this->get('/v/3Q0RDB8645CJ');

        $res->assertOk()
            ->assertSee('Berkas terdaftar dan berlaku')
            ->assertSee('dr. Sulistyo Rinny, Sp.M')
            ->assertSee('I*** A*** N***, TN', false)
            ->assertSee('3Q0R-DB86-45CJ');
        $this->assertHeaderKeamanan($res);
    }

    public function test_judul_tiap_status(): void
    {
        $judul = [
            'diganti' => 'Sudah diganti versi lebih baru',
            'berubah' => 'Isi berkas sudah berubah',
            'dibuka_kembali' => 'Resume dibuka kembali oleh dokter',
            'dihapus' => 'Berkas tidak ada lagi di RME',
        ];

        $status = null;
        Http::fake(function () use (&$status) {
            return Http::response($this->jawaban($status));
        });

        foreach ($judul as $status => $teks) {
            $this->get('/v/3Q0RDB8645CJ')->assertOk()->assertSee($teks)->assertDontSee('Berkas terdaftar dan berlaku');
        }
    }

    public function test_rme_404_kode_tidak_terdaftar_dengan_form(): void
    {
        Http::fake([self::API => Http::response(['status' => 'tidak_terdaftar'], 404)]);

        $res = $this->get('/v/3Q0RDB8645CJ');

        $res->assertNotFound()->assertSee('Kode tidak terdaftar')->assertSee('name="kode"', false);
        $this->assertHeaderKeamanan($res);
    }

    public static function gangguanRme(): array
    {
        return ['403' => ['403'], '500' => ['500'], 'putus' => ['putus']];
    }

    #[DataProvider('gangguanRme')]
    public function test_rme_403_500_atau_putus_belum_bisa_diperiksa_dan_dicatat(string $jenis): void
    {
        Log::spy();
        Http::fake([self::API => match ($jenis) {
            '403' => Http::response('', 403),
            '500' => Http::response('galat', 500),
            'putus' => Http::failedConnection(),
        }]);

        $res = $this->get('/v/3Q0RDB8645CJ');

        $res->assertStatus(503)->assertSee('Belum bisa diperiksa')->assertDontSee('tidak terdaftar')
            ->assertSee('name="kode"', false);
        $this->assertHeaderKeamanan($res);
        Log::shouldHaveReceived('warning')->once();
    }

    public function test_jawaban_200_tanpa_status_dikenal_dianggap_gangguan(): void
    {
        Log::spy();
        Http::fake([self::API => Http::response(['status' => 'aneh'])]);

        $this->get('/v/3Q0RDB8645CJ')->assertStatus(503)->assertSee('Belum bisa diperiksa');
        Log::shouldHaveReceived('warning')->once();
    }

    public function test_log_tidak_memuat_kunci(): void
    {
        Log::spy();
        Http::fake([self::API => Http::response('', 403)]);

        $this->get('/v/3Q0RDB8645CJ');

        Log::shouldHaveReceived('warning')->withArgs(
            fn (string $pesan, array $konteks = []) => ! str_contains($pesan . json_encode($konteks), 'rahasia-uji')
        )->once();
    }

    public function test_format_kode_salah_tidak_memanggil_rme(): void
    {
        Http::fake();

        $this->get('/v/3Q0R-DB86-45CU')->assertNotFound()->assertSee('Kode tidak terdaftar');

        Http::assertNothingSent();
    }

    public function test_form_kode_dialihkan_ke_kode_ternormalkan(): void
    {
        Http::fake();

        $this->get('/v?kode=' . urlencode('3q0r db86 45cj'))->assertRedirect('/v/3Q0RDB8645CJ')->assertStatus(302);
        $this->get('/v?kode=O0OO-iiii-LLLL')->assertRedirect('/v/000011111111');

        Http::assertNothingSent();
    }

    public function test_form_kosong_dan_kode_isian_salah(): void
    {
        Http::fake();

        $form = $this->get('/v');
        $form->assertOk()->assertSee('name="kode"', false)->assertDontSee('Kode tidak terdaftar');
        $this->assertHeaderKeamanan($form);

        $this->get('/v?kode=abc')->assertNotFound()->assertSee('Kode tidak terdaftar');
        Http::assertNothingSent();
    }

    public function test_tampilan_bersama_semua_keadaan(): void
    {
        $status = 'berlaku';
        Http::fake(function () use (&$status) {
            return $status === 'putus' ? Http::failedConnection() : Http::response($this->jawaban($status));
        });

        foreach (['berlaku', 'diganti', 'putus'] as $status) {
            $html = $this->get('/v/3Q0RDB8645CJ')->getContent();
            $this->assertStringContainsString('<html lang="id"', $html, $status);
            $this->assertStringContainsString('<meta name="robots" content="noindex, nofollow">', $html, $status);
            $this->assertStringContainsString('alt="Logo RSU Nirwana"', $html, $status);
            $this->assertStringContainsString('Halaman ini mencatat bahwa berkas dibuat dan ditandai dokter lewat RME RSU Nirwana.', $html, $status);
            foreach (['tersertifikasi', 'ditandatangani', 'lucide', 'fonts.googleapis'] as $terlarang) {
                $this->assertStringNotContainsString($terlarang, strtolower($html), "$status: $terlarang");
            }
        }
    }

    public function test_rincian_berlaku_dengan_waktu_wita(): void
    {
        Http::fake([self::API => Http::response($this->jawaban('berlaku'))]);

        $this->get('/v/3Q0RDB8645CJ')
            ->assertSee('Isi berkas sama dengan yang tercatat di RME.')
            ->assertSee('Resume Medis Rawat Jalan')
            ->assertSee('10 September 2026')
            ->assertSee('Poli Rehabilitasi Medik')
            ->assertSee('Diverifikasi dokter')
            ->assertSee('10 September 2026 pukul 11.42')
            ->assertSee('10 September 2026 pukul 11.45')
            ->assertSee('Cocokkan jenis berkas, tanggal pelayanan, dan nama dokter dengan kertas di tangan Anda.')
            ->assertDontSee('Minta cetakan terbaru');
    }

    public function test_waktu_selalu_wita_walau_zona_lain(): void
    {
        Http::fake([self::API => Http::response($this->jawaban('berlaku', ['ditandai_pada' => '2026-09-10T03:42:00+00:00']))]);

        $this->get('/v/3Q0RDB8645CJ')->assertSee('10 September 2026 pukul 11.42');
    }

    public function test_rawat_inap_menampilkan_tanggal_masuk_sampai_keluar(): void
    {
        Http::fake([self::API => Http::response($this->jawaban('berlaku', [
            'jenis' => 'Resume Medis Rawat Inap', 'tgl_pelayanan' => '2026-09-16', 'tgl_pelayanan_akhir' => '2026-09-20',
            'unit' => 'Rawat inap', 'label_tanda' => 'Ditandai selesai',
        ]))]);

        $this->get('/v/3Q0RDB8645CJ')->assertSee('16 September 2026 s.d. 20 September 2026')->assertSee('Ditandai selesai');
    }

    public function test_diganti_menyebut_waktu_versi_baru_dan_saran(): void
    {
        Http::fake([self::API => Http::response($this->jawaban('diganti'))]);

        $this->get('/v/3Q0RDB8645CJ')
            ->assertSee('Versi baru dicetak 12 September 2026 pukul 08.05. Kertas ini bukan versi terakhir.')
            ->assertSee('Minta cetakan terbaru ke bagian rekam medis RSU Nirwana.');
    }

    public function test_dihapus_tanpa_rincian_identitas(): void
    {
        Http::fake([self::API => Http::response($this->jawaban('dihapus'))]);

        $this->get('/v/3Q0RDB8645CJ')
            ->assertSee('Berkas ini sudah dihapus dari RME.')
            ->assertDontSee('I*** A*** N***', false)
            ->assertDontSee('Minta cetakan terbaru');
    }

    public function test_tidak_terdaftar_menyebut_kode_yang_diketik(): void
    {
        Http::fake([self::API => Http::response(['status' => 'tidak_terdaftar'], 404)]);

        $this->get('/v/3Q0RDB8645CJ')
            ->assertSee('Kode 3Q0R-DB86-45CJ tidak ada di RME RSU Nirwana. Periksa lagi huruf dan angkanya.');
    }

    public function test_form_isian_ramah_ponsel(): void
    {
        Http::fake();

        $this->get('/v')
            ->assertSee('<label for="kode"', false)
            ->assertSee('Kode di bawah QR')
            ->assertSee('Periksa kode')
            ->assertSee('inputmode="text"', false)
            ->assertSee('autocomplete="off"', false);
    }
}
