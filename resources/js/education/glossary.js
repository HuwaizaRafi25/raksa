import { el } from '../dashboard/api.js';

export const GLOSSARY_CATEGORIES = [
    { id: 'all', label: 'Semua Istilah' },
    { id: 'gunung_api', label: 'Gunung Api' },
    { id: 'gempa_tsunami', label: 'Gempa & Tsunami' },
    { id: 'gerakan_tanah', label: 'Gerakan Tanah' },
    { id: 'sistem_data', label: 'Laporan & Sistem' },
];

export const GLOSSARY_TERMS = [
    {
        id: 'tingkat-aktivitas',
        term: 'Level Aktivitas Gunung Api (I–IV)',
        category: 'gunung_api',
        definition: 'Empat tingkat resmi PVMBG untuk menggambarkan aktivitas gunung api: Level I (Normal), Level II (Waspada), Level III (Siaga), dan Level IV (Awas). Penetapan status hanya dilakukan secara resmi oleh PVMBG.',
        citizen_tip: 'Selalu rujuk radius bahaya dan rekomendasi resmi terbaru dari PVMBG serta arahan evakuasi BPBD setempat.',
        source: 'PVMBG – Badan Geologi, Kementerian ESDM',
    },
    {
        id: 'krb',
        term: 'KRB (Kawasan Rawan Bencana)',
        category: 'gunung_api',
        definition: 'Zona spasial resmi PVMBG yang memetakan area berpotensi terdampak bahaya gunung api (KRB I, II, dan III). KRB III merupakan kawasan paling berbahaya karena berpotensi dilanda awan panas, aliran lava, lontaran batu pijar, dan gas beracun.',
        citizen_tip: 'Periksa posisi rumah melalui Rapor 4 Bahaya untuk mengetahui apakah lokasi berada di dalam KRB resmi.',
        source: 'PVMBG – Badan Geologi, Kementerian ESDM',
    },
    {
        id: 'volcano-advisory',
        term: 'Zona Pemodelan Sementara (Advisory)',
        category: 'gunung_api',
        definition: 'Area prakiraan atau pemodelan bahaya sementara dari PVMBG (misalnya pemodelan potensi lahar atau rombakan lereng). Zona ini bukan KRB permanen, sehingga keterangan resminya harus dibaca secara utuh.',
        citizen_tip: 'Waspadai area sungai atau lembah yang tercakup dalam pemodelan sementara, terutama saat hujan lebat.',
        source: 'PVMBG – MAGMA Indonesia',
    },
    {
        id: 'apg',
        term: 'APG (Awan Panas Guguran)',
        category: 'gunung_api',
        definition: 'Luncuran cepat campuran gas panas, abu, dan batuan vulkanik bersuhu ratusan derajat Celsius yang meluncur menuruni lembah dan lereng gunung api akibat guguran kubah lava atau kolom letusan.',
        citizen_tip: 'Segera evakuasi keluar dari radius bahaya dan lembah sungai berhulu di puncak; jangan berhenti untuk merekam.',
        source: 'PVMBG – Badan Geologi, Kementerian ESDM',
    },
    {
        id: 'lahar-hujan',
        term: 'Lahar Hujan (Lahar Dingin)',
        category: 'gunung_api',
        definition: 'Aliran banjir lumpur pekat bercampur pasir dan bongkah batuan vulkanik yang dipicu oleh hujan lebat di puncak atau lereng atas gunung api dan mengalir deras mengikuti alur sungai.',
        citizen_tip: 'Jauhi bantaran sungai dan jembatan yang berhulu di puncak gunung saat terjadi hujan deras di kawasan puncak, meskipun di hilir tidak hujan.',
        source: 'PVMBG & BNPB',
    },
    {
        id: 'freatik',
        term: 'Erupsi Freatik',
        category: 'gunung_api',
        definition: 'Letusan yang terjadi ketika air tanah atau air permukaan bersentuhan dengan batuan panas/magma di bawah permukaan sehingga berubah cepat menjadi uap bertekanan tinggi dan menyemburkan abu serta material lama.',
        citizen_tip: 'Karena dapat terjadi tiba-tiba, patuhi batas radius aman kawah meskipun gunung berstatus Waspada.',
        source: 'PVMBG – Badan Geologi, Kementerian ESDM',
    },
    {
        id: 'var',
        term: 'VAR (Volcano Activity Report)',
        category: 'sistem_data',
        definition: 'Laporan aktivitas gunung api berkala dari pos pengamatan PVMBG berisi hasil pengamatan visual, klimatologi, kegempaan, tingkat aktivitas, dan rekomendasi keselamatan resmi.',
        citizen_tip: 'Gunakan bagian Rekomendasi pada VAR untuk mengetahui jarak aman terbaru dari kawah.',
        source: 'PVMBG – MAGMA Indonesia',
    },
    {
        id: 'ven',
        term: 'VEN (Volcano Eruption Notice)',
        category: 'sistem_data',
        definition: 'Informasi cepat kejadian letusan individu gunung api yang diterbitkan PVMBG, memuat waktu letusan, tinggi kolom abu teramati, arah sebaran abu, serta rekomendasi resmi.',
        citizen_tip: 'Siapkan masker dan kacamata pelindung bila wilayah Anda berada searah dengan arah angin sebaran abu.',
        source: 'PVMBG – MAGMA Indonesia',
    },
    {
        id: 'vona',
        term: 'VONA (Volcano Observatory Notice for Aviation)',
        category: 'sistem_data',
        definition: 'Peringatan resmi terkait abu vulkanik untuk keselamatan penerbangan dengan kode warna GREEN, YELLOW, ORANGE, dan RED.',
        citizen_tip: 'Kode warna VONA adalah peringatan penerbangan; status gunung api untuk masyarakat di darat tetap mengikuti Level I–IV PVMBG.',
        source: 'PVMBG & ICAO',
    },
    {
        id: 'helicorder-scnl',
        term: 'Helicorder & SCNL',
        category: 'sistem_data',
        definition: 'Helicorder adalah tampilan rekaman drum seismograf getaran gunung api. SCNL adalah kode identitas sensor (Station, Channel, Network, Location).',
        citizen_tip: 'Pembacaan tren kegempaan pada helicorder memerlukan keahlian vulkanolog; ikuti ringkasan dan status resmi PVMBG.',
        source: 'PVMBG – MAGMA Indonesia',
    },
    {
        id: 'zkgt',
        term: 'ZKGT (Zona Kerentanan Gerakan Tanah)',
        category: 'gerakan_tanah',
        definition: 'Peta resmi PVMBG yang mengelompokkan tingkat kerentanan suatu wilayah terhadap longsor/gerakan tanah: Sangat Rendah, Rendah, Menengah, dan Tinggi.',
        citizen_tip: 'Bila tinggal di zona Menengah atau Tinggi, pantau kemunculan retakan tanah, pohon miring, atau mata air keruh saat hujan berhari-hari.',
        source: 'PVMBG – Badan Geologi, Kementerian ESDM',
    },
    {
        id: 'hiposenter-episenter',
        term: 'Hiposenter & Episenter',
        category: 'gempa_tsunami',
        definition: 'Hiposenter adalah titik pusat pelepasan energi gempa di dalam kedalaman bumi (km). Episenter adalah proyeksi titik tersebut tepat di permukaan bumi.',
        citizen_tip: 'Gempa dangkal dekat daratan sering terasa lebih kuat dibandingkan gempa dalam dengan magnitudo yang sama.',
        source: 'BMKG & PVMBG',
    },
    {
        id: 'mmi',
        term: 'Skala MMI (Modified Mercalli Intensity)',
        category: 'gempa_tsunami',
        definition: 'Skala I sampai XII untuk mengukur tingkat guncangan gempa yang dirasakan manusia dan dampaknya pada bangunan di suatu lokasi.',
        citizen_tip: 'Saat guncangan terasa kuat (sulit berdiri, barang berjatuhan), segera lakukan Berlindung–Tutupi–Bertahan di tempat aman.',
        source: 'BMKG',
    },
    {
        id: 'cap',
        term: 'CAP v1.2 (Common Alerting Protocol)',
        category: 'sistem_data',
        definition: 'Format pertukaran pesan peringatan darurat standar internasional (OASIS / ITU-T X.1303) berbasis XML yang dapat memuat poligon resmi area terdampak.',
        citizen_tip: 'Poligon CAP dari MAGMA digunakan sebagai acuan zona bahaya resmi pada peta RAKSA.',
        source: 'OASIS / ITU-T & MAGMA Indonesia',
    },
];

