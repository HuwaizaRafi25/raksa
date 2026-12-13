/**
 * Laporan resmi menjadi keadaan awal simulasi. Murni, supaya bisa diuji dengan node --test.
 * Simulasi mulai dari laporan; keadaan karangan pengguna selalu ditandai "simulasi bebas".
 */
const BEARING = { utara: 0, 'timur laut': 45, timur: 90, tenggara: 135, selatan: 180, 'barat daya': 225, barat: 270, 'barat laut': 315 };
/** Arah abu dari laporan dalam derajat. null = tidak disebut atau tidak dikenali, jadi tidak ditebak. */
export const reportedBearing = text => BEARING[String(text ?? '').trim().toLowerCase()] ?? null;

/** Lama letusan (detik) dari fakta laporan, misalnya "Durasi 1.127 detik". */
export function reportedSeconds(event) {
    const found = event.facts?.map(fact => /^Durasi ([\d.]+) detik$/.exec(fact)?.[1]).find(Boolean);
    return found ? Number(found.replaceAll('.', '')) : null;
}

/** Letusan satu gunung, terbaru dulu: yang tinggi abunya teramati, dan jumlah yang tidak. */
export function eruptionsOf(events, code) {
    const all = events.filter(event => event.type === 'letusan' && event.volcano_code === code), seen = all.filter(event => event.ash_height_m > 0);
    return { seen, unseen: all.length - seen.length };
}

/** Letusan yang dimaksud tautan. Peringatan penerbangan dicocokkan dengan letusan gunung yang sama dalam 15 menit. */
export function linkedEruption(events, id) {
    const event = events.find(item => item.id === id);
    if (!event || event.type !== 'abu-penerbangan') return event ?? null;
    const gap = item => Math.abs(Date.parse(item.published_at) - Date.parse(event.published_at));
    return events.filter(item => item.type === 'letusan' && item.volcano_code === event.volcano_code && gap(item) <= 15 * 6e4).sort((a, b) => gap(a) - gap(b))[0] ?? event;
}

/** Laporan gempa yang persis sama dengan titik, magnitudo, dan kedalaman simulasi. null = keadaan karangan. */
export const reportedQuake = (events, source) => events.find(event => event.type === 'gempa' && event.lat !== null && Math.abs(event.lat - source.lat) < 0.002 && Math.abs(event.lon - source.lon) < 0.002 && Math.abs(event.magnitude - source.magnitude) < 0.05 && Math.abs((event.depth_km ?? 10) - source.depthKm) < 0.5) ?? null;

export const STEER_HOURS = 6;
/** Selisih sudut terpendek, -180 sampai 180. */
export const turn = (from, to) => ((to - from + 540) % 360) - 180;
/**
 * Angin model diputar supaya pada saat letusan searah dengan abu yang dilihat petugas.
 * Putarannya berkurang sampai nol di jam ke-6, sesudah itu murni prakiraan angin. Kecepatan tidak diubah.
 */
export function steer(hours, modelBearing, seenBearing) {
    const angle = turn(modelBearing, seenBearing);
    return hours.map((hour, i) => ({ ...hour, layers: hour.layers.map(layer => ({ ...layer, from_deg: (layer.from_deg + angle * Math.max(0, 1 - i / STEER_HOURS) + 360) % 360 })) }));
}
