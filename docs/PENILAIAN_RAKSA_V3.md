# Penilaian RAKSA Web, 13 Desember 2026

## Dasar dan batasnya

- Yang dinilai hanya **web**, cabang `fix/audit-and-map-ui`. Aplikasi Android tidak dinilai ulang.
- Peran diambil dari `PENILAIAN_RAKSA_V2.md`. **Suara tiap peran adalah dugaan, bukan wawancara.** Belum ada warga, petugas BPBD, atau ahli PVMBG yang mencoba.
- Penilainya adalah AI yang juga ikut menulis kodenya. Anggap nilainya condong ke atas, dan uji ke orang sungguhan.
- Diperiksa dengan: 113 tes PHP dan 32 tes JavaScript (semua lulus), Chrome di ukuran 360, 390, 1280, dan 1440 piksel dengan data MAGMA dan BMKG asli, `npm audit` dan `composer audit` (0 temuan).
- **Tidak** diperiksa: HP fisik, pembaca layar sungguhan (TalkBack, NVDA), beban banyak pengunjung, dan server produksi.

## Kesimpulan

Rata-rata **6,8** (versi sebelumnya 5,2). Web sekarang jujur soal data kosong dan data lama, isinya lebih kaya, dan mudah ditanya. Yang menahan nilainya bukan lagi tampilan, melainkan hal di luar kode: data harus terus diperbarui di server, rumus belum diperiksa ahli, dan belum ada uji dengan warga.

| Peran | Dulu | Kini | Alasan singkat |
|---|---|---|---|
| Warga umum | 6 | 7,5 | Bahasa sehari-hari, satu jawaban per tempat, bisa bertanya |
| Warga saat darurat | 4 | 6 | 112 selalu terlihat dan panduan bisa dibuka luring, tetapi peta dan peringatan perlu internet |
| Lansia | 4,5 | 6,5 | Huruf besar dan suara ada, tetapi halaman peta tetap padat |
| Penyandang disabilitas | 6 | 7 | Semua tombol dan isian bernama, warna selalu disertai bentuk. Belum diuji dengan pembaca layar |
| Pelajar dan guru | 7 | 8 | Simulasi, peta 3D, istilah, dan latihan saling menyambung |
| BPBD / relawan | 4,5 | 6,5 | Arsip bisa disaring, peringatan hujan BMKG ada. Belum ada cara melihat banyak desa sekaligus |
| Ahli vulkanologi | 5,5 | 6,5 | Status resmi dipisah dari hitungan RAKSA. Empat simulasi belum divalidasi |
| Komunikasi risiko | 5 | 7,5 | "Tidak ada data" tidak lagi terbaca "aman" |
| Desainer UI/UX | 5,5 | 7,5 | Satu sistem tampilan. Layar peta masih menampung banyak alat |
| Pengembang frontend | 5,5 | 7,5 | Modul kecil dan termuat per halaman. Pustaka peta 1,1 MB |
| Backend dan integrasi | 5,5 | 7,5 | Cadangan, batas waktu, dan umur data di semua sumber |
| Keamanan | 5,5 | 7 | Kunci hanya di server. CSP belum membatasi skrip, kanal Reverb masih publik |
| Privasi data | 6 | 7 | Tanpa akun. Teks di Cek kabar masih masuk alamat halaman, jadi bisa tercatat di log |
| QA | 3,5 | 7 | Alur galat ikut dites. Belum ada tes ujung ke ujung di CI |
| DevOps | 4 | 5 | Kalau penjadwal berhenti, hanya pengunjung yang melihat data menua; tidak ada yang diberi tahu |
| Distribusi / SEO | 4 | 5 | Tautan laporan bisa dibagikan. Belum ada peta situs |
| Jurnalis | 6 | 7 | Sumber dan jam ada di tiap laporan. Arsip baru mulai 15 Agustus 2026 |
| Legal dan lisensi | 5 | 6 | Daftar komponen lengkap. Izin lapisan peta nasional belum dikonfirmasi ke PVMBG |
| Juri lomba | 5,5 | 7,5 | Demo kuat dan batasnya diakui. Nilainya jatuh bila data di layar lama |
| Product manager | 5,5 | 7 | Alur jelas: lihat, periksa, bertanya, bersiap. Belum ada bukti pemakaian |

## Suara tiap peran

**Warga umum.** "Aku ketik nama desa, langsung tahu harus apa. Tanya di kotak pojok juga nyambung. Tapi ada lima jenis peta rawan, aku bingung mulai dari mana."

**Warga saat darurat** (lereng gunung, sinyal lemah, jam 2 pagi). "Nomor 112 kelihatan. Panduannya kebuka tanpa sinyal karena dulu pernah kubuka. Tapi web ini tidak akan membangunkan aku."
Memang begitu: pemberitahuan web hanya jalan selama halamannya terbuka. Tugas membangunkan ada di aplikasi Android.

