# Perintah perbaikan RAKSA Sentinel

Kamu mengerjakan aplikasi Android **RAKSA Sentinel** (Kotlin, Jetpack Compose, Room, OkHttp). Paket: `tech.huwaiza.raksa.sentinel`. Semua jalur berkas di bawah relatif terhadap `app/src/main/java/tech/huwaiza/raksa/sentinel/`.

**Tugas utama aplikasi: membangunkan orang saat ada bahaya di tempat yang ia jaga.** Bila dua pilihan sama baik, pilih yang membuat alarm lebih pasti sampai. Jangan menambah fitur di luar daftar ini.

## Aturan kerja

1. Baca dulu berkas yang akan diubah. Ikuti gaya yang ada. Perubahan kecil, satu nomor satu commit.
2. Kerjakan berurutan. Jangan mulai Tahap 2 sebelum Tahap 1 bisa di-build.
3. **Jangan mengarang** angka bahaya, status gunung, jam, sumber, atau nomor telepon. Bila data kosong, tulis bahwa datanya tidak tersedia.
4. **Kosong bukan nol, dan tidak tahu bukan aman.** Di parser, nilai yang hilang harus menjadi `null`, bukan `0`, `1`, `false`, atau "Normal".
5. Tulisan `status_label`, `official_status`, `remark`, `keterangan` ditampilkan apa adanya.
6. Jangan menyentuh API MAGMA. Aplikasi hanya bicara dengan server RAKSA.
7. Jangan menampilkan, mencetak ke log, atau meng-commit isi `local.properties`, token perangkat, ID perangkat, atau koordinat.
8. Jangan menambah pustaka. Semua di bawah bisa dibuat dengan yang sudah ada.
9. Ambang peringatan server tidak boleh diubah. Nomor bertanda **[TANYA]** butuh jawaban pemilik proyek.
10. Bahasa antarmuka: Indonesia sehari-hari, kalimat pendek.
11. Di akhir tiap tahap, tulis: yang diubah, yang sudah diuji di HP, dan yang **belum** diuji. Jangan menulis "berhasil" untuk hal yang belum dijalankan.

## Kontrak server

> Diperbarui 13 Desember 2026: ambang gempa kini M 5,0 untuk semua perangkat. `min_quake_mag` masih diterima dari aplikasi lama, tetapi tidak dipakai, sehingga butir 4.6 tidak berlaku lagi. Field baru `accepts_drills` (boolean) menandai perangkat yang mau menerima simulasi, dan `recent-alerts?include_tests=1` ikut mengirim alarm uji 10 menit terakhir. `ADVISORY` kini berbunyi seperti notifikasi biasa. Rinciannya di [API](API.md).

Alamat dasar dari `BuildConfig.RAKSA_API_BASE_URL` (berakhiran `/api/v1/raksa`).

### Daftar perangkat: `POST /devices/subscribe`

```json
{
  "device_uuid": "uuid",
  "platform": "android",
  "wants_token": true,
  "watch_points": [{ "slot": 1, "lat": -8.12, "lon": 112.93 }],
  "min_quake_mag": 5.0,
  "alert_rain_slope_min": 4
}
```

Balasan: `subscribed`, `channel`, `watch_points_count`, `updated_at`, dan `access_token`. **Token hanya dikirim sekali.** Sesudah itu daftar ulang, hapus, dan baca peringatan wajib menyertakan `Authorization: Bearer <token>`. Tanpa token yang benar balasannya `403`. `watch_points` 1 sampai 5, `min_quake_mag` 3 sampai 9, `alert_rain_slope_min` 3 sampai 5.

`DELETE /devices/{uuid}` menghapus data perangkat di server.

### Peringatan terlewat: `GET /devices/{uuid}/recent-alerts`

```json
{ "device_uuid": "uuid", "window_minutes": 120, "alerts": [ { "fingerprint": "..." } ] }
```

Kuncinya **`alerts`**. Isi tiap butir sama dengan siaran langsung.

### Siaran langsung (Reverb, protokol Pusher 7)

Kanal `raksa.device.{uuid}`. Nama event selalu `raksa.alert.critical`, **untuk semua tingkat**. Tingkat dibaca dari `severity`:

| `severity` | Arti | Yang dilakukan aplikasi |
|---|---|---|
| `CRITICAL` | Gunung Level III/IV, VONA merah, atau gempa yang lolos ambang | Sirine, getar, layar penuh |
| `WARNING` | Laporan erupsi lain di sekitar tempat | Notifikasi bersuara biasa |
| `ADVISORY` | Hitungan hujan-lereng RAKSA, **bukan status resmi** | Notifikasi tenang, tertulis "Perkiraan RAKSA" |

