import { request } from '../dashboard/api.js';
import { bearingDeg, boundsOf, circle, collection, compass, feature, point } from '../maps/geo.js';
import { loadLand, loadSea } from './dem.js';
import { AshLayer, FlowLayer, ShakeLayer, smooth, WAVE, WaveLayer } from './gpu.js';
import { ASH_FRAME_MIN, ashArrival, cellAt, intensityRadius, laharBand, nearestPath, shakingAt, tsunamiArrival, windAt, xToLon, yToLat } from './physics.js';

const number = (value, digits = 0) => value.toLocaleString('id-ID', { maximumFractionDigits: digits, minimumFractionDigits: digits });
export function duration(minutes) {
    const total = Math.max(1, Math.round(minutes)), hours = Math.floor(total / 60), rest = total % 60;
    return hours ? `${hours} jam${rest ? ` ${rest} menit` : ''}` : `${total} menit`;
}
const approx = minutes => (minutes >= 60 ? Math.round(minutes / 15) * 15 : Math.max(1, Math.round(minutes / 5) * 5 || minutes));
const metres = value => (value >= 1000 ? `${number(value / 1000, 1)} km` : `${number(Math.round(value / 10) * 10)} m`);

/* ---------- Abu ---------- */
export async function ash({ map, compute, cities, volcano, ashHeightM, durationMin, signal }) {
    const { data } = await request('wind-profile', { params: { lat: volcano.lat, lon: volcano.lon }, signal });
    if (!data.hours?.length) throw new Error('angin');
    const result = await compute('abu', { lat: volcano.lat, lon: volcano.lon, summitM: volcano.elevation_m, ashHeightM, durationMin, hours: data.hours, cities });

    // Pandangan awal mengikuti 98% butir sampai jam ke-9; sisanya tetap digambar di luar layar.
    const lons = [], lats = [], until = Math.min(result.phase.length, 36 * result.count);
    for (let i = 0; i < until; i += 23) if (result.phase[i]) { lons.push(result.lonlat[i * 2]); lats.push(result.lonlat[i * 2 + 1]); }
    lons.sort((a, b) => a - b); lats.sort((a, b) => a - b);
    const cut = values => [values[Math.floor(values.length * 0.01)], values[Math.floor(values.length * 0.99)]], [[w, e], [s, n]] = [cut(lons), cut(lats)];
    const { arrivals } = result, high = volcano.elevation_m + ashHeightM * 0.75, [east, north] = windAt(data.hours, 0, high), speed = Math.hypot(east, north) * 3.6;
    const layer = new AshLayer(map, 'sim-abu', volcano, result, { dark: document.documentElement.dataset.theme === 'dark', before: 'nama-laut-jauh' }).mount();

    // Arah = titik tengah seluruh abu enam jam setelah letusan, bukan kota yang kebetulan terkena.
    const at = Math.min(24, result.frames - 1) * result.count, middle = { lat: 0, lon: 0 };
    for (let i = at; i < at + result.count; i++) { middle.lon += result.lonlat[i * 2] / result.count; middle.lat += result.lonlat[i * 2 + 1] / result.count; }
    const start = Date.parse(data.hours[0].time), clock = new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit', weekday: 'short', timeZone: 'Asia/Jakarta' });
    return {
        bounds: [[w, s], [e, n]], frames: result.frames, speed: 9, initial: 0, rest: 24, windHeight: high,
        draw: frame => layer.draw(frame),
        label: frame => `${frame ? `${duration(frame * ASH_FRAME_MIN)} setelah letusan` : 'Saat letusan'} (${clock.format(start + frame * ASH_FRAME_MIN * 6e4)} WIB)`,
        key: [['#5F646D', 'Abu melayang'], ['#D8843F', 'Abu sudah jatuh']],
        title: `Abu bergerak ke ${compass(bearingDeg(volcano, middle))}`,
        text: `Bila Gunung ${volcano.name} meletus sekarang dengan abu setinggi ${number(ashHeightM)} m di atas puncak. Di ketinggian itu angin bertiup ${number(speed)} km/jam ke ${compass((Math.atan2(east, north) * 180 / Math.PI + 360) % 360)}.`,
        rows: arrivals.slice(0, 12).map(a => [a.city.name, `sekitar ${duration(approx(a.fallen))}`]), rowsTitle: 'Kota yang mulai kejatuhan abu',
        at(place) {
            const { fallen, overhead } = ashArrival(result, place);
            if (fallen !== null) return { tone: 'danger', text: `Abu mulai jatuh sekitar ${duration(approx(fallen))} setelah letusan.` };
            if (overhead !== null) return { tone: 'alert', text: `Awan abu melintas di atas sekitar ${duration(approx(overhead))} setelah letusan. Sedikit yang jatuh.` };
            return { tone: 'clear', text: 'Tidak terkena abu pada perhitungan ini. Arah angin bisa berubah.' };
        },
        remove: () => layer.remove(),
    };
}

