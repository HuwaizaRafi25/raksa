<?php

// Ringkasan panduan umum: nama, gambar, teks gambar, inti, sumber, sebelum, saat, sesudah, tautan. Arahan petugas di lapangan selalu lebih diutamakan.
// Dipakai halaman Panduan dan Cek kabar.
return [
    'gempa' => ['Gempa bumi', 'edu-gempa-lindung.webp', 'Maskot Agra berlindung di bawah meja kokoh saat gempa', 'Merunduk, lindungi kepala, berpegangan.', 'Panduan Kesiapsiagaan BMKG dan BNPB',
        ['Ikat lemari dan rak ke dinding.', 'Tentukan titik kumpul keluarga.', 'Siapkan tas siaga dekat pintu.'],
        ['Merunduk, berlindung di bawah meja kokoh, berpegangan.', 'Jauhi kaca dan benda tinggi.', 'Di luar, menjauh dari bangunan dan tiang listrik.'],
        ['Periksa luka, lalu keluar dengan tenang.', 'Cek kebocoran gas dan listrik.', 'Waspadai gempa susulan, jangan masuk bangunan retak.'],
        ['simulasi', ['jenis' => 'gempa'], 'Sekuat apa gempa terasa di tempatmu?']],
    'tsunami' => ['Tsunami', 'edu-tsunami-tinggi.webp', 'Maskot Agra mengungsi ke dataran tinggi', 'Gempa kuat di pantai: langsung ke tempat tinggi.', 'Panduan Tsunami BMKG dan BNPB',
        ['Kenali jalur dan tempat evakuasi.', 'Latihan jalan kaki menuju tempat tinggi.', 'Sepakati titik temu keluarga.'],
        ['Gempa kuat atau lama: segera pergi, jangan tunggu sirine.', 'Jangan ke pantai untuk melihat laut.', 'Naik ke dataran tinggi atau gedung evakuasi.'],
        ['Tetap di tempat tinggi, gelombang bisa datang lagi.', 'Kembali hanya setelah pengumuman resmi.', 'Jauhi puing dan genangan.'],
        ['simulasi', ['jenis' => 'tsunami'], 'Berapa menit gelombang sampai ke pantaimu?']],
    'erupsi' => ['Erupsi dan hujan abu', 'edu-erupsi-masker.webp', 'Maskot Agra memakai masker dan pelindung mata saat hujan abu', 'Pakai masker, tutup rumah, ikuti radius resmi.', 'Panduan Mitigasi PVMBG',
        ['Ketahui status gunung dan jalur evakuasi.', 'Siapkan masker dan kacamata pelindung.', 'Siapkan penutup tandon air.'],
        ['Ikuti radius dan perintah evakuasi resmi.', 'Tetap di dalam, tutup pintu, jendela, dan tandon air.', 'Di luar, pakai masker dan pelindung mata.'],
        ['Tunggu pengumuman resmi sebelum kembali.', 'Bersihkan abu tebal di atap dengan hati-hati, jangan disiram deras.', 'Waspadai lahar saat hujan.'],
        ['simulasi', ['jenis' => 'abu'], 'Ke mana abu akan terbang hari ini?']],
    'lahar' => ['Lahar hujan', 'edu-lahar-sungai.webp', 'Maskot Agra menjauhi sungai yang berhulu di gunung api', 'Jauhi sungai berhulu gunung saat hujan.', 'Panduan Mitigasi PVMBG dan BNPB',
        ['Kenali sungai yang berhulu di gunung api.', 'Tentukan jalur ke tempat tinggi.', 'Pantau hujan di daerah hulu.'],
        ['Segera naik menjauhi bantaran sungai.', 'Jangan melintasi jembatan rendah atau sungai.', 'Gemuruh dari hulu berarti segera pergi.'],
        ['Tunggu pernyataan aman dari petugas.', 'Jauhi endapan yang masih panas atau lunak.', 'Laporkan jembatan atau jalan rusak.'],
        ['simulasi', ['jenis' => 'lahar'], 'Lembah mana yang dilewati lahar?']],
    'longsor' => ['Tanah longsor', 'edu-longsor-lereng.webp', 'Maskot Agra mengenali retakan lereng dan menjauh', 'Lihat retakan, segera menjauh dari lereng.', 'Panduan Gerakan Tanah PVMBG',
        ['Perhatikan retakan, pohon atau tiang yang miring.', 'Jaga saluran air tetap lancar.', 'Jangan menggali kaki lereng.'],
        ['Saat hujan lama, menjauh dari lereng.', 'Lari ke samping dari arah longsoran, menuju tempat stabil.', 'Ajak tetangga dan hubungi BPBD.'],
        ['Jangan mendekati area longsor, bisa susulan.', 'Laporkan orang hilang ke petugas.', 'Kembali hanya setelah dinyatakan aman.'],
        ['home', [], 'Apakah lereng di sekitar rumahmu rawan?']],
];
