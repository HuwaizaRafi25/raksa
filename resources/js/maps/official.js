import { ZONE_COLORS } from './palette.js';

/**
 * Peta resmi PVMBG (WMS publik), diambil lewat server RAKSA.
 * Warna aslinya hijau, kuning, dan magenta menyala: sulit dibedakan mata buta warna dan menyilaukan.
 * Tiap warna sumber dipetakan ke tingkat yang sama di palet RAKSA. Batas zona tidak diubah.
 */
const CYAN = [0, 255, 255], GREEN = [0, 255, 0], YELLOW = [255, 255, 0], MAGENTA = [255, 0, 255], WATER = '#6FA3BF';
const FOUR = [[CYAN, ZONE_COLORS[1]], [GREEN, ZONE_COLORS[2]], [YELLOW, ZONE_COLORS[3]], [MAGENTA, ZONE_COLORS[4]]];
const legend4 = [[ZONE_COLORS[1], 'Sangat rendah'], [ZONE_COLORS[2], 'Rendah'], [ZONE_COLORS[3], 'Menengah'], [ZONE_COLORS[4], 'Tinggi']];
const KRB = ['#F4DA8E', '#E69F00', '#B33F00'], FAULT = '#B5508B';
const HEIGHT = ['#9BD0EE', '#56B4E9', '#E8D33B', '#E69F00', '#D55E00', '#A3123A', '#3D0714'];

export const KRB_LAYERS = Object.freeze({
    'krb-gunung': {
        name: 'Gunung api', title: 'Kawasan rawan letusan', map: [[YELLOW, KRB[0]], [[255, 255, 51], KRB[0]], [[255, 155, 189], KRB[1]], [[255, 177, 204], KRB[1]], [[255, 50, 82], KRB[2]], [[255, 91, 117], KRB[2]], [[255, 255, 255], null]],
        legend: [[KRB[0], 'KRB I: bisa dilewati lahar'], [KRB[1], 'KRB II: bisa dilewati awan panas'], [KRB[2], 'KRB III: paling dekat kawah, paling berbahaya']], zoom: 'Perbesar ke satu gunung untuk melihat batasnya.',
    },
    'krb-gempa': { name: 'Gempa', title: 'Kawasan rawan guncangan gempa', map: FOUR, legend: legend4 },
    'krb-tsunami': { name: 'Tsunami', title: 'Kawasan rawan tsunami', map: FOUR, legend: legend4.slice(1), zoom: 'Baru sebagian pantai yang dipetakan. Pantai tanpa warna belum tentu aman.' },
    'krb-longsor': { name: 'Longsor', title: 'Rawan gerakan tanah', map: [...FOUR, [[30, 0, 200], WATER], [[0, 0, 0], '#4C6471']], legend: legend4 },
    'krb-likuefaksi': { name: 'Likuefaksi', title: 'Tanah bisa melunak saat gempa', map: FOUR, legend: [[ZONE_COLORS[2], 'Rendah'], [ZONE_COLORS[3], 'Sedang'], [ZONE_COLORS[4], 'Tinggi']] },
    'tinggi-tsunami': {
        name: 'Tinggi tsunami', title: 'Kemungkinan tinggi tsunami di pantai', map: [[CYAN, HEIGHT[0]], [GREEN, HEIGHT[1]], [YELLOW, HEIGHT[2]], [[255, 165, 0], HEIGHT[3]], [[255, 0, 0], HEIGHT[4]], [[196, 0, 0], HEIGHT[5]], [[41, 0, 0], HEIGHT[6]]],
        legend: [[HEIGHT[0], 'Di bawah 0,5 m'], [HEIGHT[1], '0,5 sampai 1 m'], [HEIGHT[2], '1 sampai 2 m'], [HEIGHT[3], '2 sampai 3 m'], [HEIGHT[4], '3 sampai 10 m'], [HEIGHT[5], '10 sampai 20 m'], [HEIGHT[6], 'Di atas 20 m']],
    },
});
export const LINE_LAYERS = Object.freeze({
    patahan: { name: 'Patahan aktif', map: [[YELLOW, FAULT]] },
    megathrust: { name: 'Zona megathrust', map: [[[170, 170, 170], '#CC79A7', 0.34], [[0, 0, 0], '#7E3A5F']] },
});

const rgb = hex => [1, 3, 5].map(i => parseInt(hex.slice(i, i + 2), 16));

/** Ganti rona tiap piksel ke warna terdekat di daftar. `null` berarti dihapus. */
export function recolor(pixels, map) {
    const table = map.map(([from, to, alpha]) => [from, to && rgb(to), alpha ?? null]);
    let lastKey = -1, hit = null;
    for (let i = 0; i < pixels.length; i += 4) {
        const alpha = pixels[i + 3];
        if (alpha === 0) continue;
        const r = pixels[i], g = pixels[i + 1], b = pixels[i + 2], key = r << 16 | g << 8 | b;
        // Piksel bertetangga hampir selalu sewarna, jadi jawaban terakhir dipakai ulang.
        if (key !== lastKey) {
            lastKey = key; let near = Infinity;
            for (const row of table) { const [from] = row, d = (r - from[0]) ** 2 + (g - from[1]) ** 2 + (b - from[2]) ** 2; if (d < near) { near = d; hit = row; } }
        }
        const [, to, fixed] = hit;
        if (!to) { pixels[i + 3] = 0; continue; }
        pixels[i] = to[0]; pixels[i + 1] = to[1]; pixels[i + 2] = to[2];
        if (fixed !== null) pixels[i + 3] = alpha * fixed; else if (alpha > 40) pixels[i + 3] = 255;
    }
    return pixels;
}

let registered = false;
export function registerOfficialProtocol(maplibregl) {
    if (registered) return;
    registered = true;
    maplibregl.addProtocol('pvmbg', async (params, abort) => {
        const path = params.url.replace('pvmbg://', ''), key = path.split('/')[0], layer = KRB_LAYERS[key] ?? LINE_LAYERS[key];
        const response = await fetch(`${location.origin}/peta/${path}`, { signal: abort.signal });
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        const bitmap = await createImageBitmap(await response.blob(), { premultiplyAlpha: 'none', colorSpaceConversion: 'none' });
        const canvas = typeof OffscreenCanvas === 'function' ? new OffscreenCanvas(bitmap.width, bitmap.height) : Object.assign(document.createElement('canvas'), { width: bitmap.width, height: bitmap.height });
        const ctx = canvas.getContext('2d', { willReadFrequently: true });
        ctx.drawImage(bitmap, 0, 0); bitmap.close();
        const image = ctx.getImageData(0, 0, canvas.width, canvas.height);
        recolor(image.data, layer.map);
        return { data: await createImageBitmap(image) };
    });
}

export const tileSource = key => ({ type: 'raster', tiles: [`pvmbg://${key}/{z}/{x}/{y}.png`], tileSize: 256, minzoom: 4, maxzoom: 13, bounds: [94.5, -11.6, 141.2, 6.6], attribution: 'Peta kerawanan © PVMBG, Badan Geologi' });
