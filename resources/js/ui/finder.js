import { el, request } from '../dashboard/api.js';

/** Kalimat tanya, bukan nama tempat. */
export const isQuestion = text => /\?|\b(apa|apakah|kapan|kenapa|gimana|bagaimana|berapa|benar|bahaya|aman|boleh|harus)\b/i.test(text);
const plain = text => text.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');

/** Cari apa saja dari halaman mana saja: gunung, desa, menu, atau bertanya. Dibuka dengan Ctrl K atau tombol di kepala halaman. */
export function mountFinder(dialog, ask) {
    const input = dialog.querySelector('input'), list = dialog.querySelector('[role="listbox"]'), status = dialog.querySelector('[role="status"]');
    const menus = JSON.parse(dialog.querySelector('script').textContent);
    let volcanoes = null, villages = [], timer = null, ctl = null, rows = [], active = 0;

    const row = (title, note, href) => ({ title, note, href });
    function results() {
        const raw = input.value.trim(), query = plain(raw), words = query.split(/\s+/), has = text => words.every(word => plain(text).includes(word));
        const groups = [];
        const bareName = query.replace(/^(gunung|gn\.?)\s+/, '');
        const mountains = query ? (volcanoes ?? []).filter(v => plain(v.name).includes(bareName) || has(`${v.name} ${v.province ?? ''} ${v.regency ?? ''}`)).slice(0, 6) : [];
        if (mountains.length) groups.push(['Gunung api', mountains.map(v => row(`Gunung ${v.name}`, [v.activity_label ?? null, v.province ?? null].filter(Boolean).join(', '), `/gunung-api/${v.code}`))]);
        if (villages.length) groups.push(['Cek kerawanan desa', villages.map(v => row(v.village_name, `${v.district_name}, ${v.regency_name}, ${v.province_name}`, `/?desa=${v.adm4_code}&nama=${encodeURIComponent(`${v.village_name}, ${v.district_name}`)}`))]);
        const pages = menus.filter(item => !query || has(`${item.title} ${item.note} ${item.words}`));
        if (pages.length) groups.push([query ? 'Menu' : 'Mau apa hari ini?', pages.map(item => row(item.title, item.note, item.href))]);
        // Kalimat tanya langsung menaruh "Tanya RAKSA" di atas. Tanpa JavaScript percakapan, tautannya tetap membuka Cek kabar.
        const chat = raw.length >= 3
            ? { ...row(`“${raw}”`, 'Dijawab dari laporan resmi terbaru', `/cek-fakta?kabar=${encodeURIComponent(raw)}#hasil`), ask: raw }
            : { ...row('Tanya RAKSA', 'Percakapan singkat, dijawab dari laporan resmi', '/cek-fakta'), ask: '' };
        groups[isQuestion(raw) || !raw ? 'unshift' : 'push']([raw ? 'Tanya RAKSA' : 'Bertanya', [chat]]);
        return groups;
    }
    function mark(index) {
        rows[active]?.setAttribute('aria-selected', 'false'); active = index;
        rows[index]?.setAttribute('aria-selected', 'true'); rows[index]?.scrollIntoView({ block: 'nearest' });
        if (rows[index]) input.setAttribute('aria-activedescendant', rows[index].id);
    }
    function paint() {
        rows = [];
        list.replaceChildren(...results().flatMap(([title, items]) => {
            const heading = el('li', title, 'finder-group'); heading.setAttribute('role', 'presentation');
            return [heading, ...items.map(item => {
                const node = el('li', undefined, 'finder-row'), link = el('a'); node.id = `cari-${rows.length}`; node.setAttribute('role', 'option'); node.setAttribute('aria-selected', 'false');
                link.href = item.href; link.tabIndex = -1; link.append(el('strong', item.title), el('span', item.note)); node.append(link); rows.push(node);
                if (item.ask !== undefined) link.addEventListener('click', event => { event.preventDefault(); dialog.close(); ask(item.ask); });
                const index = rows.length - 1; node.addEventListener('pointermove', () => { if (active !== index) mark(index); });
                return node;
            })];
        }));
        active = 0; mark(0);
        status.textContent = `${rows.length} hasil`;
    }
    async function findVillages() {
        const q = input.value.trim();
        ctl?.abort();
        if (q.length < 3 || isQuestion(q)) { if (villages.length) { villages = []; paint(); } return; }
        ctl = new AbortController();
        try { const { data } = await request('villages', { params: { q }, signal: ctl.signal, withFreshness: false }); villages = (data.items ?? []).slice(0, 5); paint(); } catch { /* Hasil lain tetap tampil. */ }
    }
    function open() {
        if (dialog.open) return;
        dialog.showModal(); input.select(); paint();
        if (!volcanoes) request('volcanoes', { withFreshness: false }).then(({ data }) => { volcanoes = data.items ?? []; if (dialog.open) paint(); }).catch(() => { volcanoes = null; });
    }

    input.addEventListener('input', () => { paint(); clearTimeout(timer); timer = setTimeout(findVillages, 240); });
    input.addEventListener('keydown', event => {
        const step = { ArrowDown: 1, ArrowUp: -1 }[event.key];
        if (step && rows.length) { event.preventDefault(); mark((active + step + rows.length) % rows.length); }
        if (event.key === 'Enter') { event.preventDefault(); rows[active]?.querySelector('a').click(); }
    });
    dialog.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
    // Tautan ke halaman yang sama tidak selalu memuat ulang, jadi jendela ditutup sendiri.
    list.addEventListener('click', event => { if (event.target.closest('a')) dialog.close(); });
    document.querySelectorAll('[data-finder-open]').forEach(button => button.addEventListener('click', open));
    document.addEventListener('keydown', event => { if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') { event.preventDefault(); open(); } });
}
