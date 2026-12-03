{{-- Ketik kode bila QR rusak atau tidak terbaca. Pemeriksaan format di server (RmeBerkasController::form). --}}
<form method="get" action="{{ route('rme-berkas.form') }}" class="p-4">
    <label for="kode" class="mb-1.5 block text-[13px] font-semibold text-[#334155]">Kode di bawah QR</label>
    {{-- Isian minimal 13rem (kode bergaris utuh); bila tidak muat sebaris, tombol turun ke bawah. --}}
    <div class="flex flex-wrap gap-2">
        <input id="kode" name="kode" type="text" value="{{ $kodeIsian ?? '' }}"
               inputmode="text" autocomplete="off" autocapitalize="characters" spellcheck="false"
               maxlength="20" placeholder="XXXX-XXXX-XXXX" aria-describedby="kode-bantu"
               class="min-h-[44px] min-w-0 flex-1 basis-52 rounded-md border border-[#64748b] bg-white px-3 text-base uppercase tracking-[0.04em] text-[#334155] placeholder:normal-case placeholder:tracking-normal placeholder:text-[#64748b] focus:border-[#0d7a4a] focus:outline-none focus:ring-0 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0d7a4a]">
        <button type="submit"
                class="min-h-[44px] shrink-0 rounded-md bg-[#0d7a4a] px-4 font-semibold text-white hover:bg-[#0a5f3a] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0d7a4a]">Periksa kode</button>
    </div>
    <p id="kode-bantu" class="mt-1.5 text-[13px] text-[#64748b]">Dua belas huruf dan angka, tertulis di bawah QR dekat tanda tangan dokter.</p>
</form>
