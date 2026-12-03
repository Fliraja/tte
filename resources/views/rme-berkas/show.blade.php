@php
    // Waktu dari RME dalam ISO 8601; ditampilkan WITA apa pun zonanya.
    $wita = fn (string $t) => \Illuminate\Support\Carbon::parse($t)->setTimezone('Asia/Makassar')->locale('id');
    $tanggal = fn (?string $t) => $t ? $wita($t)->translatedFormat('j F Y') : null;
    $waktu = fn (?string $t) => $t ? $wita($t)->translatedFormat('j F Y').' pukul '.$wita($t)->format('H.i') : null;

    $status = $keadaan === 'ada' ? $data['status'] : $keadaan;

    // Teks keadaan dari spec QR verifikasi berkas bagian 7. Warna: hijau berlaku, kuning perlu cetakan baru,
    // merah tidak sah, abu bila RME tidak bisa ditanya (bukan tanda palsu).
    $tampilan = [
        'berlaku' => ['nada' => 'hijau', 'tanda' => '✓', 'judul' => 'Berkas terdaftar dan berlaku', 'isi' => 'Isi berkas sama dengan yang tercatat di RME.'],
        'diganti' => ['nada' => 'kuning', 'tanda' => '!', 'judul' => 'Sudah diganti versi lebih baru',
            'isi' => 'Versi baru dicetak '.$waktu($data['versi_baru_dicetak_pada'] ?? null).'. Kertas ini bukan versi terakhir.'],
        'berubah' => ['nada' => 'kuning', 'tanda' => '!', 'judul' => 'Isi berkas sudah berubah', 'isi' => 'Isi di RME tidak lagi sama dengan kertas ini, dan belum ada cetakan baru.'],
        'dibuka_kembali' => ['nada' => 'kuning', 'tanda' => '!', 'judul' => 'Resume dibuka kembali oleh dokter', 'isi' => 'Resume ini sedang diubah dan belum ditandai selesai lagi.'],
        'dihapus' => ['nada' => 'merah', 'tanda' => '✗', 'judul' => 'Berkas tidak ada lagi di RME', 'isi' => 'Berkas ini sudah dihapus dari RME.'],
        'tidak_terdaftar' => ['nada' => 'merah', 'tanda' => '✗', 'judul' => 'Kode tidak terdaftar',
            'isi' => 'Kode '.$kode.' tidak ada di RME RSU Nirwana. Periksa lagi huruf dan angkanya.'],
        'gangguan' => ['nada' => 'abu', 'tanda' => '?', 'judul' => 'Belum bisa diperiksa',
            'isi' => 'Sistem RME sedang tidak bisa dihubungi. Ini bukan tanda berkas palsu. Coba lagi beberapa menit lagi.'],
    ][$status] ?? null;

    $nada = [
        'hijau' => 'bg-[#dcfce7] text-[#166534]',
        'kuning' => 'bg-[#fef3c7] text-[#92400e]',
        'merah' => 'bg-[#fff1f2] text-[#be123c]',
        'abu' => 'bg-[#f1f5f9] text-[#334155] border-b border-[#e2e8f0]',
    ];

    $rincianLengkap = in_array($status, ['berlaku', 'diganti', 'berubah', 'dibuka_kembali'], true);
    $pakaiForm = in_array($status, ['tidak_terdaftar', 'gangguan', 'form'], true);
@endphp
@extends('rme-berkas.layout')

@section('judul', $tampilan['judul'] ?? 'Periksa kode berkas')

@section('isi')
    <section class="overflow-hidden rounded-lg border border-[#e2e8f0] bg-white">
        @if($tampilan)
            <div class="flex items-start gap-3 px-4 py-3.5 {{ $nada[$tampilan['nada']] }}">
                <span aria-hidden="true" class="grid h-7 w-7 flex-none place-items-center rounded-full border-2 border-current text-[15px] font-bold">{{ $tampilan['tanda'] }}</span>
                <div>
                    <h1 class="text-[17px] font-semibold leading-snug">{{ $tampilan['judul'] }}</h1>
                    <p class="mt-0.5 text-sm">{{ $tampilan['isi'] }}</p>
                </div>
            </div>
        @else
            <h1 class="px-4 pt-4 text-[17px] font-semibold leading-snug text-[#334155]">Periksa kode berkas</h1>
        @endif

        @if($rincianLengkap)
            <dl class="divide-y divide-[#e2e8f0] px-4 pb-2 pt-1">
                <div class="py-2.5"><dt class="text-xs font-semibold text-[#64748b]">Jenis berkas</dt><dd class="mt-px">{{ $data['jenis'] }}</dd></div>
                <div class="py-2.5"><dt class="text-xs font-semibold text-[#64748b]">Pasien</dt><dd class="mt-px">{{ $data['pasien'] }} · No. RM {{ $data['no_rm'] }}</dd></div>
                <div class="py-2.5">
                    <dt class="text-xs font-semibold text-[#64748b]">Tanggal pelayanan</dt>
                    <dd class="mt-px">{{ $tanggal($data['tgl_pelayanan']) ?? '-' }}@if($data['tgl_pelayanan_akhir']) s.d. {{ $tanggal($data['tgl_pelayanan_akhir']) }}@endif · {{ $data['unit'] }}</dd>
                </div>
                <div class="py-2.5"><dt class="text-xs font-semibold text-[#64748b]">Dokter</dt><dd class="mt-px">{{ $data['dokter'] }}</dd></div>
                <div class="py-2.5"><dt class="text-xs font-semibold text-[#64748b]">{{ $data['label_tanda'] }}</dt><dd class="mt-px">{{ $waktu($data['ditandai_pada']) ?? '-' }}</dd></div>
                <div class="py-2.5"><dt class="text-xs font-semibold text-[#64748b]">Pertama dicetak</dt><dd class="mt-px">{{ $waktu($data['dicetak_pada']) }}</dd></div>
                <div class="py-2.5"><dt class="text-xs font-semibold text-[#64748b]">Kode</dt><dd class="mt-px font-semibold tabular-nums tracking-[0.04em]">{{ $data['kode'] }}</dd></div>
            </dl>
        @elseif($status === 'dihapus')
            <dl class="divide-y divide-[#e2e8f0] px-4 pb-2 pt-1">
                <div class="py-2.5"><dt class="text-xs font-semibold text-[#64748b]">Jenis berkas</dt><dd class="mt-px">{{ $data['jenis'] }}</dd></div>
                <div class="py-2.5"><dt class="text-xs font-semibold text-[#64748b]">Kode</dt><dd class="mt-px font-semibold tabular-nums tracking-[0.04em]">{{ $data['kode'] }}</dd></div>
            </dl>
        @endif

        @if($pakaiForm)
            @include('rme-berkas._form', ['kodeIsian' => $status === 'form' ? '' : $kode])
        @endif
    </section>

    @if($status === 'berlaku')
        <p class="mt-3.5 text-sm text-[#334155]">Cocokkan jenis berkas, tanggal pelayanan, dan nama dokter dengan kertas di tangan Anda.</p>
    @elseif(in_array($status, ['diganti', 'berubah', 'dibuka_kembali'], true))
        <p class="mt-3.5 text-sm text-[#334155]">Minta cetakan terbaru ke bagian rekam medis RSU Nirwana.</p>
    @endif
@endsection
