<?php

namespace App\Support;

/**
 * Kode di bawah QR berkas PDF RME. Aturannya harus sama dengan App\Support\KodeBerkas di RME:
 * 12 karakter Crockford base32 (tanpa I, L, O, U); huruf mirip angka dibaca sebagai angkanya.
 */
final class KodeBerkasRme
{
    public const ABJAD = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    public const PANJANG = 12;

    /** Kode bersih 12 karakter, atau null bila bukan kode berkas. */
    public static function normalkan(string $mentah): ?string
    {
        $kode = strtr(strtoupper((string) preg_replace('/[\s-]+/', '', $mentah)), ['I' => '1', 'L' => '1', 'O' => '0']);

        return preg_match('/^['.self::ABJAD.']{'.self::PANJANG.'}$/', $kode) ? $kode : null;
    }

    public static function tampil(string $kode): string
    {
        return implode('-', str_split($kode, 4));
    }
}