/* ---------- Lahar ---------- */
const LAHAR_KM = 36;
/** Kepekatan per petak menjadi gambar satu warna. */
function tint({ width, height }, alpha, [r, g, b]) {
    const canvas = document.createElement('canvas'), ctx = canvas.getContext('2d'); canvas.width = width; canvas.height = height;
    const image = ctx.createImageData(width, height);
    for (let i = 0; i < alpha.length; i++) if (alpha[i]) image.data.set([r, g, b, alpha[i]], i * 4);
    ctx.putImageData(image, 0, 0);
    return canvas;
}
function corners({ x0, y0, width, height, z }) {
    const west = xToLon(x0, z), east = xToLon(x0 + width, z), north = yToLat(y0, z), south = yToLat(y0 + height, z);
    return [[west, north], [east, north], [east, south], [west, south]];
}
export async function lahar({ map, compute, volcano, signal }) {
    const grid = await loadLand(volcano, 1024, signal), paths = await compute('lahar', { grid, summit: { lat: volcano.lat, lon: volcano.lon } });
    if (!paths.length) throw new Error('alur');
    const last = Math.ceil(Math.max(...paths.map(path => path.at(-1).minutes)));
    // Pita 500 m di kiri dan kanan alur. Ekornya memudar supaya jelas hitungan berhenti di sana, bukan laharnya.
    map.addSource('sim-lahar-tepi', { type: 'canvas', canvas: tint(grid, laharBand(grid, paths.map(path => smooth(path)), { maxKm: LAHAR_KM }), [243, 199, 114]), coordinates: corners(grid), animate: false });
    map.addLayer({ id: 'sim-lahar-tepi', type: 'raster', source: 'sim-lahar-tepi', paint: { 'raster-opacity': 0.66, 'raster-fade-duration': 0 } }, 'jalan-kecil');
    const layer = new FlowLayer(map, 'sim-lahar', volcano, paths, { maxKm: LAHAR_KM, before: 'nama-laut-jauh' }).mount();

    const longest = Math.max(...paths.map(path => path.at(-1).km)), lats = paths.flat().map(p => p.lat), lons = paths.flat().map(p => p.lon);
    return {
        bounds: [[Math.min(...lons), Math.min(...lats)], [Math.max(...lons), Math.max(...lats)]], frames: last + 1, speed: 12, initial: 0, rest: last,
        draw: frame => layer.draw(frame),
        label: frame => `${frame} menit setelah lahar mulai turun`,
        key: [['#8A3B00', 'Jalur lahar'], ['#F3C772', 'Sampai 500 m dari jalur']],
        title: `Jalur lahar Gunung ${volcano.name}`,
        text: `Jalur mengikuti lembah sampai ${number(longest)} km dari puncak. Lahar bisa turun saat hujan lebat di puncak, juga ketika gunung tidak meletus.`,
        rows: [5, 10, 15, 20, 30].filter(km => km < longest).map(km => [`${km} km dari puncak`, `sekitar ${duration(Math.min(...paths.map(path => path.find(p => p.km >= km)?.minutes ?? Infinity)))}`]), rowsTitle: 'Waktu tiba tercepat',
        at(place) {
            const near = nearestPath(paths, place);
            if (near.metres <= 500) return { tone: 'danger', text: `Hanya ${metres(near.metres)} dari jalur lahar. Lahar bisa tiba sekitar ${duration(near.minutes)}. Kenali jalan menjauhi sungai.` };
            if (near.metres <= 2000) return { tone: 'alert', text: `${metres(near.metres)} dari jalur lahar terdekat. Jangan menyeberangi sungai saat hujan di puncak.` };
            return { tone: 'clear', text: `${metres(near.metres)} dari jalur lahar terdekat pada perhitungan ini.` };
        },
        remove() { layer.remove(); if (map.getLayer('sim-lahar-tepi')) map.removeLayer('sim-lahar-tepi'); if (map.getSource('sim-lahar-tepi')) map.removeSource('sim-lahar-tepi'); },
    };
}

