# RAKSA

Web kesadaran dan kesiapsiagaan bencana geologi Indonesia. RAKSA menjawab satu pertanyaan warga: apa risiko di tempat saya, dan apa yang harus saya lakukan?

**RAKSA bukan kanal peringatan resmi PVMBG.** Dalam keadaan darurat ikuti BPBD dan telepon 112.

## Isi web

| Halaman | Untuk apa |
|---|---|
| Peta `/` | Gunung api, letusan, gempa, gerakan tanah, zona bahaya resmi, radius yang harus dijauhi. Peta kawasan rawan (letusan, gempa, tsunami, longsor, likuefaksi), patahan, angin sekarang, 3D, satelit, dan OpenStreetMap. Periksa satu tempat: kerawanan, yang harus dilakukan, perbandingan dengan daerah sekitar |
| Laporan `/laporan` | Arsip letusan, abu penerbangan, gempa, gerakan tanah, dan siaran pers. Bisa disaring menurut gunung, kekuatan gempa, tanggal, dan kata |
| Gunung api `/gunung-api` | Tingkat aktivitas, rekomendasi resmi, grafik letusan, dan peta tiap gunung |
| Simulasi `/simulasi` | Sebaran abu, aliran lahar, waktu tiba tsunami, guncangan gempa |
| Panduan `/edukasi` | Yang harus dilakukan sebelum, saat, dan sesudah; tas siaga; latihan; arti istilah |
| Cek kabar `/cek-fakta` | Membandingkan kabar dengan laporan resmi, dan menjawab pertanyaan bahasa sehari-hari dari data yang tersimpan |
| Tanya RAKSA (semua halaman, atau Ctrl K) | Percakapan singkat: langkah darurat, rapor desa, cuaca, nomor penting, dan laporan resmi. Mengingat pertanyaan sebelumnya, tanpa perlu model bahasa |
| Siaga keluarga `/paspor-siaga` | Tempat keluarga dan rencana bila terpisah, tersimpan di perangkat |

Tampilan mendukung tema gelap, kontras tinggi, dan huruf besar. Warna bahaya memakai palet Okabe-Ito dan selalu disertai bentuk, angka, atau teks. Panduan dan Siaga keluarga bisa dibuka tanpa internet sesudah dibuka sekali (perlu hasil `npm run build` dan HTTPS atau localhost).

## Sumber data

| Data | Sumber | Perlu login MAGMA |
|---|---|---|
| Letusan, peringatan abu (VONA), zona bahaya | Umpan CAP publik PVMBG | Tidak |
| Kerawanan di satu titik | `my-location` PVMBG | Tidak |
| Gempa, peringatan dini hujan lebat | BMKG | Tidak |
| Peta kawasan rawan bencana, patahan, megathrust | WMS publik PVMBG, disimpan server RAKSA | Tidak |
| Tingkat aktivitas semua gunung, gerakan tanah, siaran pers, kamera | MAGMA API v2, PVMBG | Ya |
| Angin, hujan, lereng untuk analisis | Open-Meteo (CC BY 4.0) | Tidak |
| Nama desa | cahyadsn/wilayah (MIT) | Tidak |
| Peta dasar | OpenFreeMap, OpenStreetMap, Natural Earth, AWS Terrain Tiles, Mapterhorn, Esri, OpenTopoMap | Tidak |

Data dari server tiruan tidak pernah tampil ke publik kecuali `RAKSA_DEMO=true`, dan saat itu setiap halaman ditandai sebagai data contoh.

## Menjalankan secara lokal

Perlu PHP 8.5, Composer, Node.js, dan MySQL. Contoh konfigurasi memakai Redis untuk cache dan antrean.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
# isi koneksi database dan kredensial MAGMA di .env
php artisan migrate
php artisan db:seed      # mengunduh data wilayah dari GitHub bila belum ada
composer run dev
```

Laptop tim lain tidak perlu login lagi: jalankan `php artisan magma:token` di laptop yang sudah login, lalu isi `MAGMA_TOKEN` di `.env` laptop tujuan. Token itu rahasia dan punya masa berlaku.

`composer run dev` juga menjalankan sinkronisasi berkala. Untuk mengisi data saat itu juga:

```bash
php artisan magma:sync --only=cap,bmkg   # data resmi publik, tanpa login
```

Untuk data lengkap, isi `MAGMA_BASE_URL=https://vsi.esdm.go.id/data` dan kredensial tim di `.env`, lalu:

