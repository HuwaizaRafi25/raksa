import { el, request, stateLabel, stateOf, timestamp } from '../dashboard/api.js';
import { LEVEL_NAMES } from '../maps/palette.js';
import { distanceKm } from '../maps/geo.js';

const angle = (value, positive, negative) => `${Math.abs(value).toLocaleString('id-ID', { minimumFractionDigits: 3, maximumFractionDigits: 3 })} ${value < 0 ? negative : positive}`;
export const coordinates = ({ lat, lon }) => `${angle(lat, 'LU', 'LS')}, ${angle(lon, 'BT', 'BB')}`;
const km = value => `${value.toLocaleString('id-ID')} km`;

/** Tiga kota terdekat dari satu titik, dengan jaraknya. */
export function nearestCities(at, cities, count = 3) {
    return cities.map(([name, lat, lon]) => [name, distanceKm(at, { lat, lon })]).sort((a, b) => a[1] - b[1]).slice(0, count).map(([name, far]) => `${name} ${Math.round(far).toLocaleString('id-ID')} km`).join(', ');
}

let cityList = null;
const loadCities = () => (cityList ??= fetch('/data/kota.json').then(r => r.json()).catch(() => { cityList = null; return []; }));

/** Kartu di samping peta: ringkasan satu gunung atau satu kejadian, dengan tombol ke data lengkapnya. */
export function mountDetail(root, { onToggle, onClose, on3d }) {
    let ctl = null;

    function rows(values) {
        const list = el('dl', undefined, 'fact-list');
        list.append(...Object.entries(values).map(([name, value]) => { const line = el('div'); line.append(el('dt', name), el('dd', value)); return line; }));
        return list;
    }
    function link(name, href, primary) { const node = el('a', name, `raksa-btn ${primary ? 'raksa-btn-primary' : 'raksa-btn-secondary'}`); node.href = href; return node; }

    function frame({ title, place, badge, tiles, buttons, at, warning }) {
        ctl?.abort(); ctl = new AbortController();
        const head = el('header'), closer = el('button', undefined, 'map-detail-close'), strip = el('div', undefined, 'map-detail-tiles'), body = el('div', undefined, 'map-detail-body'), foot = el('footer');
        closer.type = 'button'; closer.setAttribute('aria-label', 'Tutup ringkasan'); closer.append(el('span', '×')); closer.addEventListener('click', () => { close(); onClose?.(); });
        head.append(el('h2', title)); if (badge) head.append(badge); if (place) head.append(el('p', place)); head.append(closer);
        strip.append(...tiles.filter(Boolean).map(([value, name, tone]) => { const tile = el('p'); tile.append(el('b', value), el('span', name)); if (tone) tile.dataset.tone = tone; return tile; }));
        strip.hidden = !strip.children.length;
        body.setAttribute('aria-busy', 'true'); body.append(...Array.from({ length: 3 }, () => el('div', undefined, 'raksa-skeleton mt-4 h-14')));
        const view = el('button', 'Lihat 3D', 'raksa-btn raksa-btn-secondary'); view.type = 'button'; view.addEventListener('click', () => on3d(at));
        foot.append(...buttons, view);
        root.replaceChildren(head, strip, ...(warning ? [el('p', warning, 'map-detail-warning')] : []), body, foot); root.hidden = false; root.scrollTop = 0; onToggle(true);
        return { body, signal: ctl.signal };
    }

    async function fill({ body, signal }, path, extra) {
        try {
            const [{ data, meta }, more] = await Promise.all([request(path, { signal }), extra]);
            const parts = [], [first, ...others] = data.sections;
            const section = ({ title, rows: values, source }) => parts.push(el('h3', title), rows(values), ...(source ? [el('p', `Sumber: ${source}`, 'raksa-source-label mt-1')] : []));
            section({ ...first, rows: { ...first.rows, ...more } });
            if (data.advice?.length) { const list = el('ol', undefined, 'map-detail-advice'); list.append(...data.advice.map(line => el('li', line))); parts.push(el('h3', 'Rekomendasi resmi'), list); }
            if (data.photo) { const photo = el('img', undefined, 'map-detail-photo'); photo.src = data.photo; photo.alt = 'Foto dari laporan'; photo.loading = 'lazy'; photo.addEventListener('error', () => photo.remove()); parts.push(photo); }
            if (data.tremors?.length) { const list = el('ul', undefined, 'map-detail-list'); list.append(...data.tremors.map(line => el('li', line))); parts.push(el('h3', 'Kegempaan di laporan terakhir'), list); }
            if (data.visual) parts.push(el('h3', data.tremors ? 'Pandangan mata' : 'Isi laporan'), el('p', data.visual, 'map-detail-text'));
            others.forEach(section);
            const state = stateOf(meta);
            parts.push(el('p', `${state === 'LIVE' ? 'Diambil' : `${stateLabel(state)}. Diambil`} ${timestamp(meta.server_synced_at)}. RAKSA bukan kanal peringatan resmi PVMBG.`, 'raksa-source-label map-detail-note'));
            body.replaceChildren(...parts);
        } catch {
            if (signal.aborted) return;
            body.replaceChildren(el('p', 'Rincian gagal dimuat. Buka data lengkapnya lewat tombol di bawah.', 'raksa-alert raksa-alert-warning mt-4'));
        } finally { body.removeAttribute('aria-busy'); }
    }

    function volcano(v, warning) {
        const level = v.activity_level ?? 0, badge = el('span', LEVEL_NAMES[level], 'raksa-level');
        badge.dataset.level = level; badge.dataset.mark = ['?', 'I', 'II', 'III', 'IV'][level];
        fill(frame({
            title: `Gunung ${v.name}`, badge, place: [v.regency, v.province].filter(Boolean).join(', '), at: v, warning,
            tiles: [v.radius_km ? [km(v.radius_km), 'radius yang harus dijauhi', 'alert'] : null, v.sectoral_km ? [km(v.sectoral_km), 'di arah tertentu', 'alert'] : null, v.elevation_m ? [`${v.elevation_m.toLocaleString('id-ID')} m`, 'tinggi puncak'] : null],
            buttons: [link('Buka data lengkap', v.url, true), link('Simulasi abu', `/simulasi?jenis=abu&gunung=${v.code}`)],
        }), `volcanoes/${encodeURIComponent(v.code)}/summary`);
    }

    function event(item) {
        const quake = item.type === 'gempa', number = (value, digits) => value.toLocaleString('id-ID', { minimumFractionDigits: digits, maximumFractionDigits: digits });
        fill(frame({
            title: item.headline, place: [item.place, item.published_local].filter(Boolean).join('. '), at: item,
            tiles: quake ? [Number.isFinite(item.magnitude) ? [number(item.magnitude, 1), 'magnitudo'] : null, Number.isFinite(item.depth_km) ? [km(Math.round(item.depth_km)), 'kedalaman'] : null, item.tsunami_potential ? ['Ya', 'potensi tsunami', 'alert'] : null] : [],
            buttons: [link('Buka laporan lengkap', item.url, true), ...(item.type === 'letusan' ? [link('Simulasi abu', `/simulasi?jenis=abu&gunung=${item.volcano_code}&laporan=${item.id}`)] : []), ...(quake ? [link('Perkirakan guncangan', `/simulasi?jenis=gempa&lat=${item.lat}&lon=${item.lon}&m=${item.magnitude ?? ''}&d=${item.depth_km ?? ''}`)] : [])],
        }), `events/${encodeURIComponent(item.id)}`, loadCities().then(cities => (cities.length ? { 'Kota terdekat': nearestCities(item, cities) } : {})));
    }

    function close() { ctl?.abort(); if (root.hidden) return; root.hidden = true; root.replaceChildren(); onToggle(false); }
    root.addEventListener('keydown', event => { if (event.key === 'Escape') { close(); onClose?.(); } });
    return { volcano, event, close };
}
