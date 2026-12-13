/**
 * Hitungan empat simulasi RAKSA. Murni: tanpa DOM, tanpa jaringan, bisa diuji dengan node --test.
 * Semua hasil adalah perkiraan untuk latihan kesiapsiagaan, bukan peringatan resmi.
 */
import { distanceKm } from '../maps/geo.js';

/* ---------- Kisi Mercator (piksel ubin 256 px) ---------- */
const WORLD = 256;
export const lonToX = (lon, z) => (lon + 180) / 360 * WORLD * 2 ** z;
export const latToY = (lat, z) => (1 - Math.asinh(Math.tan(lat * Math.PI / 180)) / Math.PI) / 2 * WORLD * 2 ** z;
export const xToLon = (x, z) => x / (WORLD * 2 ** z) * 360 - 180;
export const yToLat = (y, z) => Math.atan(Math.sinh(Math.PI * (1 - 2 * y / (WORLD * 2 ** z)))) * 180 / Math.PI;
export const cellMetres = (lat, z) => 40075016.686 * Math.cos(lat * Math.PI / 180) / (WORLD * 2 ** z);
export const cellAt = (grid, { lat, lon }) => {
    const col = Math.floor(lonToX(lon, grid.z) - grid.x0), row = Math.floor(latToY(lat, grid.z) - grid.y0);
    return col < 0 || row < 0 || col >= grid.width || row >= grid.height ? -1 : row * grid.width + col;
};
export const cellCenter = (grid, index) => ({ lat: yToLat(grid.y0 + Math.floor(index / grid.width) + 0.5, grid.z), lon: xToLon(grid.x0 + index % grid.width + 0.5, grid.z) });

/** Antrean prioritas biner di atas larik tetap; cepat untuk ratusan ribu sel. */
class MinHeap {
    constructor() { this.keys = []; this.values = []; }
    get size() { return this.keys.length; }
    push(key, value) {
        const { keys, values } = this;
        let i = keys.length; keys.push(key); values.push(value);
        while (i > 0) { const p = (i - 1) >> 1; if (keys[p] <= key) break; keys[i] = keys[p]; values[i] = values[p]; i = p; }
        keys[i] = key; values[i] = value;
    }
    pop() {
        const { keys, values } = this, top = values[0], key = keys.pop(), value = values.pop(), n = keys.length;
        this.key = n ? keys[0] : key;
        if (!n) return top;
        let i = 0;
        for (;;) {
            let c = 2 * i + 1; if (c >= n) break;
            if (c + 1 < n && keys[c + 1] < keys[c]) c++;
            if (keys[c] >= key) break;
            keys[i] = keys[c]; values[i] = values[c]; i = c;
        }
        keys[i] = key; values[i] = value;
        return top;
    }
}

export function random(seed) {
    let a = seed >>> 0;
    return () => { a = a + 0x6D2B79F5 | 0; let t = Math.imul(a ^ a >>> 15, 1 | a); t = t + Math.imul(t ^ t >>> 7, 61 | t) ^ t; return ((t ^ t >>> 14) >>> 0) / 4294967296; };
}

/* ---------- 1. Gempa: perkiraan guncangan ---------- */
/** Intensitas MMI, Allen, Wald & Worden (2012), persamaan jarak hiposenter. */
export function intensity(magnitude, hypocentralKm) {
    const near = -0.209 + 2.042 * Math.exp(magnitude - 5), r = Math.max(1, hypocentralKm);
    const mmi = 2.085 + 1.428 * magnitude - 1.402 * Math.log(Math.sqrt(r * r + near * near)) + (r > 50 ? 0.078 * Math.log(r / 50) : 0);
    return Math.min(10, Math.max(1, mmi));
}

/** Jarak permukaan (km) tempat guncangan turun ke `mmi`; 0 bila tidak pernah mencapai. */
export function intensityRadius(magnitude, depthKm, mmi) {
    if (intensity(magnitude, depthKm) < mmi) return 0;
    let low = 0, high = 1500;
    for (let i = 0; i < 40; i++) { const mid = (low + high) / 2; if (intensity(magnitude, Math.hypot(mid, depthKm)) >= mmi) low = mid; else high = mid; }
    return low;
}