```bash
php artisan magma:login      # server hulu membatasi percobaan login, jangan diulang-ulang
php artisan magma:sync
php artisan reverb:start     # peringatan ke aplikasi Android
```

### Peta kawasan rawan

Ubin peta diambil dari PVMBG saat pertama kali dilihat, lalu disimpan di `public/peta`. Supaya langsung cepat sejak awal:

```bash
php artisan raksa:peta       # mengunduh semua lapisan untuk zoom jauh, sekali saja
```

### Simulasi bencana ke HP (opsional)

Untuk merasakan alarm di HP tanpa menunggu bencana sungguhan:

1. Isi `RAKSA_DRILL_URL` di `.env` dengan alamat umpan server tiruan (contoh ada di `.env.example`). Scheduler dan Reverb harus hidup.
2. Di aplikasi RAKSA Sentinel, simpan tempat yang dijaga, lalu nyalakan Kesiapan → "Ikut simulasi".
3. Di panel server tiruan, pilih jenis bencana dan lokasi. Alarm sampai paling lama sekitar satu menit.

Setiap pesannya bertulisan SIMULASI, hanya sampai ke HP yang ikut, dan tidak tampil di web. Untuk menguji satu HP tanpa server tiruan: `php artisan raksa:test-alert {device_uuid}`.

### Model bahasa (opsional)

Tanya RAKSA dan Cek kabar berjalan dengan aturan bahasa di `QuestionReader`. Bila `LLM_API_URL` dan `LLM_MODEL` diisi (API bergaya OpenAI, model open-weight; `LLM_API_KEY` hanya bila perlu), model membantu membaca pertanyaan yang belum dipahami aturan. Model tidak pernah menulis jawaban; isi jawaban selalu dari basis data. Nomor telepon dan alamat surel dibuang sebelum dikirim. Contoh dengan Ollama di server sendiri:

```bash
ollama pull gemma4:e2b
# .env: LLM_API_URL=http://127.0.0.1:11434/v1/chat/completions  LLM_MODEL=gemma4:e2b
```

## Produksi

- `APP_ENV=production`, `APP_DEBUG=false`, dan HTTPS.
- Jalankan scheduler (tanpa itu data tidak pernah baru), queue worker, dan Reverb sebagai layanan yang otomatis hidup kembali.
- Pantau `GET /up` dan log sinkronisasi MAGMA.

## Pengujian

```bash
php artisan test   # PHP
npm test           # rapor, simulasi, dan data keluarga di JavaScript
npm run build
```

## Keterbatasan yang diketahui

- Keempat simulasi, sektor abu, dan skor hujan-lereng adalah hitungan RAKSA yang belum divalidasi ahli. Simulasi tsunami menghitung waktu tiba, bukan tinggi gelombang atau luas genangan.
- Tanpa login MAGMA, tingkat aktivitas hanya diketahui untuk gunung yang sedang melaporkan letusan. Gunung lain ditulis "Belum diketahui", bukan Normal.
- Nama lapisan peta nasional di `config/raksa.php` dibaca dari Portal MBG milik PVMBG, bukan dari dokumen API. Konfirmasikan pemakaiannya ke PVMBG.
- Peta rawan tsunami baru mencakup sebagian pantai. Pantai tanpa warna belum tentu aman.
- Ambang peringatan darurat (Level III/IV, VONA merah, atau gempa M 5,0 ke atas di sekitar titik pantau) perlu disetujui pihak berwenang.
- Token perangkat bersifat opsional dan kanal siaran Reverb masih publik.
- Pemberitahuan web hanya bekerja selama halaman Siaga keluarga terbuka; peta memerlukan internet.

## Dokumen lain

- [API](docs/API.md)
- [Komponen pihak ketiga](THIRD_PARTY_NOTICES.md)
- [Penggunaan AI](docs/PENGGUNAAN_AI.md)
- [Dependensi, versi, dan hasil pemindaian](docs/DEPENDENSI.md)
- [Penilaian terakhir dari 20 sudut pandang](docs/PENILAIAN_RAKSA_V3.md)

Lisensi: [MIT](LICENSE).