**Lansia.** "Hurufnya bisa besar, bisa dibacakan. Petanya terlalu banyak tombol, anakku saja yang buka."

**Penyandang disabilitas.** "Jawaban tanya dibacakan sebagai teks, bukan gambar. Peta tetap sulit, jadi daftar di samping itu yang kupakai."

**Pelajar dan guru.** "Murid ubah tinggi abu, lihat arahnya berubah. Tolong beri lembar kegiatan siap cetak."

**Petugas BPBD.** "Peringatan hujan dan peta longsor di satu layar itu berguna. Aku butuh daftar 40 desaku, bukan satu-satu."

**Ahli vulkanologi.** "Tingkat dan rekomendasi dikutip apa adanya, bagus. Radius dibaca dari teks rekomendasi oleh program; periksa contohnya bersama kami. Simulasi lahar dan abu jangan dipakai mengambil keputusan."

**Komunikasi risiko.** "Kalimat 'bukan berarti tidak ada kejadian' dan 'data lama, jangan dipakai untuk memutuskan' sudah tepat. Uji apakah orang benar membacanya."

**Desainer UI/UX.** "Kartu samping lebih baik daripada gelembung kecil. Di layar 1280 piksel, deretan Daerah rawan terpotong di kanan dan harus digeser."

**Pengembang frontend.** "Modulnya mudah diikuti. Halaman pertama mengunduh sekitar 2,3 MB, terbesar dari pustaka dan gambar peta."

**Backend.** "Setiap sumber punya batas waktu dan cadangan. Kalau BMKG mati, jawabannya 503, bukan daftar kosong. Itu benar."

**Keamanan.** "Masukan divalidasi, teks sumber disaring, tautan luar dibatasi. Sisa: CSP untuk skrip dan kanal Reverb publik."

**Privasi.** "Percakapan tidak disimpan di server. Tinggal halaman Cek kabar yang masih memakai alamat."

**QA.** "Tesnya memeriksa yang berbahaya: data lama, data kosong, sumber mati. Tambahkan satu uji peramban otomatis."

**DevOps.** "Saat dinilai, data di laptop tertunda karena penjadwal tidak jalan. Persis itu yang bisa terjadi di server."

**Distribusi.** "Kalau dicari 'status Semeru', RAKSA belum tentu ketemu."

**Jurnalis.** "Aku bisa mengutip dengan jam dan sumber. Arsipnya masih pendek."

**Legal.** "Lisensi terbuka dan jelas. Nama alat AI untuk gambar maskot belum diisi, dan izin lapisan Portal MBG belum ada surat."

**Juri.** "Yang membedakan: model bahasa tidak menulis fakta, dan aplikasinya berani bilang tidak tahu. Pastikan data di layar baru saat aku membukanya."

**Product manager.** "Berhenti menambah fitur. Ajak sepuluh warga mencoba."

## Yang harus dibereskan, urut dari paling penting

| | Pekerjaan | Siapa |
|---|---|---|
| 1 | Pastikan penjadwal, antrean, dan Reverb jalan di server, dan ada yang diberi tahu bila sinkronisasi berhenti 30 menit | Pemilik server |
| 2 | Isi nama alat AI untuk gambar di `PENGGUNAAN_AI.md`; minta konfirmasi PVMBG untuk lapisan peta | Tim |
| 3 | Minta satu ahli memeriksa radius yang dibaca program dan empat simulasi | Tim |
| 4 | Uji dengan 5 sampai 10 warga dan satu pengguna pembaca layar | Tim |
| 5 | Batasi skrip di CSP, kunci kanal Reverb, kirim Cek kabar tanpa lewat alamat | Kode, sesudah lomba |
| 6 | Pemeriksa angka untuk `/explain` saat model bahasa dinyalakan (dipakai Android) | Kode, sesudah lomba |

## Data terbuka lain yang dipertimbangkan

| Data | Guna | Keputusan |
|---|---|---|
| [Peringatan dini cuaca BMKG (CAP)](https://github.com/infoBMKG/data-cap) | Hujan lebat memicu longsor dan lahar | **Dipasang** |
| [Prakiraan cuaca per desa BMKG](https://github.com/infoBMKG/data-cuaca) | Hujan tiga hari ke depan di rapor desa | Berikutnya; alamatnya sudah dikenal kode |
| Rumah sakit dan titik kumpul dari OpenStreetMap (ODbL) | Arah pergi saat mengungsi | Berikutnya; kelengkapan tiap daerah berbeda, jadi harus diberi peringatan |
| InaRISK BNPB | Banjir, cuaca ekstrem, kapasitas daerah | Ditunda; ketentuan pakainya perlu ditanyakan |
| [WorldPop](https://hub.worldpop.org) (umumnya CC BY 4.0, periksa tiap data) | Jumlah penduduk dalam radius gunung | Ditunda; untuk BPBD, bukan warga |
| Smithsonian GVP | Sejarah letusan panjang | Ditunda; arsip PVMBG lebih utama |
