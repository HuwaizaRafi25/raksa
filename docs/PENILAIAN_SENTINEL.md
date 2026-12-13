# Penilaian ulang RAKSA Sentinel (Android), 13 Desember 2026

## Dasar dan batasnya

- Tugas utama Sentinel: **membangunkan orang saat ada bahaya di tempat yang ia jaga.** Semua nilai ditimbang dari situ, bukan dari banyaknya fitur.
- Dinilai **hanya dari membaca kode** aplikasi dan kode server. Aplikasinya belum dijalankan di HP atau emulator. Hal yang bergantung pada perilaku HP ditandai *(uji HP)*.
- Peran dan suaranya **dugaan, bukan wawancara**. Penilainya AI yang sama dengan yang ikut menulis web, jadi uji lagi ke orang sungguhan.
- Kode aplikasi belum berubah sejak penilaian 12 Desember (`PENILAIAN_RAKSA_V2.md`). Yang berubah: web dan server, dan kali ini jalur alarm ditelusuri dari server sampai layar.

## Kesimpulan

| | 12 Des | 13 Des |
|---|---|---|
| RAKSA Web | 5,2 | 6,8 |
| RAKSA Sentinel, rata-rata 25 peran | 4,3 | **3,8** |
| Sentinel, khusus tugas utama (membangunkan) | belum dinilai | **2,5** |

Nilainya turun bukan karena aplikasinya memburuk, melainkan karena penelusuran ujung ke ujung menemukan alarm yang **bisa hilang tanpa jejak**. Kerangkanya bagus: layanan latar belakang, layar penuh, sirine buatan sendiri, dan tanpa layanan Google. Yang putus adalah sambungannya.

Bila Tahap 1 dan 2 di `PERINTAH_SENTINEL.md` selesai **dan terbukti di HP**, perkiraanku sekitar 6,5. Tanpa bukti di HP, jangan menjanjikan "pasti membangunkan" di presentasi.

## Delapan temuan terberat

