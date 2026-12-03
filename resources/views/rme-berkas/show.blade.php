{{-- Sementara polos; tata letak dan gaya di Task 8. --}}
@php
    $judul = [
        'berlaku' => 'Berkas terdaftar dan berlaku',
        'diganti' => 'Sudah diganti versi lebih baru',
        'berubah' => 'Isi berkas sudah berubah',
        'dibuka_kembali' => 'Resume dibuka kembali oleh dokter',
        'dihapus' => 'Berkas tidak ada lagi di RME',
        'tidak_terdaftar' => 'Kode tidak terdaftar',
        'gangguan' => 'Belum bisa diperiksa',
        'form' => 'Periksa berkas RME RSU Nirwana',
    ][$keadaan === 'ada' ? $data['status'] : $keadaan];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $judul }}</title>
</head>
<body>
    <h1>{{ $judul }}</h1>
    @if($keadaan === 'ada')
        <p>{{ $data['jenis'] }} · {{ $data['pasien'] }} · {{ $data['no_rm'] }} · {{ $data['dokter'] }} · {{ $data['kode'] }}</p>
    @endif
    @if(in_array($keadaan, ['tidak_terdaftar', 'gangguan', 'form'], true))
        <form method="get" action="{{ route('rme-berkas.form') }}">
            <input name="kode" value="{{ $kode }}">
            <button type="submit">Periksa kode</button>
        </form>
    @endif
</body>
</html>