Isi: `fingerprint`, `severity`, `domain` (`volcano_ven`, `volcano_vona`, `volcano_status` untuk kenaikan tingkat gunung, `earthquake_magma`, `earthquake_bmkg`, `rain_slope`, `test` untuk latihan), `title`, `official_status`, `official_source`, `official_published_at`, `disclaimer`, `matched_slots`, `distance_km`, `in_ash_sector`, `ash_eta_minutes`, `actions_3_steps`, `map_url`. Peringatan gempa juga membawa `magnitude` dan `tsunami_potential`. `official_published_at` boleh `null`. `domain` yang tidak dikenal tetap mengikuti `severity`-nya. `severity` yang tidak dikenal diperlakukan sebagai `WARNING`. Jangan dibuang. Domain `test` tidak masuk riwayat.

### Rapor tempat: `GET /audit-location?lat=&lon=` atau `?adm4=`

- `official_zones_available`: `false` berarti peta resmi tidak terbaca. Zona kosong saat itu **bukan** berarti di luar kawasan rawan.
- `official_pvmbg_zones`: `volcano_krb` (`namobj`, `indga` 1 sampai 3, `remark`), `volcano_advisory` (pemodelan sementara, bukan KRB), `ground_movement_zkgt` (`unsur`, `keterangan`), `earthquake_krb` dan `tsunami_krb` (`kelas` **atau** `unsur`, lalu `namobj`/`remark`).
- `nearest_volcano`: `name`, `activity_level` (1 sampai 4 atau `null` = belum diketahui), `status_label`, `distance_km`, `parsed_radius_km`, `in_official_radius`, `sectoral_km` (jarak terjauh untuk arah tertentu, atau `null`), `in_ash_plume_sector`, `ash_eta_minutes`.
- `nearest_recent_quake`: `title`, `magnitude`, `depth_km`, `tsunami_potential`, `surface_distance_km`, `source_label`, `official_published_at`.
- `weather_and_compound`: `available`. Bila `false`, semua angka `null`.
- `citizen_actions_3_steps`, dan `freshness` (`state`: `LIVE`, `DEGRADED`, `EXPIRED_CACHE`; `server_synced_at`; `official_published_at`; `never_synced`).

Balasan gagal membawa `message` berbahasa Indonesia.

### Peringatan hujan BMKG: `GET /weather-warnings`

`items[]`: `id`, `event`, `headline`, `province`, `districts`, `effective`, `expires`, `url`, `polygons` (daftar cincin titik `[bujur, lintang]`), serta `unread`. `503` berarti tidak bisa diambil, **bukan** tidak ada peringatan.

### QR dari web

Awalan `RAKSA1:` + Base64 URL tanpa padding + JSON:

```json
{ "schema_version": 1,
  "watchlist": [{ "slot": 1, "label": "Rumah Ibu", "lat": -8.1, "lon": 112.9, "adm4": "" }],
  "emergency_passport": { "assembly_point": "", "out_of_area_contact_name": "", "out_of_area_contact_phone": "", "special_needs": [], "updated_at": "" } }
```

Paling panjang 1.200 karakter. `emergency_passport` **selalu ada** walau isinya kosong.

### Tautan web

`/?lat=&lon=&periksa=1` (langsung membuka rapor), `/?focus={kode gunung}`, `/gunung-api/{kode}`, `/edukasi#gempa` (juga `tsunami`, `erupsi`, `lahar`, `longsor`), `/cek-fakta?kabar=`, `/privasi`, `/tentang`.

---

# Tahap 0: amankan kode

**0.1 Masukkan ke git.** Proyek ini belum di git. Jalankan `git init`, pastikan `.gitignore` memuat `local.properties`, `build/`, `.gradle/`, `.idea/`, `.kotlin/`, `*.jks`, `*.keystore`, `*.apk`. Periksa `git status` sebelum commit pertama.
*Selesai bila:* commit awal ada, dan `git ls-files` tidak memuat `local.properties`, kunci, atau hasil build.

---

# Tahap 1: alarm harus sampai (wajib)

**1.1 Baca `alerts`.** `network/RaksaJsonParser.kt`, `parseRecentAlerts`. Sekarang mencari `items` atau `data`, sehingga peringatan terlewat selalu kosong. Baca `alerts` dulu, dua lainnya tetap sebagai cadangan.
*Selesai bila:* tes dengan contoh JSON di atas menghasilkan satu peringatan.

**1.2 Sirine dinyalakan layanan, bukan layar.** `service/SentinerWebSocketService.kt`, `alarm/EmergencyAlertActivity.kt`, `alarm/SyntheticAudioEngine.kt`. Sekarang saat HP sedang dipakai, Android hanya menampilkan notifikasi melayang dan sirine tidak pernah menyala.
- Layanan menyalakan sirine dan getar begitu `CRITICAL` baru datang, lalu menampilkan notifikasi layar penuh. Layar hanya menampilkan dan mengirim perintah "matikan".
- Notifikasi punya tombol **Matikan sirine** (PendingIntent ke layanan).
- Pegang wake lock selama sirine berbunyi, dengan batas waktu. Sekarang langsung dilepas.
- Sirine berbunyi paling lama 5 menit, berhenti, lalu notifikasi tetap tinggal. Bila belum ditanggapi, ulangi sekali setelah 5 menit.
- Menutup atau memutar layar tidak mematikan sirine. Hanya tombol yang mematikan.
*Selesai bila:* sirine berbunyi saat HP terkunci, sedang dipakai di aplikasi lain, dan saat aplikasi ini terbuka.

