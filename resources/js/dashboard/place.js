import { el, request, validLocation } from './api.js';

/**
 * Cari desa, GPS, atau pilih di peta.
 * onPlace({lat, lon, name} | {adm4, name}) dipanggil setiap warga memilih tempat.
 */
export function mountPlace(root, { onPlace, onPick }) {
    const input = root.querySelector('input'), list = root.querySelector('[role="listbox"]'), status = root.querySelector('[data-place-status]');
    const gps = root.querySelector('[data-place-gps]'), pick = root.querySelector('[data-place-pick]');
    let items = [], active = -1, timer = null, ctl = null;

    const say = text => { status.textContent = text; };
    const close = () => { list.hidden = true; input.setAttribute('aria-expanded', 'false'); input.removeAttribute('aria-activedescendant'); active = -1; };
    const mark = index => {
        active = index;
        [...list.children].forEach((node, i) => node.setAttribute('aria-selected', String(i === index)));
        if (index >= 0) { input.setAttribute('aria-activedescendant', `place-${index}`); list.children[index].scrollIntoView({ block: 'nearest' }); }
    };
    const choose = item => { input.value = item.village_name; close(); say(''); onPlace({ adm4: item.adm4_code, name: `${item.village_name}, ${item.district_name}` }); };

    async function search() {
        const q = input.value.trim();
        if (q.length < 3) { close(); say(''); return; }
        ctl?.abort(); ctl = new AbortController();
        try {
            const { data } = await request('villages', { params: { q }, signal: ctl.signal, withFreshness: false });
            items = Array.isArray(data.items) ? data.items.slice(0, 10) : [];
            list.replaceChildren(...items.map((item, i) => {
                const row = el('li', item.village_name); row.id = `place-${i}`; row.setAttribute('role', 'option'); row.setAttribute('aria-selected', 'false');
                row.append(el('span', `${item.district_name}, ${item.regency_name}, ${item.province_name}`));
                row.addEventListener('mousedown', event => event.preventDefault()); row.addEventListener('click', () => choose(item));
                return row;
            }));
            list.hidden = !items.length; input.setAttribute('aria-expanded', String(items.length > 0)); active = -1;
            // Di ponsel daftar bisa tertutup menu bawah: naikkan kolom pencarian.
            if (items.length && list.getBoundingClientRect().bottom > window.innerHeight - 64) input.scrollIntoView({ block: 'start' });
            say(items.length ? '' : 'Desa tidak ditemukan. Coba nama lain, atau pilih titiknya di peta.');
        } catch (error) {
            if (error?.name !== 'AbortError') { close(); say('Pencarian gagal. Pakai GPS atau pilih titik di peta.'); }
        }
    }

    input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(search, 280); });
    input.addEventListener('blur', close);
    input.addEventListener('keydown', event => {
        if (event.key === 'Escape') return close();
        if (event.key === 'Enter') { event.preventDefault(); if (items.length && !list.hidden) choose(items[Math.max(0, active)]); else search(); return; }
        if (list.hidden || !['ArrowDown', 'ArrowUp'].includes(event.key)) return;
        event.preventDefault(); mark((active + (event.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length);
    });

    gps.addEventListener('click', () => {
        if (!navigator.geolocation) return say('Perangkat ini tidak punya GPS. Cari nama desa atau pilih di peta.');
        gps.disabled = true; say('Mencari posisimu…');
        navigator.geolocation.getCurrentPosition(({ coords }) => {
            gps.disabled = false;
            const { latitude: lat, longitude: lon } = coords;
            if (!validLocation(lat, lon)) return say('Posisimu di luar Indonesia. Cari nama desa yang ingin diperiksa.');
            say(''); onPlace({ lat, lon, name: 'Lokasi saya' });
        }, error => {
            gps.disabled = false;
            say(error.code === 1 ? 'Izin lokasi ditolak. Cari nama desa atau pilih di peta.' : 'Posisi tidak ditemukan. Cari nama desa atau pilih di peta.');
        }, { enableHighAccuracy: true, timeout: 12000, maximumAge: 60000 });
    });

    if (!pick) return { say };
    const setPicking = value => { pick.setAttribute('aria-pressed', String(value)); say(value ? 'Ketuk satu titik di peta.' : ''); onPick(value); };
    pick.addEventListener('click', () => setPicking(pick.getAttribute('aria-pressed') !== 'true'));

    return { say, stopPicking: () => setPicking(false), isPicking: () => pick.getAttribute('aria-pressed') === 'true' };
}
