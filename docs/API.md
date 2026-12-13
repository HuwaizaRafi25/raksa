# API RAKSA v1

Basis: `/api/v1/raksa`. Batas umum 120 permintaan per menit.

Respons data menyertakan blok `freshness` (`state`: `LIVE`, `DEGRADED`, `EXPIRED_CACHE`; `server_synced_at`; `official_published_at`) dan header `X-Data-Stale: 0|1`. Jika `freshness.never_synced` bernilai `true`, data belum pernah tersedia dan `server_synced_at` tidak bermakna.

| Metode | Jalur | Isi |
|---|---|---|
| GET | `/summary` | Hitungan nasional dan sorotan |
| GET | `/events?days=` | Kejadian terbaru dari semua jenis, sudah dalam bahasa warga. `summary` dipotong 280 huruf; isi lengkap ada di halaman `url` |
| GET | `/volcanoes` | Semua gunung api. `radius_km` = radius resmi, `sectoral_km` = jarak terjauh yang disebut untuk arah tertentu (boleh `null`). `activity_level` bernilai `null` bila belum diketahui, **bukan** Normal |
| GET | `/events/{id}` | Rincian satu laporan untuk kartu peta: `sections`, `advice`, `photo` |
| GET | `/volcanoes/{code}/summary` | Rincian satu gunung untuk kartu peta: koordinat, tinggi, jumlah letusan, gempa di sekitarnya, cuaca, rekomendasi |
| GET | `/weather-warnings` | Peringatan dini cuaca BMKG yang masih berlaku, dengan batas wilayah (`polygons`, bujur dulu). `unread` = peringatan yang gagal dibaca. `503` bila BMKG tidak bisa dihubungi, **bukan** berarti tidak ada peringatan |
| GET | `/nearby-hazards?lat=&lon=` | Kerawanan 49 petak di sekitar satu titik. Petak dengan `available: false` belum terjawab (10 per menit) |
| GET | `/wind-profile?lat=&lon=` | Prakiraan angin per ketinggian untuk simulasi abu. `503` bila sumbernya mati (30 per menit) |
| GET | `/wind-field` | Prakiraan angin jam ini di kisi 4 derajat dari Samudra Hindia sampai Pasifik, empat ketinggian, komponen `u` dan `v` (m/detik, menuju). `503` bila sumbernya mati |
| GET | `/layers/{volcanoes,zones,earthquakes,landslides}` | Objek peta |
| GET | `/volcanoes/{code}` | Detail gunung api |
| GET | `/audit-location?lat=&lon=` atau `?adm4=` | Rapor lokasi. Jika `official_zones_available` bernilai `false`, zona kosong **bukan** berarti di luar kawasan rawan. `nearest_volcano.sectoral_km` adalah jarak terjauh yang disebut rekomendasi untuk arah tertentu, atau `null` |
| GET | `/villages?q=` | Pencarian desa |
| GET | `/fact-check` | Klarifikasi dan kamera |
| POST | `/ask` | Tanya RAKSA, 60 per menit. Menangani keadaan darurat, nama desa, cuaca, nomor penting, dan pertanyaan tentang laporan, tanpa perlu model bahasa. Isi: `question` (3 sampai 500 huruf) dan `context` dari jawaban sebelumnya (`volcano`, `topic`) untuk pertanyaan lanjutan. Balasan: `answers`, `urgent`, `context`, `read_by_model` |
| POST | `/explain` | Ringkasan literasi (20 per menit) |
| GET | `/sitrep/{domain}/{id}?format=json|cap` | Ekspor laporan |
| POST | `/devices/subscribe` | Daftar titik pantau perangkat (30 per menit) |
| DELETE | `/devices/{uuid}` | Berhenti berlangganan dan hapus data |
| GET | `/devices/{uuid}/recent-alerts` | Peringatan 2 jam terakhir. Dengan `?include_tests=1`, alarm uji dan simulasi 10 menit terakhir ikut dikirim |

## Token perangkat

Kirim `"wants_token": true` saat mendaftar untuk menerima `access_token` (hanya sekali). Sesudahnya, pendaftaran ulang, hapus, dan baca peringatan wajib menyertakan `Authorization: Bearer <token>`. Perangkat tanpa token tetap dilayani. Kanal siaran Reverb masih publik.

## Tingkat peringatan (`severity`)

| Nilai | Arti |
|---|---|
| `CRITICAL` | Gunung Level III/IV, VONA merah, atau gempa M 5,0 ke atas di sekitar titik pantau. Ambang gempa sama untuk semua perangkat; `min_quake_mag` dari aplikasi lama diterima tetapi tidak dipakai |
| `WARNING` | Laporan erupsi lain dalam jangkauan titik pantau |
| `ADVISORY` | Analisis hujan-lereng RAKSA, bukan status resmi |

Klien sebaiknya membunyikan sirene hanya untuk `CRITICAL`.

## Simulasi bencana

Bila `RAKSA_DRILL_URL` terisi, `php artisan raksa:simulasi` berjalan tiap menit, membaca simulasi dari server tiruan, dan mengirimnya lewat kanal yang sama dengan alarm asli. Yang menerima hanya perangkat yang mendaftar dengan `"accepts_drills": true` dan titik pantaunya berada dalam jangkauan. Pesannya ber-`domain` `test`, membawa `drill: true`, dan judulnya selalu diawali "SIMULASI:". Simulasi tidak masuk arsip, peta, maupun perhitungan alarm asli.

## Ubin peta kerawanan

`/peta/{lapisan}/{z}/{x}/{y}.png`, zoom 4 sampai 13, hanya wilayah Indonesia. Lapisan: `krb-gunung`, `krb-gempa`, `krb-tsunami`, `krb-longsor`, `krb-likuefaksi`, `tinggi-tsunami`, `patahan`, `megathrust`. Isinya gambar asli PVMBG dengan warna asli; web RAKSA mengganti warnanya di peramban.

## Tautan ke web

`/?lat=&lon=` mengarahkan peta. Tambahkan `&periksa=1` untuk langsung membuka rapor, atau pakai `/?focus={kode}` untuk satu gunung.

Halaman lain yang bisa ditautkan: `/laporan?jenis=&gunung=&magnitudo=&dari=&sampai=`, `/gunung-api/{kode}`, `/simulasi?jenis=abu|lahar|tsunami|gempa&gunung=`, `/edukasi#tsunami`, `/edukasi#tingkat`, `/cek-fakta?kabar=` (kabar atau pertanyaan).
