import { isObject, validLocation } from './api.js';

export const text = value => (typeof value === 'string' && value.trim() ? value.trim() : null);

/** [kunci petak sekitar, kunci respons audit, nama]. */
export const HAZARDS = Object.freeze([
    ['gunung_api', 'volcano_krb', 'Gunung api'],
    ['gempa', 'earthquake_krb', 'Gempa bumi'],
    ['tsunami', 'tsunami_krb', 'Tsunami'],
    ['gerakan_tanah', 'ground_movement_zkgt', 'Gerakan tanah'],
]);

export function normalizeAudit(data) {
    const loc = data?.location, lon = loc?.lon ?? loc?.lng;
    if (!isObject(loc) || !validLocation(loc.lat, lon) || !isObject(data.official_pvmbg_zones)) throw new Error('Kontrak audit lokasi tidak valid');
    if (loc.lon != null && loc.lng != null && loc.lon !== loc.lng) throw new Error('Koordinat tidak konsisten');
    return { ...data, location: { ...loc, lon } };
}

/** Tingkat 0..4 untuk gambar saja; teks resmi selalu ditampilkan. null = istilah tidak dikenali. */
export function zoneLevel(key, zone) {
    if (!isObject(zone)) return 0;
    if (key === 'volcano_krb') return { 1: 2, 2: 3, 3: 4 }[zone.indga] ?? null;
    const label = (text(zone.kelas) ?? text(zone.unsur) ?? '').toLowerCase();
    if (label.includes('sangat rendah')) return 1;
    if (label.includes('rendah')) return 2;
    if (label.includes('menengah') || label.includes('sedang')) return 3;
    return label.includes('tinggi') ? 4 : null;
}

// Sumber masih menulis "Gempabumi" dan "Gunungapi"; ejaan bakunya dua kata.
const spell = value => value?.replace(/\b(gempa|gunung)(bumi|api)\b/gi, (_, first, second) => `${first} ${/^[A-Z]{2}/.test(first) ? second.toUpperCase() : /^[A-Z]/.test(first) ? second[0].toUpperCase() + second.slice(1) : second}`) ?? null;

// Ringkasan satu zona resmi; `available=false` tidak boleh dibaca sebagai "di luar kawasan rawan".
export function describeZone(key, zone, available) {
    if (!available) return { headline: 'Data peta resmi tidak tersedia', detail: 'Periksa MAGMA Indonesia.', hazard: false };
    if (!isObject(zone)) return { headline: 'Tidak tercatat di kawasan rawan. Bukan jaminan aman.', detail: null, hazard: false };
    if (key === 'volcano_krb') {
        const roman = { 1: 'I', 2: 'II', 3: 'III' }[zone.indga];
        return { headline: [roman ? `KRB ${roman}` : 'Kawasan rawan bencana', spell(text(zone.namobj))].filter(Boolean).join(', '), detail: spell(text(zone.remark)), hazard: true };
    }
    if (key === 'ground_movement_zkgt') return { headline: text(zone.unsur) ?? 'Tercatat, tingkat tidak disebutkan', detail: text(zone.keterangan), hazard: true };
    return { headline: spell(text(zone.kelas) ?? text(zone.unsur)) ?? 'Tercatat di kawasan rawan', detail: spell(text(zone.namobj) ?? text(zone.remark)), hazard: true };
}

/** Bahaya dengan tingkat tertinggi di titik ini: yang paling perlu dibandingkan dengan sekitar. */
export function worstHazard(data) {
    return HAZARDS.map(([id, key]) => [id, zoneLevel(key, data.official_pvmbg_zones[key]) ?? 3]).sort((a, b) => b[1] - a[1])[0][0];
}

const CAUTION = 'Data resmi tidak lengkap atau tidak terkini. Anggap belum diketahui, bukan aman.';

// Satu kalimat kesimpulan. Data yang hilang atau lama tidak boleh pernah berakhir pada "tidak ada bahaya".
export function conclude(data, state) {
    const zones = data.official_pvmbg_zones, available = data.official_zones_available !== false;
    const volcano = data.nearest_volcano, weather = data.weather_and_compound;

    // Yang sedang berlangsung dipisah dari kerawanan tetap: keduanya butuh tindakan berbeda.
    const ongoing = [];
    const quake = data.nearest_recent_quake;
    // Gempa berpotensi tsunami beberapa hari lalu bukan lagi keadaan sekarang.
    if (quake?.tsunami_potential === true && !(Date.now() - Date.parse(quake.official_published_at) > 864e5)) ongoing.push('Ada laporan gempa berpotensi tsunami di dekat sini. Cek arahan resmi sekarang.');
    if (volcano?.in_official_radius === true) ongoing.push(`Berada di dalam radius yang harus dijauhi dari Gunung ${text(volcano.name) ?? 'api'}.`);
    const inSector = volcano?.in_official_radius !== true && volcano?.distance_km <= volcano?.sectoral_km;
    if (inSector) ongoing.push(`Rekomendasi Gunung ${text(volcano.name) ?? 'api'} menyebut jarak sampai ${volcano.sectoral_km.toLocaleString('id-ID')} km untuk arah atau sungai tertentu. Baca apakah tempat ini termasuk.`);
    if (volcano?.in_ash_plume_sector === true) ongoing.push('Berada di arah perkiraan sebaran abu.');
    if (weather?.available !== false && weather?.rain_slope_score_1_to_5 >= 4) ongoing.push('Hujan lebat di daerah berlereng (analisis RAKSA).');

    const listed = available ? HAZARDS.filter(([, key]) => isObject(zones[key])).map(([, key, name]) => ({ name: name.toLowerCase(), level: zoneLevel(key, zones[key]) })) : [];
    const names = level => listed.filter(zone => zone.level === level).map(zone => zone.name).join(', ');
    const mapped = [[4, 'Kerawanan tinggi'], [3, 'Kerawanan menengah'], [2, 'Kerawanan rendah'], [1, 'Kerawanan sangat rendah'], [null, 'Tercatat di peta rawan']].filter(([level]) => names(level)).map(([level, label]) => `${label}: ${names(level)}.`);

    if (ongoing.length) return { tone: 'danger', title: volcano?.in_official_radius === true ? 'Segera keluar dari sini' : 'Waspada sekarang', reasons: [...ongoing, ...mapped] };
    if (listed.some(zone => zone.level === null || zone.level >= 3)) return { tone: 'alert', title: 'Daerah ini rawan', reasons: mapped };
    if (!available || state !== 'LIVE') return { tone: 'unknown', title: 'Belum bisa disimpulkan', reasons: [...mapped, CAUTION] };
    if (mapped.length) return { tone: 'clear', title: 'Kerawanannya rendah', reasons: [...mapped, 'Rendah bukan berarti tidak mungkin terjadi.'] };
    return { tone: 'clear', title: 'Tidak tercatat di kawasan rawan', reasons: ['Berdasarkan data yang tersedia saat ini. Ini bukan jaminan aman.'] };
}
