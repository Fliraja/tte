# Desain TTE RSU Nirwana

Repo ini belum punya catatan desain menyeluruh. Berkas ini dimulai dari satu halaman dan diperluas bila halaman lain ditata ulang.

## Verifikasi berkas RME (`/v`, `/v/{kode}`)

Halaman publik yang dibuka dari QR di tempat tanda tangan dokter pada PDF RME (resume ralan, resume ranap, asesmen IGD, dua formulir KFR). Pembacanya pemeriksa klaim, petugas rekam medis, atau pasien, hampir selalu dari ponsel. Tugas halaman: menjawab "kertas ini sah dan masih berlaku?" dalam satu layar.

### Arah

- **Mengikuti RME, bukan layout `guest` TTE yang gelap.** Pembaca membandingkan halaman dengan kertas resume RME, jadi warna dan huruf sama dengan RME (`design.md` RME bagian 2 dan 3). Mockup yang disetujui user: `RME-Nirwana/.superpowers/brainstorm/qr-tte-1202/verifikasi.html` (2026-12-02).
- **Dial:** ENERGY 1 / RHYTHM 1 / MOTION 1. Halaman layanan publik: satu kolom, tanpa animasi, hanya transisi warna hover bawaan.
- **Satu titik fokus:** pita status di atas kartu (judul keadaan). Rincian dan form di bawahnya.
- **Tidak ada klaim tanda tangan elektronik.** Kata "ditandatangani" dan "tersertifikasi" tidak dipakai (TTE belum memakai sertifikat BSrE/PSrE).

### Token

| Peran | Nilai | Kontras |
|---|---|---|
| Latar halaman | `#f1f5f9` | |
| Kartu | putih, border `#e2e8f0`, radius 0,5rem (`rounded-lg`), tanpa bayangan | |
| Teks utama | `#334155` | 10,35:1 di putih, 9,45:1 di latar |
| Teks sekunder di latar halaman (sublabel kop, catatan kaki) | `#475569` | 6,92:1 di `#f1f5f9` |
| Label rincian, teks bantu, placeholder (hanya di atas putih) | `#64748b` | 4,76:1 di putih; jangan dipakai di `#f1f5f9` (4,34:1, gagal) |
| Status berlaku | teks `#166534` di `#dcfce7` | 6,49:1 |
| Status perlu cetakan baru (diganti, berubah, dibuka kembali) | teks `#92400e` di `#fef3c7` | 6,37:1 |
| Status tidak sah (dihapus, tidak terdaftar) | teks `#be123c` di `#fff1f2` | 5,72:1 |
| Status gangguan | teks `#334155` di `#f1f5f9` + garis bawah `#e2e8f0` | 9,45:1 |
| Tombol utama | putih di `#0d7a4a`, hover `#0a5f3a` | 5,38:1 dan 7,75:1 |
| Batas isian | `#64748b`, fokus `#0d7a4a` | 4,76:1 dan 5,38:1 (non-teks butuh 3:1) |
| Cincin fokus | outline 2px `#0d7a4a`, offset 2px | 5,38:1 di putih, 4,92:1 di latar |

Warna status selalu didampingi tanda di lingkaran (✓, !, ✗, ?) dan judul teks; warna tidak berdiri sendiri. Tanda `aria-hidden`, judulnya `h1`.

### Huruf

Inter (alasan sama dengan RME: angka tabular jelas untuk kode dan tanggal). Disajikan dari `public/vendor/inter-4` (salinan dari RME), tanpa Google Fonts, supaya alamat pemindai tidak terkirim ke pihak lain. Ukuran: badan 15px, judul status 17px semibold, isi status 14px, label rincian 12px semibold, catatan kaki 12,5px. Kode `XXXX-XXXX-XXXX` semibold, `tabular-nums`, jarak huruf 0,04em.

### Susunan