/* ---------- Tsunami ---------- */
// Gelap = tiba lebih awal. Urut terang, jadi tetap terbaca tanpa membedakan rona.
const WAVE_LIMIT = 120;
export async function tsunami({ map, compute, cities, source, signal }) {
    const grid = await loadSea(source, 1280, 1152, signal);
    if (grid.data[cellAt(grid, source)] >= 0) throw new Error('darat');
    const times = await compute('tsunami', { grid, epicentre: source, magnitude: source.magnitude, maxMinutes: WAVE_LIMIT });
    const layer = new WaveLayer(map, 'sim-tsunami', source, { grid, times, limit: WAVE_LIMIT, before: 'negara-lain' }).mount();
    const arrivals = cities.map(city => ({ city, minutes: tsunamiArrival(grid, times, city) })).filter(a => a.minutes !== null && a.minutes <= WAVE_LIMIT * 0.9).sort((a, b) => a.minutes - b.minutes);
    return {
        bounds: boundsOf(circle(source, 620)), frames: WAVE_LIMIT + 1, speed: 11, initial: 0, rest: 40,
        draw: frame => layer.draw(frame),
        label: frame => (frame ? `${frame} menit setelah gempa` : 'Saat gempa'),
        key: WAVE.map(([, color, text]) => [color, text]),
        title: arrivals.length ? `Pantai ${arrivals[0].city.name}: sekitar ${duration(arrivals[0].minutes)}` : 'Tidak ada kota pantai yang terjangkau dalam 2 jam',
        text: `Bila gempa M ${number(source.magnitude, 1)} di titik ini menimbulkan tsunami. Yang dihitung waktu tiba gelombang pertama, bukan tingginya.`,
        rows: arrivals.slice(0, 14).map(a => [a.city.name, `sekitar ${duration(a.minutes)}`]), rowsTitle: 'Waktu tiba di kota pantai',
        at(place) {
            const minutes = tsunamiArrival(grid, times, place);
            if (minutes === null) return { tone: 'clear', text: 'Lebih dari 10 km dari laut, atau gelombang belum tiba dalam 2 jam.' };
            return { tone: minutes < 60 ? 'danger' : 'alert', text: `Gelombang pertama bisa tiba di pantai terdekat sekitar ${duration(minutes)} setelah gempa. Gempa kuat di pantai: langsung ke tempat tinggi.` };
        },
        remove: () => layer.remove(),
    };
}

/* ---------- Gempa ---------- */
export const MMI = { 3: ['III', 'Terasa di dalam rumah', '#CFE8F7'], 4: ['IV', 'Jendela dan pintu bergetar', '#86C5E8'], 5: ['V', 'Dirasakan hampir semua orang', '#F0E442'], 6: ['VI', 'Semua orang merasakan, plester bisa jatuh', '#E69F00'], 7: ['VII', 'Bangunan lemah rusak', '#D55E00'], 8: ['VIII', 'Bangunan lemah rusak berat', '#A3123A'] };
const feltAs = mmi => MMI[Math.min(8, Math.max(3, Math.floor(mmi)))];

