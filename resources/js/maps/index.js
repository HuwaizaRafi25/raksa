import { initWms } from './pvmbgWms.js';
import { HazardLayerManager } from './hazardLayerManager.js';
import { RaksaMap } from './maplibreMap.js';
const byId = id => document.getElementById(id);
export function startMap() {
    const container = byId('raksa-map');
    if (!container || container.dataset.started) return;
    container.dataset.started = 'true';
    const status = byId('raksa-map-status');
    const error = byId('raksa-map-error');
    const warn = message => { error.hidden = false; error.textContent = message; };
    let engine;
    try { engine = new RaksaMap(container); } catch { status.textContent = 'Peta tidak tersedia'; warn('WebGL atau peta tidak dapat diinisialisasi. Gunakan sumber resmi MAGMA.'); return; }
    const map = engine.map;
    let hazards, disposeWms;
    map.on('error', () => warn('Sebagian peta atau layer gagal dimuat. Informasi geografis mungkin tidak lengkap.'));
    const timeout = setTimeout(() => warn('Peta belum selesai dimuat. Periksa jaringan atau WebGL.'), 20000);
    map.once('load', () => {
        clearTimeout(timeout);
        status.textContent = 'Peta dasar siap';
        const base = byId('raksa-basemap'), terrain = byId('raksa-terrain'), reset = byId('raksa-map-reset');
        for (const el of [base,terrain,reset]) el.disabled = false;
        base.addEventListener('change', () => { try { engine.setBasemap(base.value); } catch { warn('Peta dasar tidak dapat diganti.'); } });
        terrain.addEventListener('click', () => {
            const enabled = terrain.getAttribute('aria-pressed') !== 'true';
            try { engine.setTerrain(enabled); terrain.setAttribute('aria-pressed',String(enabled)); } catch { warn('Terrain tidak tersedia.'); }
        });
        reset.addEventListener('click', () => engine.reset());
        try { hazards = new HazardLayerManager(map); } catch { warn('Layer bahaya gagal diinisialisasi. Peta dasar bukan penilaian keselamatan.'); }
        disposeWms = initWms(map);
        window.dispatchEvent(new CustomEvent('raksa:map-ready', {detail: engine}));
    });
    const resize = typeof ResizeObserver !== 'undefined' ? new ResizeObserver(() => map.resize()) : null;
    resize?.observe(container);
    window.addEventListener('pagehide', event => { if (!event.persisted) { clearTimeout(timeout); resize?.disconnect(); disposeWms?.(); hazards?.destroy(); engine.destroy(); } });
}
