import { encodePassport } from './qrCodec.js';

export function mountQr(root, family) {
    const button = root.querySelector('[data-qr-toggle]'), canvas = root.querySelector('[data-qr-canvas]'), help = root.querySelector('[data-qr-help]');
    const close = () => { canvas.hidden = true; canvas.width = 0; button.textContent = 'Tampilkan kode QR'; help.textContent = ''; };

    button.addEventListener('click', async () => {
        if (!canvas.hidden) return close();
        const { watchlist, emergency_passport: plan } = family.state;
        if (!watchlist.length && !plan.updated_at) { help.textContent = 'Simpan tempat atau rencana dulu.'; return; }
        try {
            const value = encodePassport(family.state), { default: QRCode } = await import('qrcode');
            await QRCode.toCanvas(canvas, value, { errorCorrectionLevel: 'M', width: 480, margin: 4 });
            canvas.removeAttribute('style'); canvas.hidden = false; button.textContent = 'Sembunyikan kode QR';
        } catch (error) { help.textContent = /panjang/.test(error.message) ? 'Isiannya terlalu panjang untuk kode QR. Ringkas rencananya dulu.' : 'Kode QR gagal dibuat. Coba lagi.'; }
    });
    window.addEventListener('pagehide', close);
    return { render: close };
}
