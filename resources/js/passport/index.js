import { prepareOffline } from '../dashboard/offline.js';
import { readState, resetState, updateState } from './db.js';
import { mountAlerts } from './alerts.js';
import { mountPlaces } from './places.js';
import { mountPlan } from './plan.js';
import { mountQr } from './qr.js';
import { emptyState } from './schema.js';

/** Siaga keluarga. Semua isian hidup di IndexedDB; `family.change` adalah satu-satunya jalan menulis. */
export async function startPassport(root) {
    const alertBox = root.querySelector('[data-passport-status]');
    const fail = text => { alertBox.textContent = text; alertBox.hidden = false; };
    let queue = Promise.resolve(), parts = [];
    const render = () => parts.forEach(part => part.render(family.state));
    const enqueue = task => {
        const run = queue.then(task).then(state => { family.state = state; alertBox.hidden = true; render(); return state; });
        queue = run.catch(() => {});
        return run;
    };
    const family = { state: emptyState(), change: reducer => enqueue(() => updateState(reducer)) };

    parts = [mountPlaces(root, family), mountPlan(root, family), mountQr(root, family), mountAlerts(root, family)];
    root.querySelector('[data-passport-reset]').addEventListener('click', () => {
        if (window.confirm('Hapus semua tempat dan rencana keluarga dari perangkat ini?')) enqueue(resetState).catch(() => fail('Data belum terhapus. Tutup tab RAKSA lain, lalu coba lagi.'));
    });
    prepareOffline(root.querySelector('[data-offline-status]'), 'Halaman ini');

    try { family.state = await readState(); render(); } catch { fail('Data keluarga di perangkat ini tidak bisa dibaca. Periksa izin penyimpanan browser, atau hapus semua data lalu isi ulang.'); }
}
