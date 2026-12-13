# Penilaian RAKSA dari berbagai peran, 12 Desember 2026

## Cara membaca

- **Ini simulasi.** Nilai per peran adalah penilaianku sendiri yang memakai sudut pandang peran tersebut. Belum ada warga, petugas, atau juri sungguhan yang mencobanya.
- **Dasar penilaian:** kode di branch `fix/audit-and-map-ui`, dan empat halaman yang kubuka di Chrome (lebar 1440 dan 390) dengan **data contoh**, tanpa API MAGMA asli.
- **Belum diukur:** kontras warna, pembaca layar, navigasi keyboard, HP sungguhan, jaringan lambat, beban server, dan keamanan server produksi.
- Tiap kritik punya kode (`A1`, `B2`, dst.) yang dirinci di bagian **Rencana** di bawah.

## Ringkasan nilai

| Peran | Nilai | Alasan utama |
|---|---|---|
| Warga umum | 6,5 | Peta dan rapor jelas, bahasanya masih teknis |
| Warga saat keadaan darurat | 4 | Tidak ada nomor darurat, langkah evakuasi, atau notifikasi |
| Lansia | 5 | Banyak tombol kecil bermakna ikon dan istilah asing |
| Penyandang disabilitas | 6 | Ada suara dan kontras tinggi, belum diuji |
| Pelajar dan guru | 7 | Edukasi menarik, halamannya sangat panjang |
| Petugas BPBD / relawan | 5 | Ada ekspor SitRep dan CAP, belum ada alat kerja lapangan |
| Ahli vulkanologi / PVMBG | 6 | Label analisis jelas, model abu belum divalidasi |
| Komunikasi risiko | 6 | Jujur soal data, tetapi sinyalnya saling bertentangan |
| Desainer UI/UX | 6 | Peta penuh sudah benar, panelnya masih padat |
| Frontend | 5,5 | Berjalan, sebagian kode terlalu padat dan file peta besar |
| Backend | 6,5 | Struktur rapi, seeder dan state cache perlu dibenahi |
| Keamanan | 5,5 | Dependency bersih, endpoint perangkat terbuka |
| Privasi data (UU PDP) | 6 | Paspor lokal, lokasi pantauan di server belum dijelaskan |
| QA | 4 | 9 tes, tanpa tes JavaScript dan tanpa CI |
| DevOps | 4 | Belum ada panduan jalan, CI, atau pemantauan |
| Android / integrasi | 6 | Ada API dan alarm, kontrak belum terdokumentasi |
| SEO dan berbagi tautan | 4 | Deskripsi sama di semua halaman, tanpa pratinjau tautan |
| Jurnalis | 6 | Sumber disebut, sulit mengutip atau membagikan satu kejadian |
| Legal dan lisensi | 5 | Ada MIT, daftar pihak ketiga belum ada |
| Juri lomba | 5,5 | Ide kuat, dokumen dan bukti validasi lemah |
| Product manager | 6 | Fitur banyak, alur utama belum difokuskan |

**Rata-rata sekitar 5,5 dari 10.**

---

## 1. Warga umum (6,5)

**Yang bagus**
- Halaman awal langsung peta, tanpa scroll.
- Cari desa, GPS, pilih di peta, atau koordinat.
- Rapor empat bahaya mudah dipindai.
- Tertulis jelas bahwa RAKSA bukan kanal peringatan resmi.

**Kritik**
- Istilah seperti "snapshot server", "cache kedaluwarsa", "ADM4", "CAP VEN", dan "helicorder" tidak dipahami orang awam (`C1`).
- Sebelum memilih lokasi, panel dipenuhi kartu "Belum tersedia" (`C2`).
- Tidak ada jawaban satu kalimat "apa yang harus saya lakukan sekarang" di bagian teratas rapor (`B2`).
- Penanda gunung kecil sekali pada zoom nasional, dan legenda hanya ada di tab lain (`C3`).
- Tidak jelas apa bedanya mode Warga dan Pakar (`C4`).

**Saran:** ganti istilah teknis dengan bahasa sehari-hari, dan taruh kesimpulan serta tindakan di atas angka.

## 2. Warga saat keadaan darurat (4)

**Yang bagus**
- Data lama disembunyikan atau diberi peringatan.
- Paspor Siaga bisa dibuka tanpa internet setelah disiapkan.