**1.3 Alarm kedua harus mengganti isi layar.** `EmergencyAlertActivity.kt`. Isi layar disimpan di variabel biasa, jadi `onNewIntent` tidak mengubah tampilan selama sirine masih berbunyi. Simpan daftar alarm aktif sebagai `StateFlow` milik layanan atau objek bersama, dan biarkan layar mengamatinya. Beri ID notifikasi berbeda per alarm. Bila lebih dari satu, tsunami di atas, lalu yang terbaru. Alarm baru menyalakan sirine lagi.
*Selesai bila:* alarm erupsi disusul alarm tsunami menampilkan tsunami, dan keduanya bisa dibaca.

**1.4 Simpan dulu, tandai selesai belakangan.** Layanan menyimpan sidik jari sebelum alarm tampil. Bila prosesnya mati di antaranya, alarm itu tidak akan pernah berbunyi lagi. Saat layanan mulai, bunyikan kembali `CRITICAL` yang belum ditanggapi dan umurnya di bawah 30 menit.
*Selesai bila:* aplikasi yang dimatikan paksa oleh sistem tepat setelah menerima alarm membunyikannya lagi saat layanan hidup.

**1.5 Jangan buang peringatan biasa.** `processIncomingAlert` membuang semua yang bukan `CRITICAL`. Ikuti tabel `severity`. Buat dua saluran notifikasi baru: "Peringatan" (bersuara) dan "Perkiraan RAKSA" (tenang). Semua tingkat masuk riwayat.
*Selesai bila:* tiga contoh `severity` menghasilkan tiga perilaku berbeda, dan hanya `CRITICAL` yang memakai sirine.

**1.6 Periksa berkala walau HP tidur.** Denyut 30 detik di `network/PusherReverbClient.kt` memakai `delay()`, yang berhenti saat prosesor tidur. Tambahkan jadwal `AlarmManager.setExactAndAllowWhileIdle` tiap 15 menit (Android membatasi paling cepat 9 menit). Saat bangun: pegang wake lock paling lama 30 detik, hidupkan layanan bila mati, periksa sambungan, dan ambil `recent-alerts`. Jadwalkan ulang setelah HP menyala dan setelah aplikasi diperbarui. Jangan memakai wake lock terus-menerus.
*Selesai bila:* HP terkunci dan tidak diisi daya semalam, lalu peringatan yang dikirim server tetap sampai. Catat berapa menit terlambatnya dan berapa baterai terpakai.

**1.7 Suara latar belakang di Android 17.** `app/build.gradle.kts`, manifest. Android 17 membisukan suara dari latar belakang **tanpa pesan galat**. Untuk aplikasi bertarget 37 aturannya lebih ketat dan layanan yang hidup dari `BOOT_COMPLETED` tidak memenuhi syarat.
- Turunkan `targetSdk` ke 36 (`compileSdk` tetap).
- Tambahkan izin `USE_EXACT_ALARM`, dan `SCHEDULE_EXACT_ALARM` dengan `maxSdkVersion="32"`.
- Jenis layanan `remoteMessaging` dibuat untuk memindahkan pesan antarperangkat. Ganti ke `specialUse` beserta izin `FOREGROUND_SERVICE_SPECIAL_USE` dan `<property>` `android.app.PROPERTY_SPECIAL_USE_FGS_SUBTYPE` yang menjelaskan pemantauan peringatan bencana.
*Selesai bila:* setelah HP dinyalakan ulang dan layar dibuka sekali, tanpa membuka aplikasi, sirine latihan (1.12) tetap terdengar.

**1.8 Satu sambungan saja.** `PusherReverbClient.kt`. `reconnectNow()` membatalkan soket lama, tetapi `onFailure` soket lama tetap menjadwalkan sambungan baru dan menghapus `activeSocket` yang baru. Ini terjadi tiap layanan dimulai, karena `onCreate` dan `onStartCommand` sama-sama menyambung.
- Abaikan semua panggilan balik dari soket yang bukan `activeSocket`.
- Balas `pusher:ping` dengan `pusher:pong`.
- `pusher:error` kode 4000 sampai 4099: jangan sambung ulang cepat, tampilkan "Server peringatan bermasalah".
- Saat jaringan berpindah (misalnya Wi-Fi ke seluler), sambung ulang walau statusnya masih tersambung.
- Beri sedikit acak pada jeda sambung ulang.
*Selesai bila:* log menunjukkan tepat satu soket hidup setelah layanan dimulai, dan setelah pindah jaringan 5 kali.

