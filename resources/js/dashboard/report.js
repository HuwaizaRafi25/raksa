import { LEVEL_NAMES } from '../maps/palette.js';
import { shareLocation } from './share.js';
import { speakButton } from './speech.js';
import { el, finite, isObject, stateOf, timestamp } from './api.js';
import { HAZARDS, conclude, describeZone, text, zoneLevel } from './audit.js';

// Sumber menulis nama daerah dengan huruf besar semua.
const properName = value => value.toLowerCase().replace(/(^|[\s-])\p{L}/gu, letter => letter.toUpperCase());
const num = (value, unit) => (finite(value) ? `${value.toLocaleString('id-ID', { maximumFractionDigits: 1 })} ${unit}` : 'tidak tersedia');

function gauge(level) {
    const node = el('span', undefined, 'raksa-gauge');
    node.dataset.level = level ?? 0; node.setAttribute('aria-hidden', 'true');
    node.append(...Array.from({ length: 4 }, () => el('i')));
    return node;
}

function part(title, ...children) {
    const node = el('section', undefined, 'report-part');
    node.append(el('h3', title), ...children.filter(Boolean));
    return node;
}

function row(title, aside, ...lines) {
    const node = el('li');
    node.append(el('b', title), aside instanceof Node ? aside : el('span', aside ?? ''));
    for (const line of lines) if (line) node.append(el('p', line));
    return node;
}

function hazardList(data) {
    const zones = data.official_pvmbg_zones, available = data.official_zones_available !== false, list = el('ul', undefined, 'hazard-list');
    for (const [, key, name] of HAZARDS) {
        const info = describeZone(key, zones[key], available);
        list.append(row(name, available ? gauge(zoneLevel(key, zones[key])) : 'Tidak tersedia', info.headline, info.hazard ? info.detail : null));
    }
    return list;
}

function nearList(data) {
    const list = el('ul', undefined, 'hazard-list'), v = data.nearest_volcano, q = data.nearest_recent_quake, w = data.weather_and_compound;
    if (isObject(v)) {
        list.append(row(`Gunung ${text(v.name) ?? 'api'}`, num(v.distance_km, 'km'), `Tingkat aktivitas: ${LEVEL_NAMES[v.activity_level ?? 0]}.`,
            finite(v.parsed_radius_km) ? `${v.in_official_radius ? 'Titik ini di dalam' : 'Titik ini di luar'} radius yang harus dijauhi (${num(v.parsed_radius_km, 'km')}).` : null,
            v.in_ash_plume_sector && finite(v.ash_eta_minutes) ? `Abu diperkirakan tiba sekitar ${v.ash_eta_minutes} menit setelah letusan (analisis kasar RAKSA).` : null));
    }
    if (isObject(q)) list.append(row(`Gempa M ${finite(q.magnitude) ? q.magnitude.toLocaleString('id-ID', { minimumFractionDigits: 1 }) : '?'}`, num(q.surface_distance_km, 'km'), `Kedalaman ${num(q.depth_km, 'km')}. ${timestamp(q.official_published_at)}.`, q.tsunami_potential ? 'Laporan menyebut berpotensi tsunami.' : null));
    if (isObject(w) && w.available !== false) list.append(row('Hujan 24 jam', num(w.rain_24h_mm, 'mm'), `Kemiringan lereng ${num(w.slope_deg, 'derajat')}. Kewaspadaan hujan dan lereng: ${text(w.rain_slope_label) ?? 'tidak tersedia'}.`, 'Analisis RAKSA dari Open-Meteo, bukan status resmi.'));
    else list.append(row('Hujan 24 jam', 'Tidak tersedia', 'Bukan berarti tidak hujan.'));
    return list;
}

/** Rapor satu titik. `extras` = bagian tambahan (mis. kerawanan sekitar) setelah tabel bahaya. */
export function renderReport(root, result, { onBack, extras, warning }) {
    const { data, meta } = result, state = stateOf(meta), loc = data.location, verdict = conclude(data, state);
    const back = el('button', 'Kembali ke daftar kejadian', 'raksa-btn raksa-btn-ghost mt-4 -ml-3');
    back.type = 'button'; back.addEventListener('click', onBack);
    const title = el('h2', [loc.village_name, loc.regency, loc.province].filter(text).map(properName).join(', ') || 'Titik yang dipilih');
    title.id = 'report-title'; title.tabIndex = -1;
    const box = el('div', undefined, 'verdict'), reasons = el('ul');
    box.dataset.tone = verdict.tone; reasons.append(...verdict.reasons.map(reason => el('li', reason))); box.append(el('h3', verdict.title), reasons);

    const actions = (data.citizen_actions_3_steps ?? []).filter(text), steps = el('ol', undefined, 'raksa-steps');
    steps.append(...actions.map(action => { const item = el('li'); item.append(el('span', action)); return item; }));
    const buttons = el('div', undefined, 'raksa-chips mt-4'), share = el('button', 'Bagikan rapor', 'raksa-chip');
    share.type = 'button'; share.addEventListener('click', () => shareLocation(loc, share)); buttons.append(share);
    const keep = el('a', 'Simpan untuk keluarga', 'raksa-chip'); keep.href = `/paspor-siaga?lat=${loc.lat.toFixed(5)}&lon=${loc.lon.toFixed(5)}`; buttons.append(keep);
    if (actions.length) {
        const listen = el('button', 'Dengarkan', 'raksa-chip'); listen.type = 'button'; buttons.append(listen);
        speakButton(listen, () => `${verdict.title}. ${verdict.reasons.join(' ')} Yang harus dilakukan. ${actions.join(' ')} Ikuti arahan resmi PVMBG dan BPBD.`);
    }
    const advisory = data.official_pvmbg_zones.volcano_advisory;

    root.replaceChildren(...[
        back, title, el('p', `${loc.lat.toFixed(4)}, ${loc.lon.toFixed(4)}`, 'raksa-source-label raksa-mono'), box,
        state === 'LIVE' ? null : el('p', 'Data zona ini bukan data terbaru. Periksa ulang atau buka MAGMA Indonesia.', 'raksa-alert raksa-alert-warning'),
        warning ? el('p', `${warning} Saat hujan lama, menjauh dari lereng dan sungai.`, 'raksa-alert raksa-alert-warning') : null,
        isObject(advisory) ? el('p', `Pemodelan sementara PVMBG, bukan KRB resmi: ${text(advisory.remark) ?? text(advisory.namobj) ?? 'lihat MAGMA Indonesia'}`, 'raksa-alert raksa-alert-warning') : null,
        part('Yang harus dilakukan', actions.length ? steps : el('p', 'Ikuti arahan BPBD dan PVMBG setempat. Dalam bahaya, telepon 112.'), buttons),
        part('Menurut peta rawan resmi', hazardList(data), el('p', `PVMBG, diambil ${timestamp(meta.server_synced_at)}`, 'raksa-source-label mt-2')),
        extras, part('Terdekat dari titik ini', nearList(data)),
    ].filter(Boolean));
    title.focus({ preventScroll: true });
}