**Kritik**
- Tidak ada nomor darurat (112, BPBD) di mana pun yang kutemukan (`B1`).
- Tidak ada tombol "Saya dalam bahaya" yang langsung membuka langkah penyelamatan (`B2`).
- Web tidak bisa mengirim notifikasi. Server sudah punya alarm, tetapi halaman web tidak berlangganan (`B3`).
- Peta dan rapor tidak tersedia saat offline (`B4`).
- Tidak ada jalur atau titik evakuasi (`B5`, hanya jika ada sumber resmi).

## 3. Lansia (5)

**Kritik**
- Empat tombol ikon di header tanpa teks. Artinya harus ditebak (`D1`).
- Tidak ada pengatur ukuran huruf (`D2`).
- Di HP, header mengambil sekitar seperempat layar, peta jadi kecil (`C5`).

**Saran:** satukan pengaturan tampilan ke satu tombol "Tampilan" berlabel teks, dengan pilihan huruf besar.

## 4. Penyandang disabilitas (6)

**Yang bagus:** pembacaan suara, tema gelap, kontras tinggi, semua tombol punya nama, gambar punya teks alternatif, animasi berhenti jika pengguna memilih kurangi gerak.

**Kritik**
- Belum diuji dengan keyboard atau pembaca layar (`D3`).
- Peta tidak punya padanan daftar teks untuk semua objek (`D4`).
- Halaman Paspor punya dua judul utama (`D5`).

## 5. Pelajar dan guru (7)

**Yang bagus:** maskot Agra konsisten, enam topik bergambar, kuis, skenario, glosarium, sumber panduan dicantumkan.

**Kritik**
- Halaman Edukasi sekitar 7 layar di HP tanpa daftar isi yang terlihat di awal (`C6`).
- Tidak ada skor atau sertifikat yang bisa dibawa ke kelas (`G4`).
- Belum ada simulasi beranimasi "apa yang terjadi saat erupsi/gempa" seperti yang kamu rencanakan (`G1`).

## 6. Petugas BPBD dan relawan (5)

**Yang bagus:** ekspor SitRep JSON dan CAP XML, ringkasan nasional.

**Kritik**
- **Angka Ringkasan nasional rusak di panel:** huruf label tersusun vertikal. Ini kesalahan dari rombakan tampilanku (`A1`).
- Tidak ada filter wilayah atau daftar kejadian berurutan waktu (`G2`).
- Tidak bisa melihat desa terdampak dalam satu sektor abu (`G3`).
- Ekspor tersembunyi di Mode Pakar dan hanya untuk gunung api (`G5`).

## 7. Ahli vulkanologi / PVMBG (6)

**Yang bagus:** status resmi dibedakan dari analisis RAKSA, radius tidak dikarang.

**Kritik**
- Sektor abu adalah estimasi sederhana dari angin dan tinggi kolom, belum dibandingkan dengan VONA atau pengamatan nyata (`E1`).
- Metode indeks hujan–lereng tidak dijelaskan kepada pengguna (`E2`).
- Peta KRB resmi bergantung pada WMS yang sempat menolak permintaan uji (403). Belum dipastikan jalan di browser dengan data asli (`A4`).

## 8. Ahli komunikasi risiko (6)

**Kritik**
- Header bisa bertuliskan **LIVE** sementara Cek Fakta dan rapor bertuliskan **kedaluwarsa** pada waktu yang sama. Ini terjadi di uji data contoh saat server hulu mati (`A2`).
- Saat belum pernah ada data sama sekali, tertulis "cache kedaluwarsa" dengan jam sinkron. Seharusnya "tidak tersedia" (`A3`).
- Warna dan kalimat peringatan belum punya urutan prioritas yang jelas (`C1`).

## 9. Desainer UI/UX (6)

**Yang bagus:** peta penuh, warna status konsisten, komponen seragam.

**Kritik**
- Panel kiri menumpuk pencarian, tab, dan kartu bertingkat. Isi rapor baru terlihat setelah digulir (`C2`).
- Header padat: status data memakan tiga baris (`C5`).
- Catatan animasi abu menutupi sebagian peta terus-menerus (`C7`).
- Tema gelap tidak menggelapkan peta dasar (`C8`).
- Halaman Paspor, Cek Fakta, dan Edukasi belum ikut dirombak, rasanya beda dengan halaman peta (`C9`).