**1.9 Pendaftaran yang jujur dan diulang.** `MainActivity.kt` `syncSubscriptionToServer`, `network/RaksaApiClient.kt`. Hasilnya sekarang diabaikan.
- Pindahkan ke satu kelas yang dipakai layar dan layanan, dengan pengunci supaya tidak berjalan ganda.
- Simpan status: belum terdaftar, terdaftar (jam berapa, berapa tempat), gagal.
- Gagal: ulangi dengan jeda 30 detik, 2 menit, 10 menit, dan setiap kali internet kembali. Daftar ulang sehari sekali.
- Kirim `platform` dan `wants_token: true`. Simpan token di penyimpanan privat aplikasi, kirim di semua permintaan `/devices/*`.
- Balasan `403`: buat ID perangkat baru, hapus token lama, daftar ulang, dan sambungkan ulang soket ke kanal baru. ID perangkat tidak boleh lagi dibaca sekali saat aplikasi dibuat.
*Selesai bila:* tambah tempat dalam mode pesawat menampilkan "Belum terdaftar di server", lalu berubah sendiri setelah internet kembali.

**1.10 Status perlindungan yang benar.** `ui/screens/HomeWatchListScreen.kt` `ConnectionStatusBanner`. Tulis **"Siap membangunkanmu"** hanya bila semuanya terpenuhi: soket tersambung ke kanal, pendaftaran terakhir berhasil, minimal satu tempat, notifikasi menyala, saluran darurat tidak diblokir. Selain itu tulis satu masalah terpenting dan satu tombol untuk memperbaikinya. Hapus "Mode Siaga Lokal": bila kunci Reverb kosong, tulis "Peringatan langsung tidak aktif di versi ini". Build rilis harus **gagal** bila kunci Reverb kosong.
*Selesai bila:* mencabut satu syarat mana pun mengubah tulisan itu.

**1.11 Izin diminta saat pertama dibuka.** Buat pengenalan singkat, satu hal per layar: untuk apa aplikasi ini, tambah tempat atau pindai QR, izin notifikasi, layar penuh, baterai, Jangan Ganggu, panduan merek HP, lalu coba alarm. Bisa dilewati, dan bisa diulang dari tab Kesiapan. Bila izin notifikasi ditolak dua kali, buka pengaturan aplikasi.
Perbaiki `util/DeviceReadinessHelper.kt`: pakai `areNotificationsEnabled()`, periksa saluran darurat tidak dimatikan, dan baca `canBypassDnd()` dari salurannya, bukan hanya izinnya. Panggil ulang `createNotificationChannel` setelah izin Jangan Ganggu diberikan; bila `canBypassDnd()` tetap `false`, buat saluran dengan ID baru dan hapus yang lama.
*Selesai bila:* pasang baru di Android 13 ke atas langsung meminta izin, dan mematikan saluran darurat terlihat di tab Kesiapan.

**1.12 Latihan alarm.** Uji speaker sekarang hanya bunyi 2 detik dan tidak menguji jalur alarmnya. Tambahkan tombol **"Coba alarm 10 detik lagi"** supaya orang sempat mengunci HP. Lewati jalur yang sama persis dengan alarm asli (layanan, notifikasi, sirine, layar). Semua tulisan diawali **LATIHAN**, tanpa nama gunung, kekuatan, atau status. Jangan masuk riwayat peringatan. Di akhir tanya "Apakah sirine terdengar?" dan arahkan ke panduan bila tidak.
*Selesai bila:* latihan terbukti berbunyi dalam keadaan terkunci, hening, dan Jangan Ganggu.

**1.13 Jangan munculkan PIN di atas alarm.** `EmergencyAlertActivity.kt`. `requestDismissKeyguard` di `onCreate` bisa memunculkan kotak PIN menutupi alarm. Panggil hanya saat pengguna menekan "Lihat di peta".
*Selesai bila:* HP ber-PIN menampilkan alarm dan tombol matikan tanpa diminta PIN.

**1.14 Layar alarm untuk orang yang baru bangun.** `EmergencyAlertScreen`.
- Tombol **Matikan sirine** menempel di bawah, di luar area gulir, tinggi minimal 64 dp.
- Urutan: jenis bahaya besar ("TSUNAMI", "GEMPA", "ERUPSI"), **tempat siapa** (cocokkan `matched_slots` dengan nama tempat, "Rumah Ibu, 12,3 km"), tiga langkah, status resmi, sumber, dan jam.
- Jam dibaca manusia: "02.14 WIB, 6 menit lalu". Bila lebih dari 10 menit, tulis "Diterima terlambat".
- Untuk gempa, tulis "Gempa sudah terjadi, {n} menit lalu". Aplikasi ini bukan peringatan dini gempa.
- Huruf isi minimal 18 sp, langkah minimal 20 sp, tetap utuh pada ukuran huruf 200%.
- Tombol telepon 112 dan telepon kontak keluarga.
- Bila tempat yang kena ditandai "keluarga, aku tidak di sana" (3.3), taruh "Telepon keluarga di Rumah Ibu" di atas langkah.
- Judul kotak "Status resmi" hanya untuk gunung dan gempa. `rain_slope` memakai "Perkiraan RAKSA, bukan status resmi".
- Tombol "Peta 3D" menjadi "Lihat di peta".
*Selesai bila:* tangkapan layar pada ukuran huruf 100% dan 200% menampilkan jenis bahaya, tempat, dan tombol matikan tanpa menggulir.

