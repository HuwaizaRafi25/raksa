# Penilaian ulang RAKSA Web + RAKSA Sentinel, 12 Desember 2026

## Dasar dan batasnya

- **Web:** kode, plus halaman yang dijalankan di Chrome dengan data contoh.
- **Android:** **hanya dari membaca kode.** Aplikasinya belum kujalankan di HP atau emulator. Temuan yang bergantung pada perilaku Android ditandai *(perlu uji HP)*.
- **Peran dan suara orangnya adalah rekaanku**, bukan wawancara. Pakai sebagai dugaan yang perlu diuji ke orang sungguhan.
- Server produksi tidak kuhubungi. API MAGMA asli tidak diuji.

## Kesimpulan jujur

| Produk | Nilai sebelumnya | Nilai sekarang |
|---|---|---|
| RAKSA Web | 5,5 | **5,2** |
| RAKSA Sentinel (Android) | belum dinilai | **4,3** |

Aplikasinya **menambah nilai besar di ide** (nomor darurat, sirine, alat tanpa sinyal) tetapi saat ini **menurunkan kepercayaan**, karena ada cacat yang bisa membuat orang merasa aman padahal datanya tidak ada. Jika `M1`–`M4` beres dan terbukti di HP, perkiraanku nilai aplikasi naik ke sekitar 6,5.

---

# Daftar fitur yang dimiliki pengguna

## Web
- Peta layar penuh: peta dasar, Terrain 3D, lapisan gunung api, gempa, gerakan tanah, zona CAP, estimasi sektor abu, animasi abu.
- Rapor lokasi: cari desa, GPS, pilih di peta, koordinat, suara.
- Ringkasan nasional, Mode Pakar (laporan resmi, ringkasan literasi, ekspor SitRep JSON dan CAP XML).
- Cek Fakta: klarifikasi/siaran pers, kamera pos, helicorder.
- Edukasi: panduan 6 topik, kuis, skenario, glosarium, suara.
- Paspor Siaga: 5 titik pantau, rencana keluarga, cetak, offline, **QR untuk dipindah ke Android**.
- Tema gelap, kontras tinggi, panduan interaktif.

## Android (RAKSA Sentinel)
- Penjaga latar belakang: koneksi real-time, sambung ulang otomatis, kejar alarm yang terlewat, hidup lagi setelah HP restart.
- **Alarm layar penuh**: sirine, getar SOS, layar terang, 3 langkah tindakan, suara, anti-alarm ganda.
- 5 titik pantau lewat GPS, cari desa, atau **pindai QR dari web**.
- Rapor per titik: zona resmi, gunung terdekat, indeks hujan-lereng, 3 aksi, cache offline, suara.
- **Telepon cepat** 112, 115, 117, 119, dan kontak keluarga luar kota.
- **Senter SOS** dan **peluit 3.000 Hz** tanpa internet.
- Paspor Siaga lokal.
- Cek kesiapan HP (notifikasi, Jangan Ganggu, baterai, layar kunci, panduan per merek), uji speaker, riwayat alarm, kontras tinggi.
- Tombol "Peta 3D" yang membuka web.

---

# Temuan paling serius

## Kritis: menyangkut keselamatan

**M1. Data tidak ada ditampilkan sebagai "di luar kawasan rawan".**
Server mengirim `official_zones_available: false`, tetapi aplikasi tidak membacanya. Kartu rapor lalu menulis "Di luar poligon KRB resmi", "Tidak terdata di zona rawan", "Di luar zona rawan tsunami". Banner "data tidak terkini" muncul di atasnya, tetapi kalimatnya tetap menyatakan aman.

**M2. Cuaca yang tidak tersedia tampil sebagai angka.**
Skor jatuh ke `1/5` berwarna hijau dengan "Hujan 0.0 mm", walau labelnya "Data cuaca tidak tersedia". Suara ikut membacakan "1 dari 5".

