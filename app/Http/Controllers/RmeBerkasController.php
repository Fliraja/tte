<?php

namespace App\Http\Controllers;

use App\Services\RmeVerifikasiClient;
use App\Support\KodeBerkasRme;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Halaman publik pemeriksa berkas PDF RME (QR di tempat tanda tangan dokter). Flag dijaga middleware
 * 'rme-verifikasi.enabled', throttle di definisi rute. Tidak ada data berkas yang disimpan di TTE.
 */
class RmeBerkasController extends Controller
{
    private const HEADER_KEAMANAN = [
        'Cache-Control' => 'no-store, no-cache, must-revalidate',
        'Referrer-Policy' => 'no-referrer',
        'X-Robots-Tag' => 'noindex, nofollow',
        'X-Content-Type-Options' => 'nosniff',
    ];

    /** Form ketik kode; ?kode= dari form dialihkan ke /v/{kode} supaya alamatnya sama dengan isi QR. */
    public function form(Request $request): Response|RedirectResponse
    {
        $mentah = trim((string) $request->query('kode', ''));
        if ($mentah === '') {
            return $this->halaman('form', null, '');
        }

        $kode = KodeBerkasRme::normalkan($mentah);

        return $kode
            ? redirect()->route('rme-berkas.show', $kode, 302)->withHeaders(self::HEADER_KEAMANAN)
            : $this->halaman('tidak_terdaftar', null, $mentah);
    }

    public function show(string $kode, RmeVerifikasiClient $rme): Response
    {
        $bersih = KodeBerkasRme::normalkan($kode);
        if (! $bersih) {
            return $this->halaman('tidak_terdaftar', null, $kode);
        }

        $hasil = $rme->periksa($bersih);

        return $this->halaman($hasil['keadaan'], $hasil['data'] ?? null, KodeBerkasRme::tampil($bersih));
    }

    private function halaman(string $keadaan, ?array $data, string $kode): Response
    {
        $http = match ($keadaan) {
            'tidak_terdaftar' => 404,
            'gangguan' => 503,
            default => 200,
        };

        return response()
            ->view('rme-berkas.show', ['keadaan' => $keadaan, 'data' => $data, 'kode' => $kode], $http)
            ->withHeaders(self::HEADER_KEAMANAN);
    }
}
