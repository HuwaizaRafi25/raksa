// STEP 02.4 — Reverb bersifat opsional selama backend belum tersedia.
// Tidak ada subscription alarm atau simulasi kejadian pada tahap ini.

async function initializeReverb() {
    const key = String(import.meta.env.VITE_REVERB_APP_KEY ?? '').trim();
    const host = String(import.meta.env.VITE_REVERB_HOST ?? '').trim();
    const scheme = String(import.meta.env.VITE_REVERB_SCHEME || 'https').trim().toLowerCase();
    const port = Number(import.meta.env.VITE_REVERB_PORT || (scheme === 'https' ? 443 : 80));

    // Status ini hanya untuk diagnostik transport, bukan freshness data PVMBG.
    if (!key || !host) {
        window.raksaReverbState = 'unconfigured';
        return null;
    }

    if (!['http', 'https'].includes(scheme) || !Number.isInteger(port) || port < 1 || port > 65535 || /[\s/?#]/.test(host)) {
        window.raksaReverbState = 'invalid-configuration';
        return null;
    }

    window.raksaReverbState = 'initializing';
    let echo;
    try {
        // Muat dependensi hanya jika Reverb dikonfigurasi; Alpine tidak menunggu koneksi.
        const [{ default: Echo }, { default: Pusher }] = await Promise.all([
            import('laravel-echo'),
            import('pusher-js'),
        ]);

        window.Pusher = Pusher;
        echo = new Echo({
            broadcaster: 'reverb',
            key,
            wsHost: host,
            wsPort: port,
            wssPort: port,
            forceTLS: scheme === 'https',
            enabledTransports: ['ws', 'wss'],
        });

        window.Echo = echo;
        // Instance berhasil dibuat tidak berarti WebSocket telah terhubung.
        window.raksaReverbState = 'initialized';
        return echo;
    } catch {
        try { echo?.disconnect(); } catch { /* Kegagalan transport tidak memblokir UI. */ }
        window.raksaReverbState = 'initialization-failed';
        return null;
    }
}

// Integrasi alarm di fase mendatang harus menunggu Promise ini dan memeriksa koneksi.
window.raksaReverbReady = initializeReverb();