**1.15 Suara yang benar.** `speakInstructionsAloud` dan `initTts`.
- Ucapkan `official_source`. Sekarang selalu "status resmi PVMBG", padahal gempa bisa dari BMKG.
- Pakai `AudioAttributes.USAGE_ALARM` untuk suara, supaya tidak ikut volume media yang mungkin nol.
- Setelah 10 detik sirine, selingi otomatis dengan kalimat pendek: jenis bahaya, tempat, langkah pertama, lalu sirine lagi.
- Bila suara Indonesia tidak ada, jelaskan cara memasangnya, jangan hanya mematikan tombol.
*Selesai bila:* dengan volume media nol, suara tetap terdengar, dan gempa BMKG disebut BMKG.

**1.16 Tanda untuk yang tidak mendengar.** Selama `CRITICAL`, getar terus berulang, layar berganti terang-gelap perlahan (di bawah 3 kali per detik), dan lampu kilat berkedip bila pengguna menyalakannya di pengaturan.
*Selesai bila:* alarm bisa dikenali dengan suara dimatikan.

**1.17 Gempa yang sama jangan dua kali.** Server sudah menahan sebagian besar gempa kembar; ini lapis kedua. Bila dua alarm berdomain gempa punya `official_published_at` berselisih paling lama 2 menit, gabungkan ke satu alarm tanpa sirine baru, **kecuali** yang kedua menyebut berpotensi tsunami.
*Selesai bila:* dua contoh gempa kembar membunyikan satu sirine, dan versi tsunami tetap membunyikan sirine.

**1.18 [TANYA] Sirine berulang dari gunung yang sama.** Gunung Level III yang sering erupsi bisa membunyikan sirine berkali-kali semalam. Usulan: setelah pengguna mematikan sirine, laporan berikutnya dari gunung yang sama dalam 3 jam menjadi notifikasi bersuara tanpa sirine, kecuali `official_status` berubah atau VONA merah baru. **Jangan dikerjakan sebelum pemilik proyek menyetujui angkanya.**

---

# Tahap 2: rapor yang jujur (wajib)

**2.1 Zona kosong.** `RaksaJsonParser.kt`, `data/model/RaksaModels.kt`, `HomeWatchListScreen.kt`. Baca `official_zones_available`.
- `false`: "Data peta resmi tidak tersedia. Periksa MAGMA Indonesia."
- `true` dan zona kosong: "Tidak tercatat di kawasan rawan. Bukan jaminan aman."
- Baca `kelas`, lalu `unsur`, lalu `namobj` untuk gempa dan tsunami. Sekarang `unsur` dilewati.
- Hapus semua kalimat "Di luar zona".

**2.2 Cuaca kosong.** Jadikan semua angka cuaca bisa `null`. Bila `available` `false`: "Hujan: tidak tersedia. Bukan berarti tidak hujan.", warna abu-abu, dan jangan dibacakan sebagai angka.

**2.3 Radius terlarang.** `inOfficialRadius` sudah dibaca tetapi tidak pernah ditampilkan. Tambahkan `parsed_radius_km`, `sectoral_km`, dan `activity_level`.
- Di dalam radius: **"Segera keluar dari sini. Tempat ini di dalam radius 5 km yang harus dijauhi dari Gunung X."**
- `distance_km` ≤ `sectoral_km`: "Rekomendasi Gunung X menyebut jarak sampai {n} km untuk arah atau sungai tertentu. Baca apakah tempat ini termasuk."

**2.4 Satu kesimpulan, sama dengan web.** Buat fungsi murni `conclude(report)`:
1. Ada yang sedang berlangsung (gempa berpotensi tsunami di bawah 24 jam, di dalam radius, masuk jarak sektoral, di arah abu, atau skor hujan-lereng ≥ 4 dengan `available` `true`): **"Segera keluar dari sini"** bila di dalam radius, selain itu **"Waspada sekarang"**.
2. Ada kerawanan menengah, tinggi, atau tidak dikenali: **"Daerah ini rawan"**.
3. Zona tidak tersedia atau `state` bukan `LIVE`: **"Belum bisa disimpulkan"**, dengan "Anggap belum diketahui, bukan aman."
4. Hanya kerawanan rendah: **"Kerawanannya rendah"**, dengan "Rendah bukan berarti tidak mungkin terjadi."
5. Tidak ada: **"Tidak tercatat di kawasan rawan"**, dengan "Ini bukan jaminan aman."