**M3. Pendaftaran titik pantau bisa gagal tanpa diberitahu.**
Hasil `subscribeDevice` diabaikan dan tidak diulang. Pengguna melihat "tersimpan" dan "Sentinel Aktif (Live)", padahal server mungkin tidak pernah tahu lokasinya. Alarm tidak akan datang.

**M4. Sirine kemungkinan bisu saat HP sedang dipakai.** *(perlu uji HP)*
Saluran notifikasinya sengaja tanpa suara, sirine hanya berbunyi jika layar alarm terbuka. Saat HP sedang dipakai, Android biasanya hanya menampilkan notifikasi kecil.

**M5. "Tembus Jangan Ganggu" kemungkinan tidak berlaku.** *(perlu uji HP)*
Saluran dibuat sebelum izinnya diberikan, dan pengaturan itu umumnya tidak berubah setelahnya. Daftar periksa bisa menampilkan "Aktif" tanpa efek.

**M6. Impor QR menimpa titik lama tanpa bertanya dan meninggalkan rapor lama.**
Rapor tersimpan per slot tidak dihapus. Label "Rumah Nenek" bisa menampilkan rapor lokasi sebelumnya sampai penyegaran berhasil.

## Kritis: di server, memengaruhi alarm

**S1. Alarm darurat terlalu mudah berbunyi.**
Setiap VEN baru dalam 15 km memicu sirine, tanpa melihat tingkat aktivitas atau tinggi abu. Gunung yang sering erupsi kecil, seperti Semeru, bisa membunyikan sirine berkali-kali sehari. Akibat yang wajar: pengguna mematikan notifikasi atau menghapus aplikasi.

**S2. Analisis RAKSA ikut memakai sirine darurat.**
Peringatan hujan-lereng dikirim sebagai `CRITICAL` dan tampil di kotak berjudul "STATUS RESMI SUMBER", padahal isinya "Bukan Status Resmi PVMBG".

## Penting

- **W1. Tautan dari aplikasi ke web tidak bekerja.** Aplikasi mengirim `?lat=&lon=&focus=`, web tidak membacanya. "Peta 3D" selalu membuka peta nasional.
- **W2.** Angka tab Nasional masih tersusun vertikal (bug dari rombakanku).
- **M7.** Istilah pengembang tampil ke warga: "REVERB_APP_KEY", "Channel Reverb", "SLOT 1", ID perangkat panjang.
- **M8.** Hapus titik tanpa konfirmasi; kontras tinggi hilang saat aplikasi dibuka ulang; isian hilang saat layar diputar.
- **M9.** Notifikasi "Sentinel Siaga" menetap dan tidak bisa dimatikan dari aplikasi.
- **M10.** Tes hanya contoh bawaan. **Folder aplikasi tidak berada di git**, jadi satu kesalahan bisa menghilangkan pekerjaan.
- **M11.** APK yang ada adalah build debug 13,5 MB. Build rilis belum terlihat.

## Nomor darurat di aplikasi

112 (panggilan darurat terpadu), 115 (Basarnas), dan 117 (BNPB) konsisten di sumber berita. 112 belum aktif merata di semua daerah, dan fungsi 119 berbeda antarsumber. Aku belum memeriksanya di situs resmi instansi, jadi **verifikasi dulu** (`M12`).

---

# Penilaian per peran

| Peran | Web lama | Web baru | Android |
|---|---|---|---|
| Warga umum | 6,5 | 6 | 5 |
| Warga saat darurat | 4 | 4 | 3 |
| Lansia | 5 | 4,5 | 4 |
| Penyandang disabilitas | 6 | 6 | 5 |
| Pelajar dan guru | 7 | 7 | 4 |
| BPBD / relawan | 5 | 4,5 | 4 |
| Ahli vulkanologi | 6 | 5,5 | 3 |
| Komunikasi risiko | 6 | 5 | 2,5 |
| Desainer UI/UX | 6 | 5,5 | 5,5 |
| Pengembang (frontend / Android) | 5,5 | 5,5 | 6 |
| Backend dan integrasi | 6,5 | 5,5 | 5,5 |
| Keamanan | 5,5 | 5,5 | 5 |
| Privasi data | 6 | 6 | 6,5 |
| QA | 4 | 3,5 | 2 |
| DevOps | 4 | 4 | 2,5 |
| Distribusi / SEO | 4 | 4 | 3 |
| Jurnalis | 6 | 6 | 4 |
| Legal dan lisensi | 5 | 5 | 4 |
| Juri lomba | 5,5 | 5,5 | 6 |
| Product manager | 6 | 5,5 | 5 |
| **Rata-rata** | **5,5** | **5,2** | **4,3** |

