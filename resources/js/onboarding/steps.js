function isElementVisible(el) {
    if (!el || !(el instanceof Element)) return false;
    if (el.hasAttribute('hidden') || el.getAttribute('aria-hidden') === 'true') return false;
    const style = window.getComputedStyle(el);
    if (style.display === 'none' || style.visibility === 'hidden' || Number(style.opacity) === 0) {
        return false;
    }
    const rect = el.getBoundingClientRect();
    return rect.width > 0 && rect.height > 0;
}

/**
 * Cari elemen pertama yang benar-benar ada dan terlihat dari daftar selector.
 */
function resolveVisibleTarget(selectors) {
    if (!selectors) return null;
    const list = Array.isArray(selectors) ? selectors : [selectors];
    for (const selector of list) {
        try {
            const node = document.querySelector(selector);
            if (isElementVisible(node)) return node;
        } catch {
            // Abaikan selector tidak valid.
        }
    }
    return null;
}

function detectPageContext() {
    if (document.querySelector('[data-raksa-fact-check]')) return 'fact-check';
    if (document.querySelector('[data-raksa-education]')) return 'education';
    if (document.querySelector('[data-raksa-passport]')) return 'passport';
    if (document.getElementById('raksa-map')) return 'home';
    return 'general';
}

function getActiveMode() {
    return document.documentElement.dataset.mode === 'pakar' ? 'pakar' : 'warga';
}

