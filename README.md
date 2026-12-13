<div align="center">

<img src="docs/screenshots/logo-raksa.png" alt="Agra, maskot elang jawa RAKSA" width="140" />

# RAKSA

**Radar Analisis Kebencanaan & Sistem Alam**

*Data resmi kebencanaan geologi, diterjemahkan menjadi satu jawaban untuk setiap warga:*
**"Apa risiko di tempat saya, dan apa yang harus saya lakukan?"**

[🌐 Buka Web RAKSA](https://raksa.huwaiza.tech) · [📱 Unduh RAKSA Sentinel (APK)](docs/raksa-sentinel/app-release.apk?raw=true) · [🌐 Repository RAKSA Sentinel](https://github.com/HuwaizaRafi25/raksa-sentinel-mobile) · [🎬 Video Demo & Dokumen](https://drive.google.com/drive/folders/1eqZRJ92nn4Aj5Cym119PHO_4Gn0hjFOe?usp=drive_link)

Karya untuk **MAGMA API Hackathon 2026**, tema *Geological Disaster Resilience*

</div>

> [IMPORTANT]
> **RAKSA bukan kanal peringatan resmi PVMBG.** Sumber informasi gunung api: **MAGMA Indonesia, PVMBG**. Sumber gempa dan cuaca: **BMKG**. Tingkat aktivitas gunung api hanya ditetapkan PVMBG, pernyataan tsunami hanya oleh BMKG, dan perintah mengungsi hanya dari pemerintah daerah. RAKSA meneruskan dan menjelaskan. RAKSA tidak membuat status sendiri.

---

## Daftar isi

1. [Apa itu RAKSA](#1-apa-itu-raksa)
2. [Masalah yang ingin diselesaikan](#2-masalah-yang-ingin-diselesaikan)
3. [Fitur utama](#3-fitur-utama)
4. [Cara kerja](#4-cara-kerja)
5. [Pemanfaatan API MAGMA](#5-pemanfaatan-api-magma)
6. [Teknologi yang digunakan](#6-teknologi-yang-digunakan)
7. [Petunjuk instalasi dan penggunaan](#7-petunjuk-instalasi-dan-penggunaan)
8. [Komponen dan dependensi](#8-komponen-dan-dependensi)
9. [Keamanan dan privasi](#9-keamanan-dan-privasi)
10. [Keterbatasan yang kami akui](#10-keterbatasan-yang-kami-akui)
11. [Penggunaan asisten AI](#11-penggunaan-asisten-ai)
12. [Pemenuhan ketentuan lomba](#12-pemenuhan-ketentuan-lomba)
13. [Tim dan tautan](#13-tim-dan-tautan)

---

## 1. Apa itu RAKSA

**RAKSA** berasal dari bahasa Sanskerta yang berarti *pelindung dan penjaga kehidupan*. Sebagai singkatan, RAKSA berarti **Radar Analisis Kebencanaan & Sistem Alam**.

RAKSA adalah sistem yang mengambil data resmi kebencanaan geologi dari **MAGMA Indonesia (PVMBG)**, **BMKG**, dan **Open-Meteo**, menggabungkannya, lalu menerjemahkannya menjadi bahasa yang dimengerti warga awam. Hasilnya bukan tumpukan laporan teknis, melainkan jawaban untuk satu alamat: seberapa rawan tempat ini, apa yang sedang terjadi di sekitarnya, dan tiga hal yang perlu dilakukan sekarang.

### Maskot: Agra, si elang jawa

<img src="docs/screenshots/agra.png" alt="Agra" width="120" align="right" />

Maskot RAKSA adalah **elang jawa** bernama **Agra**, dari bahasa Sanskerta yang berarti *yang tertinggi*. Elang jawa adalah satwa nasional Indonesia. Elang mengamati dari ketinggian dan melihat bahaya sebelum orang di bawah menyadarinya. Peran itulah yang ingin dijalankan RAKSA: memperhatikan dari atas supaya warga di bawah sempat bersiap.

### Dua aplikasi yang saling melengkapi

| | **Web RAKSA** | **RAKSA Sentinel** (Android) |
|---|---|---|
| Untuk | Orang yang **mencari tahu** | Orang yang **sedang tidak melihat layar**, termasuk yang tidur |
| Isi | Peta bencana, rapor lokasi, peta kawasan rawan, simulasi, panduan, tanya jawab | Penjaga sampai 5 tempat, alarm sirene, perlengkapan darurat tanpa internet |
| Cara kerja | Warga membuka, RAKSA menjawab | RAKSA yang mendatangi warga |
| Alamat | [raksa.huwaiza.tech](https://raksa.huwaiza.tech) | Folder `raksa-sentinel` |




<p align="center">
  <img src="docs/screenshots/hero-web.png" alt="Web RAKSA di laptop" width="480" />
  <img src="docs/screenshots/hero-sentinel.png" alt="RAKSA Sentinel di HP" width="240" />
</p>

---

## 2. Masalah yang ingin diselesaikan

Data kebencanaan Indonesia **sudah ada dan bermutu tinggi**. PVMBG memantau gunung api, memetakan kawasan rawan, dan melaporkan gerakan tanah. BMKG melaporkan gempa, tsunami, dan cuaca. Yang masih sulit adalah **sampainya data itu ke warga dalam bentuk yang bisa langsung dipakai**. RAKSA berangkat dari tiga masalah.

### Masalah 1. Datanya terpisah-pisah dan ditulis untuk ahli

Informasi tentang satu tempat tersebar di beberapa lembaga dan beberapa format:

- Tingkat aktivitas gunung dan rekomendasi radius ada di **MAGMA (PVMBG)**.
- Peta Kawasan Rawan Bencana (KRB) dan zona gerakan tanah ada di **layanan peta PVMBG**.
- Gempa dan peringatan hujan lebat ada di **BMKG**.
- Arah dan kecepatan angin, yang menentukan ke mana abu terbang, ada di **model cuaca** seperti Open-Meteo.

Istilahnya pun teknis: VAR, VEN, VONA, KRB, ZKGT, MMI. Untuk menjawab pertanyaan sederhana *"rumah saya bahaya atau tidak?"*, warga harus tahu sendiri nama gunungnya, membuka beberapa situs, lalu menafsirkan sendiri. Kebanyakan orang tidak melakukannya.

Tiga hal ini juga sering tertukar:

| Pertanyaan warga | Jawabannya ada di |
|---|---|
| Gunungnya sedang bagaimana? | **Tingkat aktivitas** I sampai IV (Normal, Waspada, Siaga, Awas) |
| Tempat ini berbahaya bila gunungnya meletus? | **KRB** I sampai III (III paling berbahaya) |
| Saya harus menjauh sampai mana hari ini? | **Radius dan jarak sektoral** di rekomendasi terbaru |

**Yang dilakukan RAKSA:** menggabungkan semua sumber itu untuk **satu titik**, lalu menuliskannya sebagai **rapor lokasi**: satu kesimpulan, kerawanan resmi, keadaan sekarang, dan tiga langkah yang diurutkan dari yang paling menyelamatkan nyawa.

### Masalah 2. Kabar bencana datang dari media sosial, bukan dari orang yang berwenang

Saat terjadi gempa atau letusan, banyak warga pertama kali tahu dari X, Threads, atau grup pesan, karena sesama warga saling mengabari. Akibatnya:

- Kabar datang **terlambat** atau **tidak datang sama sekali** bagi yang tidak sedang membuka HP.
- Kabar sering **simpang siur**: angka diubah, kabar lama diputar ulang, sumber tidak jelas.
- Situs pemantauan resmi tidak dibuka orang pukul dua pagi. **Peringatan harus mendatangi orangnya.**

**Yang dilakukan RAKSA:**

- **RAKSA Sentinel** membunyikan **sirene di HP walau layar terkunci, mode senyap, atau mode Jangan Ganggu (DND) menyala**, setiap kali ada laporan resmi yang darurat di sekitar tempat yang dijaga. Setiap alarm mencantumkan sumber dan jam terbit laporannya.
- **Cek kabar** di web mencocokkan pesan berantai dengan laporan resmi tujuh hari terakhir, dan menunjukkan tingkat resmi di sebelahnya. RAKSA tidak memvonis "hoaks", karena vonis itu wewenang lembaga resmi.

### Masalah 3. Saat bencana, kita tidak tahu keadaan di tempat keluarga yang jauh

Seseorang bisa tinggal di Bandung sementara orang tuanya di lereng Merapi dan adiknya kuliah di Palu. Saat ada gempa atau letusan, pertanyaan pertama adalah *"apakah tempat keluargaku kena?"* Belum ada cara mudah untuk memantau bahaya di beberapa tempat yang jauh sekaligus.

**Yang dilakukan RAKSA:**

- Sentinel bisa **menjaga sampai lima tempat**, misalnya rumah sendiri, rumah orang tua, dan kos adik. Bila ada bahaya resmi di sekitar salah satunya, alarm menyebut **tempat mana yang terdampak** dan berapa jaraknya.
- **Siaga keluarga** di web menyimpan rencana keluarga (titik kumpul, kontak luar kota, kebutuhan khusus) dan bisa memeriksa kerawanan semua tempat sekaligus.
- Rencana itu bisa **dipindahkan ke HP anggota keluarga lain lewat kode QR** dan **dicetak sebagai kartu**.

> [!NOTE]
> RAKSA memantau **bahaya di sekitar tempat** keluarga, bukan keberadaan atau keadaan orangnya. RAKSA tidak melacak lokasi siapa pun. Nama tempat dan nomor keluarga hanya tersimpan di HP dan tidak pernah dikirim ke server.

---

## 3. Fitur utama

### 3.1 Peta bencana Indonesia

Semua gunung api, letusan, gempa, dan gerakan tanah terbaru dalam satu peta, diperbarui otomatis tiap dua menit selama halaman terbuka.

- **Gunung api** digambar sebagai segitiga berangka Romawi sesuai tingkat resminya. Gunung yang meletus dalam 24 jam berdenyut.
- **Gempa** berupa lingkaran yang ukurannya mengikuti magnitudo. Gempa berpotensi tsunami bergaris merah tebal.
- **Zona bahaya resmi** dari pesan CAP PVMBG (arsiran merah), **radius** dari rekomendasi (garis putus-putus jingga), dan **perkiraan arah abu** hitungan RAKSA (bidang abu-abu, garis putus-putus) dibedakan dengan jelas.
- Lapisan **angin bergerak** di empat ketinggian, **peta 3D**, dan peringatan **hujan lebat BMKG**.

<p align="center">
  <img src="docs/screenshots/peta-utama.png" alt="Halaman peta utama RAKSA" width="800" />

</p>

### 3.2 Rapor lokasi

Fitur inti RAKSA. Warga cukup **mengetik nama desa** (lebih dari 83.000 desa/kelurahan), **menekan tombol lokasi saya**, atau **mengetuk titik di peta**. Isi rapor dari atas ke bawah:

1. **Kesimpulan satu kalimat** beserta alasannya, misalnya "Segera keluar dari sini", "Waspada sekarang", atau "Daerah ini rawan".
2. **Tiga hal yang harus dilakukan**, diurutkan dari yang paling menyelamatkan nyawa. Orang yang panik tidak membaca sepuluh butir.
3. **Menurut peta rawan resmi PVMBG**: KRB gunung api, gempa, tsunami, dan gerakan tanah, dengan teks aslinya.
4. **Bandingkan dengan daerah sekitar**: 49 titik dalam jangkauan 3, 6, atau 12 km.
5. **Terdekat dari titik ini**: gunung terdekat dan tingkatnya, gempa terdekat dalam 7 hari, curah hujan, dan kemiringan lereng.
6. Tombol **Bagikan**, **Simpan untuk keluarga**, dan **Dengarkan** (dibacakan suara).

Untuk tingkat Waspada ke atas, rapor mengutip **kalimat tindakan resmi Permen ESDM Nomor 15 Tahun 2011** sesuai pasangan KRB dan tingkat saat itu, tanpa diubah.


<p align="center">
  <img src="docs/screenshots/rapor-lokasi.png" alt="Rapor lokasi" width="420" />
  <img src="docs/screenshots/rapor-mobile2.png" alt="RAKSA Sentinel di HP" width="240" />
</p>

### 3.3 Peta kawasan rawan resmi PVMBG

Delapan lapisan peta resmi untuk seluruh Indonesia: KRB gunung api, gempa, tsunami, gerakan tanah (ZKGT), likuefaksi, kemungkinan tinggi tsunami, patahan aktif, dan zona megathrust.

Warna asli peta diganti ke palet yang **ramah buta warna**. **Batas zona dan kelasnya tidak berubah, hanya catnya**, dan keterangan peta menuliskan hal itu.

<p align="center">
  <img src="docs/screenshots/peta-krb.png" alt="Lapisan KRB gunung api" width="800" />
</p>

### 3.4 Empat simulasi

Simulasi membantu warga **membayangkan** bencana, bukan meramalnya. Semua dihitung di perangkat warga dan diberi label "hitungan RAKSA, belum divalidasi ahli".

| Simulasi | Pertanyaan yang dijawab | Cara singkatnya |
|---|---|---|
| **Sebaran abu** | Ke mana abu terbang, kota mana yang kejatuhan? | 6.000 butir abu virtual mengikuti prakiraan angin di 10 ketinggian selama 24 jam. Butir kasar jatuh dekat, yang halus terbang jauh |
| **Aliran lahar** | Lembah mana yang dilewati, berapa menit sampai? | Air virtual mengalir menuruni data ketinggian dan mencari lembah utama |
| **Waktu tsunami** | Berapa menit sampai gelombang pertama tiba di pantai? | Kecepatan gelombang bergantung kedalaman laut. Gelombang berbelok mengitari pulau |
| **Guncangan gempa** | Sekuat apa gempa terasa di tiap kota? | Rumus intensitas ilmiah dari magnitudo, kedalaman, dan jarak |

Setiap simulasi punya bagian **"Cara hitung dan batasnya"** yang menyebut apa yang tidak dihitung.

<p align="center">
  <img src="docs/screenshots/simulasi-abu.png" alt="Simulasi sebaran abu" width="800" />
</p>

<details>
<summary>📸 Tiga simulasi lain</summary>

<img src="docs/screenshots/simulasi-lahar.png" alt="Simulasi lahar" width="800" />
<img src="docs/screenshots/simulasi-tsunami.png" alt="Simulasi tsunami" width="800" />
<img src="docs/screenshots/simulasi-gempa.png" alt="Simulasi guncangan gempa" width="800" />

</details>

### 3.5 Alarm RAKSA Sentinel

Aplikasi Android yang menjaga sampai lima tempat dan **membangunkan pemiliknya** bila ada laporan resmi yang darurat.

- **Sirene tetap berbunyi** walau HP terkunci, mode senyap, atau mode Jangan Ganggu, karena diputar di saluran alarm.
- **Layar penuh di atas layar kunci** berisi judul, tempat yang terdampak, jarak, tiga langkah, sumber dan jam terbit, serta tombol Telepon 112.
- **Tetap terjaga** setelah HP dinyalakan ulang, bahkan sebelum PIN dimasukkan, dan menyusulkan alarm yang terlewat saat sinyal hilang.
- **Tanpa akun, tanpa Google Play Services, tanpa Firebase.** Alarm dikirim lewat server RAKSA sendiri.

Tiga tingkat pesan:

| Tingkat | Kapan | Di HP |
|---|---|---|
| 🔴 **CRITICAL** | Gempa M ≥ 5,0 di sekitar tempat, gempa berpotensi tsunami, gunung Siaga atau Awas meletus, VONA merah, tingkat gunung naik ke Siaga atau Awas | Sirene, getar, layar penuh |
| 🟠 **WARNING** | Letusan atau VONA oranye dari gunung di bawah Siaga | Notifikasi biasa |
| 🔵 **ADVISORY** | Analisis hujan-lereng buatan RAKSA | Notifikasi berlabel "Perkiraan RAKSA" |

**Hitungan RAKSA sendiri tidak pernah membunyikan sirene. Hanya laporan resmi yang bisa.**


<p align="center">
  <img src="docs/screenshots/sentinel-beranda.png" alt="Beranda Sentinel" width="230" />
  <img src="docs/screenshots/sentinel-alarm.png" alt="Layar alarm Sentinel" width="230" />
  <img src="docs/screenshots/sentinel-alarm2.png" alt="Layar alarm Sentinel" width="230" />
  <img src="docs/screenshots/sentinel-darurat.png" alt="Tab Darurat Sentinel" width="230" />
</p>

### 3.6 Tanya RAKSA dan Cek kabar

Warga bisa bertanya dengan bahasa sehari-hari, termasuk bahasa daerah dan salah ketik: `merapi piye kabare`, `semeru status brp`, `apa bedanya siaga sama waspada`.

**Tanya RAKSA bukan chatbot AI.** Jawabannya disusun dari basis data laporan resmi dengan templat, sehingga tidak bisa mengarang tingkat gunung atau angka gempa. RAKSA juga **menolak meramal gempa**, dan langsung memberi langkah penyelamatan bila pesannya menunjukkan keadaan darurat ("air laut surut", "terjebak").

<p align="center">
  <img src="docs/screenshots/tanya-raksa.png" alt="Tanya RAKSA" width="380" />
  <img src="docs/screenshots/cek-kabar.png" alt="Cek kabar" width="380" />
</p>

### 3.7 Panduan dan siaga keluarga, juga tanpa internet

- **Panduan** sebelum, saat, dan sesudah gempa, tsunami, erupsi, lahar, dan longsor, dari BNPB, BMKG, dan PVMBG.
- **Tas siaga 72 jam** berisi 13 barang yang bisa dicentang, dan **latihan** lima keadaan darurat.
- **Siaga keluarga**: rencana keluarga yang tersimpan di perangkat, bisa dicetak dan dipindahkan lewat QR.
- Panduan dan siaga keluarga **bisa dibuka tanpa internet**. Peta dan laporan **sengaja tidak disimpan**, karena tingkat gunung minggu lalu yang tampil tanpa internet lebih berbahaya daripada halaman yang jujur berkata "perlu internet".

<p align="center">
  <img src="docs/screenshots/panduan.png" alt="Panduan" width="380" />
  <img src="docs/screenshots/siaga-keluarga.png" alt="Siaga keluarga" width="380" />
</p>

### 3.8 Aksesibilitas

Palet warna Okabe-Ito yang aman untuk buta warna, warna selalu ditemani bentuk, angka, atau teks, tema gelap dan kontras tinggi, tombol Dengarkan, navigasi penuh dengan papan ketik, sasaran sentuh minimal 44 piksel, dan animasi yang berhenti bila perangkat meminta gerak minimal.

---

## 4. Cara kerja

### 4.1 Gambaran besar

```mermaid
flowchart LR
    subgraph Hulu["Sumber data resmi"]
        M["MAGMA Indonesia / PVMBG<br/>API v2, CAP, peta rawan"]
        B["BMKG<br/>gempa, hujan lebat"]
        O["Open-Meteo<br/>angin, hujan, ketinggian"]
    end
    subgraph Server["Server RAKSA"]
        S["Penjadwal<br/>ambil data tiap 2–30 menit"]
        P["Pengaman<br/>cache dan batas permintaan"]
        D[("Basis data")]
        A["Pencocok alarm<br/>siapa yang perlu tahu?"]
        W["Reverb<br/>WebSocket"]
    end
    F["Web RAKSA<br/>peta, rapor, simulasi"]
    H["RAKSA Sentinel<br/>Android"]

    M --> P
    B --> P
    O --> P
    S --> P
    S --> D
    S --> A
    A --> W
    W -->|alarm langsung| H
    D -->|halaman dan API| F
    D -->|API| H
```

Ada dua arus yang perlu dipahami:

- **Arus tarik.** Warga membuka web, browser meminta data, server menjawab dari basis data dan cache. Halaman web selalu bekerja dengan cara ini.
- **Arus dorong.** Tidak ada yang meminta. Penjadwal menemukan laporan baru, menghitung HP siapa yang terdampak, lalu mendorong alarm ke HP lewat sambungan yang selalu terbuka. Hanya alarm yang memakai cara ini.

Karena **server RAKSA yang mengambil data lalu membagikannya**, jumlah permintaan ke MAGMA tetap sama berapa pun jumlah pengunjungnya.

### 4.2 Perjalanan satu alarm

```mermaid
sequenceDiagram
    participant H as PVMBG / BMKG
    participant J as Penjadwal RAKSA
    participant M as Pencocok alarm
    participant R as Reverb
    participant A as RAKSA Sentinel
    H->>H: Menerbitkan laporan resmi
    J->>H: Ada laporan baru? (tiap 2–3 menit)
    H-->>J: Ada
    J->>J: Simpan, tandai sebagai baru
    J->>M: Kejadian baru
    M->>M: Tempat yang dijaga mana yang dekat?
    M->>M: Catat dulu, supaya satu kejadian hanya dikirim sekali
    M->>R: Siarkan ke HP yang terdampak
    R->>A: WebSocket
    A->>A: Sirene, layar penuh, tiga langkah
```

Alarm dicatat **sebelum** disiarkan. Bila HP sedang tidak tersambung, alarm tidak hilang: begitu tersambung lagi, HP meminta alarm dua jam terakhir.

**Berapa cepat?** Beberapa menit **setelah laporan resmi terbit**: jeda penjadwal 2 sampai 3 menit ditambah simpanan sementara dari hulu. Siarannya sendiri biasanya di bawah satu detik. Untuk gempa, guncangannya sudah lewat saat alarm tiba, jadi **RAKSA bukan peringatan dini gempa**. Nilainya ada pada langkah berikutnya: menjauhi pantai bila berpotensi tsunami, mewaspadai gempa susulan, dan memeriksa tempat keluarga.

### 4.3 Siapa yang diberi tahu

| Kejadian | Syarat | Jarak dari tempat yang dijaga |
|---|---|---|
| Gempa | M ≥ 5,0 | 150 km, atau 300 km bila M ≥ 6,5 |
| Gempa berpotensi tsunami | Dinyatakan BMKG atau MAGMA | 350 km |
| Letusan (VEN) | Laporan baru | 15 km atau radius resmi bila lebih besar, atau berada di arah abu |
| VONA | Oranye dan merah | Sama dengan letusan |
| Tingkat gunung naik ke Siaga atau Awas | Tingkat sebelumnya diketahui dan lebih rendah | Terbesar dari 15 km, radius, dan jarak sektoral |

Ambang dan jarak ini **pilihan awal tim RAKSA** dan kami harapkan ditetapkan bersama lembaga berwenang.

### 4.4 Mencegah sirene berlebihan

Gunung seperti Semeru bisa meletus belasan kali sehari. Sirene yang terlalu sering membuat orang mencopot aplikasinya, jadi RAKSA memasang pagar:

- **Satu kejadian, satu alarm.** Setiap kejadian punya sidik jari unik per perangkat.
- **Satu sirene per gunung per tiga jam.** Letusan berikutnya diturunkan menjadi notifikasi biasa, kecuali keadaannya **memburuk** (tingkat naik atau VONA merah baru).
- **Gempa kembar** yang dilaporkan BMKG dan MAGMA sekaligus dianggap satu.
- **Latihan** selalu berawalan "SIMULASI:", memakai "Gunung Simulasi", dan hanya sampai ke HP yang menyalakan "Ikut simulasi".

### 4.5 Lima prinsip yang dipegang

| Prinsip | Wujudnya |
|---|---|
| **Data yang hilang bukan berarti aman** | Gunung tanpa laporan ditulis "Belum diketahui", tidak pernah "Normal". Peta resmi yang gagal diambil menghasilkan "Belum bisa disimpulkan" |
| **Tidak mengarang** | Laporan yang waktunya tidak terbaca dilewati, bukan diberi waktu sekarang. Jawaban Tanya RAKSA selalu dari basis data |
| **Resmi dan hitungan selalu dibedakan** | Zona resmi berupa arsiran, perkiraan RAKSA berupa garis putus-putus dan berlabel |
| **Tidak pernah berkata "aman"** | Kalimat terjauhnya: "Tidak tercatat di kawasan rawan. Ini bukan jaminan aman." |
| **Sirene itu mahal** | Hanya untuk laporan resmi yang darurat |

---

## 5. Pemanfaatan API MAGMA

API MAGMA adalah **sumber utama** RAKSA. Hampir setiap halaman dan setiap alarm gunung api bergantung padanya.

### 5.1 Endpoint yang dipakai dan untuk apa

**API MAGMA v2 (dengan login)**

| Endpoint | Diambil tiap | Dipakai untuk |
|---|---|---|
| `/api/v2/volcano/list` | 30 menit | Daftar gunung, koordinat, dan **tingkat aktivitas resmi** di peta, rapor, dan alarm "tingkat naik" |
| `/api/v2/volcano/var` | 5 menit | Laporan aktivitas pos: kegempaan, pengamatan visual, dan **rekomendasi radius** yang dibaca menjadi lingkaran di peta |
| `/api/v2/volcano/ven` | 3 menit | **Letusan**: tinggi abu dan amplitudo, untuk daftar kejadian, perkiraan arah abu, dan alarm |
| `/api/v2/volcano/vona` | 3 menit | Peringatan abu penerbangan oranye dan merah, untuk alarm dan arah abu |
| `/api/v2/ground-movement` | 15 menit | Laporan gerakan tanah dan fotonya |
| `/api/v2/earthquake-tsunami` | 10 menit | Gempa dan potensi tsunami versi MAGMA, dicocokkan dengan BMKG |
| `/api/v2/press-release` | 30 menit | Siaran pers dan klarifikasi hoaks untuk Cek kabar |
| `/api/v2/volcano/visual` | 3 menit | Foto kamera pemantauan di halaman gunung |
| Helicorder per gunung | 5 menit | Seismogram di halaman gunung |

**Layanan publik PVMBG (tanpa login)**

| Layanan | Dipakai untuk |
|---|---|
| `/api/public/geohazard/my-location` | Kerawanan resmi satu titik (KRB, ZKGT, gempa, tsunami) untuk **rapor lokasi** |
| `/api/public/cap/feed` dan isi pesannya | Letusan dan VONA beserta **poligon zona bahaya** resmi |
| `/api/public/geohazard/map-layer/wms` | Delapan lapisan **peta kawasan rawan** |

Karena letusan, VONA, kerawanan titik, dan peta rawan juga tersedia lewat jalur publik, **RAKSA tetap berguna walau login MAGMA sedang bermasalah**.

### 5.2 Nilai tambah di atas data MAGMA

RAKSA tidak sekadar menampilkan ulang data MAGMA. Yang ditambahkan:

1. **Dikaitkan dengan satu alamat.** Tingkat gunung, KRB, dan radius digabung untuk satu titik dalam rapor lokasi.
2. **Diterjemahkan.** Kalimat teknis menjadi kalimat warga, dengan kutipan resmi Permen ESDM 15/2011 tetap utuh.
3. **Dibaca otomatis.** Radius dan jarak sektoral dibaca dari kalimat rekomendasi, misalnya "radius 3 km … sejauh 13 km sepanjang Besuk Kobokan" menjadi radius 3 km dan sektoral 13 km.
4. **Digabung dengan data lain.** Tinggi abu dari VEN dan VONA digabung dengan angin Open-Meteo untuk perkiraan arah abu dan simulasi sebaran.
5. **Diantar.** Laporan baru dicocokkan dengan tempat yang dijaga warga, lalu dikirim sebagai alarm.

### 5.3 Kepatuhan pada aturan akses API

| Aturan panitia | Cara RAKSA mematuhinya |
|---|---|
| Panggilan ke MAGMA wajib dari server | Semua panggilan lewat server Laravel. Web dan Android hanya memanggil API RAKSA |
| Secret Key dan token tidak boleh di kode sumber | Disimpan di `.env` server. Token disimpan **terenkripsi** di basis data |
| Login paling banyak 1 kali per jam | Kunci login 65 menit dipasang **sebelum** memanggil, jadi tidak terulang walau program mati di tengah jalan |
| Wajib cache, polling tidak boleh di bawah 3 detik | Setiap jawaban disimpan sesuai masa segarnya. Interval terpendek **2 menit** |
| Batas permintaan per hari | Jadwal RAKSA memakai **sekitar 1.718 dari jatah 5.000** permintaan per hari |
| Permintaan yang ditolak (429) | Server menghormati jeda dari hulu dan memakai simpanan terakhir yang diberi tanda |
| Cantumkan sumber, waktu, dan keterangan bukan kanal resmi | Setiap tampilan menyebut "MAGMA Indonesia, PVMBG", jam terbit, dan "Bukan kanal peringatan resmi PVMBG" |
| Data cache tidak boleh tampil sebagai data terkini | Setiap jawaban membawa **cap kesegaran**: `LIVE` (≤ 15 menit), `DEGRADED`, `EXPIRED_CACHE` (> 1 jam). Browser menghitung ulang umur data sendiri |
| Tingkat aktivitas wajib sesuai sumber resmi | RAKSA tidak menghitung tingkat sendiri. Tingkat yang belum diketahui ditulis "Belum diketahui" |
| Tidak memakai logo PVMBG, Badan Geologi, ESDM | Tidak dipakai |

### 5.4 Pengaman setiap pengambilan data

```mermaid
flowchart TD
    A[Butuh data] --> B{Cache masih segar?}
    B -- ya --> Z[Pakai langsung]
    B -- tidak --> C{Hulu sedang minta jeda?}
    C -- ya --> Y[Pakai simpanan lama, beri tanda]
    C -- tidak --> D[Hanya satu proses yang boleh memanggil]
    D --> E[Panggil hulu, paling lama 15 detik]
    E -- berhasil --> F[Simpan, cadangan 7 hari]
    F --> Z
    E -- gagal atau 429 --> Y
    Y -- tidak ada simpanan --> X["Jujur: data belum tersedia"]
```

Bila seratus orang membuka halaman bersamaan, MAGMA tetap hanya dipanggil sekali.

---

## 6. Teknologi yang digunakan

| Bagian | Teknologi utama | Alasan memilih |
|---|---|---|
| **Server** | PHP 8.5, Laravel 13, MySQL, Redis, Laravel Reverb, Caddy | Satu kerangka untuk halaman, API, dan tugas berkala. Reverb membuat alarm terdorong dalam hitungan detik tanpa layanan berbayar |
| **Web** | Blade, Vite, Tailwind CSS, Alpine.js, MapLibre GL JS, WebGL2, Web Worker | Halaman langsung berisi teks saat dibuka. Peta dan simulasi memakai kartu grafis. Kode dipecah per halaman supaya ringan di HP murah |
| **Android** | Kotlin, Jetpack Compose, Room, OkHttp | Aplikasi asli supaya alarm bisa menembus layar kunci dan mode senyap |
| **Server tiruan** | Node.js, Express | Ringan, tanpa basis data |

Dua keputusan yang perlu dijelaskan:

- **Tanpa React atau Vue.** Sebagian besar halaman adalah dokumen. Bagian yang benar-benar interaktif (peta dan simulasi) lebih cocok langsung memakai JavaScript dan GPU.
- **Tanpa Firebase dan Google Play Services.** Alarm tidak melewati pihak ketiga dan tetap bekerja di HP tanpa layanan Google. Konsekuensinya, aplikasi harus menjaga sambungannya sendiri dengan empat lapis pertahanan: layanan latar depan, WebSocket yang memeriksa diri tiap 30 detik, pemeriksaan tepat tiap 15 menit, dan penjaga yang hidup lagi setelah HP dinyalakan.

Daftar versi dan lisensi lengkap ada di [bagian 8](#8-komponen-dan-dependensi).

---

## 7. Petunjuk instalasi dan penggunaan

### 7.1 Cara memakai (warga)

**Web**

1. Buka **[raksa.huwaiza.tech](https://raksa.huwaiza.tech)**.
2. Di kotak **"Seberapa rawan tempat tinggalmu?"**, ketik nama desa, tekan **lokasi saya**, atau ketuk titik di peta.
3. Baca rapor lokasi. Mulai dari kalimat kesimpulan dan tiga langkahnya.
4. Coba menu **Simulasi**, **Cek kabar**, dan **Panduan**. Tekan **Ctrl K** untuk mencari dari halaman mana pun.

**Android (RAKSA Sentinel)**

1. Pasang APK, lalu ikuti pengenalan delapan langkah.
2. Berikan izin yang diminta (notifikasi, layar penuh, alarm tepat, abaikan penghematan baterai, akses Jangan Ganggu). Tab **Kesiapan** memeriksa semuanya dan memberi petunjuk khusus untuk Xiaomi, Oppo, Realme, Vivo, Samsung, dan Infinix/Tecno/itel.
3. Tambahkan sampai lima tempat yang ingin dijaga di **Beranda**.
4. Tunggu kartu status menunjukkan **"Alarm siap"**.
5. Uji di **Kesiapan → Latihan alarm**.

### 7.2 Menjalankan server web di komputer sendiri

**Kebutuhan:** PHP 8.5, Composer, Node.js 22, MySQL, Redis.

```bash
git clone <URL_REPOSITORY> raksa
cd raksa
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Isi `.env`. **Jangan pernah meng-commit berkas ini.**

| Kunci | Guna |
|---|---|
| `DB_*` | Koneksi MySQL |
| `REDIS_*`, `CACHE_STORE`, `QUEUE_CONNECTION` | Cache dan antrean |
| `MAGMA_BASE_URL`, `MAGMA_PUBLIC_BASE_URL` | Alamat API MAGMA |
| `MAGMA_APP_ID`, `MAGMA_SECRET_KEY` | Kredensial dari panitia (rahasia) |
| `REVERB_*`, `VITE_REVERB_*` | Server alarm WebSocket |
| `RAKSA_DEMO` | `false` untuk data resmi. `true` menampilkan data server tiruan dengan pita kuning |
| `RAKSA_DRILL_URL` | Alamat panel latihan (opsional) |
| `LLM_*` | Model bahasa (opsional, tidak wajib) |

> [!WARNING]
> Kunci berawalan `VITE_` ikut masuk ke JavaScript yang bisa dibaca siapa pun. Jangan menaruh rahasia di sana.

Siapkan basis data, ambil data, lalu nyalakan:

```bash
php artisan migrate
php artisan db:seed                      # data wilayah dan 69 gunung acuan

# Tanpa kredensial MAGMA (hanya jalur publik PVMBG dan BMKG):
php artisan magma:sync --only=cap,bmkg

# Dengan kredensial MAGMA. Login cukup SEKALI, ada kunci 65 menit:
php artisan magma:login
php artisan magma:sync

composer run dev                         # web, antrean, log, Vite, penjadwal
php artisan reverb:start                 # di terminal lain, untuk alarm Android
```

Buka `http://localhost:8000`.

> [!CAUTION]
> **Tanpa penjadwal, RAKSA tidak pernah mendapat data baru dan tidak pernah membunyikan alarm.** Di server produksi, pastikan `php artisan schedule:work` (atau cron `schedule:run` tiap menit), `reverb:start`, dan `queue:work` selalu hidup.

### 7.3 Menyusun aplikasi Android

Buka folder `raksa-sentinel` di Android Studio. Isi `local.properties`:

```properties
RAKSA_API_BASE_URL=...
RAKSA_WEB_URL=...
REVERB_APP_KEY=...
```

```bash
./gradlew testDebugUnitTest          # tes aturan
./gradlew assembleDebug              # APK untuk dicoba
```

Minimal Android 8.0 (API 26), target API 36.

### 7.4 Server tiruan dan latihan bencana

```bash
cd mock-magma-provider-main
npm install
# isi ADMIN_PASSWORD di .env
npm start                            # 127.0.0.1:3001
```

Untuk mengirim latihan ke HP: isi `RAKSA_DRILL_URL` di server web, nyalakan **Kesiapan → Ikut simulasi** di HP, buka panel, pilih jenis bencana dan lokasi **di dekat tempat yang dijaga**, lalu tunggu paling lama sekitar satu menit.

### 7.5 Menjalankan tes

```bash
php artisan test        # 159 kasus tes PHP
npm test                # 32 tes JavaScript, termasuk kewajaran rumus simulasi
npm run build           # memastikan web bisa disusun
```

Tes simulasi tidak hanya memeriksa "tidak galat", tetapi juga **kewajaran fisika**: guncangan melemah bila menjauh, abu bergerak searah angin, lahar mengikuti lembah, tsunami terhalang daratan. Tes berjalan otomatis di GitHub Actions pada setiap kiriman kode.

---

## 8. Komponen dan dependensi

Sesuai Ketentuan Teknis bagian 10, semua komponen yang menjadi bagian dari aplikasi berbasis open source. Daftar lengkap beserta hasil pemindaian ada di [`docs/DEPENDENSI.md`](docs/DEPENDENSI.md) dan [`THIRD_PARTY_NOTICES.md`](THIRD_PARTY_NOTICES.md).

### 8.1 Server

| Komponen | Versi | Sumber | Lisensi |
|---|---|---|---|
| PHP | 8.5 | php.net | PHP License 3.01 |
| Laravel Framework | 13.46.0 | github.com/laravel/framework | MIT |
| Laravel Reverb | 1.15.0 | github.com/laravel/reverb | MIT |
| predis/predis | 3.8.0 | github.com/predis/predis | MIT |
| symfony/html-sanitizer | 8.2.1 | github.com/symfony/html-sanitizer | MIT |
| MySQL Community Server | `<isi versi>` | mysql.com | GPL-2.0 |
| Redis | `<isi versi>` | redis.io | `<lihat catatan>` |
| Caddy | `<isi versi>` | github.com/caddyserver/caddy | Apache-2.0 |
| Supervisor | `<isi versi>` | github.com/Supervisor/supervisor | BSD-derived (Repoze) |

### 8.2 Web

| Komponen | Versi | Sumber | Lisensi |
|---|---|---|---|
| Vite | 7.3.8 | npmjs.com/package/vite | MIT |
| Tailwind CSS | 4.3.5 | npmjs.com/package/tailwindcss | MIT |
| Alpine.js | 3.17.6 | npmjs.com/package/alpinejs | MIT |
| MapLibre GL JS | 5.24.1 | npmjs.com/package/maplibre-gl | BSD-3-Clause |
| driver.js | 1.14.0 | npmjs.com/package/driver.js | MIT |
| qrcode | 1.5.4 | npmjs.com/package/qrcode | MIT |
| laravel-echo | 2.6.3 | npmjs.com/package/laravel-echo | MIT |
| pusher-js | 8.6.0 | npmjs.com/package/pusher-js | MIT |
| axios | 1.22.0 | npmjs.com/package/axios | MIT |

### 8.3 Android

| Komponen | Versi | Sumber | Lisensi |
|---|---|---|---|
| Kotlin | 2.2.10 | kotlinlang.org | Apache-2.0 |
| Jetpack Compose (BOM), Material 3 | 2026.02.01 | developer.android.com/jetpack | Apache-2.0 |
| Android Gradle Plugin | 9.3.3 | developer.android.com | Apache-2.0 |
| KSP | 2.3.15 | github.com/google/ksp | Apache-2.0 |
| Room | 2.8.5 | developer.android.com/jetpack | Apache-2.0 |
| OkHttp | 5.5.1 | github.com/square/okhttp | Apache-2.0 |
| zxing-android-embedded | 4.3.0 | github.com/journeyapps/zxing-android-embedded | Apache-2.0 |
| androidx.browser | 1.10.0 | developer.android.com/jetpack | Apache-2.0 |
| Android Platform API | API 26–36 | developer.android.com | Komponen platform (diperbolehkan, Ketentuan 10.4) |

### 8.4 Server tiruan

| Komponen | Versi | Sumber | Lisensi |
|---|---|---|---|
| Node.js | 22 | nodejs.org | MIT |
| Express | 4.x `<isi versi pasti>` | npmjs.com/package/express | MIT |

### 8.5 Alat pengembangan dan pengujian

| Komponen | Versi | Lisensi |
|---|---|---|
| PHPUnit | 12.5.48 | BSD-3-Clause |
| Mockery | `<isi>` | BSD-3-Clause |
| Faker (fakerphp) | `<isi>` | MIT |
| Collision, Pint, Pail, Boost | `<isi>` | MIT |
| concurrently | `<isi>` | MIT |

### 8.6 API eksternal dan layanan data

| Layanan | Pemilik | Dipakai untuk | Ketentuan |
|---|---|---|---|
| **MAGMA API v2** | PVMBG, Badan Geologi | Gunung api, letusan, VONA, gerakan tanah, gempa, siaran pers | Kredensial lomba, sesuai Ketentuan Teknis |
| **Layanan publik PVMBG** (`my-location`, CAP, WMS) | PVMBG | Kerawanan titik, zona bahaya, peta rawan | Publik. Pemakaian nama lapisan WMS perlu dikonfirmasi ke PVMBG |
| **BMKG Data Terbuka** | BMKG | Gempa terkini, peringatan hujan lebat, koordinat desa | Wajib menyebut BMKG sebagai sumber |
| **Open-Meteo** | Open-Meteo.com | Angin, hujan, ketinggian | Data CC BY 4.0, wajib atribusi |
| **Nominatim** | OpenStreetMap Foundation | Cadangan koordinat desa | Data ODbL, mengikuti kebijakan pemakaian Nominatim |

### 8.7 Peta dan dataset

| Dataset | Sumber | Dipakai untuk | Lisensi |
|---|---|---|---|
| OpenStreetMap | openstreetmap.org | Peta dasar | ODbL 1.0 |
| OpenFreeMap | openfreemap.org | Ubin peta dasar | Data ODbL, perangkat lunak MIT |
| OpenTopoMap | opentopomap.org | Peta kontur | CC BY-SA 3.0 |
| AWS Terrain Tiles | registry.opendata.aws/terrain-tiles | Relief dan kedalaman laut (simulasi tsunami) | Atribusi per sumber data |
| Copernicus GLO-30 lewat Mapterhorn | mapterhorn.com | Ketinggian (simulasi lahar), bayangan bukit | Lisensi Copernicus DEM, wajib atribusi |
| Esri World Imagery | esri.com | Pilihan peta satelit | Proprietary, lihat catatan |
| Data wilayah Kemendagri (cahyadsn/wilayah) | github.com/cahyadsn/wilayah | Pencarian 83.000+ desa | `<isi lisensi>` |
| Katalog gempa USGS | earthquake.usgs.gov | Gempa bersejarah di simulasi | Domain publik |

> [!NOTE]
> **Catatan lisensi yang perlu diperiksa sebelum dikumpulkan**
> - **Redis:** versi 7.4 sampai 7.x memakai lisensi RSALv2/SSPLv1 yang tidak tergolong open source. Redis 8 kembali menyediakan pilihan AGPL-3.0, dan Redis 7.2 masih BSD-3-Clause. Isi versi yang benar-benar dipakai di VPS, atau gunakan Valkey (BSD-3-Clause) sebagai pengganti yang setara.
> - **Esri World Imagery** adalah layanan peta proprietary. Ketentuan 10.5 memperbolehkannya karena tersedia alternatif open source yang sudah terpasang (peta dasar RAKSA, OpenStreetMap, OpenTopoMap). Esri hanya pilihan, bukan bawaan.

### 8.8 Hasil pemindaian kerentanan dependensi

Sesuai Ketentuan Teknis bagian 7.2. Hasil lengkapnya di [`docs/DEPENDENSI.md`](docs/DEPENDENSI.md).

| Alat | Perintah | Hasil |
|---|---|---|
| Composer | `composer audit` | `<isi hasil, contoh: No security vulnerability advisories found>` |
| npm (web) | `npm audit` | `<isi hasil>` |
| npm (server tiruan) | `npm audit` | `<isi hasil>` |
| Gradle (Android) | `<alat yang dipakai>` | `<isi hasil>` |

---

## 9. Keamanan dan privasi

### Data warga

| Data | Disimpan di | Catatan |
|---|---|---|
| Koordinat tempat yang dijaga | Server | Tanpa nama, terikat pada nomor acak (UUID), bisa dihapus kapan saja |
| Nama tempat, nomor keluarga | **Hanya HP** | Tidak pernah dikirim ke server |
| Rencana keluarga di web | **Hanya browser** | IndexedDB |
| Percakapan Tanya RAKSA | **Hanya browser** | Hilang saat tab ditutup |
| Akun, kata sandi, surel | **Tidak ada** | RAKSA tidak punya pendaftaran |

Persetujuan diminta sebelum koordinat pertama dikirim, merujuk UU Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi. Penghapusan: **Kesiapan → Hapus Semua Data Perangkat**.

### Pengaman yang terpasang

- Semua aplikasi daring memakai **HTTPS**, dengan HSTS satu tahun.
- Teks dari hulu **dibersihkan** dari kode HTML berbahaya sebelum ditampilkan.
- XML CAP dibaca dengan **akses jaringan dimatikan** untuk mencegah serangan XXE.
- **Semua masukan divalidasi.** RAKSA tidak menyediakan fungsi unggah berkas.
- Panel latihan **wajib kata sandi**, dan menolak dibuka bila kata sandinya belum diisi.
- Token perangkat disimpan sebagai sidik SHA-256, sehingga HP orang lain tidak bisa dibaca atau dihapus.
- **Batas permintaan** di setiap rute API.
- Repositori menyertakan `.env.example` dan tidak memuat kredensial apa pun.

---

## 10. Keterbatasan yang kami akui

Kami menyebutnya sendiri karena kejujuran soal batas adalah bagian dari keselamatan.

| Keterbatasan | Akibat |
|---|---|
| Empat simulasi, perkiraan arah abu, dan skor hujan-lereng **belum divalidasi ahli** | Tidak boleh dipakai untuk keputusan evakuasi. Selalu diberi label |
| Ambang alarm (M 5,0, 15 km, 150 km, 350 km) pilihan tim | Perlu ditetapkan bersama lembaga berwenang |
| Radius dibaca program dari kalimat rekomendasi | Kalimat yang tidak biasa bisa salah terbaca. Bila gagal, warga diarahkan ke rekomendasi aslinya |
| Jarak sektoral tanpa batas arah | RAKSA tidak bisa memastikan apakah rumah seseorang termasuk sektornya |
| Simulasi tsunami hanya menghitung waktu tiba | Tidak ada tinggi gelombang dan luas genangan |
| Alarm bergantung pada laporan resmi | Tidak bisa lebih cepat dari laporan yang terbit. **Bila gempa terasa kuat atau lama di pantai, langsung ke tempat tinggi, jangan menunggu HP** |
| Sebagian merek HP mematikan aplikasi latar | Sakelar "mulai otomatis" harus dinyalakan warga sendiri |
| Belum diuji dengan warga, beban banyak pengguna, dan pembaca layar sungguhan | Langkah berikutnya |
| Satu server | Bila server mati, semua layanan berhenti |

Hal yang kami butuhkan dari PVMBG untuk menutup celah ini: konfirmasi pemakaian lapisan peta, angka radius dan poligon sektor di API, pemeriksaan rumus dan ambang oleh ahli, serta persetujuan atas kalimat tindakan.

---

## 11. Penggunaan asisten AI

Sesuai Ketentuan Teknis bagian 9.

| Asisten AI | Kegunaan |
|---|---|
| **Claude Code** (Anthropic) | Membantu mengaudit, menulis, dan menguji sebagian kode serta dokumentasi |
| `<isi nama alat>` | Menyempurnakan ilustrasi yang digambar tim, termasuk maskot Agra |

Di dalam produk, model bahasa bersifat **opsional** dan **belum dinyalakan**. Bila dinyalakan, tugasnya hanya membaca maksud pertanyaan. Jawaban tetap disusun dari basis data. Seluruh kode tetap menjadi tanggung jawab tim. Pernyataan lengkap ada di [`docs/PENGGUNAAN_AI.md`](docs/PENGGUNAAN_AI.md).

---

## 12. Pemenuhan ketentuan lomba

Peta cepat untuk dewan juri.

| Ketentuan | Letak di dokumen ini |
|---|---|
| Nama dan deskripsi aplikasi | [Bagian 1](#1-apa-itu-raksa) |
| Permasalahan yang ingin diselesaikan | [Bagian 2](#2-masalah-yang-ingin-diselesaikan) |
| Fitur utama dan cara kerja | [Bagian 3](#3-fitur-utama) dan [Bagian 4](#4-cara-kerja) |
| Pemanfaatan API MAGMA | [Bagian 5](#5-pemanfaatan-api-magma) |
| Teknologi yang digunakan | [Bagian 6](#6-teknologi-yang-digunakan) |
| Petunjuk instalasi atau penggunaan | [Bagian 7](#7-petunjuk-instalasi-dan-penggunaan) |
| Tautan repository | [Bagian 13](#13-tim-dan-tautan) |
| Komponen dan dependensi (nama, versi, sumber, lisensi) | [Bagian 8](#8-komponen-dan-dependensi) |
| Hasil pemindaian kerentanan dependensi | [Bagian 8.8](#88-hasil-pemindaian-kerentanan-dependensi) |
| Atribusi sumber, waktu, dan "bukan kanal resmi" | [Kotak di atas](#raksa) dan [Bagian 5.3](#53-kepatuhan-pada-aturan-akses-api) |
| Penggunaan asisten AI | [Bagian 11](#11-penggunaan-asisten-ai) |
| `.env.example` dan tanpa kredensial di repositori | [Bagian 7.2](#72-menjalankan-server-web-di-komputer-sendiri) dan [Bagian 9](#9-keamanan-dan-privasi) |

---

## 13. Tim dan tautan

| Tautan | Alamat |
|---|---|
| Web RAKSA | https://raksa.huwaiza.tech |
| Repository web | `<isi URL>` |
| Repository Android | `<isi URL>` |
| Repository server tiruan | `<isi URL>` |
| APK RAKSA Sentinel | `<isi URL>` |
| Video demonstrasi | `<isi URL>` |

**Tim `<nama tim>`, `<nama perguruan tinggi>`**

| Nama | Peran |
|---|---|
| `<nama>` (ketua) | `<peran>` |
| `<nama>` | `<peran>` |
| `<nama>` | `<peran>` |

### Lisensi

Kode sumber RAKSA dirilis dengan lisensi **MIT** (lihat [`LICENSE`](LICENSE)). Sesuai Peraturan bagian 9, hak ekonomi atas hasil karya ini dialihkan kepada PVMBG, Badan Geologi, Kementerian ESDM. Komponen pihak ketiga tetap tunduk pada lisensinya masing-masing.

### Sumber data dan rujukan

Data gunung api dan geologi: **MAGMA Indonesia, PVMBG**. Gempa dan cuaca: **BMKG**. Prakiraan angin dan hujan: **Open-Meteo** (CC BY 4.0). Peta: © kontributor **OpenStreetMap**. Rujukan ilmiah: Permen ESDM Nomor 15 Tahun 2011; Allen, Wald, dan Worden (2012); Wells dan Coppersmith (1994); Suzuki (1983).

<div align="center">

**RAKSA tidak menambah-nambahi. RAKSA mengantar.**

</div>