## Suara tiap peran

**Warga umum** (karyawan, HP kelas menengah)
"Di web aku ngerti petanya. Di HP enak, bisa simpan rumah orang tua. Tapi 'Slot', 'KRB', 'Reverb' itu apa?"
Butuh: bahasa sehari-hari, satu kalimat "harus apa".

**Warga saat darurat** (petani di lereng gunung, sinyal lemah, jam 2 pagi)
"Tombol telepon sama peluitnya berguna. Tapi kalau aplikasi bilang rumahku di luar zona padahal datanya tidak ada, aku bisa tidur lagi."
Butuh: `M1`, `M3`, `M4`. Nomor darurat ada di tab "Survival", bukan di layar pertama atau layar alarm (`M13`).

**Lansia** (65 tahun, huruf harus besar)
"Sirinenya pasti kedengaran, kalau bunyi. Tulisan 11 itu tidak terbaca. Daftar izin HP itu aku tidak sanggup."
Butuh: huruf lebih besar, pemasangan dibantu keluarga lewat QR, panduan izin langkah demi langkah (`M14`).

**Penyandang disabilitas** (penglihatan rendah)
"Ada tombol bacakan dan layar terang. Tapi suara harus ditekan dulu, dan peringatan data lama tidak ikut dibacakan."
Butuh: peringatan ikut dibacakan (`M15`), uji TalkBack.

**Pelajar dan guru**
"Web enak buat belajar. Di aplikasi tidak ada materi sama sekali, padahal dibuka saat tanpa internet."
Butuh: panduan 6 topik versi offline di aplikasi (`G9`).

**Petugas BPBD**
"Kalau warga ditelepon sirine tiap Semeru batuk, minggu depan tidak ada yang percaya. Dan kami tidak tahu siapa yang sudah menerima."
Butuh: `S1`, ambang per tingkat bahaya, ringkasan pengiriman.

**Ahli vulkanologi**
"Analisis hujan-lereng dibunyikan seperti peringatan resmi. Itu garis yang tidak boleh dilewati."
Butuh: `S2`, `M1`.

**Komunikasi risiko**
"'Di luar zona' dan 'data tidak tersedia' adalah dua hal yang berlawanan. Ini temuan paling berat."
Butuh: `M1`, `M2`, satu tingkat alarm untuk kejadian resmi dan satu untuk imbauan.

**Desainer UI/UX**
"Warna dan susunan tab Android rapi. Kartu rapor terlalu panjang untuk lima titik, dan peta terlempar ke browser."
Butuh: kartu ringkas yang bisa dibuka, warna status di kepala kartu (`M16`).

**Pengembang Android**
"Struktur bersih, dependensi sedikit, parser tahan error. Tapi 'tahan error' di sini berarti mengisi nilai bawaan yang terlihat seperti fakta."
Butuh: nilai kosong tetap kosong, simpan status layar.

**Backend dan integrasi**
"Server sudah jujur soal data kosong, kliennya tidak membaca. Kontrak API tidak diuji dua arah. Tautan peta juga tidak diterima web."
Butuh: `W1`, tes kontrak dengan contoh respons.

**Keamanan**
"Tidak ada izin berlebihan, tanpa layanan Google, lalu lintas wajib HTTPS. Tapi siapa pun yang tahu UUID bisa mendengar alarmnya, dan layar aplikasi mengajak menyalinnya."
Butuh: token perangkat, sembunyikan ID (`F1`, `M7`).

