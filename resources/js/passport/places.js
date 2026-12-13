import { el, request, stateOf, validLocation } from '../dashboard/api.js';
import { conclude, normalizeAudit } from '../dashboard/audit.js';
import { mountPlace } from '../dashboard/place.js';
import { parseLocationLink } from '../dashboard/share.js';
import { MAX_WATCH, removeWatch, upsertWatch } from './schema.js';

/** Daftar tempat keluarga dan keadaannya sekarang. Pemeriksaan hanya berjalan bila diminta. */
export function mountPlaces(root, family) {
    const $ = selector => root.querySelector(selector);
    const list = $('[data-watch-list]'), form = $('[data-watch-form]'), label = $('#rp-label'), help = $('[data-watch-help]'), search = $('[data-add] [data-place]'), checkAll = $('[data-check-all]');
    const checked = new Map();
    let chosen = null;
    const say = message => { help.textContent = message; };

    function choose(place) {
        chosen = place;
        form.hidden = !place; search.hidden = Boolean(place);
        if (!place) return;
        $('[data-chosen]').textContent = `Titik dipilih: ${place.name}`;
        label.value = ''; label.focus(); say('');
    }

    const picker = mountPlace(search, {
        onPlace: async place => {
            if (place.lat !== undefined) return choose({ ...place, adm4: '' });
            picker.say('Mencari titik desa…');
            try {
                const { data } = await request('audit-location', { params: { adm4: place.adm4 } }), { lat, lon } = normalizeAudit(data).location;
                picker.say(''); choose({ lat, lon, adm4: place.adm4, name: place.name });
            } catch { picker.say('Titik desa ini belum ditemukan. Pilih titiknya di peta.'); }
        },
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        const name = label.value.trim(), place = chosen;
        if (!name || !place) return;
        try {
            await family.change(state => upsertWatch(state, { slot: [1, 2, 3, 4, 5].find(n => !state.watchlist.some(item => item.slot === n)), label: name, lat: place.lat, lon: place.lon, adm4: place.adm4 }));
            choose(null); say(`${name} tersimpan di perangkat ini.`);
        } catch { say('Belum tersimpan. Coba lagi.'); }
    });
    $('[data-watch-cancel]').addEventListener('click', () => choose(null));

    async function check(item) {
        const key = `${item.lat},${item.lon}`;
        checked.set(key, { title: 'Memeriksa…' }); render(family.state);
        try {
            const { data, meta } = await request('audit-location', { params: { lat: item.lat, lon: item.lon } }), verdict = conclude(normalizeAudit(data), stateOf(meta));
            checked.set(key, { tone: verdict.tone, title: verdict.title, detail: verdict.reasons.join(' ') });
        } catch { checked.set(key, { title: 'Belum bisa diperiksa', detail: 'Keadaannya belum diketahui, bukan berarti aman.' }); }
        render(family.state);
    }
    checkAll.addEventListener('click', async () => {
        checkAll.disabled = true;
        for (const item of family.state.watchlist) await check(item);
        checkAll.disabled = false;
    });

    function row(item) {
        const node = el('li'), actions = el('div', undefined, 'flex flex-wrap'), found = checked.get(`${item.lat},${item.lon}`);
        const report = el('a', 'Lihat rapor', 'raksa-btn raksa-btn-ghost'); report.href = `/?lat=${item.lat}&lon=${item.lon}&periksa=1`; report.setAttribute('aria-label', `Lihat rapor ${item.label}`);
        const remove = el('button', 'Hapus', 'raksa-btn raksa-btn-ghost'); remove.type = 'button'; remove.setAttribute('aria-label', `Hapus ${item.label}`);
        remove.addEventListener('click', () => { if (window.confirm(`Hapus ${item.label} dari daftar?`)) family.change(state => removeWatch(state, item.slot)).then(() => say(''), () => say('Belum terhapus. Coba lagi.')); });
        actions.append(report, remove); node.append(el('h3', item.label), actions);
        if (found) {
            const state = el('div', undefined, 'family-state'); state.dataset.tone = found.tone ?? 'unknown'; state.setAttribute('role', 'status');
            state.append(el('strong', found.title)); if (found.detail) state.append(el('span', found.detail)); node.append(state);
        }
        return node;
    }

    function render({ watchlist }) {
        const full = watchlist.length >= MAX_WATCH;
        list.replaceChildren(...(watchlist.length ? watchlist.map(row) : [el('li', 'Belum ada. Mulai dari rumahmu, lalu sekolah anak dan rumah orang tua.', 'family-empty')]));
        checkAll.hidden = $('[data-check-note]').hidden = !watchlist.length;
        $('[data-add]').hidden = full;
        if (full) say('Lima tempat sudah tersimpan. Hapus satu untuk menambah yang lain.');
    }

    // Datang dari peta lewat "Simpan untuk keluarga".
    const sent = parseLocationLink(window.location.search);
    if (sent && validLocation(sent.lat, sent.lon)) {
        choose({ lat: sent.lat, lon: sent.lon, adm4: '', name: `${sent.lat.toFixed(4)}, ${sent.lon.toFixed(4)}` });
        history.replaceState(null, '', window.location.pathname);
    }
    return { render };
}
