import { Basemap, maplibregl } from '../maps/basemap.js';
import { mountControls } from '../maps/controls.js';
import { mountShell } from '../maps/shell.js';
import { HazardLayers } from '../maps/hazards.js';
import { LEVEL_NAMES } from '../maps/palette.js';
import { el, request, stateLabel, stateOf, timestamp, validAdm4, validId, validLocation } from '../dashboard/api.js';
import { normalizeAudit, worstHazard } from '../dashboard/audit.js';
import { renderReport } from '../dashboard/report.js';
import { parseLocationLink } from '../dashboard/share.js';
import { mountPlace } from '../dashboard/place.js';
import { groupEvents, renderFeed, summarize, within } from './feed.js';
import { nearbySection } from './nearby.js';

const REFRESH_MS = 120_000;

export function startHome(root) {
    const $ = selector => root.querySelector(selector), all = selector => [...root.querySelectorAll(selector)];
    const shell = mountShell(root), base = new Basemap($('#raksa-map'), { padding: () => shell.padding() }), { map } = base, controls = mountControls(root, base);
    const state = { days: 7, loaded: 7, type: null, events: [], volcanoes: [], zones: [], meta: null, layers: null, popup: null, audit: null, place: null, grid: null, settled: false };
    const notice = $('[data-map-notice]');
    const say = text => { notice.textContent = text ?? ''; notice.hidden = !text; };

    /* ---------- Data ---------- */
    // Tiap bagian digambar begitu datang, supaya satu sumber yang lambat tidak menahan yang lain.
    function load() {
        const events = request('events', { params: { days: state.loaded } }).then(({ data, meta }) => { state.events = data.items ?? []; state.meta = meta; say(''); }, () => {
            say(state.events.length ? 'Pembaruan gagal. Yang tampil adalah data sebelumnya.' : 'Data kejadian gagal dimuat. Buka MAGMA Indonesia untuk keadaan terkini.');
        }).then(() => { state.settled = true; paint(); });
        const volcanoes = request('volcanoes').then(({ data }) => { state.volcanoes = (data.items ?? []).filter(v => validLocation(v.lat, v.lon)); }, () => {}).then(paint);
        request('layers/zones').then(({ data }) => { state.zones = data.items ?? []; state.layers?.setZones(state.zones); }, () => {});
        return Promise.all([events, volcanoes]);
    }

    function paint() {
        const visible = within(state.events, state.days).filter(event => !state.type || event.type === state.type);
        if (state.settled) paintNow();
        if (state.settled) renderFeed($('[data-feed]'), groupEvents(visible), { onSelect: openGroup, emptyText: !state.meta || state.meta.never_synced ? 'Data resmi belum termuat. Ini bukan berarti tidak ada kejadian.' : 'Tidak ada laporan jenis ini dalam rentang waktu tersebut.' });
        controls.counts(state.volcanoes);
        if (!state.layers) return;
        state.layers.setVolcanoes(state.volcanoes);
        state.layers.setEvents(visible);
        state.layers.setZones(state.zones);
        state.layers.setErupting([...new Set(within(state.events, 1).filter(event => event.type === 'letusan' && event.volcano_code).map(event => event.volcano_code))]);
    }

    function paintNow() {
        const title = $('[data-now-title]'), text = $('[data-now-text]'), meta = $('[data-now-meta]');
        if (!state.meta) { title.textContent = 'Data kejadian belum termuat'; text.textContent = 'Ini bukan berarti keadaan aman.'; return; }
        const freshness = stateOf(state.meta);
        if (freshness === 'UNAVAILABLE') { title.textContent = 'Data resmi belum tersedia'; text.textContent = 'Ini bukan berarti keadaan aman. Buka MAGMA Indonesia dan BMKG.'; meta.textContent = ''; return; }
        const now = summarize(state.events, state.volcanoes);
        title.textContent = now.title; text.textContent = now.text;
        meta.textContent = `${freshness === 'LIVE' ? 'Diperbarui' : `${stateLabel(freshness)}. Terakhir diambil`} ${timestamp(state.meta.server_synced_at)}`;
    }

    // Rapor bisa selesai sebelum peta siap (dibuka lewat tautan), jadi penandanya disimpan dulu.
    function mark(place) { state.place = place; state.layers?.setLocation(place); }
    function markGrid(grid, hazard) { state.grid = grid ? [grid, hazard] : null; state.layers?.setGrid(grid, hazard); }

    /* ---------- Popup ---------- */
    function popup(at, content) {
        state.popup?.remove();
        state.popup = new maplibregl.Popup({ maxWidth: '20rem', offset: 14, focusAfterOpen: false }).setLngLat(at).setDOMContent(content).addTo(map);
    }
    function card(title, lines, links) {
        const node = el('div', undefined, 'map-pop'), nav = el('nav');
        node.append(el('h3', title), ...lines.filter(Boolean).map(line => el('p', line)));
        for (const [name, target] of links.filter(Boolean)) {
            const link = typeof target === 'string' ? el('a', name) : el('button', name);
            if (typeof target === 'string') link.href = target; else { link.type = 'button'; link.addEventListener('click', target); }
            nav.append(link);
        }
        node.append(nav);
        return node;
    }
    function openVolcano(code) {
        const v = state.volcanoes.find(item => item.code === code);
        if (!v) return;
        const recent = within(state.events, 1).filter(event => event.type === 'letusan' && event.volcano_code === code);
        popup([v.lon, v.lat], card(`Gunung ${v.name}`, [
            `Tingkat aktivitas: ${LEVEL_NAMES[v.activity_level ?? 0]}`,
            v.radius_km ? `Jauhi radius ${v.radius_km.toLocaleString('id-ID')} km dari kawah` : null,
            v.sectoral_km ? `Di arah tertentu sampai ${v.sectoral_km.toLocaleString('id-ID')} km, lihat rekomendasi` : null,
            recent.length ? `${recent.length} letusan dalam 24 jam` : null,
        ], [['Rekomendasi resmi', v.url], ['Simulasi abu', `/simulasi?jenis=abu&gunung=${v.code}`]]));
    }
    function openEvent(event) {
        if (!event) return;
        popup([event.lon, event.lat], card(event.headline, [event.place, ...event.facts, event.published_local], [
            ['Buka laporan', event.url],
            event.type === 'gempa' ? ['Perkirakan guncangan', `/simulasi?jenis=gempa&lat=${event.lat}&lon=${event.lon}&m=${event.magnitude ?? ''}&d=${event.depth_km ?? ''}`] : null,
        ]));
    }
    function fly(lat, lon, zoom) { shell.showMap(); base.fly(lat, lon, Math.max(map.getZoom(), zoom)); }
    function openGroup(group) {
        const event = group.latest, volcano = state.volcanoes.find(v => v.code === group.volcano_code);
        if (volcano) { fly(volcano.lat, volcano.lon, 9.5); openVolcano(volcano.code); return; }
        if (event.lat === null) { window.location.href = event.url; return; }
        fly(event.lat, event.lon, 7); openEvent(event);
    }

    /* ---------- Rapor lokasi ---------- */
    const feedView = $('[data-view="feed"]'), reportView = $('[data-view="report"]');
    function showFeed() {
        state.audit?.abort(); state.audit = null;
        reportView.hidden = true; feedView.hidden = false;
        mark(null); markGrid(null);
        history.replaceState(null, '', window.location.pathname);
    }
    async function inspect(place) {
        state.audit?.abort();
        const ctl = state.audit = new AbortController();
        state.popup?.remove(); markGrid(null);
        feedView.hidden = true; reportView.hidden = false; shell.reveal();
        reportView.setAttribute('aria-busy', 'true');
        reportView.replaceChildren(el('p', `Memeriksa ${place.name ?? 'titik ini'} di peta resmi PVMBG…`, 'mt-6'), ...Array.from({ length: 4 }, () => el('div', undefined, 'raksa-skeleton mt-4 h-16')));
        if (place.lat !== undefined) { mark(place); fly(place.lat, place.lon, 10); }
        try {
            const result = await request('audit-location', { params: place.adm4 ? { adm4: place.adm4 } : { lat: place.lat, lon: place.lon }, signal: ctl.signal });
            if (state.audit !== ctl) return;
            result.data = normalizeAudit(result.data);
            const loc = result.data.location;
            mark(loc);
            if (place.lat === undefined) fly(loc.lat, loc.lon, 11);
            renderReport(reportView, result, { onBack: showFeed, extras: nearbySection(loc, { hazard: worstHazard(result.data), onGrid: (grid, hazard) => { markGrid(grid, hazard); fitGrid(grid); } }) });
        } catch (error) {
            if (state.audit !== ctl) return;
            const back = el('button', 'Kembali', 'raksa-btn raksa-btn-secondary'), retry = el('button', 'Coba lagi', 'raksa-btn raksa-btn-primary'), buttons = el('div', undefined, 'raksa-chips mt-4');
            back.type = retry.type = 'button'; back.addEventListener('click', showFeed); retry.addEventListener('click', () => inspect(place)); buttons.append(retry, back);
            const message = /422/.test(error.message) ? 'Koordinat desa ini belum ditemukan. Pilih titiknya langsung di peta.' : 'Peta resmi tidak bisa dihubungi. Keadaan titik ini belum diketahui, bukan berarti aman.';
            reportView.replaceChildren(el('p', message, 'raksa-alert raksa-alert-warning mt-6'), buttons);
        } finally { reportView.removeAttribute('aria-busy'); }
    }
    function fitGrid(grid) {
        if (!grid) return;
        const lats = grid.items.map(i => i.lat), lons = grid.items.map(i => i.lon), w = grid.step_lon / 2, h = grid.step_lat / 2;
        base.fit([[Math.min(...lons) - w, Math.min(...lats) - h], [Math.max(...lons) + w, Math.max(...lats) + h]]);
    }
    const place = mountPlace($('[data-place]'), { onPlace: inspect, onPick: on => { $('.mapapp-stage').classList.toggle('is-picking', on); if (on) shell.showMap(); } });

    /* ---------- Peta ---------- */
    map.once('load', () => {
        state.layers = new HazardLayers(map);
        controls.attach(state.layers);
        if (state.place) state.layers.setLocation(state.place);
        if (state.grid) state.layers.setGrid(...state.grid);
        paint();
        map.on('click', event => {
            const at = { lat: event.lngLat.lat, lon: event.lngLat.lng };
            if (place.isPicking()) { place.stopPicking(); if (validLocation(at.lat, at.lon)) inspect(at); return; }
            const box = [[event.point.x - 8, event.point.y - 8], [event.point.x + 8, event.point.y + 8]];
            const hit = map.queryRenderedFeatures(box, { layers: ['gunung', 'gerakan-tanah', 'gempa'] })[0];
            if (hit?.layer.id === 'gunung') openVolcano(hit.properties.code);
            else if (hit) openEvent(state.events.find(item => item.id === hit.properties.id));
            else if (validLocation(at.lat, at.lon)) popup(event.lngLat, card('Titik ini', [`${at.lat.toFixed(3)}, ${at.lon.toFixed(3)}`], [['Periksa kerawanan di sini', () => inspect(at)]]));
        });
        for (const layer of ['gunung', 'gerakan-tanah', 'gempa']) {
            map.on('mouseenter', layer, () => { map.getCanvas().style.cursor = 'pointer'; });
            map.on('mouseleave', layer, () => { map.getCanvas().style.cursor = ''; });
        }
    });
    /* ---------- Saringan ---------- */
    for (const button of all('[data-days]')) button.addEventListener('click', () => {
        state.days = Number(button.dataset.days); if (state.days > state.loaded) { state.loaded = state.days; load(); }
        all('[data-days]').forEach(node => node.setAttribute('aria-pressed', String(node === button))); paint();
    });
    for (const button of all('[data-type-filter]')) button.addEventListener('click', () => {
        state.type = state.type === button.dataset.typeFilter ? null : button.dataset.typeFilter;
        all('[data-type-filter]').forEach(node => node.setAttribute('aria-pressed', String(node.dataset.typeFilter === state.type))); paint();
    });

    /* ---------- Mulai ---------- */
    const query = new URLSearchParams(window.location.search), link = parseLocationLink(window.location.search), focus = query.get('focus');
    if (validAdm4(query.get('desa'))) inspect({ adm4: query.get('desa'), name: query.get('nama')?.slice(0, 80) || undefined });
    load().then(() => {
        if (link && validLocation(link.lat, link.lon)) { if (link.audit) inspect({ lat: link.lat, lon: link.lon }); else fly(link.lat, link.lon, 9); }
        const volcano = state.volcanoes.find(v => v.code === focus);
        if (volcano) { fly(volcano.lat, volcano.lon, 9.5); openVolcano(focus); }
    });
    window.setInterval(() => { if (!document.hidden) load(); }, REFRESH_MS);
}