1. Kop: logo RS (`public/img/rsu-nirwana.png`, tinggi 40px, `alt="Logo RSU Nirwana"`), di bawahnya "Pemeriksaan berkas rekam medis RSU Nirwana Banjarbaru" 13px `#475569`. Teks di bawah logo, bukan di sampingnya: logo sudah memuat nama RS dan lebarnya 158px, jadi di 360px teks samping terlipat tiga baris.
2. Kartu: pita status, lalu rincian (`dl`) atau form.
3. Saran di bawah kartu (bila ada).
4. Catatan kaki: "Halaman ini mencatat bahwa berkas dibuat dan ditandai dokter lewat RME RSU Nirwana."

Rincian (berlaku, diganti, berubah, dibuka kembali): Jenis berkas; Pasien (nama tersamar · No. RM ****nn); Tanggal pelayanan (ranap: "masuk s.d. keluar") · unit; Dokter; label tanda dari RME ("Diverifikasi dokter", "Ditandai selesai", "Ditulis dokter", "Disimpan dokter") dengan waktunya; Pertama dicetak; Kode. Dihapus: hanya Jenis berkas dan Kode. Waktu selalu WITA, "10 September 2026 pukul 11.42".

### Tujuh keadaan

| Keadaan | Nada | Judul | Isi | Lainnya |
|---|---|---|---|---|
| berlaku | hijau ✓ | Berkas terdaftar dan berlaku | Isi berkas sama dengan yang tercatat di RME. | rincian; saran "Cocokkan jenis berkas, tanggal pelayanan, dan nama dokter dengan kertas di tangan Anda." |
| diganti | kuning ! | Sudah diganti versi lebih baru | Versi baru dicetak {tgl} pukul {jam}. Kertas ini bukan versi terakhir. | rincian; saran "Minta cetakan terbaru ke bagian rekam medis RSU Nirwana." |
| berubah | kuning ! | Isi berkas sudah berubah | Isi di RME tidak lagi sama dengan kertas ini, dan belum ada cetakan baru. | rincian; saran cetakan terbaru |
| dibuka kembali | kuning ! | Resume dibuka kembali oleh dokter | Resume ini sedang diubah dan belum ditandai selesai lagi. | rincian; saran cetakan terbaru |
| dihapus | merah ✗ | Berkas tidak ada lagi di RME | Berkas ini sudah dihapus dari RME. | jenis + kode saja |
| tidak terdaftar | merah ✗ | Kode tidak terdaftar | Kode {kode} tidak ada di RME RSU Nirwana. Periksa lagi huruf dan angkanya. | form berisi kode yang diketik; HTTP 404 |
| gangguan | abu ? | Belum bisa diperiksa | Sistem RME sedang tidak bisa dihubungi. Ini bukan tanda berkas palsu. Coba lagi beberapa menit lagi. | form; HTTP 503 |

Tanpa kode (`/v`): judul "Periksa kode berkas" lalu form. Gangguan RME tidak pernah ditampilkan sebagai "tidak terdaftar": pemeriksa akan mengira kertasnya palsu.

### Form kode

Label "Kode di bawah QR", isian (minimal 13rem supaya "XXXX-XXXX-XXXX" utuh) + tombol "Periksa kode" sebaris; bila tidak muat (layar sekitar 360px) tombol turun ke baris kedua, teks bantu "Dua belas huruf dan angka, tertulis di bawah QR dekat tanda tangan dokter." Isian `inputmode="text"`, `autocomplete="off"`, `autocapitalize="characters"`, huruf besar, 16px (iOS tidak memperbesar halaman saat fokus), tinggi minimal 44px; tombol 44px. Format diperiksa server: huruf kecil, garis, spasi, O/I/L tetap terbaca; selain itu "Kode tidak terdaftar". Tanpa JavaScript.

### Ponsel

Satu kolom `max-width: 440px` di tengah, padding samping 16px, sama di semua lebar (isi pendek; kolom lebih lebar hanya memanjangkan baris). Di 360px isian selebar kartu dan tombol di bawahnya; dari sekitar 400px keduanya sebaris. Tidak ada geser ke samping (diperiksa di 360, 375, 440 px, dan lebar desktop). Target sentuh 44px dengan jarak 8px.
