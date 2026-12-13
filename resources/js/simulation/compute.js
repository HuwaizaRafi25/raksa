import workerUrl from './worker.js?worker&url';
import { JOBS } from './jobs.js';

/**
 * Hitungan berat berjalan di luar utas utama supaya peta tetap bisa digeser di ponsel murah.
 * Server Vite (mode pengembangan) beda alamat dengan Laravel, jadi worker-nya dibungkus blob.
 */
function openWorker() {
    const url = new URL(workerUrl, import.meta.url);
    if (url.origin === window.location.origin) return new Worker(url, { type: 'module' });
    return new Worker(URL.createObjectURL(new Blob([`import ${JSON.stringify(url.href)};`], { type: 'text/javascript' })), { type: 'module' });
}

export function createCompute() {
    const waiting = new Map(), direct = async (kind, input) => JOBS[kind](input);
    let worker = null, next = 0;
    try { worker = openWorker(); } catch { return direct; }
    worker.onmessage = ({ data: { id, result, error } }) => { const job = waiting.get(id); waiting.delete(id); if (error) job.reject(new Error(error)); else job.resolve(result); };
    // Worker tidak bisa dimuat: hitung di halaman, lebih lambat tetapi tetap jalan.
    worker.onerror = () => { worker = null; waiting.forEach(job => direct(job.kind, job.input).then(job.resolve, job.reject)); waiting.clear(); };
    return (kind, input) => (worker ? new Promise((resolve, reject) => { const id = ++next; waiting.set(id, { resolve, reject, kind, input }); worker.postMessage({ id, kind, input }); }) : direct(kind, input));
}