export async function quake({ map, cities, source }) {
    const rings = Object.entries(MMI).map(([level, [roman, , color]]) => ({ roman, color, level: Number(level), km: intensityRadius(source.magnitude, source.depthKm, Number(level)) })).filter(ring => ring.km > 1);
    const felt = cities.map(city => ({ city, ...shakingAt(source, city) })).filter(a => a.mmi >= 3).sort((a, b) => b.mmi - a.mmi), widest = rings[0]?.km ?? 50;
    const reach = Math.max(80, intensityRadius(source.magnitude, source.depthKm, 2.7)), layer = new ShakeLayer(map, 'sim-gempa-isi', source, { reachKm: reach, colors: Object.fromEntries(Object.entries(MMI).map(([level, [, , color]]) => [level, color])), before: 'nama-laut-jauh' }).mount();
    map.addSource('sim-gempa', { type: 'geojson', data: collection(rings.map(ring => feature(circle(source, ring.km), ring))) });
    map.addSource('sim-gempa-label', { type: 'geojson', data: collection(rings.filter(ring => ring.km > widest * 0.14).map(ring => { const [lon, lat] = circle(source, ring.km).coordinates[0][0]; return point({ lat, lon }, ring); })) });
    map.addLayer({ id: 'sim-gempa-garis', type: 'line', source: 'sim-gempa', paint: { 'line-color': '#10242F', 'line-width': 1, 'line-opacity': 0.4 } }, 'nama-laut-jauh');
    map.addLayer({ id: 'sim-gempa-label', type: 'symbol', source: 'sim-gempa-label', layout: { 'text-field': ['get', 'roman'], 'text-font': ['noto-bold'], 'text-size': 14, 'text-allow-overlap': true }, paint: { 'text-color': '#10242F', 'text-halo-color': '#FFFFFF', 'text-halo-width': 2 } });
    const STEP = 2, waveKm = frame => Math.sqrt(Math.max(0, (frame * STEP * 3.5) ** 2 - source.depthKm ** 2)), frames = Math.ceil(Math.hypot(reach, source.depthKm) / 3.5 / STEP) + 2;
    return {
        bounds: boundsOf(circle(source, Math.max(60, Math.min(widest, 520)))), frames, speed: Math.max(10, frames / 9), initial: 0, rest: frames - 1,
        draw: frame => layer.draw(waveKm(frame)),
        label: frame => `${frame * STEP} detik setelah gempa`,
        key: rings.slice().reverse().map(ring => [ring.color, `${ring.roman} ${MMI[ring.level][1]}`]),
        title: felt.length ? `Paling kuat di ${felt[0].city.name}: ${feltAs(felt[0].mmi)[0]} MMI` : 'Kemungkinan tidak terasa di kota besar',
        text: `Perkiraan guncangan gempa M ${number(source.magnitude, 1)} pada kedalaman ${number(source.depthKm)} km. Garis biru adalah getaran yang merambat.`,
        rows: felt.slice(0, 14).map(a => [a.city.name, `${feltAs(a.mmi)[0]} MMI, ${a.seconds < 60 ? `${Math.round(a.seconds)} detik` : duration(a.seconds / 60)}`]), rowsTitle: 'Guncangan dan waktu tiba getaran',
        at(place) {
            const { mmi, seconds, surface } = shakingAt(source, place), [roman, words] = feltAs(mmi);
            if (mmi < 3) return { tone: 'clear', text: `${number(surface)} km dari pusat gempa. Kemungkinan tidak terasa.` };
            return { tone: mmi >= 6 ? 'danger' : 'alert', text: `Sekitar ${roman} MMI: ${words.toLowerCase()}. Getaran kuat tiba kira-kira ${Math.round(seconds)} detik setelah gempa.` };
        },
        remove() { layer.remove(); for (const id of ['sim-gempa-garis', 'sim-gempa-label']) if (map.getLayer(id)) map.removeLayer(id); for (const id of ['sim-gempa', 'sim-gempa-label']) if (map.getSource(id)) map.removeSource(id); },
    };
}
