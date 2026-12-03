<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Bertanya ke API RME (GET /api/verifikasi/{kode}) lewat LAN. RME hanya menjawab dari IP server TTE
 * dengan header X-Kunci-Verifikasi. Gangguan apa pun tidak boleh tampil sebagai "tidak terdaftar":
 * pemeriksa akan mengira kertasnya palsu.
 */
class RmeVerifikasiClient
{
    public const STATUS = ['berlaku', 'diganti', 'berubah', 'dibuka_kembali', 'dihapus'];

    /**
     * @return array{keadaan: 'ada', data: array<string, mixed>}|array{keadaan: 'tidak_terdaftar'}|array{keadaan: 'gangguan'}
     */
    public function periksa(string $kode): array
    {
        try {
            $res = Http::timeout((int) config('tte.rme.timeout', 3))
                ->acceptJson()
                ->withHeaders(['X-Kunci-Verifikasi' => (string) config('tte.rme.kunci')])
                ->get(rtrim((string) config('tte.rme.url'), '/').'/api/verifikasi/'.$kode);
        } catch (ConnectionException $e) {
            Log::warning('Verifikasi berkas RME: RME tidak bisa dihubungi', ['kode' => $kode, 'galat' => $e->getMessage()]);

            return ['keadaan' => 'gangguan'];
        }

        if ($res->status() === 404) {
            return ['keadaan' => 'tidak_terdaftar'];
        }

        $data = $res->successful() ? $res->json() : null;
        if (! is_array($data) || ! in_array($data['status'] ?? null, self::STATUS, true)) {
            // 403 = IP atau kunci tidak cocok di salah satu sisi; isi kunci tidak dicatat.
            Log::warning('Verifikasi berkas RME: jawaban RME tidak bisa dipakai', ['kode' => $kode, 'http' => $res->status()]);

            return ['keadaan' => 'gangguan'];
        }

        return ['keadaan' => 'ada', 'data' => $data];
    }
}