function buildStepDefinitions(page, mode) {
    const modeName = mode === 'pakar' ? 'Mode Pakar' : 'Mode Warga';

    const commonIntro = {
        popover: {
            title: `Panduan Cepat RAKSA (${modeName})`,
            description: 'Tur singkat ini membantu Anda mengenali fitur utama pada halaman yang sedang dibuka. Anda dapat menutup panduan kapan saja dengan tombol Tutup atau tombol Esc pada keyboard.',
        },
    };

    const commonGlobal = [
        {
            selectors: ['.raksa-nav'],
            popover: {
                title: 'Navigasi Utama 4 Halaman',
                description: 'Berpindah dengan cepat antara Beranda Peta & Rapor, Paspor Siaga Saku (lokal), Ruang Cek Fakta PVMBG, dan Pusat Edukasi tanpa perlu login.',
                side: 'bottom',
                align: 'start',
            },
        },
        {
            selectors: ['.raksa-mode-switch'],
            popover: {
                title: 'Saklar Mode Warga dan Mode Pakar',
                description: 'Mode Warga menampilkan panduan praktis penyelamatan diri, sedangkan Mode Pakar menampilkan analisis teknis spasial, kegempaan, dan ekspor laporan. Pilihan mode tidak mengubah tema warna Anda.',
                side: 'bottom',
                align: 'center',
            },
        },
    ];

    const pageStepsMap = {
        home: [
            {
                selectors: ['#raksa-map', '.raksa-map-panel'],
                popover: {
                    title: 'Peta Interaktif 3D Kebencanaan',
                    description: mode === 'pakar'
                        ? 'Pantau titik gunung api, gempa, gerakan tanah, zona resmi CAP/WMS PVMBG, dan estimasi sektor abu pendukung RAKSA dalam satu tampilan spasial.'
                        : 'Ketuk lokasi atau objek gunung api, gempa, dan longsor pada peta untuk melihat status resmi PVMBG dan penjelasan keselamatan.',
                    side: 'bottom',
                    align: 'center',
                },
            },
            {
                selectors: ['.raksa-inspector-panel'],
                popover: {
                    title: mode === 'pakar' ? 'Panel Inspektor & Rapor Teknis' : 'Rapor 4 Bahaya Lokasi Anda',
                    description: mode === 'pakar'
                        ? 'Periksa detail VAR, rekaman visual/helicorder, laporan situasi (SitRep/CAP), serta pemisahan tegas antara status resmi PVMBG dan analisis pendukung lokal RAKSA.'
                        : 'Cari desa Kemendagri atau gunakan koordinat untuk memeriksa status resmi KRB gunung api, longsor, gempa, tsunami, serta indeks kewaspadaan hujan-lereng.',
                    side: 'left',
                    align: 'start',
                },
            },
        ],
        passport: [
            {
                selectors: ['[data-raksa-passport]'],
                popover: {
                    title: 'Paspor Siaga Saku & Watchlist Lokal',
                    description: 'Data titik pantau keluarga, titik kumpul, dan kontak darurat disimpan lokal di perangkat Anda (IndexedDB), dapat dicetak ke PDF, serta dibagikan lewat QR ke aplikasi Android RAKSA Sentinel.',
                    side: 'top',
                    align: 'start',
                },
            },
        ],
        'fact-check': [
            {
                selectors: ['[data-fc-freshness]'],
                popover: {
                    title: 'Status Kesegaran Data Resmi',
                    description: 'Indikator ini selalu menunjukkan secara jujur apakah data sedang mutakhir (LIVE), berasal dari cache cadangan, atau kedaluwarsa.',
                    side: 'bottom',
                    align: 'start',
                },
            },
            {
                selectors: ['[data-tour-target="fact-check-feed"]'],
                popover: {
                    title: 'Klarifikasi & Siaran Pers PVMBG',
                    description: 'Gunakan kotak pencarian dan filter kategori untuk memeriksa klarifikasi hoaks resmi dan siaran pers langsung dari MAGMA Indonesia, PVMBG.',
                    side: 'right',
                    align: 'start',
                },
            },
            {
                selectors: ['[data-tour-target="fact-check-visual"]'],
                popover: {
                    title: 'Verifikasi Visual Kamera Pos & Helicorder',
                    description: 'Bandingkan kabar beredar dengan kamera pos resmi dan rekaman seismograf. Perhatikan selalu stempel waktu tangkapan gambar.',
                    side: 'left',
                    align: 'start',
                },
            },
        ],
        education: [
            {
                selectors: ['[data-tour-target="edu-guides"]'],
                popover: {
                    title: '6 Panduan Cepat Kesiapsiagaan',
                    description: 'Pelajari langkah penyelamatan inti untuk gempa bumi, hujan abu, lahar hujan, longsor, tsunami, dan isi Tas Siaga 72 Jam — lengkap dengan tombol pembacaan suara bahasa Indonesia.',
                    side: 'bottom',
                    align: 'start',
                },
            },
            {
                selectors: ['[data-tour-target="edu-glossary"]'],
                popover: {
                    title: 'Kamus Geologi Klik-Langsung',
                    description: 'Cari dan klik istilah resmi seperti KRB, APG, VAR, VONA, atau ZKGT untuk memahami arti dan maknanya bagi keselamatan warga.',
                    side: 'top',
                    align: 'start',
                },
            },
            {
                selectors: ['[data-tour-target="edu-quiz"]'],
                popover: {
                    title: 'Latihan Keputusan 60 Detik',
                    description: 'Uji kesiapsiagaan melalui 5 skenario edukatif (bukan kejadian aktual). Tersedia tombol Jeda dan Mode Tanpa Batas Waktu agar ramah untuk semua pengguna.',
                    side: 'top',
                    align: 'start',
                },
            },
        ],
        general: [],
    };

    const closingStep = {
        selectors: ['.raksa-footer'],
        popover: {
            title: 'Sumber Resmi & Atribusi',
            description: 'RAKSA menggunakan data resmi MAGMA Indonesia (PVMBG) beserta pelengkap BMKG & Open-Meteo, dan bukan merupakan kanal peringatan resmi PVMBG. Anda dapat memutar ulang panduan ini kapan saja.',
            side: 'top',
            align: 'center',
        },
    };

    return [commonIntro, ...commonGlobal, ...(pageStepsMap[page] || []), closingStep];
}

/**
 * Menghasilkan daftar langkah Driver.js yang seluruh target DOM-nya valid & terlihat.
 */
export function getContextualTourSteps() {
    const page = detectPageContext();
    const mode = getActiveMode();
    const candidates = buildStepDefinitions(page, mode);
    const resolved = [];

    for (const step of candidates) {
        if (!step.selectors) {
            resolved.push({ popover: step.popover });
            continue;
        }
        const element = resolveVisibleTarget(step.selectors);
        if (element) {
            resolved.push({ element, popover: step.popover });
        }
    }

    return resolved;
}