import { timestamp } from '../dashboard/api.js';

const DEVICE_KEY = 'raksa.device.v1', EVERY_MS = 60000;
const device = () => { try { return JSON.parse(localStorage.getItem(DEVICE_KEY) ?? 'null'); } catch { return null; } };

// Pemberitahuan browser: hanya selama halaman ini terbuka, dan hanya setelah pengguna menyetujui.
export function mountAlerts(root, family) {
    const button = root.querySelector('[data-alerts-toggle]'), status = root.querySelector('[data-alerts-status]'), seen = new Set();
    let timer = null, resumed = false;
    const say = text => { status.textContent = text; };

    async function call(path, options = {}) {
        const token = device()?.token;
        const response = await fetch(`/api/v1/raksa/devices/${path}`, { ...options, headers: { Accept: 'application/json', 'Content-Type': 'application/json', ...(token ? { Authorization: `Bearer ${token}` } : {}) } });
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        return response.json();
    }
    async function poll() {
        try {
            for (const alert of (await call(`${device().uuid}/recent-alerts`)).alerts ?? []) {
                if (seen.has(alert.fingerprint)) continue;
                seen.add(alert.fingerprint);
                new Notification(alert.title, { body: `${alert.official_status}. ${alert.disclaimer}`, tag: alert.fingerprint });
            }
            say(`Menyala selama halaman ini terbuka. Terakhir diperiksa ${timestamp(new Date().toISOString())}.`);
        } catch { say('Pemeriksaan gagal. Jangan mengandalkan pemberitahuan ini.'); }
    }
    async function start() {
        const uuid = device()?.uuid ?? crypto.randomUUID(), watch_points = family.state.watchlist.map(({ slot, lat, lon }) => ({ slot, lat, lon }));
        const data = await call('subscribe', { method: 'POST', body: JSON.stringify({ device_uuid: uuid, platform: 'web', wants_token: true, watch_points }) });
        localStorage.setItem(DEVICE_KEY, JSON.stringify({ uuid, token: data.access_token ?? device()?.token }));
        button.textContent = 'Matikan pemberitahuan';
        clearInterval(timer); timer = setInterval(poll, EVERY_MS);
        await poll();
    }
    async function stop() {
        clearInterval(timer); timer = null;
        await call(device().uuid, { method: 'DELETE' });
        localStorage.removeItem(DEVICE_KEY);
        button.textContent = 'Nyalakan pemberitahuan'; say('Mati. Koordinatmu di server sudah dihapus.');
    }

    button.addEventListener('click', async () => {
        button.disabled = true;
        try {
            if (timer !== null) await stop();
            else if (!family.state.watchlist.length) say('Simpan minimal satu tempat dulu.');
            else if (!('Notification' in window)) say('Browser ini tidak mendukung pemberitahuan.');
            else if (!window.confirm('Koordinat tempat keluargamu, tanpa nama, akan disimpan di server RAKSA sampai pemberitahuan dimatikan. Lanjutkan?')) say('Mati.');
            else if (await Notification.requestPermission() !== 'granted') say('Izin pemberitahuan ditolak di browser.');
            else await start();
        } catch { say('Gagal. Coba lagi saat ada internet.'); } finally { button.disabled = false; }
    });

    return {
        render({ watchlist }) {
            if (resumed || !device() || !watchlist.length || window.Notification?.permission !== 'granted') return;
            resumed = true;
            start().catch(() => say('Gagal menyambung ulang pemberitahuan.'));
        },
    };
}
