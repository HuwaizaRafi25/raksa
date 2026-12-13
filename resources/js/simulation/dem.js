import { latToY, lonToX } from './physics.js';

/**
 * Darat: Mapterhorn (Copernicus GLO-30), ubin 512 px. Laut: salinan AWS Terrain Tiles zoom 6 di server sendiri.
 * Keduanya berformat terrarium: warna piksel adalah angka ketinggian.
 */
const LAND = { size: 512, url: (z, x, y) => `https://tiles.mapterhorn.com/${z - 1}/${x}/${y}.webp` };
const SEA = { size: 256, url: (z, x, y) => `/data/laut/${x}-${y}.webp`, x: [47, 57], y: [29, 35] };

async function tile(url, signal) {
    const response = await fetch(url, { signal });
    if (!response.ok) throw new Error(`HTTP ${response.status}`);
    // Konversi warna browser harus dimatikan supaya angkanya tidak berubah.
    return createImageBitmap(await response.blob(), { colorSpaceConversion: 'none', premultiplyAlpha: 'none' });
}

async function load(source, { lat, lon }, z, width, height, signal) {
    let x0 = Math.round(lonToX(lon, z) - width / 2), y0 = Math.round(latToY(lat, z) - height / 2);
    if (source.x) {
        // Jendela digeser supaya tidak keluar dari laut yang tersedia.
        const clamp = (value, [first, last], size) => Math.max(first * 256, Math.min((last + 1) * 256 - size, value));
        x0 = clamp(x0, source.x, width); y0 = clamp(y0, source.y, height);
    }
    const canvas = document.createElement('canvas'); canvas.width = width; canvas.height = height;
    const ctx = canvas.getContext('2d', { willReadFrequently: true }), jobs = [], { size } = source;
    for (let tx = Math.floor(x0 / size); tx <= Math.floor((x0 + width - 1) / size); tx++) for (let ty = Math.floor(y0 / size); ty <= Math.floor((y0 + height - 1) / size); ty++) {
        jobs.push(tile(source.url(z, tx, ty), signal).then(bitmap => ctx.drawImage(bitmap, tx * size - x0, ty * size - y0)));
    }
    await Promise.all(jobs);
    const { data: rgb } = ctx.getImageData(0, 0, width, height), data = new Float32Array(width * height);
    for (let i = 0; i < data.length; i++) data[i] = rgb[i * 4] * 256 + rgb[i * 4 + 1] + rgb[i * 4 + 2] / 256 - 32768;
    return { z, x0, y0, width, height, data };
}

/** Ketinggian darat (m), petak sekitar 75 m. */
export const loadLand = (center, size, signal) => load(LAND, center, 11, size, size, signal);
/** Kedalaman laut (m, negatif), petak sekitar 2,4 km. Darat bernilai positif. */
export const loadSea = (center, width, height, signal) => load(SEA, center, 6, width, height, signal);
