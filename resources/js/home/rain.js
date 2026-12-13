import { el, request } from '../dashboard/api.js';

const clock = new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit', timeZone: 'Asia/Jakarta' });
export const until = iso => `${clock.format(new Date(iso))} WIB`;

/** Titik di dalam bidang (aturan ganjil-genap). Bidang ditulis [bujur, lintang]. */
export function inside({ lat, lon }, ring) {
    let hit = false;
    for (let i = 0, j = ring.length - 1; i < ring.length; j = i++) {
        const [x1, y1] = ring[i], [x2, y2] = ring[j];
        if (y1 > lat !== y2 > lat && lon < ((x2 - x1) * (lat - y1)) / (y2 - y1) + x1) hit = !hit;
    }
    return hit;
}
/** Peringatan yang masih berlaku; umurnya dihitung ulang karena halaman bisa terbuka berjam-jam. */
export const current = (items, now = Date.now()) => items.filter(item => Date.parse(item.expires) > now);
export const warningsAt = (items, at, now) => current(items, now).filter(item => item.polygons.some(ring => inside(at, ring)));

/** Peringatan dini hujan lebat BMKG: satu baris di panel, dan jawabannya untuk titik tertentu. */
export function mountRain(root, { onItems, onShow }) {
    const state = { items: null, unread: 0, shown: false };
    function paint() {
        const active = state.items && current(state.items);
        onItems(active ?? []);
        root.hidden = false;
        if (!active) { root.replaceChildren(el('p', 'Peringatan hujan lebat BMKG gagal diambil. Bukan berarti tidak ada.')); return; }
        const gap = state.unread ? ` ${state.unread} peringatan gagal dibaca.` : '';
        if (!active.length) { root.replaceChildren(el('p', `BMKG tidak sedang memberi peringatan hujan lebat.${gap}`)); return; }
        const provinces = [...new Set(active.map(item => item.province))], last = active.map(item => item.expires).sort((a, b) => Date.parse(a) - Date.parse(b)).at(-1);
        const text = el('p'), button = el('button', state.shown ? 'Tutup' : 'Lihat', 'raksa-chip');
        text.append(el('strong', `Peringatan hujan lebat di ${provinces.length} provinsi`), el('span', `BMKG, sampai paling lama ${until(last)}.${state.shown ? ` ${provinces.join(', ')}.` : ''}${gap}`));
        button.type = 'button'; button.setAttribute('aria-pressed', String(state.shown)); button.addEventListener('click', () => onShow(!state.shown));
        root.replaceChildren(text, button);
    }
    async function load() {
        try { const { data } = await request('weather-warnings', { withFreshness: false }); state.items = data.items; state.unread = data.unread; } catch { state.items = null; }
        paint();
    }
    const ready = load();
    window.setInterval(() => { if (!document.hidden) load(); }, 300_000);
    return {
        /** Rapor menunggu sebentar agar peringatan tidak terlewat hanya karena datanya telat. */
        ready: Promise.race([ready, new Promise(done => { setTimeout(done, 4000); })]),
        shown(on) { state.shown = on; paint(); },
        /** Kalimat untuk satu titik, atau null bila tidak ada peringatan (atau datanya tidak terbaca). */
        line(at) {
            const here = warningsAt(state.items ?? [], at);
            return here.length ? `BMKG memperingatkan ${here[0].event.toLowerCase()} di sini sampai ${until(here[0].expires)}.` : null;
        },
    };
}
