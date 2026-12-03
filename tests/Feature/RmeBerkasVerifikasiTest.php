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
}
