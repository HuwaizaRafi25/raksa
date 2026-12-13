// Panduan dan Siaga keluarga harus tetap terbuka saat sinyal mati. Yang disimpan hanya halaman dan gambar umum.
const timeout = (promise, ms) => Promise.race([promise, new Promise((_, reject) => setTimeout(() => reject(new Error('Waktu habis')), ms))]);
const isBuilt = () => [...document.scripts].some(script => /\/build\/assets\/app-[^/]+\.js$/.test(script.src));

const isSaved = async () => 'caches' in window && Boolean(await caches.match(window.location.origin + window.location.pathname));

export async function prepareOffline(status, name) {
    const say = text => { if (status) status.textContent = text; };
    if (!('serviceWorker' in navigator) || !window.isSecureContext) return say('Browser ini tidak bisa menyimpan halaman untuk dipakai tanpa internet.');
    if (!isBuilt()) return say('Versi pengembangan: penyimpanan tanpa internet aktif setelah npm run build.');
    if (!navigator.onLine) return say(`Kamu sedang luring. ${name} tetap bisa dipakai.`);
    try {
        // Pendaftaran lama hanya mencakup satu halaman.
        for (const old of await navigator.serviceWorker.getRegistrations()) if (new URL(old.scope).pathname !== '/') await old.unregister();
        await navigator.serviceWorker.register('/sw.js', { scope: '/' });
        const { active } = await timeout(navigator.serviceWorker.ready, 15000);
        await timeout(new Promise((resolve, reject) => {
            const { port1, port2 } = new MessageChannel();
            port1.onmessage = ({ data }) => (data?.ok ? resolve() : reject(new Error('Gagal menyimpan')));
            active.postMessage({ type: 'RAKSA_WARM' }, [port2]);
        }), 60000);
        say(`${name} sudah tersimpan di perangkat ini dan bisa dibuka tanpa internet.`);
    } catch {
        // Gagal memperbarui bukan berarti simpanan lama hilang.
        if (await isSaved()) return say(`${name} sudah tersimpan di perangkat ini dan bisa dibuka tanpa internet.`);
        say(`${name} belum tersimpan untuk dipakai tanpa internet. Buka lagi halaman ini saat sinyal baik.`);
    }
}