## 10. Frontend engineer (5,5)

**Yang bagus:** modul per fitur, tidak ada error console di empat halaman, tidak ada `innerHTML` berisi data luar yang kutemukan.

**Kritik**
- Sebagian file JavaScript ditulis sangat padat dalam baris panjang, sulit dirawat (`F4`).
- File peta sekitar 1 MB sebelum kompresi (sekitar 290 KB gzip). Halaman awal sekitar 1,4 MB di server lokal tanpa kompresi (`F5`).

## 11. Backend engineer (6,5)

**Yang bagus:** proxy upstream dengan cache cadangan, pembagian service per domain, pembatasan request.

**Kritik**
- `DatabaseSeeder` tidak memanggil seeder desa, malah membuat akun `test@example.com`. Instalasi baru akan punya pencarian desa kosong (`A5`).
- Endpoint rapor memanggil upstream per permintaan pengguna, kuota bisa habis saat ramai (`F6`).
- `APP_LOCALE=en` di contoh konfigurasi, pesan validasi kemungkinan berbahasa Inggris (`C10`).

## 12. Security engineer (5,5)

**Yang bagus:** `composer audit` dan `npm audit` bersih, validasi input, sanitasi HTML.

**Kritik**
- Endpoint perangkat tanpa autentikasi: siapa pun yang tahu UUID bisa membaca alarm atau menghapus langganan. Kanal siarannya publik (`F1`).
- Aplikasi tidak memasang header keamanan (CSP, HSTS, X-Frame-Options). Server web mungkin memasangnya, belum kucek (`F2`).
- `.env.example` memakai `APP_DEBUG=true`. Produksi wajib `false` (`F3`).

## 13. Privasi data (6)

**Yang bagus:** isi Paspor tetap di perangkat, service worker tidak menyimpan data pribadi.

**Kritik**
- Koordinat titik pantau (bisa berarti rumah) disimpan di server. Disebut anonim, tetapi tidak ada halaman kebijakan privasi atau masa simpan (`H4`).

## 14. QA (4)

**Kritik:** 9 tes (termasuk 2 contoh bawaan), tidak ada tes JavaScript, tes browser, atau CI. GPS dan "Pilih di peta" belum diuji setelah rombakan (`F7`).

## 15. DevOps (4)

**Kritik:** README masih bawaan Laravel, tidak ada panduan instalasi, scheduler, queue, Reverb, atau cara memantau sinkronisasi MAGMA yang gagal (`H1`, `F8`).

## 16. Android / integrasi (6)

**Kritik:** dokumentasi API belum ada di repo (`H5`). Android menampilkan 0 mm saat data cuaca kosong (`A6`). Proyek Android belum berada di git.

## 17. SEO dan berbagi tautan (4)

**Kritik:** deskripsi identik di empat halaman, tanpa Open Graph, tanpa manifest sehingga tidak bisa dipasang sebagai aplikasi (`G6`).

## 18. Jurnalis (6)

**Kritik:** tidak ada tautan untuk satu kejadian atau satu lokasi, tidak ada tombol bagikan (`G7`).

## 19. Legal dan lisensi (5)

**Yang bagus:** ada `LICENSE` MIT, atribusi data tampil di halaman.

**Kritik:** belum ada `THIRD_PARTY_NOTICES` (termasuk dataset desa `cahyadsn/wilayah`), pernyataan penggunaan AI, atau catatan asal gambar maskot (`H2`, `H3`). Ketentuan pemakaian data MAGMA, tile OpenStreetMap, dan Open-Meteo perlu dicek untuk penggunaan publik (`H6`).

## 20. Juri lomba (5,5)

**Yang bagus:** masalah nyata, banyak fitur, sikap jujur soal data, ada maskot dan edukasi.

**Kritik**
- README bawaan Laravel adalah hal pertama yang dilihat di repo (`H1`).
- Belum ada bukti berjalan dengan data MAGMA asli (`A4`).
- Belum ada uji ke pengguna sungguhan (`H7`).
- Keunggulan dibanding MAGMA Indonesia belum ditonjolkan dalam 30 detik pertama (`B2`, `H8`).

## 21. Product manager (6)

