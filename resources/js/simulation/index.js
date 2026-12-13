import { Basemap, maplibregl, motion } from '../maps/basemap.js';
import { mountControls, strip } from '../maps/controls.js';
import { mountShell } from '../maps/shell.js';
import { HazardLayers } from '../maps/hazards.js';
import { el, request, validLocation } from '../dashboard/api.js';
import { createCompute } from './compute.js';
import { eruptionsOf, linkedEruption, reportedQuake, reportedSeconds } from './reports.js';
import { ash, lahar, quake, tsunami } from './sims.js';

const RUN = { abu: ash, lahar, tsunami, gempa: quake };
const FAILED = { angin: 'Prakiraan angin sedang tidak tersedia. Coba lagi nanti.', darat: 'Pusat gempa harus di laut. Pindahkan titiknya di peta.', alur: 'Jalur tidak bisa dihitung untuk gunung ini.' };

export async function startSimulation(root) {
    const $ = selector => root.querySelector(selector), all = selector => [...root.querySelectorAll(selector)];
    const query = new URLSearchParams(window.location.search), compute = createCompute();
    const shell = mountShell(root), base = new Basemap($('#raksa-sim-map'), { padding: () => { const side = shell.padding(); return { ...side, bottom: side.bottom + 116 }; } }), { map } = base, controls = mountControls(root, base);
    const state = { kind: RUN[query.get('jenis')] ? query.get('jenis') : 'abu', volcanoes: [], cities: [], source: null, view: null, frame: 0, timer: 0, run: null, picking: false, free: query.get('mode') === 'bebas', eruptions: { seen: [], unseen: 0 }, missed: false, back: {} };
    const volcanoInput = $('#sim-volcano'), magnitude = $('#sim-magnitude'), slider = $('#sim-time'), status = $('[data-sim-status]'), notice = $('[data-map-notice]');
    const say = text => { status.textContent = text; };
    let layers, epicentre;

    /* ---------- Data awal ---------- */
    const ready = new Promise(resolve => map.once('load', resolve));
    const [volcanoes, cities, events] = await Promise.allSettled([request('volcanoes'), fetch('/data/kota.json').then(r => r.json()), request('events', { params: { days: 30 } })]);
    if (cities.status === 'fulfilled') state.cities = cities.value.map(([name, lat, lon]) => ({ name, lat, lon }));
    if (volcanoes.status === 'fulfilled') state.volcanoes = volcanoes.value.data.items;
    const reports = events.status === 'fulfilled' ? events.value.data.items : [];

    const option = (value, text) => { const node = el('option', text); node.value = value; return node; };
    // Gunung yang sedang aktif di atas, supaya pilihan pertama adalah yang paling relevan.
    const active = state.volcanoes.filter(v => v.activity_level >= 2).sort((a, b) => b.activity_level - a.activity_level), others = state.volcanoes.filter(v => !active.includes(v));
    for (const [label, items] of [['Sedang aktif', active], ['Gunung lain', others]]) if (items.length) { const group = el('optgroup'); group.label = label; group.append(...items.map(v => option(v.code, v.name))); volcanoInput.append(group); }
    // Tanpa pilihan di tautan, mulai dari gunung dengan letusan terukur paling baru.
    for (const code of [reports.find(event => event.type === 'letusan' && event.ash_height_m > 0)?.volcano_code, query.get('gunung')]) if (state.volcanoes.some(v => v.code === code)) volcanoInput.value = code;

    const quakes = reports.filter(event => event.type === 'gempa' && event.lat !== null && event.magnitude !== null), warned = quakes.filter(event => event.tsunami_potential);
    const quakeOption = event => option([event.lat, event.lon, event.magnitude, event.depth_km ?? 10].join(','), `M ${event.magnitude.toLocaleString('id-ID', { minimumFractionDigits: 1 })}, ${event.place ?? 'lokasi tidak disebut'}`);
    const groups = { gempa: $('[data-recent-quakes]'), tsunami: $('[data-recent-tsunami]') };
    // Utamakan gempa M 4 ke atas. Bila tidak ada, laporan terbaru tetap didahulukan daripada contoh kejadian lama.
    const strong = quakes.filter(event => event.magnitude >= 4);
    groups.gempa.append(...(strong.length ? strong : quakes.filter(event => event.magnitude >= 3)).slice(0, 10).map(quakeOption)); groups.tsunami.append(...warned.slice(0, 5).map(quakeOption));
    for (const group of Object.values(groups)) group.hidden = !group.children.length;
    // Browser mempertahankan pilihan pertamanya (contoh kejadian lama), jadi laporan terbaru dipilih di sini.
    for (const [id, group] of [['#sim-quake', groups.gempa], ['#sim-sea', groups.tsunami]]) if (group.children.length) $(id).value = group.children[0].value;

    /* ---------- Masukan ---------- */
    const parse = value => { const [lat, lon, m, d] = value.split(',').map(Number); return { lat, lon, magnitude: m, depthKm: d }; };
    const sourceSelect = () => $(state.kind === 'tsunami' ? '#sim-sea' : '#sim-quake');
    /** Laporan resmi yang dipakai simulasi ini. null = pengandaian. */
    function reportNow() {
        if (state.free || state.kind === 'lahar') return null;
        if (state.kind === 'abu') return state.eruptions.seen.find(event => event.id === $('#sim-eruption').value) ?? null;
        return reportedQuake(state.kind === 'tsunami' ? warned : quakes, state.source);
    }
    function setSource(source, custom = false) {
        state.source = source;
        const select = sourceSelect(), own = select.querySelector('[data-custom]'), report = custom ? reportNow() : null;
        if (report) {
            const node = quakeOption(report), known = [...select.options].find(o => o.value === node.value);
            if (!known) { groups[state.kind].append(node); groups[state.kind].hidden = false; }
            select.value = node.value;
        } else if (custom) { own.hidden = false; own.value = ''; select.value = ''; }
        select.dispatchEvent(new Event('segarkan'));
        magnitude.value = source.magnitude; showMagnitude();
    }
    const showMagnitude = () => { $('[data-magnitude]').textContent = Number(magnitude.value).toLocaleString('id-ID', { minimumFractionDigits: 1 }); };
    function loadEruptions(id = null) {
        state.eruptions = eruptionsOf(reports, volcanoInput.value);
        const { seen, unseen } = state.eruptions, select = $('#sim-eruption'), note = $('[data-unseen]');
        select.replaceChildren(...seen.map(event => option(event.id, `${event.published_wib}: ${event.ash_height_m.toLocaleString('id-ID')} m${event.ash_direction ? ` ke ${event.ash_direction.toLowerCase()}` : ''}`)));
        if (seen.some(event => event.id === id)) select.value = id;
        note.hidden = !unseen; note.textContent = `${unseen} letusan lain tidak bisa disimulasikan karena tinggi abunya tidak teramati.`;
        suggestHeight();
    }
    function suggestHeight() {
        // Nilai awal simulasi bebas = laporan terakhir yang menyebut tinggi; bila tidak ada, 3.000 m sebagai contoh.
        const last = state.eruptions.seen[0], select = $('#sim-height');
        select.querySelector('[data-reported]')?.remove();
        if (last) { const node = option(last.ash_height_m, `${last.ash_height_m.toLocaleString('id-ID')} m, terakhir`); node.dataset.reported = ''; select.prepend(node); select.value = node.value; } else select.value = '3000';
    }

    const SOURCE = { abu: 'PVMBG', gempa: 'BMKG', tsunami: 'BMKG' };
    /** Penanda di panel dan di peta: dari laporan resmi, atau pengandaian. */
    function showMode(report) {
        const { kind } = state, name = state.volcanoes.find(v => v.code === volcanoInput.value)?.name, available = kind === 'abu' ? state.eruptions.seen.length > 0 : kind !== 'lahar' && (kind === 'tsunami' ? warned : quakes).length > 0;
        const loaded = events.status === 'fulfilled', real = report !== null;
        const none = !loaded ? 'Laporan resmi gagal dimuat.' : kind === 'abu' ? `Belum ada laporan letusan Gunung ${name} dengan tinggi abu yang teramati di data 30 hari RAKSA.` : kind === 'tsunami' ? 'Tidak ada gempa berpotensi tsunami di data laporan BMKG 30 hari RAKSA.' : 'Belum ada laporan gempa di data 30 hari RAKSA.';
        const [badge, title, text] = kind === 'lahar' ? ['Perkiraan jalur, bukan tanda lahar sedang turun', 'Bukan laporan kejadian.', 'Jalur dihitung dari bentuk lereng. Ini tidak berarti lahar sedang turun.']
            : real ? [`Dari laporan ${SOURCE[kind]}, ${report.published_wib}`, `Keadaan awal dari laporan ${SOURCE[kind]}, ${report.published_wib}.`, `Yang terjadi sesudahnya adalah perkiraan RAKSA.${kind === 'abu' && state.missed ? ' Laporan yang kamu buka tidak menyebut tinggi abu atau sudah lewat 30 hari, jadi yang tampil adalah letusan terukur terakhir.' : ''}`]
            : ['Simulasi bebas, bukan keadaan nyata saat ini', 'Simulasi bebas, bukan keadaan nyata saat ini.', `${available ? '' : `${none} `}Keadaannya pengandaian. Jangan disebarkan sebagai kabar.`];
        const onMap = $('[data-sim-mode]'), note = $('[data-mode-note]'), toggle = $('[data-mode-toggle]');
        onMap.textContent = badge; onMap.dataset.real = String(real);
        $('[data-mode-title]').textContent = title; $('[data-mode-text]').textContent = text; note.dataset.tone = real ? 'clear' : 'alert'; note.hidden = false;
        toggle.textContent = real ? 'Ubah sendiri (simulasi bebas)' : 'Kembali ke laporan resmi'; toggle.hidden = !real && !available;
        for (const node of all('[data-report-only]')) node.hidden = !node.dataset.for.split(' ').includes(kind) || !real;
        for (const node of all('[data-free-only]')) node.hidden = !node.dataset.for.split(' ').includes(kind) || real;
    }
    $('[data-mode-toggle]').addEventListener('click', () => {
        const real = reportNow() !== null; state.free = real; setPicking(false);
        if (!real && state.kind !== 'abu') setSource(parse(state.back[state.kind] ?? groups[state.kind].children[0]?.value ?? quakeOption(quakes[0]).value), true);
        run();
    });

    function selectKind(kind, focus = false) {
        state.kind = kind; setPicking(false);
        for (const tab of all('[data-sim]')) { const on = tab.dataset.sim === kind; tab.setAttribute('aria-selected', String(on)); tab.tabIndex = on ? 0 : -1; if (on && focus) tab.focus(); }
        for (const node of all('[data-for]')) node.hidden = !node.dataset.for.split(' ').includes(kind);
        $('#sim-form').setAttribute('aria-labelledby', `sim-tab-${kind}`);
        magnitude.min = kind === 'tsunami' ? 6.5 : 3;
        if (kind === 'abu') loadEruptions($('#sim-eruption').value);
        if (kind === 'tsunami' || kind === 'gempa') setSource(parse([...sourceSelect().options].find(o => o.selected && o.value)?.value ?? [...sourceSelect().options].find(o => o.value).value));
        run();
    }

    /* ---------- Jalankan ---------- */
    const playButton = $('[data-sim-play]');
    function stop() { cancelAnimationFrame(state.timer); state.timer = 0; playButton.setAttribute('aria-label', 'Putar'); playButton.dataset.playing = 'false'; }
    function show(frame) {
        const whole = Math.round(frame), fresh = whole !== Math.round(state.frame) || frame === 0;
        state.frame = frame; state.view.draw(frame);
        if (!fresh && $('[data-sim-time]').textContent) return;
        const text = state.view.label(whole); slider.value = whole; $('[data-sim-time]').textContent = text; slider.setAttribute('aria-valuetext', text);
    }
    function play() {
        if (state.timer) return stop();
        const end = state.view.frames - 1; let last = performance.now();
        if (state.frame >= end - 0.5) show(0);
        playButton.setAttribute('aria-label', 'Jeda'); playButton.dataset.playing = 'true';
        const tick = now => {
            const next = Math.min(end, state.frame + Math.min(0.1, (now - last) / 1000) * state.view.speed); last = now;
            show(next);
            if (next >= end) stop(); else state.timer = requestAnimationFrame(tick);
        };
        state.timer = requestAnimationFrame(tick);
    }
    async function run() {
        state.run?.abort(); const ctl = state.run = new AbortController();
        stop(); say('Menghitung…'); $('[data-sim-title]').textContent = ''; $('[data-sim-text]').textContent = '';
        for (const selector of ['[data-sim-player]', '[data-sim-card]', '[data-sim-table]']) $(selector).hidden = true;
        state.view?.remove(); state.view = null; state.frame = 0; $('[data-sim-time]').textContent = ''; epicentre?.remove(); epicentre = null;
        const { kind } = state, report = reportNow(), volcano = state.volcanoes.find(v => v.code === volcanoInput.value), seismic = kind === 'tsunami' || kind === 'gempa';
        if (!seismic && !volcano) { say('Daftar gunung api belum termuat. Muat ulang halaman.'); return; }
        const address = new URL(window.location.pathname, window.location.origin); address.searchParams.set('jenis', kind);
        if (!seismic) address.searchParams.set('gunung', volcano.code); else for (const [key, value] of [['lat', state.source.lat], ['lon', state.source.lon], ['m', state.source.magnitude], ['d', state.source.depthKm]]) address.searchParams.set(key, Math.round(value * 1000) / 1000);
        if (seismic && report) state.back[kind] = quakeOption(report).value;
        // Tautan yang dibagikan membawa keadaan yang sama, termasuk penandanya.
        if (kind === 'abu' && report) address.searchParams.set('laporan', report.id);
        if (kind !== 'lahar' && !report) address.searchParams.set('mode', 'bebas');
        if (kind === 'abu' && !report) { address.searchParams.set('tinggi', $('#sim-height').value); address.searchParams.set('lama', $('#sim-duration').value); }
        history.replaceState(null, '', address); showMode(report);
        try {
            await ready;
            // Gunung api hanya berarti untuk abu dan lahar.
            layers.show('gunung', !seismic);
            const view = await RUN[kind]({ map, compute, cities: state.cities, volcano, source: state.source, report, ashHeightM: kind === 'abu' && report ? report.ash_height_m : Number($('#sim-height').value), durationMin: kind === 'abu' && report ? (reportedSeconds(report) ?? 600) / 60 : Number($('#sim-duration').value), signal: ctl.signal });
            if (state.run !== ctl) { view.remove(); return; }
            state.view = view; say('');
            if (seismic) { const pin = el('span', undefined, 'map-epicentre'); epicentre = new maplibregl.Marker({ element: pin }).setLngLat([state.source.lon, state.source.lat]).addTo(map); }
            $('[data-sim-title]').textContent = view.title; $('[data-sim-text]').textContent = view.text;
            const table = $('[data-sim-table]'); table.hidden = !view.rows.length; table.caption.textContent = view.rowsTitle;
            table.tBodies[0].replaceChildren(...view.rows.map(([name, value]) => { const tr = el('tr'), th = el('th', name); th.scope = 'row'; tr.append(th, el('td', value)); return tr; }));
            $('[data-sim-card]').hidden = false; strip($('[data-sim-strip]'), view.key.map(([color]) => color)); $('[data-sim-key]').replaceChildren(...view.key.map(([color, text]) => { const li = el('li'), swatch = el('i'); swatch.style.background = color; li.append(swatch, el('span', text)); return li; }));
            slider.max = view.frames - 1; $('[data-sim-player]').hidden = false;
            base.fit(view.bounds, { padding: 12, maxZoom: 12 });
            controls.previewWind(view.windHeight ?? null);
            // Simulasi langsung berjalan. Yang memilih gerak minimal langsung melihat hasil akhirnya.
            show(motion(1) ? view.initial : view.rest); if (motion(1)) play();
        } catch (error) {
            if (state.run !== ctl) return;
            say(FAILED[error.message] ?? (/503/.test(error.message) ? FAILED.angin : 'Simulasi gagal dihitung. Periksa koneksi lalu coba lagi.'));
        }
    }
    let delay; const soon = () => { clearTimeout(delay); delay = setTimeout(run, 250); };

    /* ---------- Peta ---------- */
    function setPicking(on) {
        state.picking = on; if (on) shell.showMap(); $('[data-sim-pick]').setAttribute('aria-pressed', String(on));
        $('.mapapp-stage').classList.toggle('is-picking', on); notice.textContent = 'Ketuk titik pusat gempa.'; notice.hidden = !on;
    }
    map.on('click', ({ lngLat }) => {
        if (!state.picking || !validLocation(lngLat.lat, lngLat.lng)) return;
        setPicking(false); setSource({ lat: lngLat.lat, lon: lngLat.lng, magnitude: Number(magnitude.value), depthKm: state.source?.depthKm ?? 10 }, true); run();
    });
    ready.then(() => { layers = new HazardLayers(map); controls.attach(layers, { krb: false }); layers.setVolcanoes(state.volcanoes); layers.show('radius', false); controls.counts(state.volcanoes); });

    /* ---------- Kendali ---------- */
    const tabs = all('[data-sim]');
    const openKind = (kind, focus) => { state.free = false; selectKind(kind, focus); };
    tabs.forEach((tab, i) => {
        tab.addEventListener('click', () => openKind(tab.dataset.sim));
        tab.addEventListener('keydown', event => { const move = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[event.key]; if (move) { event.preventDefault(); openKind(tabs[(i + move + tabs.length) % tabs.length].dataset.sim, true); } });
    });
    $('#sim-form').addEventListener('submit', event => event.preventDefault());
    volcanoInput.addEventListener('change', () => { state.free = state.missed = false; loadEruptions(); run(); });
    $('#sim-eruption').addEventListener('change', () => { state.missed = false; run(); });
    for (const id of ['#sim-height', '#sim-duration']) $(id).addEventListener('change', run);
    for (const id of ['#sim-sea', '#sim-quake']) $(id).addEventListener('change', event => { if (event.target.value) { state.free = false; setSource(parse(event.target.value)); run(); } });
    magnitude.addEventListener('input', () => { state.source = { ...state.source, magnitude: Number(magnitude.value) }; showMagnitude(); soon(); });
    $('[data-sim-pick]').addEventListener('click', () => setPicking(!state.picking));
    $('[data-sim-play]').addEventListener('click', play);
    slider.addEventListener('input', () => { stop(); show(Number(slider.value)); });

    /* ---------- Mulai: hormati tautan dari laporan ---------- */
    const linked = ['lat', 'lon', 'm', 'd'].map(key => Number.parseFloat(query.get(key))), seismicLink = (state.kind === 'gempa' || state.kind === 'tsunami') && validLocation(linked[0], linked[1]) && linked[2] >= 3 && linked[2] <= 9.5;
    const eruption = query.has('laporan') ? linkedEruption(reports, query.get('laporan')) : null;
    if (eruption?.volcano_code && state.volcanoes.some(v => v.code === eruption.volcano_code)) volcanoInput.value = eruption.volcano_code;
    if (query.has('laporan')) { loadEruptions(eruption?.id); state.missed = $('#sim-eruption').value !== eruption?.id; }
    selectKind(state.kind);
    if (state.kind === 'abu' && state.free) {
        for (const [id, key] of [['#sim-height', 'tinggi'], ['#sim-duration', 'lama']]) if ([...$(id).options].some(o => o.value === query.get(key))) $(id).value = query.get(key);
        run();
    }
    if (seismicLink) { setSource({ lat: linked[0], lon: linked[1], magnitude: linked[2], depthKm: linked[3] > 0 ? Math.min(linked[3], 700) : 10 }, true); run(); }
}
