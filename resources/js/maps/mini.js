import { Basemap, motion } from './basemap.js';
import { HazardLayers } from './hazards.js';
import { boundsOf, circle, feature, point } from './geo.js';
import { KRB_LAYERS } from './official.js';
import { el } from '../dashboard/api.js';

// Peta kerawanan yang relevan untuk tiap jenis laporan.
const KRB_FOR = { gunung: ['krb-gunung'], letusan: ['krb-gunung'], 'abu-penerbangan': ['krb-gunung'], gempa: ['krb-gempa', 'krb-tsunami', 'krb-longsor', 'krb-likuefaksi'], 'gerakan-tanah': ['krb-longsor'] };

/** Tombol kerawanan di bawah peta kecil, dengan arti warnanya. */
function krbChips(node, layers) {
    const row = el('div', undefined, 'raksa-chips mini-krb'), key = el('ul', undefined, 'mini-key'), keys = KRB_FOR[node.dataset.type] ?? [];
    row.setAttribute('role', 'group'); row.setAttribute('aria-label', 'Peta kawasan rawan'); key.hidden = true;
    for (const id of keys) {
        const chip = el('button', keys.length === 1 ? 'Tampilkan kawasan rawan' : `Rawan ${KRB_LAYERS[id].name.toLowerCase()}`, 'raksa-chip');
        chip.type = 'button'; chip.setAttribute('aria-pressed', 'false');
        chip.addEventListener('click', () => {
            const on = chip.getAttribute('aria-pressed') !== 'true';
            for (const other of row.children) other.setAttribute('aria-pressed', String(on && other === chip));
            layers.setKrb(on ? id : null); key.hidden = !on;
            key.replaceChildren(...KRB_LAYERS[id].legend.map(([color, label]) => { const item = el('li', label), swatch = el('i'); swatch.style.background = color; item.prepend(swatch); return item; }));
        });
        row.append(chip);
    }
    if (keys.length) node.after(row, key);
}

/** Peta kecil di halaman laporan dan gunung api. */
export function mountMiniMaps() {
    for (const node of document.querySelectorAll('[data-mini-map]')) {
        const center = { lat: Number(node.dataset.lat), lon: Number(node.dataset.lon) }, radius = Number(node.dataset.radius) || 0;
        const polygon = JSON.parse(node.dataset.polygon || 'null');
        const base = new Basemap(node), { map } = base;
        map.scrollZoom.disable();
        const quake = node.dataset.type === 'gempa';
        // Mulai dari zoom yang berkasnya ada di server sendiri, jadi peta langsung tampil; rinciannya menyusul.
        map.jumpTo({ center: [center.lon, center.lat], zoom: 6.2 });
        map.once('load', () => {
            const layers = new HazardLayers(map);
            if (quake) layers.setEvents([{ ...center, id: '', type: 'gempa', magnitude: Number(node.dataset.magnitude) || 4, tsunami_potential: false, published_at: new Date().toISOString() }]);
            else if (node.dataset.type === 'gerakan-tanah') layers.setEvents([{ ...center, id: '', type: 'gerakan-tanah', published_at: new Date().toISOString() }]);
            else layers.data('gunung', [point(center, { name: '', level: Number(node.dataset.level) || 0 })]);
            if (radius) layers.data('radius', [feature(circle(center, radius))]);
            if (polygon?.coordinates) layers.data('zona', [feature(polygon)]);
            const shape = polygon?.coordinates ? polygon : radius ? circle(center, radius) : null;
            krbChips(node, layers);
            if (!shape && !quake) map.jumpTo({ zoom: 10 });
            if (shape) map.fitBounds(boundsOf(shape), { padding: 40, maxZoom: 13, duration: motion(0) });
        });
    }
}