const S_WAVE_KM_S = 3.5;
export function shakingAt(source, place) {
    const surface = distanceKm(source, place), hypocentral = Math.hypot(surface, source.depthKm);
    return { surface, mmi: intensity(source.magnitude, hypocentral), seconds: hypocentral / S_WAVE_KM_S };
}

/* ---------- 2. Abu: partikel hanyut mengikuti angin per ketinggian ---------- */
// Kecepatan jatuh butir abu (m/s) menurut garis tengah (mikron); Stokes untuk butir halus, data seret untuk butir kasar.
const FALL = [[10, 0.006], [30, 0.055], [63, 0.24], [125, 0.7], [250, 1.5], [500, 3.2], [1000, 5.5]];
export function fallSpeed(micron) {
    for (let i = 1; i < FALL.length; i++) {
        if (micron > FALL[i][0] && i < FALL.length - 1) continue;
        const [d0, v0] = FALL[i - 1], [d1, v1] = FALL[i];
        return v0 * (v1 / v0) ** (Math.log(micron / d0) / Math.log(d1 / d0));
    }
    return FALL.at(-1)[1];
}

const vector = layer => { const to = (layer.from_deg + 180) * Math.PI / 180, v = layer.speed_kmh / 3.6; return [v * Math.sin(to), v * Math.cos(to)]; };

/** Angin (timur, utara) m/s pada ketinggian dan jam pecahan tertentu. */
export function windAt(hours, hour, heightM) {
    const at = index => {
        const layers = hours[Math.max(0, Math.min(hours.length - 1, index))].layers;
        if (heightM <= layers[0].height_m) return vector(layers[0]);
        for (let i = 1; i < layers.length; i++) {
            if (heightM > layers[i].height_m) continue;
            const f = (heightM - layers[i - 1].height_m) / (layers[i].height_m - layers[i - 1].height_m), a = vector(layers[i - 1]), b = vector(layers[i]);
            return [a[0] + (b[0] - a[0]) * f, a[1] + (b[1] - a[1]) * f];
        }
        return vector(layers.at(-1));
    };
    const base = Math.floor(hour), f = hour - base, a = at(base), b = at(base + 1);
    return [a[0] + (b[0] - a[0]) * f, a[1] + (b[1] - a[1]) * f];
}

const STEP_S = 300, FRAME_STEPS = 3, GROUND_M = 200, DIFFUSION = 2000;
export const ASH_FRAME_MIN = STEP_S * FRAME_STEPS / 60;

/**
 * Jejak partikel abu. Hasil: per bingkai 15 menit, posisi [lon, lat], ketinggian (m), dan keadaan (0 belum keluar, 1 melayang, 2 jatuh).
 */
export function simulateAsh({ lat, lon, summitM, ashHeightM, durationMin, hours, totalHours = 24, count = 6000, seed = 7 }) {
    const rnd = random(seed), gauss = () => Math.sqrt(-2 * Math.log(1 - rnd())) * Math.cos(2 * Math.PI * rnd());
    const frames = totalHours * 60 / ASH_FRAME_MIN + 1, lonlat = new Float32Array(frames * count * 2), phase = new Uint8Array(frames * count), altitude = new Uint16Array(frames * count);
    const spread = Math.sqrt(2 * DIFFUSION * STEP_S), metresLon = 111320 * Math.cos(lat * Math.PI / 180);

    for (let p = 0; p < count; p++) {
        // Suzuki (1983): sebagian besar abu keluar di sekitar tiga perempat tinggi kolom.
        let share; do { share = rnd(); } while (rnd() * 0.14 > (1 - share) * Math.exp(4 * (share - 1)));
        let height = summitM + share * ashHeightM, x = 0, y = 0, state = 0;
        const start = rnd() * durationMin * 60, fall = fallSpeed(10 * 100 ** rnd());
        for (let step = 0; step < frames * FRAME_STEPS; step++) {
            const time = step * STEP_S;
            if (step % FRAME_STEPS === 0) {
                const i = step / FRAME_STEPS * count + p;
                lonlat[i * 2] = lon + x / metresLon; lonlat[i * 2 + 1] = lat + y / 110574; phase[i] = state; altitude[i] = state === 2 ? 0 : Math.max(0, height);
            }
            if (state === 2 || time < start) continue;
            state = 1;
            const [u, v] = windAt(hours, Math.min(time / 3600, hours.length - 1), height);
            x += u * STEP_S + gauss() * spread; y += v * STEP_S + gauss() * spread; height -= fall * STEP_S;
            if (height <= GROUND_M) state = 2;
        }
    }
    return { frames, count, lonlat, phase, altitude };
}

