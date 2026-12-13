import { el } from '../dashboard/api.js';

const DAY = 864e5;

export function ago(iso, now = Date.now()) {
    const minutes = Math.max(0, Math.round((now - Date.parse(iso)) / 6e4));
    if (minutes < 60) return `${minutes} menit lalu`;
    if (minutes < 1440) return `${Math.round(minutes / 60)} jam lalu`;
    return `${Math.round(minutes / 1440)} hari lalu`;
}

export const within = (events, days, now = Date.now()) => events.filter(event => now - Date.parse(event.published_at) <= days * DAY);

/** Letusan dan abu dari gunung yang sama menjadi satu baris; gempa dan gerakan tanah tetap satu-satu. */
export function groupEvents(events) {
    const groups = new Map();
    for (const event of events) {
        const volcanic = ['letusan', 'abu-penerbangan'].includes(event.type) && event.volcano_code;
        const key = volcanic ? `gunung-${event.volcano_code}` : event.id;
        if (!groups.has(key)) groups.set(key, { key, latest: event, events: [] });
        groups.get(key).events.push(event);
    }
    return [...groups.values()].map(group => {
        if (!group.key.startsWith('gunung-')) return { ...group, type: group.latest.type, title: group.latest.headline, text: [group.latest.place, ...group.latest.facts].filter(Boolean).join('. ') };
        const eruptions = group.events.filter(event => event.type === 'letusan'), main = eruptions[0] ?? group.latest;
        const name = main.headline.replace(/ meletus$|,.*$/g, ''), ash = Math.max(0, ...eruptions.map(event => event.ash_height_m ?? 0));
        return {
            ...group, latest: main, type: main.type, volcano_code: main.volcano_code,
            title: eruptions.length > 1 ? `${name} meletus ${eruptions.length} kali` : main.headline,
            text: [main.place, eruptions.length > 1 && ash ? `Abu tertinggi ${ash.toLocaleString('id-ID')} m` : main.facts[0]].filter(Boolean).join('. '),
        };
    });
}

const list = new Intl.ListFormat('id', { type: 'conjunction' });

/** Kalimat keadaan sekarang. Hanya menyebut yang ada di laporan resmi. */
export function summarize(events, volcanoes, now = Date.now()) {
    const today = within(events, 1, now), raised = volcanoes.filter(v => v.activity_level >= 3).sort((a, b) => b.activity_level - a.activity_level);
    const erupting = new Set(today.filter(e => e.type === 'letusan' && e.volcano_code).map(e => e.volcano_code)).size;
    const quakes = today.filter(e => e.type === 'gempa'), tsunami = quakes.some(e => e.tsunami_potential);
    const strongest = quakes.reduce((best, e) => ((e.magnitude ?? 0) > (best?.magnitude ?? 0) ? e : best), null);

    let title = 'Tidak ada laporan gunung Siaga atau Awas';
    if (tsunami) title = 'Ada laporan gempa berpotensi tsunami';
    else if (raised.length) title = [[4, 'Awas'], [3, 'Siaga']].map(([level, word]) => {
        const names = raised.filter(v => v.activity_level === level).map(v => v.name);
        return names.length ? `${word}: ${list.format(names.length > 4 ? [...names.slice(0, 3), `${names.length - 3} gunung lain`] : names)}` : null;
    }).filter(Boolean).join('. ');

    const parts = [erupting ? `${erupting} gunung meletus` : 'Tidak ada laporan letusan', quakes.length ? `${quakes.length} gempa dilaporkan BMKG` : 'tidak ada laporan gempa'];
    const most = strongest?.magnitude ? `, terkuat M ${strongest.magnitude.toLocaleString('id-ID', { minimumFractionDigits: 1 })}` : '';
    return { title, text: `${parts.join(' dan ')} dalam 24 jam terakhir${most}.` };
}

const SHORT = 12;

export function renderFeed(root, groups, { onSelect, emptyText }) {
    if (!groups.length) { root.replaceChildren(el('li', emptyText, 'py-6 text-text-secondary')); return; }
    const rows = groups.map(group => {
        const item = el('li'), button = el('button', undefined, 'feed-item'), mark = el('i', undefined, 'raksa-mark'), time = el('time', ago(group.latest.published_at));
        button.type = 'button'; mark.dataset.type = group.type; mark.setAttribute('aria-hidden', 'true'); time.dateTime = group.latest.published_at;
        button.append(mark, el('strong', group.title), time, el('span', group.text));
        button.addEventListener('click', () => onSelect(group));
        item.append(button);
        return item;
    });
    root.replaceChildren(...rows.slice(0, SHORT));
    if (rows.length <= SHORT) return;
    const more = el('li'), button = el('button', `Tampilkan ${rows.length - SHORT} kejadian lain`, 'raksa-btn raksa-btn-ghost w-full');
    button.type = 'button';
    button.addEventListener('click', () => { more.remove(); root.append(...rows.slice(SHORT)); rows[SHORT].querySelector('button').focus(); });
    more.append(button); root.append(more);
}