Tingkat KRB gunung: `indga` 1 rendah, 2 menengah, 3 tinggi. Lainnya dari kata "sangat rendah", "rendah", "menengah"/"sedang", "tinggi".
*Selesai bila:* tes untuk kelima cabang lulus, termasuk data kosong yang tidak pernah berakhir di cabang 4 atau 5.

**2.5 Rapor menyegar sendiri.** Sekarang rapor hanya diperbarui bila diketuk, jadi bisa berumur berhari-hari. Segarkan saat aplikasi dibuka bila umurnya lebih dari 15 menit, dan setelah alarm diterima. Tanda basi dihitung ulang berkala; sekarang hanya dihitung saat basis data berubah. Saat offline tulis "Data terakhir 13 Des 09.40 WIB. Jangan dipakai untuk memutuskan." Hapus kata `DEGRADED`, `EXPIRED_CACHE`, `OFFLINE_CACHE` dari layar.

**2.6 Warna status.** `nv.statusLabel` selalu berwarna Siaga. Pakai `activity_level`: 1 hijau, 2 kuning, 3 oranye, 4 merah, `null` abu-abu dengan "Tingkat belum diketahui". Warna selalu disertai tulisan.

**2.7 Suara rapor.** `speakAuditSummary`: bacakan kesimpulan 2.4, alasannya, dan langkah. Bila data lama atau kosong, ucapkan itu lebih dulu.

**2.8 Kartu ringkas.** Kartu tertutup: nama tempat, kesimpulan, gunung terdekat dan tingkatnya, umur data. Ketuk untuk rincian. Tampilkan juga gempa terdekat, yang sekarang dibaca tetapi tidak dipakai.

---

# Tahap 3: sinkron dengan web

**3.1 Impor QR yang aman.** `MainActivity.kt` `handleScannedQrPassport`, `util/QrPassportCodec.kt`, `data/local/RaksaDao.kt`.
- Tampilkan isi QR dulu (nama tempat dan rencana), lalu pilihan **Ganti semua**, **Gabungkan**, atau **Batal**. Sekarang langsung menimpa.
- **Rencana yang kosong di QR tidak boleh menimpa rencana yang ada.** Web selalu mengirim `emergency_passport` walau kosong.
- Hapus rapor tersimpan untuk nomor yang diganti, dalam satu transaksi yang sama. Sekarang "Rumah Nenek" bisa menampilkan rapor tempat lama.
- Tolak `schema_version` selain 1: "Perbarui aplikasi RAKSA Sentinel." Kesalahan Base64 atau JSON ditulis dalam bahasa Indonesia.
*Selesai bila:* impor QR tanpa rencana mempertahankan rencana di HP, dan rapor lama tidak pernah muncul di bawah nama baru.

**3.2 Bagikan lewat QR.** Buat QR berformat sama dari aplikasi (pustaka pemindai sudah membawa pembuat QR), supaya anak bisa menyiapkan HP orang tuanya. Ingatkan: "QR ini tidak dikunci. Tunjukkan hanya ke keluarga."

**3.3 Tempat siapa.** Tambahkan tanda lokal per tempat: "Aku tinggal di sini" atau "Keluarga, aku tidak di sana", dan nomor telepon yang boleh kosong. Hanya di HP, jangan dikirim ke server dan jangan dimasukkan ke QR. Dipakai di 1.14.

**3.4 Peringatan hujan BMKG.** Ambil `/weather-warnings` bersama penyegaran rapor. Bila sebuah tempat ada di dalam `polygons` dan belum lewat `expires`, tampilkan "BMKG: {headline}, sampai {jam}" di kartu. `503` atau `unread` > 0: "Peringatan hujan BMKG tidak bisa diperiksa lengkap." Tanpa sirine.

**3.5 Tautan.** Buka rapor lewat `/?lat=&lon=&periksa=1`. Gunung terdekat ke `/gunung-api/{kode}`. Tambahkan "Tanya atau cek kabar" ke `/cek-fakta`. Untuk `map_url` dari server, pastikan alamatnya `https` dan nama situsnya sama dengan `RAKSA_WEB_URL` sebelum dibuka.

**3.6 Panduan tanpa internet.** Simpan di aplikasi, salin **persis**, jangan ditambah.