/** Menit pertama abu jatuh / awan abu melintas dalam `radiusKm` dari satu tempat. null = tidak sampai. */
export function ashArrival({ frames, count, lonlat, phase }, place, radiusKm = 12) {
    const dLat = radiusKm / 110.574, dLon = radiusKm / (111.32 * Math.cos(place.lat * Math.PI / 180)), need = Math.max(3, count / 2000);
    let fallen = null, overhead = null;
    for (let f = 0; f < frames && fallen === null; f++) {
        let air = 0, ground = 0;
        for (let i = f * count; i < (f + 1) * count; i++) {
            if (!phase[i] || Math.abs(lonlat[i * 2] - place.lon) > dLon || Math.abs(lonlat[i * 2 + 1] - place.lat) > dLat) continue;
            if (phase[i] === 2) ground++; else air++;
        }
        if (ground >= need) fallen = f * ASH_FRAME_MIN;
        if (overhead === null && air >= need) overhead = f * ASH_FRAME_MIN;
    }
    return { fallen, overhead };
}

/* ---------- 3. Lahar: menuruni lembah dari puncak ---------- */
const AROUND = [[-1, -1], [0, -1], [1, -1], [-1, 0], [1, 0], [-1, 1], [0, 1], [1, 1]];

/** Cekungan palsu pada data ketinggian diisi (priority-flood), lalu setiap sel mengalir ke tetangga tercuram. */
export function drainage({ width, height, data }) {
    const n = width * height, filled = Float32Array.from(data), down = new Int32Array(n).fill(-1), seen = new Uint8Array(n), heap = new MinHeap();
    for (let i = 0; i < n; i++) {
        const c = i % width, r = (i - c) / width;
        if (c === 0 || r === 0 || c === width - 1 || r === height - 1 || data[i] <= 0) { seen[i] = 1; heap.push(data[i], i); }
    }
    while (heap.size) {
        const i = heap.pop(), c = i % width, r = (i - c) / width;
        for (const [dc, dr] of AROUND) {
            const nc = c + dc, nr = r + dr; if (nc < 0 || nr < 0 || nc >= width || nr >= height) continue;
            const j = nr * width + nc; if (seen[j]) continue;
            seen[j] = 1; down[j] = i; filled[j] = Math.max(data[j], filled[i] + 0.001); heap.push(filled[j], j);
        }
    }
    for (let i = 0; i < n; i++) {
        if (down[i] < 0) continue;
        const c = i % width, r = (i - c) / width; let best = 0;
        for (const [dc, dr] of AROUND) {
            const nc = c + dc, nr = r + dr; if (nc < 0 || nr < 0 || nc >= width || nr >= height) continue;
            const j = nr * width + nc, slope = (filled[i] - filled[j]) / (dc && dr ? Math.SQRT2 : 1);
            if (slope > best) { best = slope; down[i] = j; }
        }
    }
    return down;
}

const LAHAR_FAST = 10, LAHAR_SLOW = 5, STEEP = Math.tan(3 * Math.PI / 180);