**Privasi**
"Nama dan paspor tetap di HP, cadangan dimatikan. Bagus. Koordinat rumah tetap dikirim, jelaskan itu sebelum disimpan."
Butuh: persetujuan singkat (`H4`).

**QA**
"Alarm darurat tanpa satu pun tes, dan belum ada catatan uji di HP."
Butuh: skenario uji: terkunci, sedang dipakai, Jangan Ganggu, restart, tanpa sinyal.

**DevOps**
"Alarm bergantung pada scheduler, Reverb, dan proxy WebSocket. Kalau salah satu mati, tidak ada yang tahu."
Butuh: pemantauan dan pemeriksaan kesehatan (`F8`).

**Distribusi**
"Orang harus memasang APK manual. Izin yang diminta kemungkinan akan dipersoalkan Play Store."
Butuh: halaman unduh dengan panduan dan penjelasan izin (`G10`).

**Jurnalis**
"Riwayat alarm ada, tapi tidak bisa dibagikan atau dibuka sumbernya."

**Legal**
"Aplikasi belum punya berkas lisensi, daftar pustaka, atau kebijakan privasi. Kalimat 'Survival Kit' dan 'alarm' menimbulkan harapan yang harus dibatasi dengan jelas."
Butuh: `H2`, `H4`.

**Juri lomba**
"Demo sirine dan senter SOS akan diingat. Kalau aku matikan server lalu layar bilang 'di luar zona rawan', nilainya jatuh."

**Product manager**
"Web untuk memahami, Android untuk dibangunkan dan bertindak. Pembagian itu tepat. Jangan menambah fitur sebelum alarmnya terbukti."

---

# Rencana revisi: tunggu persetujuanmu

Besar: **K** kecil, **S** sedang, **B** besar. Feature freeze **13 Des 2026, 14.00 WIB**.

## Gelombang 1: keselamatan

| Kode | Yang dikerjakan | Di mana | Besar |
|---|---|---|---|
| M1 | Tulis "Data peta resmi tidak tersedia", bukan "di luar zona" | Android | K |
| M2 | Cuaca kosong tampil kosong dan abu-abu | Android | K |
| M3 | Tampilkan status pendaftaran, ulangi otomatis | Android | S |
| M4, M5 | Sirine dari layanan atau saluran bersuara, saluran baru setelah izin; **harus diuji di HP** | Android | S |
| M6 | Konfirmasi sebelum impor, hapus rapor slot lama | Android | K |
| S1 | Sirine hanya untuk ambang berat; lainnya notifikasi biasa | Server | S |
| S2 | Hujan-lereng jadi imbauan tanpa sirine, tanpa judul "status resmi" | Server + Android | K |

Ambang `S1` adalah keputusan keselamatan. Usulanku sirine hanya untuk Level III/IV dan gempa berpotensi tsunami atau kuat di dekat titik pantau, tetapi angkanya perlu kalian setujui dan sebaiknya merujuk pedoman resmi.

## Gelombang 2: sebelum dinilai

| Kode | Yang dikerjakan | Besar |
|---|---|---|
| M10 | Masukkan folder Android ke git (tanpa `local.properties` dan build) | K |
| W1, W2 | Web membaca tautan lokasi; perbaiki tab Nasional | K |
| M7, M12, M13 | Bersihkan istilah, verifikasi nomor, tombol darurat di layar alarm | K |
| H1, H2, H3 | README kedua proyek, lisensi, pernyataan AI | S |
| M11 | Build rilis dan coba pasang di HP | S |

## Gelombang 3: sesudahnya
`M8`, `M9`, `M14`, `M15`, `M16`, `G9`, `G10`, `F1`, `F8`, `H4`, tes kontrak dan skenario alarm, serta daftar dari penilaian pertama.

## Saranku

Urutan: **M10 → M1, M2, M6 → S2, S1 → M3 → W1, W2 → H1–H3 → M4, M5**.

`M10` lebih dulu supaya perubahan Android bisa dibatalkan. `M4` dan `M5` butuh HP sungguhan. Kalau tidak sempat diuji, jangan menjanjikan "alarm tembus mode hening" dalam presentasi.