**Kritik:** fiturnya melebar (peta, paspor, cek fakta, edukasi, ekspor, alarm, AI). Alur utama sebaiknya satu: **pilih lokasi → tahu risikonya → tahu harus apa → simpan dan dapat kabar.** Penjelasan AI hanya kutemukan di Mode Pakar, padahal warga yang paling membutuhkannya (`G8`).

---

# Rencana: tunggu persetujuanmu

Besar pekerjaan: **K** kecil, **S** sedang, **B** besar. Feature freeze: **13 Des 2026, 14.00 WIB**.

## Paket 1: wajib sebelum freeze

| Kode | Yang dikerjakan | Besar |
|---|---|---|
| A1 | Perbaiki angka Ringkasan nasional yang vertikal (bug dariku) | K |
| A2 | Samakan status header dengan status rapor dan Cek Fakta | S |
| A3 | "Tidak tersedia" jika belum pernah ada data, tanpa jam sinkron | K |
| A5 | Seeder desa dipanggil, akun contoh dihapus | K |
| B1 | Blok nomor darurat (nomor diverifikasi dari sumber resmi dulu) | K |
| C1 | Ganti istilah teknis dengan bahasa warga | S |
| C2 | Panel kosong diganti ajakan singkat, kartu muncul setelah ada lokasi | K |
| C3 | Legenda kecil di peta, penanda gunung diperbesar | K |
| H1 | README RAKSA: fitur, cara jalan, sumber data, keterbatasan | S |
| H2 | `THIRD_PARTY_NOTICES` dan daftar lisensi | S |
| H3 | Pernyataan penggunaan AI (isinya perlu kamu periksa) | K |
| F3 | Catatan produksi: `APP_DEBUG=false` dan variabel wajib | K |

**A4 butuh kamu:** uji dengan kredensial MAGMA asli. Kamu yang mengisi `.env` dan login, aku bantu memeriksa hasilnya.

## Paket 2: menaikkan nilai juri

| Kode | Yang dikerjakan | Besar |
|---|---|---|
| B2 | Kartu "Yang harus dilakukan sekarang" di atas rapor, dari panduan bersumber resmi | S |
| C5, D1 | Header diringkas, pengaturan jadi satu menu "Tampilan" | S |
| C4 | Jelaskan atau tonjolkan beda mode Warga dan Pakar | K |
| C6 | Daftar isi di halaman Edukasi | K |
| C7, C8 | Catatan abu bisa ditutup, peta dasar gelap (jika penyedianya boleh dipakai) | S |
| G1 | Simulasi beranimasi erupsi, gempa, dan longsor, berlabel ilustrasi | B |
| G6, G7 | Deskripsi per halaman, pratinjau tautan, tombol bagikan lokasi | S |
| H8 | Halaman "Tentang": masalah, keunggulan, cara kerja | K |

## Paket 3: setelah freeze (jika aturan lomba membolehkan) atau sebelum dipakai publik

| Kode | Yang dikerjakan | Besar |
|---|---|---|
| F1, F2, H4 | Token perangkat, header keamanan, kebijakan privasi | S |
| B3, B4 | Notifikasi web dan rapor offline | B |
| F4, F5, F6 | Rapikan JavaScript, pecah file peta, cache per wilayah | S |
| F7, F8 | Tes JavaScript dan browser, CI, pemantauan sinkronisasi | B |
| D2, D3, D4, D5 | Ukuran huruf, uji keyboard dan pembaca layar, daftar teks peta | S |
| C9, C10, A6 | Samakan gaya halaman lain, pesan Indonesia, perbaiki 0 mm di Android | S |
| E1, E2, H5, H6, H7 | Validasi model, dokumen metode dan API, cek ketentuan data, uji pengguna | B |
| G2, G3, G4, G5, G8, B5 | Daftar kejadian, desa terdampak, skor kuis, ekspor lebih luas, penjelasan untuk warga, titik evakuasi | B |

## Saranku

Kerjakan **Paket 1**, lalu **B2** jika masih ada waktu. Jangan mulai **G1** sebelum README dan lisensi selesai: animasi terlihat menarik, tetapi dokumen yang kurang lebih mungkin menjatuhkan nilai.

Balas misalnya: `acc Paket 1`, `acc A1 A3 H1`, atau `acc semua paket 1 + B2`.