/**
 * Alur dari cincin di sekitar puncak sampai `maxKm` atau laut. Alur yang hanya dilewati sedikit titik awal dibuang.
 * Waktu: anggapan 10 m/s di lereng di atas 3 derajat dan 5 m/s di tempat landai.
 */
export function simulateLahar(grid, summit, { ringKm = 1, maxKm = 36, keep = 0.02 } = {}) {
    const down = drainage(grid), { width, data } = grid, cell = cellMetres(summit.lat, grid.z), top = cellAt(grid, summit);
    const c0 = top % width, r0 = (top - c0) / width, ring = ringKm * 1000 / cell, starts = new Set();
    for (let a = 0; a < 720; a++) starts.add(Math.round(r0 + ring * Math.sin(a * Math.PI / 360)) * width + Math.round(c0 + ring * Math.cos(a * Math.PI / 360)));

    const trace = start => {
        const cells = [], km = [], minutes = []; let i = start, distance = 0, seconds = 0;
        while (i >= 0 && distance <= maxKm * 1000) {
            cells.push(i); km.push(distance / 1000); minutes.push(seconds / 60);
            const j = down[i]; if (j < 0 || data[i] <= 0) break;
            const diagonal = Math.abs(j - i) !== 1 && Math.abs(j - i) !== width, length = diagonal ? cell * Math.SQRT2 : cell;
            distance += length; seconds += length / ((data[i] - data[j]) / length > STEEP ? LAHAR_FAST : LAHAR_SLOW); i = j;
        }
        return { cells, km, minutes };
    };
    const traces = [...starts].map(trace), visits = new Map();
    for (const { cells } of traces) for (const i of cells) visits.set(i, (visits.get(i) ?? 0) + 1);

    // Alur yang bergabung hanya digambar sekali: cabang berhenti di titik temu.
    const drawn = new Set(), paths = [];
    for (const t of traces.sort((a, b) => b.km.at(-1) - a.km.at(-1))) {
        const join = t.cells.findIndex(i => drawn.has(i)), end = join < 0 ? t.cells.length : join + 1;
        const from = t.cells.findIndex(i => visits.get(i) >= Math.max(2, starts.size * keep));
        if (from < 0 || end - from < 4 || (t.km[end - 1] - t.km[from]) < 1) continue;
        const points = [];
        for (let k = from; k < end; k++) { drawn.add(t.cells[k]); points.push({ ...cellCenter(grid, t.cells[k]), km: t.km[k], minutes: t.minutes[k], elevation: data[t.cells[k]] }); }
        if (join >= 0) points.at(-1).joins = true;
        paths.push(points);
    }
    return paths;
}

/**
 * Kepekatan (0-255) daratan yang berjarak sampai `reachM` dari alur, satu nilai per petak.
 * Satu bidang untuk semua alur, jadi pertemuan alur tidak menumpuk dan pangkal serta ekornya memudar.
 */
export function laharBand(grid, paths, { reachM = 500, maxKm = 36 } = {}) {
    const { width, height, data } = grid, band = new Uint8ClampedArray(width * height), step = (a, b, x) => { const t = Math.max(0, Math.min(1, (x - a) / (b - a))); return t * t * (3 - 2 * t); };
    for (const path of paths) {
        const reach = reachM / cellMetres(path[0].lat, grid.z), span = Math.ceil(reach + 1);
        for (const p of path) {
            const x = lonToX(p.lon, grid.z) - grid.x0 - 0.5, y = latToY(p.lat, grid.z) - grid.y0 - 0.5, strength = 255 * step(0, 0.9, p.km - path[0].km + 0.1) * (1 - step(maxKm * 0.8, maxKm, p.km));
            for (let r = Math.max(0, Math.round(y) - span); r <= Math.min(height - 1, Math.round(y) + span); r++) for (let c = Math.max(0, Math.round(x) - span); c <= Math.min(width - 1, Math.round(x) + span); c++) {
                const i = r * width + c; if (data[i] <= 0) continue;
                band[i] = Math.max(band[i], strength * (1 - step(reach - 1, reach + 1, Math.hypot(r - y, c - x))));
            }
        }
    }
    return band;
}