| Topik | Inti | Saat kejadian | Sumber |
|---|---|---|---|
| Gempa bumi | Merunduk, lindungi kepala, berpegangan. | Merunduk, berlindung di bawah meja kokoh, berpegangan. / Jauhi kaca dan benda tinggi. / Di luar, menjauh dari bangunan dan tiang listrik. | Panduan Kesiapsiagaan BMKG dan BNPB |
| Tsunami | Gempa kuat di pantai: langsung ke tempat tinggi. | Gempa kuat atau lama: segera pergi, jangan tunggu sirine. / Jangan ke pantai untuk melihat laut. / Naik ke dataran tinggi atau gedung evakuasi. | Panduan Tsunami BMKG dan BNPB |
| Erupsi dan hujan abu | Pakai masker, tutup rumah, ikuti radius resmi. | Ikuti radius dan perintah evakuasi resmi. / Tetap di dalam, tutup pintu, jendela, dan tandon air. / Di luar, pakai masker dan pelindung mata. | Panduan Mitigasi PVMBG |
| Lahar hujan | Jauhi sungai berhulu gunung saat hujan. | Segera naik menjauhi bantaran sungai. / Jangan melintasi jembatan rendah atau sungai. / Gemuruh dari hulu berarti segera pergi. | Panduan Mitigasi PVMBG dan BNPB |
| Tanah longsor | Lihat retakan, segera menjauh dari lereng. | Saat hujan lama, menjauh dari lereng. / Lari ke samping dari arah longsoran, menuju tempat stabil. / Ajak tetangga dan hubungi BPBD. | Panduan Gerakan Tanah PVMBG |

Sebelum dan sesudah kejadian: tautkan ke `/edukasi`. Daftar centang tas siaga: Air minum; Makanan tahan lama; Obat rutin dan P3K; Senter dan baterai cadangan; Peluit; Masker; Salinan dokumen penting dalam wadah kedap air; Pakaian ganti; Power bank; Kebutuhan bayi dan lansia.

**3.7 Nomor darurat.** Samakan: 112 Panggilan darurat, 117 BNPB, 115 Basarnas (SAR), 119 Ambulans. Tambahkan "112 belum tersedia di semua daerah. Simpan juga nomor BPBD daerahmu." dan satu isian nomor BPBD. Taruh tombol darurat di layar utama.

**3.8 Istilah.**

| Ganti | Menjadi |
|---|---|
| SLOT 1 | nama tempatnya saja |
| Titik pantau | Tempat |
| Paspor Siaga Saku | Siaga keluarga |
| Survival, Survival Kit 0% Sinyal (Offline Total) | Alat darurat, "Bisa dipakai tanpa internet" |
| Titik Kumpul Keluarga | Berkumpul di mana? |
| Peta 3D | Lihat di peta |
| Bypass DND, Anti-Doze | Tembus mode Jangan Ganggu, Tetap jalan saat HP tidur |
| REVERB_APP_KEY, Channel Reverb | hapus dari layar |
| ID Perangkat dan tombol Salin | pindahkan ke "Bantuan teknis" yang tertutup, tampilkan 4 huruf terakhir |
| Rilis resmi, Sinkron | Terbit, Diperbarui |
| 83.000+ Desa Kemendagri | Cari desa |

**3.9 Angka dan jam.** Angka memakai format Indonesia (`12,3 km`), bukan `Locale.US`. Jam: `13 Des 02.14 WIB`. Data server memakai +07:00, jadi selalu tulis WIB.

**3.10 Pesan galat.** Pakai `message` dari server. Bedakan "Desa tidak ditemukan" dari "Pencarian gagal, periksa internet". Jangan menampilkan "HTTP 422".

**3.11 Tampilan malam dan huruf.** Ikuti tema gelap sistem. Simpan pilihan kontras tinggi; sekarang hilang saat aplikasi ditutup. Huruf terkecil 14 sp. Warna tingkat disamakan dengan web: 1 `#009E73`, 2 `#E69F00`, 3 `#D55E00`, 4 `#A3123A`, tidak tersedia `#8A9AA3`.

---

# Tahap 4: kendali pengguna

**4.1 Layar diputar.** Pindahkan status layar ke `ViewModel` atau `rememberSaveable`. Isian, pencarian, dan tab sekarang hilang saat HP diputar.

**4.2 Senter SOS dan peluit tidak boleh mati sendiri.** `MainActivity.onDestroy` mematikannya, termasuk saat layar diputar. Jalankan dari layanan dengan notifikasi "Matikan". Bila alarm darurat datang, sirine didahulukan. Peluit yang dimatikan tidak boleh ikut mematikan sirine alarm.

**4.3 Hapus dengan konfirmasi.** "Hapus Rumah Ibu? Kamu tidak akan dibangunkan lagi untuk tempat ini."

**4.4 Berhenti dan hapus data.** Tombol jeda pemantauan (dengan peringatan jelas di layar utama) dan "Hapus semua data" yang memanggil `DELETE /devices/{uuid}`, lalu menghapus data lokal. Bila penghapusan di server gagal, katakan itu dan ulangi.

**4.5 Persetujuan.** Sebelum tempat pertama dikirim: "Koordinat tempat ini, tanpa nama, disimpan di server RAKSA supaya bisa membangunkanmu." Tautkan ke `/privasi`.

**4.6 Ambang gempa.** Pilihan 4,5 / 5,0 / 5,5 / 6,0, bawaan 5,0. Jelaskan: gempa berpotensi tsunami di dekat tempat tetap membangunkan.