export function createGlossaryController(root, speech) {
    const searchInput = root.querySelector('[data-edu-glossary-search]');
    const catWrap = root.querySelector('[data-edu-glossary-categories]');
    const listWrap = root.querySelector('[data-edu-glossary-list]');
    const detailWrap = root.querySelector('[data-edu-glossary-detail]');
    const countEl = root.querySelector('[data-edu-glossary-count]');

    let activeCategory = 'all';
    let query = '';
    let selectedId = GLOSSARY_TERMS[0].id;
    let activeSpeakBtn = null;

    function getFilteredTerms() {
        const q = query.trim().toLowerCase();
        return GLOSSARY_TERMS.filter((item) => {
            if (activeCategory !== 'all' && item.category !== activeCategory) return false;
            if (!q) return true;
            return `${item.term} ${item.definition} ${item.citizen_tip}`.toLowerCase().includes(q);
        });
    }

    function renderCategories() {
        if (!catWrap) return;
        catWrap.replaceChildren();
        for (const cat of GLOSSARY_CATEGORIES) {
            const btn = el('button', cat.label, 'raksa-edu-chip');
            btn.type = 'button';
            btn.setAttribute('aria-pressed', String(cat.id === activeCategory));
            btn.addEventListener('click', () => {
                activeCategory = cat.id;
                renderCategories();
                renderList();
            });
            catWrap.append(btn);
        }
    }

    function renderDetail(term) {
        if (!detailWrap) return;
        detailWrap.replaceChildren();
        activeSpeakBtn = null;

        if (!term) {
            const empty = el('div', undefined, 'raksa-empty-state');
            empty.append(el('p', 'Pilih istilah di samping untuk membaca definisi lengkapnya.', 'text-sm'));
            detailWrap.append(empty);
            return;
        }

        const box = el('article', undefined, 'raksa-edu-detail-box');
        const categoryMeta = GLOSSARY_CATEGORIES.find((c) => c.id === term.category);

        box.append(
            el('span', `Kategori: ${categoryMeta ? categoryMeta.label : term.category}`, 'raksa-source-label'),
            el('h3', term.term, 'text-lg font-bold'),
            el('p', term.definition, 'text-sm'),
        );

        const tipWrap = el('div', undefined, 'rounded-raksa-md border border-border-default bg-surface p-3 flex flex-col gap-1');
        tipWrap.append(
            el('h4', 'Makna Praktis untuk Warga', 'text-sm font-semibold'),
            el('p', term.citizen_tip, 'text-sm')
        );
        box.append(tipWrap);

        const actions = el('div', undefined, 'flex flex-wrap gap-2');
        const speakId = `glossary:${term.id}`;
        const speakBtn = el(
            'button',
            speech.isSpeaking() && speech.getActiveId() === speakId ? 'Hentikan Suara' : 'Bacakan Istilah Ini',
            'raksa-btn raksa-btn-secondary text-sm'
        );
        speakBtn.type = 'button';
        speakBtn.disabled = !speech.supported;
        speakBtn.dataset.speechId = speakId;
        speakBtn.addEventListener('click', () => {
            if (speech.isSpeaking() && speech.getActiveId() === speakId) {
                speech.stop();
            } else {
                speech.speak(`${term.term}. ${term.definition} Panduan untuk warga: ${term.citizen_tip}`, speakId);
            }
        });
        activeSpeakBtn = speakBtn;
        actions.append(speakBtn);

        box.append(
            actions,
            el('p', `Referensi istilah: ${term.source}`, 'text-xs text-text-secondary')
        );
        detailWrap.append(box);
    }

    function renderList() {
        if (!listWrap) return;
        const items = getFilteredTerms();
        listWrap.replaceChildren();

        if (countEl) {
            countEl.textContent = `${items.length} dari ${GLOSSARY_TERMS.length} istilah`;
        }

        if (!items.length) {
            const empty = el('div', undefined, 'raksa-empty-state w-full');
            empty.append(el('p', 'Tidak ada istilah yang cocok dengan kata kunci pencarian.', 'text-sm'));
            listWrap.append(empty);
            renderDetail(null);
            return;
        }

        const currentSelected = items.find((item) => item.id === selectedId) || items[0];
        selectedId = currentSelected.id;

        for (const item of items) {
            const btn = el('button', item.term, 'raksa-edu-term-btn');
            btn.type = 'button';
            btn.setAttribute('aria-pressed', String(item.id === selectedId));
            btn.addEventListener('click', () => {
                selectedId = item.id;
                renderList();
            });
            listWrap.append(btn);
        }

        renderDetail(currentSelected);
    }

    const unsubscribe = speech.subscribe(({ speaking, activeId }) => {
        if (!activeSpeakBtn) return;
        const isThis = speaking && activeId === activeSpeakBtn.dataset.speechId;
        activeSpeakBtn.textContent = isThis ? 'Hentikan Suara' : 'Bacakan Istilah Ini';
    });

    function bindEvents(signal) {
        searchInput?.addEventListener('input', () => {
            query = searchInput.value;
            renderList();
        }, { signal });
    }

    renderCategories();
    renderList();

    return {
        bindEvents,
        destroy() {
            unsubscribe();
        },
    };
}