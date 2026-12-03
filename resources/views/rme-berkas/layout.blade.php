{{--
    Layout terang khusus halaman verifikasi berkas RME (bukan layout guest TTE yang gelap): pemindai QR
    membandingkan halaman ini dengan kertas resume, jadi bahasanya mengikuti RME (design.md bagian "Verifikasi berkas RME").
    Font Inter dari public/vendor, tanpa CDN, supaya alamat pemindai tidak terkirim ke pihak lain.
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('judul') · RSU Nirwana</title>
    <link rel="icon" href="{{ asset('icon.png') }}">
    <link rel="stylesheet" href="{{ asset('vendor/inter-4/inter.css') }}">
    @vite(['resources/css/app.css'])
    <style>
        /* app.css mewarnai isian autofill untuk layout gelap; di halaman terang dikembalikan putih. */
        #kode:-webkit-autofill { -webkit-box-shadow: 0 0 0 30px #fff inset !important; -webkit-text-fill-color: #334155 !important; }
    </style>
</head>
<body class="min-h-screen bg-[#f1f5f9] font-sans text-[15px] leading-relaxed text-[#334155] antialiased">
    <main class="mx-auto max-w-[440px] px-4 pb-8 pt-5">
        {{-- Logo sudah memuat nama rumah sakit; teks di bawahnya supaya kop tidak terlipat tiga baris di ponsel 360px. --}}
        <header class="mb-4">
            <img src="{{ asset('img/rsu-nirwana.png') }}" alt="Logo RSU Nirwana" class="h-10 w-auto">
            <p class="mt-1.5 text-[13px] leading-snug text-[#475569]">Pemeriksaan berkas rekam medis RSU Nirwana Banjarbaru</p>
        </header>

        @yield('isi')

        <p class="mt-5 text-[12.5px] leading-normal text-[#475569]">Halaman ini mencatat bahwa berkas dibuat dan ditandai dokter lewat RME RSU Nirwana.</p>
    </main>
</body>
</html>
