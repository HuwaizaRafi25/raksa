<?php

// Istilah resmi: nama, arti, gunanya bagi warga, sumber. Dipakai halaman Panduan dan Cek kabar.
return [
    'Gunung api' => [
        ['Tingkat aktivitas I sampai IV', 'Empat tingkat resmi PVMBG: I Normal, II Waspada, III Siaga, IV Awas. Hanya PVMBG yang boleh menetapkannya.', 'Baca juga radius bahaya dan rekomendasi terbarunya, lalu ikuti arahan evakuasi BPBD setempat.', 'PVMBG'],
        ['Kawasan Rawan Bencana (KRB)', 'Peta resmi PVMBG tentang daerah yang bisa terdampak letusan. KRB III sangat berpotensi dilanda awan panas, lava, batu pijar, dan gas beracun. KRB II berpotensi dilanda bahaya itu juga, ditambah hujan abu lebat dan lahar. KRB I berpotensi dilanda lahar dan hujan abu.', 'Cari desamu di halaman Peta untuk melihat apakah tercatat di dalam KRB.', 'Permen ESDM 15/2011'],
        ['Tipe A, B, dan C', 'Pengelompokan gunung api aktif menurut catatan letusannya. Tipe A tercatat meletus sejak tahun 1600. Tipe B punya catatan letusan sebelum 1600. Tipe C tidak punya catatan letusan, tetapi masih mengeluarkan gas.', 'Tipe menceritakan masa lalu. Untuk keadaan hari ini, lihat tingkat aktivitasnya.', 'Badan Geologi'],
        ['Pemodelan sementara', 'Perkiraan daerah bahaya yang dibuat PVMBG untuk keadaan tertentu, misalnya potensi lahar. Ini bukan KRB tetap.', 'Waspadai sungai atau lembah yang tercakup, terutama saat hujan lebat.', 'MAGMA Indonesia'],
        ['Awan panas guguran (APG)', 'Campuran gas panas, abu, dan batu bersuhu ratusan derajat Celsius yang meluncur cepat menuruni lembah dan lereng gunung.', 'Segera keluar dari radius bahaya dan lembah sungai yang berhulu di puncak. Jangan berhenti untuk merekam.', 'PVMBG'],
        ['Lahar hujan', 'Banjir lumpur pekat bercampur pasir dan batu gunung, dipicu hujan lebat di puncak, mengalir deras mengikuti sungai.', 'Jauhi sungai dan jembatan yang berhulu di gunung saat puncaknya hujan deras, meskipun di tempatmu tidak hujan.', 'PVMBG dan BNPB'],
        ['Letusan freatik', 'Letusan uap. Air bertemu batuan panas, berubah cepat menjadi uap bertekanan tinggi, lalu menyemburkan abu dan material lama.', 'Bisa terjadi tiba-tiba. Patuhi jarak aman kawah walau gunung berstatus Waspada.', 'PVMBG'],
    ],
    'Gempa dan tsunami' => [
        ['Pusat gempa: hiposenter dan episenter', 'Hiposenter adalah titik asal gempa di dalam bumi. Episenter adalah titik di permukaan tepat di atasnya.', 'Gempa dangkal dekat daratan sering terasa lebih kuat daripada gempa dalam dengan magnitudo sama.', 'BMKG dan PVMBG'],
        ['Skala MMI', 'Ukuran I sampai XII untuk kuatnya guncangan yang dirasakan orang dan dampaknya pada bangunan di satu tempat.', 'Saat guncangan kuat, segera berlindung, lindungi kepala, dan bertahan di tempat aman.', 'BMKG'],
    ],
    'Gerakan tanah' => [
        ['Zona Kerentanan Gerakan Tanah (ZKGT)', 'Peta resmi PVMBG tentang kerentanan longsor: sangat rendah, rendah, menengah, dan tinggi.', 'Di zona menengah atau tinggi, perhatikan retakan tanah, pohon miring, atau mata air keruh saat hujan berhari-hari.', 'PVMBG'],
    ],
    'Laporan resmi' => [
        ['VAR, laporan aktivitas gunung', 'Laporan berkala dari pos pengamatan: hasil pengamatan, kegempaan, tingkat aktivitas, dan rekomendasi keselamatan.', 'Bagian rekomendasi memuat jarak aman terbaru dari kawah.', 'MAGMA Indonesia'],
        ['VEN, laporan letusan', 'Kabar cepat satu letusan: waktu, tinggi abu yang teramati, arah abu, dan rekomendasi.', 'Siapkan masker dan pelindung mata bila tempatmu searah dengan sebaran abu.', 'MAGMA Indonesia'],
        ['VONA, peringatan abu untuk penerbangan', 'Peringatan abu gunung untuk pesawat dengan kode hijau, kuning, oranye, dan merah.', 'Kode warna ini untuk penerbangan. Untuk warga di darat, pegangannya tetap tingkat I sampai IV.', 'PVMBG dan ICAO'],
        ['Seismogram', 'Rekaman getaran tanah di sekitar gunung.', 'Membacanya butuh ahli gunung api. Ikuti ringkasan dan status resmi PVMBG.', 'MAGMA Indonesia'],
        ['CAP, format pesan peringatan', 'Bentuk baku internasional untuk bertukar pesan peringatan darurat, bisa memuat batas daerah terdampak.', 'Daerah bahaya resmi di peta RAKSA berasal dari pesan ini.', 'OASIS, ITU, dan MAGMA Indonesia'],
    ],
];
