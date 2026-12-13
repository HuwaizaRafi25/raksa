<?php

// Permen ESDM 15/2011, Lampiran I, bab III.A.2, III.A.4, dan III.A.5. Kalimat dikutip apa adanya; jangan diubah tanpa melihat sumbernya.
return [
    'source' => 'Permen ESDM Nomor 15 Tahun 2011 tentang Pedoman Mitigasi Bencana Gunungapi',
    'url' => 'https://jdih.esdm.go.id/storage/document/permen%20ESDM%2015%202011.pdf',

    'levels' => [
        1 => ['Normal', 'Berdasarkan hasil pengamatan secara visual dan/atau instrumental dapat teramati fluktuasi, tetapi tidak memperlihatkan peningkatan kegiatan berdasarkan karakteristik masing-masing gunungapi. Ancaman bahaya berupa gas beracun dapat terjadi di pusat erupsi berdasarkan karakteristik masing-masing gunungapi.'],
        2 => ['Waspada', 'Berdasarkan hasil pengamatan secara visual dan/atau instrumental mulai teramati atau terekam gejala peningkatan aktivitas gunungapi. Pada beberapa gunungapi dapat terjadi erupsi, tetapi hanya menimbulkan ancaman bahaya di sekitar pusat erupsi berdasarkan karakteristik masing-masing gunungapi.'],
        3 => ['Siaga', 'Berdasarkan hasil pengamatan secara visual dan/atau instrumental teramati peningkatan kegiatan yang semakin nyata atau dapat berupa erupsi yang mengancam daerah sekitar pusat erupsi, tetapi tidak mengancam pemukiman di sekitar gunungapi berdasarkan karakteristik masing-masing gunungapi.'],
        4 => ['Awas', 'Berdasarkan hasil pengamatan secara visual dan/atau instrumental teramati peningkatan kegiatan yang semakin nyata atau dapat berupa erupsi yang mengancam pemukiman di sekitar gunungapi berdasarkan karakteristik masing-masing gunungapi.'],
    ],

    'zones' => [
        3 => ['KRB III', 'Kawasan yang sangat berpotensi terlanda awan panas, aliran lava, guguran lava, lontaran batu pijar, dan/atau gas beracun.'],
        2 => ['KRB II', 'Kawasan yang berpotensi terlanda awan panas, aliran lava, lontaran batu pijar, guguran lava, hujan abu lebat, hujan lumpur panas, aliran lahar, dan/atau gas beracun.'],
        1 => ['KRB I', 'Kawasan yang berpotensi terlanda lahar, tertimpa material jatuhan berupa hujan abu, dan/atau air dengan keasaman tinggi. Apabila letusan membesar, kawasan ini berpotensi terlanda perluasan awan panas dan tertimpa material jatuhan berupa hujan abu lebat, serta lontaran batu pijar.'],
    ],

    // [KRB][tingkat aktivitas] => yang dilakukan warga.
    'actions' => [
        1 => [
            1 => 'Masyarakat dapat melakukan kegiatan sehari-hari.',
            2 => 'Masyarakat masih dapat melakukan kegiatannya dengan meningkatkan kewaspadaan.',
            3 => 'Masyarakat meningkatkan kewaspadaan dengan tidak melakukan aktivitas di sekitar lembah sungai yang berhulu di daerah puncak.',
            4 => 'Masyarakat segera mengungsi berdasarkan perintah dari pemerintah daerah setempat sesuai rekomendasi teknis dari Kementerian Energi dan Sumber Daya Mineral.',
        ],
        2 => [
            1 => 'Masyarakat dapat melakukan kegiatan sehari-hari.',
            2 => 'Masyarakat masih dapat melakukan kegiatannya dengan meningkatkan kewaspadaan terhadap ancaman bahaya.',
            3 => 'Masyarakat mulai menyiapkan diri untuk mengungsi sambil menunggu perintah dari pemerintah daerah sesuai rekomendasi teknis dari Kementerian Energi dan Sumber Daya Mineral.',
            4 => 'Masyarakat segera mengungsi berdasarkan perintah dari pemerintah daerah sesuai rekomendasi teknis dari Kementerian Energi dan Sumber Daya Mineral.',
        ],
        3 => [
            1 => 'Masyarakat dapat melakukan kegiatan sehari-hari dengan tetap mematuhi ketentuan peraturan dari pemerintah daerah setempat sesuai rekomendasi teknis dari Kementerian Energi dan Sumber Daya Mineral.',
            2 => 'Masyarakat direkomendasikan tidak melakukan aktivitas di sekitar kawah.',
            3 => 'Masyarakat tidak diperbolehkan melakukan aktivitas dan mulai menyiapkan diri untuk mengungsi.',
            4 => 'Masyarakat tidak diperbolehkan melakukan aktivitas dan segera mengungsi.',
        ],
    ],
];
