# Komponen dan data pihak ketiga

## Pustaka

| Komponen | Lisensi |
|---|---|
| Laravel Framework, Reverb, Tinker, Boost, Pail, Pint | MIT |
| Symfony HTML Sanitizer, Predis | MIT |
| PHPUnit, Mockery | BSD-3-Clause |
| Faker, Collision | MIT |
| MapLibre GL JS | BSD-3-Clause |
| Alpine.js, driver.js, node-qrcode | MIT |
| Tailwind CSS, Vite, laravel-vite-plugin, Laravel Echo, pusher-js, axios, concurrently | MIT |

Versi terpasang ada di [docs/DEPENDENSI.md](docs/DEPENDENSI.md). Teks lisensi lengkap ada di folder `vendor/` dan `node_modules/` setelah instalasi.

## Data dan peta

| Sumber | Ketentuan |
|---|---|
| MAGMA Indonesia, PVMBG (laporan, kerawanan titik, peta WMS) | Data resmi; ketentuan pemakaian publik perlu dikonfirmasi ke pemilik data |
| Permen ESDM 15/2011 (arti tingkat dan KRB) | Peraturan perundang-undangan, dikutip apa adanya |
| BMKG (gempa, peringatan dini cuaca CAP) | Wajib menyebut BMKG sebagai sumber |
| Open-Meteo | CC BY 4.0 |
| OpenFreeMap (ubin vektor) | Layanan gratis; wajib menyebut OpenFreeMap, OpenMapTiles, dan OpenStreetMap |
| OpenStreetMap (ubin peta, garis provinsi di `public/data/provinsi.json`) | ODbL. Ubin dari tile.openstreetmap.org hanya untuk pemakaian ringan; pakai penyedia sendiri bila pengunjung banyak |
| Esri World Imagery | Wajib menyebut Esri, Maxar, Earthstar Geographics |
| Mapterhorn (bentuk gunung 3D) | Sumber elevasi terbuka termasuk Copernicus GLO-30, lihat mapterhorn.com/attribution |
| Noto Sans (huruf peta di `public/fonts`) | SIL Open Font License 1.1 |
| Natural Earth (garis pulau, daftar kota) | Domain publik |
| USGS Earthquake Catalog (contoh gempa masa lalu di simulasi) | Domain publik |
| OpenTopoMap | CC BY-SA |
| AWS Terrain Tiles (Mapzen; relief dan kedalaman laut di `public/data`) | Sumber elevasi beragam, lihat halaman registry |
| cahyadsn/wilayah | MIT |

## Rumus di simulasi

| Simulasi | Rujukan |
|---|---|
| Sebaran abu | Pembagian abu menurut tinggi kolom: Suzuki (1983); angin: Open-Meteo |
| Guncangan gempa | Allen, Wald, dan Worden (2012), intensitas menurut jarak hiposenter |
| Waktu tsunami | Kecepatan gelombang panjang dari kedalaman laut; lebar patahan: Wells dan Coppersmith (1994) |
| Aliran lahar | Penelusuran lereng turun di data elevasi Mapterhorn |

Rumus ditulis ulang oleh tim, tidak menyalin kode pihak lain, dan hasilnya belum divalidasi ahli.

## Gambar

Maskot Agra dan ilustrasi edukasi berasal dari gambar buatan tim, lalu disempurnakan dan disesuaikan untuk berbagai konteks edukasi dengan bantuan AI.
