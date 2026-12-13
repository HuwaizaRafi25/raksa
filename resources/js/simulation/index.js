import { Basemap, maplibregl, motion } from '../maps/basemap.js';
import { mountControls, strip } from '../maps/controls.js';
import { mountShell } from '../maps/shell.js';
import { HazardLayers } from '../maps/hazards.js';
import { el, request, validLocation } from '../dashboard/api.js';
import { mountPlace } from '../dashboard/place.js';
import { createCompute } from './compute.js';
import { ash, lahar, quake, tsunami } from './sims.js';

const RUN = { abu: ash, lahar, tsunami, gempa: quake };
const FAILED = { angin: 'Prakiraan angin sedang tidak tersedia. Coba lagi nanti.', darat: 'Pusat gempa harus di laut. Pindahkan titiknya di peta.', alur: 'Jalur tidak bisa dihitung untuk gunung ini.' };

export async function startSimulation(root) {
    const $ = selector => root.querySelector(selector), all = selector => [...root.querySelectorAll(selector)];
    const query = new URLSearchParams(window.location.search), compute = createCompute();
    const shell = mountShell(root), base = new Basemap($('#raksa-sim-map'), { padding: () => { const side = shell.padding(); return { ...side, bottom: side.bottom + 76 }; } }), { map } = base, controls = mountControls(root, base);
    const state = { kind: RUN[query.get('jenis')] ? query.get('jenis') : 'abu', volcanoes: [], cities: [], source: null, place: null, view: null, frame: 0, timer: 0, run: null, picking: false };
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
    if (state.volcanoes.some(v => v.code === query.get('gunung'))) volcanoInput.value = query.get('gunung');

    const recent = reports.filter(event => event.type === 'gempa' && event.lat !== null && event.magnitude >= 4).slice(0, 10), recentGroup = $('[data-recent-quakes]');
    recentGroup.append(...recent.map(event => option([event.lat, event.lon, event.magnitude, event.depth_km ?? 10].join(','), `M ${event.magnitude.toLocaleString('id-ID', { minimumFractionDigits: 1 })}, ${event.place ?? 'lokasi tidak disebut'}`)));
    recentGroup.hidden = !recent.length;

    /* ---------- Masukan ---------- */
    const parse = value => { const [lat, lon, m, d] = value.split(',').map(Number); return { lat, lon, magnitude: m, depthKm: d }; };
    const sourceSelect = () => $(state.kind === 'tsunami' ? '#sim-sea' : '#sim-quake');
    function setSource(source, custom = false) {
        state.source = source;
        const select = sourceSelect(), own = select.querySelector('[data-custom]');
        if (custom) { own.hidden = false; own.value = ''; select.value = ''; }
        select.dispatchEvent(new Event('segarkan'));
        magnitude.value = source.magnitude; showMagnitude();
    }
    const showMagnitude = () => { $('[data-magnitude]').textContent = Number(magnitude.value).toLocaleString('id-ID', { minimumFractionDigits: 1 }); };
    function suggestHeight() {
        // Tinggi abu awal = laporan resmi terakhir yang menyebut tinggi; bila tidak ada, 3.000 m sebagai contoh.
        const last = reports.find(event => event.type === 'letusan' && event.volcano_code === volcanoInput.value && event.ash_height_m > 0), select = $('#sim-height');
        select.querySelector('[data-reported]')?.remove();
        if (last) { const node = option(last.ash_height_m, `${last.ash_height_m.toLocaleString('id-ID')} m, terakhir`); node.dataset.reported = ''; select.prepend(node); select.value = node.value; } else select.value = '3000';
    }

    function selectKind(kind, focus = false) {
        state.kind = kind; setPicking(false);
        for (const tab of all('[data-sim]')) { const on = tab.dataset.sim === kind; tab.setAttribute('aria-selected', String(on)); tab.tabIndex = on ? 0 : -1; if (on && focus) tab.focus(); }
        for (const node of all('[data-for]')) node.hidden = !node.dataset.for.split(' ').includes(kind);
        $('#sim-form').setAttribute('aria-labelledby', `sim-tab-${kind}`);
        magnitude.min = kind === 'tsunami' ? 6.5 : 4;
        if (kind === 'abu') suggestHeight();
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
    function answerPlace() {
        const node = $('[data-sim-place]');
        node.hidden = !state.place || !state.view; if (node.hidden) return;
        const { tone, text } = state.view.at(state.place); node.dataset.tone = tone; node.textContent = `${state.place.name}: ${text}`;
    }

    async function run() {
        state.run?.abort(); const ctl = state.run = new AbortController();
        stop(); say('Menghitung…'); $('[data-sim-title]').textContent = ''; $('[data-sim-text]').textContent = '';
        for (const selector of ['[data-sim-player]', '[data-sim-card]', '[data-sim-table]', '[data-sim-place]']) $(selector).hidden = true;
        state.view?.remove(); state.view = null; state.frame = 0; $('[data-sim-time]').textContent = ''; epicentre?.remove(); epicentre = null;
        const { kind } = state, volcano = state.volcanoes.find(v => v.code === volcanoInput.value), seismic = kind === 'tsunami' || kind === 'gempa';
        if (!seismic && !volcano) { say('Daftar gunung api belum termuat. Muat ulang halaman.'); return; }
        const address = new URL(window.location.pathname, window.location.origin); address.searchParams.set('jenis', kind);
        if (!seismic) address.searchParams.set('gunung', volcano.code); else for (const [key, value] of [['lat', state.source.lat], ['lon', state.source.lon], ['m', state.source.magnitude], ['d', state.source.depthKm]]) address.searchParams.set(key, Math.round(value * 1000) / 1000);
        history.replaceState(null, '', address);
        try {
            await ready;
            const view = await RUN[kind]({ map, compute, cities: state.cities, volcano, source: state.source, ashHeightM: Number($('#sim-height').value), durationMin: Number($('#sim-duration').value), signal: ctl.signal });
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
            answerPlace(); show(motion(1) ? view.initial : view.rest); if (motion(1)) play();
        } catch (error) {
            if (state.run !== ctl) return;
            say(FAILED[error.message] ?? (/503/.test(error.message) ? FAILED.angin : 'Simulasi gagal dihitung. Periksa koneksi lalu coba lagi.'));
        }
    }
    let delay; const soon = () => { clearTimeout(delay); delay = setTimeout(run, 250); };

    /* ---------- Peta ---------- */
    function setPicking(on) {
        state.picking = on; if (on) shell.showMap(); $('[data-sim-pick]').setAttribute('aria-pressed', String(on));
        $('.mapapp-stage').classList.toggle('is-picking', on || place.isPicking()); notice.textContent = 'Ketuk titik pusat gempa.'; notice.hidden = !on;
    }
    function setPlace(next) { state.place = next; layers?.setLocation(next); answerPlace(); if (!map.getBounds().contains([next.lon, next.lat])) base.fit(map.getBounds().extend([next.lon, next.lat])); }
    const place = mountPlace($('[data-place]'), {
        onPick: on => { if (on) { setPicking(false); shell.showMap(); } $('.mapapp-stage').classList.toggle('is-picking', on); },
        onPlace: async next => {
            if (next.lat !== undefined) return setPlace(next);
            place.say('Mencari titik desa…');
            try { const { data } = await request('audit-location', { params: { adm4: next.adm4 } }); place.say(''); setPlace({ lat: data.location.lat, lon: data.location.lon ?? data.location.lng, name: next.name }); } catch { place.say('Titik desa belum ditemukan. Pilih di peta.'); }
        },
    });
    map.on('click', ({ lngLat }) => {
        const at = { lat: lngLat.lat, lon: lngLat.lng };
        if (!validLocation(at.lat, at.lon)) return;
        if (place.isPicking()) { place.stopPicking(); setPlace({ ...at, name: 'Titik pilihanmu' }); } else if (state.picking) { setPicking(false); setSource({ ...at, magnitude: Number(magnitude.value), depthKm: state.source?.depthKm ?? 10 }, true); run(); }
    });
    ready.then(() => { layers = new HazardLayers(map); controls.attach(layers, { krb: false }); layers.setVolcanoes(state.volcanoes); layers.show('radius', false); controls.counts(state.volcanoes); });

    /* ---------- Kendali ---------- */
    const tabs = all('[data-sim]');
    tabs.forEach((tab, i) => {
        tab.addEventListener('click', () => selectKind(tab.dataset.sim));
        tab.addEventListener('keydown', event => { const move = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[event.key]; if (move) { event.preventDefault(); selectKind(tabs[(i + move + tabs.length) % tabs.length].dataset.sim, true); } });
    });
    $('#sim-form').addEventListener('submit', event => event.preventDefault());
    volcanoInput.addEventListener('change', () => { suggestHeight(); run(); });
    for (const id of ['#sim-height', '#sim-duration']) $(id).addEventListener('change', run);
    for (const id of ['#sim-sea', '#sim-quake']) $(id).addEventListener('change', event => { if (event.target.value) { setSource(parse(event.target.value)); run(); } });
    magnitude.addEventListener('input', () => { state.source = { ...state.source, magnitude: Number(magnitude.value) }; showMagnitude(); soon(); });
    $('[data-sim-pick]').addEventListener('click', () => { if (place.isPicking()) place.stopPicking(); setPicking(!state.picking); });
    $('[data-sim-play]').addEventListener('click', play);
    slider.addEventListener('input', () => { stop(); show(Number(slider.value)); });

    /* ---------- Mulai: hormati tautan dari laporan gempa ---------- */
    const linked = ['lat', 'lon', 'm', 'd'].map(key => Number.parseFloat(query.get(key)));
    selectKind(state.kind);
    if ((state.kind === 'gempa' || state.kind === 'tsunami') && validLocation(linked[0], linked[1]) && linked[2] >= 3 && linked[2] <= 9.5) { setSource({ lat: linked[0], lon: linked[1], magnitude: linked[2], depthKm: linked[3] > 0 ? Math.min(linked[3], 700) : 10 }, true); run(); }
}
