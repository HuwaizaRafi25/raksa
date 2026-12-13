/*
 * RAKSA tanpa internet: Panduan dan Siaga keluarga tetap terbuka.
 * Tidak menyimpan respons API, petak peta, QR, atau data pribadi. Data keluarga ada di IndexedDB.
 */
const CACHE = 'raksa-offline-v2-', META = 'raksa-offline-meta', POINTER = '/__raksa_cache_pointer__';
const PAGES = { '/edukasi': 'data-raksa-education', '/paspor-siaga': 'data-raksa-passport' };
const MODULES = ['resources/js/passport/index.js', 'resources/js/education/index.js'];
const IMAGES = [
    '/images/brand/logo-raksa.webp', '/images/brand/logo-raksa.png',
    ...['gempa-lindung', 'tsunami-tinggi', 'erupsi-masker', 'lahar-sungai', 'longsor-lereng', 'tas-siaga'].map(name => `/images/education/edu-${name}.webp`),
];
const ASSET = /^assets\/[A-Za-z0-9_.-]+\.(?:js|css|woff2?|png|svg|webp)$/;
const origin = self.location.origin, absolute = path => new URL(path, origin).href;

const NOT_SAVED = `<!DOCTYPE html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Tidak ada internet | RAKSA</title>
<style>body{margin:0;min-height:100vh;display:grid;place-content:center;gap:1rem;padding:1.5rem;background:#07395A;color:#F3FAFE;font:1.125rem/1.5 system-ui,sans-serif}h1{margin:0;font-size:1.75rem}p{margin:0;max-width:34ch}a{display:block;padding:.875rem 1.25rem;border-radius:99rem;background:#fff;color:#07395A;font-weight:700;text-align:center;text-decoration:none}a[href^=tel]{color:#A3123A}</style>
<h1>Tidak ada internet</h1><p>Peta dan laporan terbaru butuh sambungan. Yang ini tetap bisa dibuka:</p><a href="/edukasi">Panduan saat bencana</a><a href="/paspor-siaga">Siaga keluarga</a><a href="tel:112">Telepon 112</a></html>`;

self.addEventListener('install', event => event.waitUntil(self.skipWaiting()));
self.addEventListener('activate', event => event.waitUntil(self.clients.claim()));

async function activeCache() {
    const pointer = await (await caches.open(META)).match(absolute(POINTER)), name = await pointer?.text();
    return name?.startsWith(CACHE) && await caches.has(name) ? caches.open(name) : null;
}

async function fetchPublic(path) {
    const response = await fetch(absolute(path), { cache: 'no-store', credentials: 'omit', redirect: 'error' });
    if (!response.ok || response.type !== 'basic') throw new Error(`Gagal mengambil ${path}`);
    return response;
}

/** Semua berkas yang diperlukan satu entri Vite, termasuk impor yang dimuat belakangan bila `deep`. */
function assetsOf(manifest, entries) {
    const files = new Set(), seen = new Set();
    const walk = (key, deep) => {
        if (seen.has(`${key}|${deep}`)) return;
        seen.add(`${key}|${deep}`);
        const entry = manifest[key];
        for (const file of [entry.file, ...(entry.css ?? []), ...(entry.assets ?? [])]) {
            if (!ASSET.test(file)) throw new Error('Manifest tidak valid');
            files.add(`/build/${file}`);
        }
        for (const child of entry.imports ?? []) walk(child, deep);
        if (deep) for (const child of entry.dynamicImports ?? []) walk(child, true);
    };
    for (const [key, deep] of entries) walk(key, deep);
    return [...files];
}

// Cache baru baru dipakai setelah semua berkas wajib lengkap.
async function warm() {
    const manifest = await (await fetchPublic('/build/manifest.json')).json();
    const files = assetsOf(manifest, [['resources/js/app.js', false], ['resources/css/app.css', false], ...MODULES.map(key => [key, true])]);
    const name = `${CACHE}${Date.now()}`, cache = await caches.open(name);
    try {
        for (const [path, marker] of Object.entries(PAGES)) {
            const page = await fetchPublic(path), html = await page.clone().text();
            if (!html.includes(marker) || !html.includes(manifest['resources/js/app.js'].file)) throw new Error('Halaman tidak cocok dengan hasil build');
            await cache.put(absolute(path), page);
        }
        await Promise.all(files.map(async file => cache.put(absolute(file), await fetchPublic(file))));
        await Promise.allSettled(IMAGES.map(async file => cache.put(absolute(file), await fetchPublic(file))));
        await (await caches.open(META)).put(absolute(POINTER), new Response(name));
    } catch (error) {
        await caches.delete(name);
        throw error;
    }
    for (const old of await caches.keys()) if (old.startsWith('raksa-') && old !== name && old !== META) await caches.delete(old);
}

let pending = Promise.resolve();
self.addEventListener('message', event => {
    const port = event.ports[0];
    if (event.data?.type !== 'RAKSA_WARM' || !port) return;
    const task = pending.then(warm);
    pending = task.catch(() => {});
    event.waitUntil(task.then(() => port.postMessage({ ok: true }), () => port.postMessage({ ok: false })));
});

self.addEventListener('fetch', event => {
    const { request } = event, url = new URL(request.url);
    if (request.method !== 'GET' || url.origin !== origin) return;
    const page = request.mode === 'navigate';
    if (!page && !url.pathname.startsWith('/build/assets/') && !IMAGES.includes(url.pathname)) return;
    event.respondWith(fetch(request).catch(async () => {
        const stored = await (await activeCache())?.match(absolute(url.pathname));
        return stored ?? (page ? new Response(NOT_SAVED, { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8' } }) : Response.error());
    }));
});
