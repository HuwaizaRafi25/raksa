import { el, request } from '../dashboard/api.js';
import { HAZARDS } from '../dashboard/audit.js';
import { ZONE_NAMES } from '../maps/palette.js';

const segment = (root, options, current, change) => root.replaceChildren(...options.map(([value, name]) => {
    const button = el('button', name);
    button.type = 'button'; button.setAttribute('aria-pressed', String(value === current));
    button.addEventListener('click', () => { [...root.children].forEach(node => node.setAttribute('aria-pressed', String(node === button))); change(value); });
    return button;
}));

/** "Bagaimana dengan sekitarku?": 49 titik peta resmi di sekitar lokasi, digambar sebagai petak. */
export function nearbySection(location, { onGrid, hazard: first }) {
    const section = el('section', undefined, 'report-part'), button = el('button', 'Tampilkan di peta', 'raksa-btn raksa-btn-secondary w-full');
    const tools = el('div', undefined, 'near-tools'), text = el('p'), hazards = el('div', undefined, 'raksa-seg raksa-seg-grid'), sizes = el('div', undefined, 'raksa-seg'), legend = el('ul', undefined, 'zone-legend');
    let result = null, hazard = first ?? 'gempa', radius = 6;

    button.type = 'button'; tools.hidden = true;
    for (const [node, name] of [[hazards, 'Jenis bahaya'], [sizes, 'Jangkauan']]) { node.setAttribute('role', 'group'); node.setAttribute('aria-label', name); }
    legend.append(...Object.entries(ZONE_NAMES).map(([level, name]) => { const item = el('li', `${level} ${name}`); item.dataset.level = level; return item; }));
    tools.append(hazards, sizes, legend, text);
    section.append(el('h3', 'Bandingkan dengan daerah sekitar'), button, tools);

    const paint = () => {
        onGrid(result, hazard);
        const known = result.items.filter(item => item.available && item.levels[hazard].level !== null), low = known.filter(item => item.levels[hazard].level <= 2);
        text.textContent = known.length
            ? `${low.length} dari ${known.length} titik bertingkat rendah atau tidak tercatat. Angka di petak adalah tingkat kerawanan. Ini contoh titik dari peta PVMBG, bukan batas zona.`
            : 'Peta resmi tidak menjawab untuk daerah ini. Coba lagi nanti.';
    };

    async function load() {
        button.hidden = false; button.disabled = true; button.textContent = 'Mengambil peta resmi…';
        try {
            result = (await request('nearby-hazards', { params: { lat: location.lat, lon: location.lon, radius_km: radius }, withFreshness: false })).data;
            segment(hazards, HAZARDS.map(([key, , name]) => [key, name.replace(' bumi', '')]), hazard, value => { hazard = value; paint(); });
            segment(sizes, [[3, 'Dalam 3 km'], [6, '6 km'], [12, '12 km']], radius, value => { radius = value; load(); });
            button.hidden = true; tools.hidden = false; paint();
        } catch {
            button.textContent = 'Gagal mengambil peta. Coba lagi';
        } finally { button.disabled = false; }
    }
    button.addEventListener('click', load);
    return section;
}