**4.7 Riwayat bisa dibuka.** Simpan isi peringatan lengkap: langkah, sumber, jam, tempat, tautan. Ketuk untuk membaca lagi, ada tombol bagikan. Simpan paling lama 90 hari.

**4.8 Basis data.** Perubahan tabel di 3.3 dan 4.7 wajib memakai migrasi Room versi 1 ke 2 dan `exportSchema = true`. **Jangan** memakai `fallbackToDestructiveMigration`.
*Selesai bila:* memperbarui dari versi lama mempertahankan semua tempat dan rencana.

**4.9 Aksesibilitas.** Semua ikon yang bisa diketuk punya keterangan, area sentuh minimal 48 dp, urutan TalkBack di layar alarm: jenis bahaya, tempat, langkah pertama, matikan sirine.

---

# Tahap 5: rilis

**5.1 Tes.** Gunakan `androidTest` karena `org.json` tidak berjalan di tes JVM biasa tanpa pustaka tambahan.
- Parser: `recent-alerts`, tiga `severity`, zona kosong, cuaca kosong, data Pusher yang dibungkus dua kali.
- QR: dari web, tanpa rencana, versi salah, rusak.
- `conclude()`: lima cabang.
- Migrasi Room 1 ke 2.
- Penggabungan gempa kembar.

**5.2 Build rilis.** Tanda tangan dibaca dari `keystore.properties` yang tidak masuk git. `versionCode` naik, `User-Agent` mengikuti `BuildConfig.VERSION_NAME`. Uji **APK rilis**, bukan hanya debug, karena R8 bisa membuang kode.

**5.3 Dokumen.** `README.md` (fungsi, cara build, kunci yang dibutuhkan tanpa isinya, batasan), `LICENSE` (tanya pemilik jenisnya), daftar pustaka dan lisensinya, pernyataan pemakaian AI, dan layar "Tentang" di aplikasi berisi sumber data, "RAKSA bukan kanal peringatan resmi", versi, dan tautan `/tentang`.

---

# Uji di HP

Isi sendiri setelah dijalankan. Tulis merek, versi Android, dan hasil nyatanya. Yang belum diuji ditulis "belum".

| # | Keadaan | Harus terjadi | Hasil |
|---|---|---|---|
| 1 | Terkunci, layar mati | Sirine, layar menyala, tombol matikan terlihat | |
| 2 | Terkunci dengan PIN | Sama, tanpa diminta PIN | |
| 3 | Sedang menonton video | Sirine berbunyi, ada tombol matikan | |
| 4 | Mode hening | Sirine berbunyi | |
| 5 | Jangan Ganggu, izin diberikan | Sirine berbunyi | |
| 6 | Jangan Ganggu, izin belum | Aplikasi sudah memperingatkan sebelumnya | |
| 7 | Volume alarm nol | Sirine tetap terdengar, volume kembali sesudahnya | |
| 8 | Pesawat 5 menit saat alarm dikirim | Berbunyi setelah internet kembali | |
| 9 | Semalam tanpa charger | Peringatan sampai, catat keterlambatan dan baterai | |
| 10 | HP dinyalakan ulang, aplikasi tidak dibuka | Sirine berbunyi setelah layar dibuka sekali | |
| 11 | Aplikasi digeser dari daftar terbaru | Layanan tetap atau hidup lagi dalam 15 menit | |
| 12 | Erupsi lalu tsunami | Layar menampilkan tsunami | |
| 13 | Pindah Wi-Fi ke seluler | Satu sambungan, alarm sampai | |
| 14 | Server mati | Layar utama berhenti menulis "Siap membangunkanmu" | |
| 15 | `WARNING` dan `ADVISORY` | Notifikasi tanpa sirine | |
| 16 | Huruf sistem 200% | Tombol matikan tetap terlihat | |
| 17 | Impor QR dengan rencana kosong | Rencana di HP tidak hilang | |

Nomor 1, 3, 8, 9, 10, dan 12 paling penting. Utamakan satu HP Xiaomi, Oppo, atau Vivo, karena merek itu paling sering mematikan aplikasi latar belakang.

Untuk mengirim alarm uji, jalankan di server: `php artisan raksa:test-alert {device_uuid} --severity=CRITICAL`. Isinya bertulisan LATIHAN dan hanya sampai ke satu perangkat terdaftar. Perlu Reverb hidup.

# Bila waktu terbatas

Kerjakan urut dan berhenti di mana pun aman: **0.1 → 1.1 → 1.5 → 1.2 → 1.3 → 1.9 → 1.11 → 2.1 → 2.2 → 2.3 → 3.1 → 1.13 → 1.14 → 1.12 → 1.7 → 1.8 → 1.6 → 1.10 → 3.8**. Setelah itu sisa Tahap 1, 2, lalu 3 sampai 5. Sisakan 45 menit terakhir untuk build rilis dan uji HP, bukan untuk fitur baru.