/** Titik alur terdekat dari satu tempat. */
export function nearestPath(paths, place) {
    let best = null;
    for (const path of paths) for (const p of path) { const metres = distanceKm(p, place) * 1000; if (!best || metres < best.metres) best = { ...p, metres }; }
    return best;
}

/* ---------- 4. Tsunami: waktu tempuh gelombang di laut ---------- */
const NEIGHBOURS = [[1, 0], [0, 1], [-1, 0], [0, -1], [1, 1], [1, -1], [-1, 1], [-1, -1], [2, 1], [1, 2], [-1, 2], [-2, 1], [-2, -1], [-1, -2], [1, -2], [2, -1]];

/** Lebar patahan (km) dari magnitudo, Wells & Coppersmith (1994). Dipakai sebagai jari-jari sumber gelombang. */
export const ruptureWidth = magnitude => 10 ** (-1.01 + 0.32 * magnitude);
export const waveSpeed = depthM => Math.sqrt(9.81 * Math.max(10, depthM));

/** Menit tiba di setiap sel laut (Dijkstra, gelombang panjang v = akar(g x kedalaman)). Infinity = darat / tidak terjangkau. */
export function simulateTsunami(grid, epicentre, magnitude, maxMinutes = Infinity) {
    const { width, height, data } = grid, n = width * height, times = new Float32Array(n).fill(Infinity), done = new Uint8Array(n), heap = new MinHeap();
    const rows = Float32Array.from({ length: height }, (_, r) => cellMetres(yToLat(grid.y0 + r + 0.5, grid.z), grid.z));
    const origin = cellAt(grid, epicentre), oc = origin % width, or = (origin - oc) / width, reach = Math.max(1, ruptureWidth(magnitude) * 1000 / rows[or]);
    for (let r = Math.max(0, Math.floor(or - reach)); r <= Math.min(height - 1, or + reach); r++) for (let c = Math.max(0, Math.floor(oc - reach)); c <= Math.min(width - 1, oc + reach); c++) {
        const i = r * width + c; if (data[i] < 0 && Math.hypot(r - or, c - oc) <= reach) { times[i] = 0; heap.push(0, i); }
    }
    while (heap.size) {
        const i = heap.pop(); if (done[i]) continue;
        done[i] = 1;
        const c = i % width, r = (i - c) / width, here = waveSpeed(-data[i]);
        for (const [dc, dr] of NEIGHBOURS) {
            const nc = c + dc, nr = r + dr; if (nc < 0 || nr < 0 || nc >= width || nr >= height) continue;
            const j = nr * width + nc; if (done[j] || data[j] >= 0) continue;
            // Langkah kuda tidak boleh melompati daratan sempit.
            if (Math.abs(dc) + Math.abs(dr) === 3 && data[(r + Math.trunc(dr / 2)) * width + c + Math.trunc(dc / 2)] >= 0) continue;
            const t = times[i] + Math.hypot(dc, dr) * rows[r] / ((here + waveSpeed(-data[j])) / 2) / 60;
            if (t < times[j] && t <= maxMinutes) { times[j] = t; heap.push(t, j); }
        }
    }
    return times;
}

/** Menit tiba paling awal di laut dalam `radiusKm` dari satu tempat; null bila jauh dari laut. */
export function tsunamiArrival(grid, times, place, radiusKm = 10) {
    const center = cellAt(grid, place); if (center < 0) return null;
    const { width, height } = grid, c0 = center % width, r0 = (center - c0) / width, reach = Math.ceil(radiusKm * 1000 / cellMetres(place.lat, grid.z));
    let best = Infinity;
    for (let r = Math.max(0, r0 - reach); r <= Math.min(height - 1, r0 + reach); r++) for (let c = Math.max(0, c0 - reach); c <= Math.min(width - 1, c0 + reach); c++) if (Math.hypot(r - r0, c - c0) <= reach) best = Math.min(best, times[r * width + c]);
    return Number.isFinite(best) ? best : null;
}