1. **Alarm yang terlewat tidak pernah terkejar.** Server membalas `{"alerts": [...]}`, aplikasi mencari `items` atau `data`, lalu menganggap kosong. Sinyal putus semenit saat alarm dikirim berarti alarm itu hilang. (`RaksaJsonParser.kt:206`)
2. **Peringatan biasa dibuang diam-diam.** Server kini mengirim tiga tingkat. Aplikasi membuang `WARNING` dan `ADVISORY` tanpa notifikasi dan tanpa riwayat. (`SentinerWebSocketService.kt:146`)
3. **Alarm kedua menampilkan tulisan alarm pertama.** Saat sirine masih berbunyi dan peringatan baru datang, isi layar tidak ikut berganti. Orang bisa membaca langkah hujan abu padahal yang baru datang peringatan tsunami. (`EmergencyAlertActivity.kt:122`)
4. **Saat HP sedang dipakai, sirine tidak berbunyi** *(uji HP)*. Sirine hanya dinyalakan oleh layar alarm. [Dokumentasi Android](https://developer.android.com/develop/ui/views/notifications/build-notification) menyebut layar penuh diganti notifikasi melayang bila HP sedang dipakai, dan saluran notifikasinya sengaja dibuat tanpa suara.
5. **Sambungan bisa mati saat HP tidur** *(uji HP)*. Denyut 30 detik memakai penghitung waktu biasa yang berhenti saat prosesor tidur. Tidak ada pemeriksaan cadangan. Justru jam 2 pagi yang paling rawan.
6. **Pendaftaran gagal tidak diberitahukan.** Layar tetap menulis "Sentinel Aktif (Live)" walau server tidak pernah menerima tempatnya. (`MainActivity.kt:481`)
7. **Izin notifikasi tidak diminta saat pertama dibuka.** Di Android 13 ke atas, pengguna baru bisa mengira terlindungi padahal notifikasinya diblokir. Permintaannya hanya ada di tab Kesiapan.
8. **Data kosong masih terbaca aman.** "Di luar zona rawan tsunami" dan "1/5, 0,0 mm" muncul walau server bilang tidak tahu. Sebaliknya, `in_official_radius` sudah dibaca tetapi **tidak pernah ditampilkan**: rumah di dalam radius terlarang tidak diberi tahu.

Temuan lain yang mudah luput:

- Impor QR dari web **menghapus rencana keluarga di HP** bila rencana di web masih kosong.
- Kotak PIN muncul menutupi layar alarm pada HP yang dikunci PIN *(uji HP)*.
- Aplikasi menarget Android 17, yang [membisukan suara latar belakang tanpa pesan galat](https://developer.android.com/about/versions/17/changes/bg-audio) bila syaratnya tidak terpenuhi, termasuk setelah HP dinyalakan ulang.
- Suara menyebut "status resmi PVMBG" untuk gempa yang sumbernya BMKG.

## Nilai per peran

| Peran | 12 Des | Kini | Alasan singkat |
|---|---|---|---|
| Warga umum | 5 | 4,5 | Bisa menjaga 5 tempat, tetapi istilahnya asing dan rapornya basi sampai diketuk |
| Warga yang tidur saat bahaya | 3 | 2,5 | Alarm punya beberapa cara untuk tidak sampai |
| Lansia | 4 | 3,5 | Huruf 11 sampai 13, daftar izin rumit, layar utama putih menyilaukan malam hari |
| Penyandang disabilitas penglihatan | 5 | 4,5 | Ada suara, tetapi lewat volume media dan tidak menyebut data lama |
| Orang Tuli | baru | 3 | Getar dan layar terang ada saat layar penuh muncul; saat HP dipakai hanya getar sebentar. Lampu kilat tidak ikut menyala |
| Perantau yang menjaga orang tua | baru | 4 | Alarm tidak menyebut tempat siapa, dan langkahnya untuk orang di lokasi |
| Nelayan dan warga pesisir | baru | 3 | Tsunami dan hujan abu bunyinya sama |
| Petani dan pendaki di lereng gunung | baru | 3,5 | Radius terlarang tidak ditampilkan, panduan luring tidak ada |
| Pemilik HP murah | baru | 3,5 | Panduan per merek ada, tetapi tidak ada bukti layanannya bertahan semalam |
| Pelajar dan guru | 4 | 3,5 | Belum ada panduan dan latihan alarm |
| BPBD / relawan | 4 | 3,5 | Gunung Level III yang sering erupsi masih membunyikan sirine berkali-kali |
| Ahli vulkanologi | 3 | 3 | Semua status diberi warna Siaga, termasuk Normal |
| Komunikasi risiko | 2,5 | 2,5 | "Tidak tahu" masih ditulis "di luar zona" |
| Desainer UI/UX | 5,5 | 5 | Tombol mematikan sirine di bawah gulungan, kartu panjang |
| Pengembang Android | 6 | 5 | Susunan rapi, tetapi sambungan ganda dan status layar hilang saat diputar |
| Backend dan integrasi | 5,5 | 3,5 | Kontrak `recent-alerts` tidak cocok, token belum dipakai |
| Keamanan | 5 | 5 | HTTPS wajib dan izin wajar. ID perangkat dipajang padahal kanalnya publik |
| Privasi data | 6,5 | 6 | Nama tetap di HP. Pengiriman koordinat tidak dijelaskan, tidak ada tombol berhenti |
| QA | 2 | 2 | Hanya dua tes bawaan |
| DevOps | 2,5 | 2,5 | Belum di git, tidak ada build rilis |
| Distribusi | 3 | 3 | Hanya APK debug 13,5 MB, belum ada halaman unduh |
| Jurnalis | 4 | 4 | Riwayat tidak bisa dibuka lagi dan tanpa tautan sumber |
| Legal dan lisensi | 4 | 4 | Tidak ada lisensi, daftar pustaka, atau kebijakan privasi di aplikasi |
| Juri lomba | 6 | 5 | Demo sirine kuat, tetapi alarm kedua atau sinyal putus akan membongkar celahnya |
| Product manager | 5 | 4,5 | Pembagian tugas web dan Android tepat. Tugas utamanya belum terbukti |
| **Rata-rata** | **4,3** | **3,8** | |

## Suara beberapa peran

**Warga yang tidur.** "Aku pasang ini supaya bisa tidur. Kalau sinyalku hilang sebentar pas alarm dikirim, aku tidak akan pernah tahu."

**Perantau.** "HP-ku meraung jam 2: bangunkan keluarga, tutup jendela. Keluarga yang mana? Aku di Bandung, yang kena rumah Ibu. Beri tombol telepon Ibu."

**Orang Tuli.** "Aku butuh getar yang terus, layar terang, dan lampu berkedip. Getar sekali tidak membangunkanku."

**Nelayan.** "Kalau tsunami, bilang TSUNAMI dengan suara. Jangan suruh aku membaca."

**Lansia.** "Tombol matikannya mana? Harus digeser dulu ke bawah."

**BPBD.** "Sirine tiap letusan kecil, seminggu kemudian tidak ada yang percaya."

**Juri.** "Web-nya jujur soal data kosong. Aplikasinya untuk tempat yang sama bilang di luar zona. Yang mana yang benar?"

## Sinkron atau belum dengan web

| Hal | Web | Sentinel |
|---|---|---|
| Data zona kosong | "Data peta resmi tidak tersedia" | "Di luar zona" |
| Cuaca kosong | "Tidak tersedia. Bukan berarti tidak hujan." | 1/5 hijau, 0,0 mm |
| Kesimpulan satu kalimat | Ada | Tidak ada |
| Radius terlarang dan jarak sektoral | Ditampilkan | Tidak ditampilkan |
| Token perangkat | Dipakai | Tidak dipakai |
| Peringatan terlewat | Terbaca | Tidak terbaca |
| Peringatan hujan BMKG | Ada | Tidak ada |
| Panduan dan tas siaga | Ada | Tidak ada |
| Catatan "112 belum aktif di semua daerah" | Ada | Tidak ada |
| Nama fitur | "Siaga keluarga", "tempat" | "Paspor Siaga Saku", "SLOT 1" |
| Format angka dan jam | 12,3 km; jam dengan WIB | 12.3 km; `2026-12-13T02:14:00+07:00` |
| Gempa di rapor | Ada | Dibaca, tidak ditampilkan |

## Celah di server (bukan tugas agent Android)

Ditemukan saat menelusuri jalur alarm. Aplikasi yang sempurna pun tidak akan berbunyi untuk kasus ini.

| Kode | Celah | Tempat | Berat |
|---|---|---|---|
| SV1 | Gempa yang statusnya **berubah menjadi berpotensi tsunami** setelah tercatat tidak mengirim alarm baru. Hanya baris baru yang diperiksa | `MagmaSyncService::syncEarthquakeBmkg`, `AlertMatcherService` | Kritis |
| SV2 | **Kenaikan tingkat gunung** (misalnya ke Level IV Awas) tanpa laporan erupsi atau VONA tidak mengirim alarm | `AlertMatcherService` hanya membaca erupsi, VONA, gempa | Kritis |
| SV3 | Gempa yang sama dari BMKG dan PVMBG dianggap dua kejadian. Koreksi koordinat BMKG juga membuat kejadian baru, jadi sirine bisa berbunyi dua kali | Sidik jari memakai domain dan koordinat | Sedang |
| SV4 | Langkah untuk gempa dimulai dari "merunduk, berlindung", padahal data dicek tiap 2 menit sehingga guncangan sudah lewat | `matchEarthquakeEvent` | Tinggi |
| SV5 | Langkah erupsi tidak menyebut "keluar dari radius", padahal rapor web sudah menaruhnya di urutan pertama | `matchVolcanoEvent` | Tinggi |
| SV6 | Tidak ada cara mengirim alarm percobaan ke satu perangkat | Belum ada | Sedang |
| SV7 | Peringatan terlewat hanya disimpan 30 menit | `recentAlerts` | Sedang |
| SV8 | Kanal siaran masih publik. Siapa pun yang tahu ID perangkat bisa mendengar | `CriticalAlertEvent` | Sedang |

Ambang dan langkah keselamatan sebaiknya disetujui pemilik proyek, dan bila sempat, ahli.

## Batas jujur untuk presentasi

- RAKSA Sentinel **bukan peringatan dini gempa**. Server memeriksa BMKG dan umpan PVMBG tiap 2 menit, jadi alarm gempa datang sesudah guncangan. Gunanya: memberi tahu kekuatan, potensi tsunami, dan langkah berikutnya.
- Di pantai, gempa kuat atau lama berarti langsung pergi, tanpa menunggu HP.
- Setelah HP menyala ulang, layanan baru hidup setelah layar dibuka sekali.

## Sumber aturan Android

- [Pembatasan suara latar belakang Android 17](https://developer.android.com/about/versions/17/changes/bg-audio)
- [Doze dan App Standby](https://developer.android.com/training/monitoring-device-state/doze-standby)
- [Jenis layanan latar depan](https://developer.android.com/develop/background-work/services/fgs/service-types)
- [Notifikasi layar penuh](https://developer.android.com/develop/ui/views/notifications/build-notification)
- [Membuka layar dari latar belakang](https://developer.android.com/guide/components/activities/background-starts)
