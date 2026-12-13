import { el, timestamp } from '../dashboard/api.js';
import { mountCamera } from './camera.js';
import { KRB_LAYERS } from './official.js';

const KEY = 'raksa.peta.v1';
/** Deret kotak warna di judul kartu, supaya keterangan tetap terbaca saat kartu dilipat. */
export const strip = (node, colors) => node.replaceChildren(...colors.map(color => { const cell = el('b'); cell.style.background = color; return cell; }));
const read = () => { try { return JSON.parse(sessionStorage.getItem(KEY) ?? '{}') ?? {}; } catch { return {}; } };

/**
 * Kendali peta yang sama untuk halaman Peta dan Simulasi.
 * Pilihan ikut terbawa saat berpindah halaman selama tab masih terbuka.
 */
export function mountControls(root, base) {
    const $ = selector => root.querySelector(selector), all = selector => [...root.querySelectorAll(selector)];
    const { map } = base, state = { basemap: 'raksa', tiga: false, krb: null, pekat: 72, garis: {}, angin: '', ...read() };
    const save = () => { try { sessionStorage.setItem(KEY, JSON.stringify(state)); } catch { /* Pilihan tetap berlaku di halaman ini. */ } };
    const camera = mountCamera($('[data-cam]'), base.camera);
    let layers = null;

    function paintKrb() {
        const layer = KRB_LAYERS[state.krb], card = $('[data-map-legend]');
        for (const chip of all('[data-krb]')) chip.setAttribute('aria-pressed', String(chip.dataset.krb === state.krb));
        for (const box of all('[data-krb-check]')) box.checked = box.dataset.krbCheck === state.krb;
        card.hidden = !layer;
        if (!layer) return;
        $('[data-legend-title]').textContent = layer.title;
        $('[data-legend-list]').replaceChildren(...layer.legend.map(([color, text]) => { const row = el('li', text), swatch = el('i'); swatch.style.background = color; row.prepend(swatch); return row; }));
        strip($('[data-legend-strip]'), layer.legend.map(([color]) => color));
        const note = $('[data-legend-note]'); note.textContent = layer.zoom ?? ''; note.hidden = !layer.zoom;
    }
    function setKrb(key) { state.krb = key; layers?.setKrb(key); paintKrb(); save(); }

    async function setWind(level, keep = true) {
        if (keep) { chosen = true; state.angin = level; save(); }
        for (const button of all('[data-wind]')) button.setAttribute('aria-pressed', String(button.dataset.wind === level));
        const note = $('[data-wind-note]');
        if (!layers) return;
        note.hidden = !level; note.textContent = level ? 'Mengambil prakiraan angin…' : '';
        try {
            const time = await layers.wind.show(level);
            if (level) note.textContent = `Prakiraan ${timestamp(time)} (Open-Meteo). Garis bergerak ke arah tujuan angin.`;
        } catch { note.textContent = 'Prakiraan angin sedang tidak tersedia.'; }
    }

    /** Simulasi abu menyalakan angin di ketinggian abu, kecuali warga sudah memilih sendiri. */
    let chosen = Boolean(state.angin);
    function previewWind(height) {
        if (chosen || !layers) return;
        setWind(height === null ? '' : height < 800 ? '10m' : height < 3600 ? '1500m' : height < 8300 ? '5800m' : '10800m', false);
    }

    function set3d(on) {
        state.tiga = on; save(); base.set3d(on);
        $('[data-3d]').checked = on; $('[data-map-3d]').setAttribute('aria-pressed', String(on)); camera.show(on);
    }

    /* ---------- Peta penuh ---------- */
    function solo(on) {
        document.documentElement.classList.toggle('map-solo', on);
        $('[data-map-solo]').setAttribute('aria-pressed', String(on)); $('[data-map-solo-exit]').hidden = !on;
        if (on) $('[data-map-layers]').open = false;
        requestAnimationFrame(() => map.resize());
        (on ? $('[data-map-solo-exit]') : $('[data-map-solo]')).focus({ preventScroll: true });
    }
    const isSolo = () => document.documentElement.classList.contains('map-solo');
    $('[data-map-solo]').addEventListener('click', () => solo(!isSolo()));
    $('[data-map-solo-exit]').addEventListener('click', () => solo(false));
    document.addEventListener('keydown', event => {
        if (event.target.closest?.('input, select, textarea, [contenteditable]') || event.ctrlKey || event.metaKey || event.altKey) return;
        if (event.key === 'f' || event.key === 'F') { event.preventDefault(); solo(!isSolo()); }
        if (event.key === 'Escape' && isSolo()) solo(false);
    });

    $('[data-map-home]').addEventListener('click', () => base.home());
    $('[data-map-in]').addEventListener('click', () => map.zoomIn());
    $('[data-map-out]').addEventListener('click', () => map.zoomOut());
    $('[data-map-3d]').addEventListener('click', () => set3d(!state.tiga));
    $('[data-3d]').addEventListener('change', event => set3d(event.target.checked));

    /* ---------- Lapisan ---------- */
    const wide = window.matchMedia('(min-width: 64rem)').matches;
    for (const card of all('.map-card')) card.open = wide;
    const panel = $('[data-map-layers]');
    document.addEventListener('pointerdown', event => { if (panel.open && !panel.contains(event.target)) panel.open = false; });
    panel.addEventListener('keydown', event => { if (event.key === 'Escape') { panel.open = false; panel.querySelector('summary').focus(); } });
    for (const chip of all('[data-krb]')) chip.addEventListener('click', () => setKrb(state.krb === chip.dataset.krb ? null : chip.dataset.krb));
    for (const box of all('[data-krb-check]')) box.addEventListener('change', () => setKrb(box.checked ? box.dataset.krbCheck : null));
    $('[data-legend-close]').addEventListener('click', () => setKrb(null));
    const opacity = $('[data-legend-opacity]');
    opacity.value = state.pekat;
    opacity.addEventListener('input', () => { state.pekat = Number(opacity.value); layers?.setOpacity(state.pekat / 100); save(); });
    for (const input of all('[data-basemap]')) input.addEventListener('change', () => { state.basemap = input.value; base.setBasemap(input.value); save(); });
    for (const box of all('[data-line]')) box.addEventListener('change', () => { state.garis[box.dataset.line] = box.checked; layers?.setLine(box.dataset.line, box.checked); save(); });
    for (const button of all('[data-wind]')) button.addEventListener('click', () => setWind(button.dataset.wind));
    for (const input of all('[data-volcano-level]')) input.addEventListener('change', () => layers?.filterLevels(all('[data-volcano-level]:checked').map(node => Number(node.value))));
    for (const input of all('[data-layer]')) input.addEventListener('change', () => layers?.show(input.dataset.layer, input.checked));

    return {
        /** Dipanggil setelah peta siap: terapkan pilihan yang terbawa dari halaman lain. */
        attach(hazards, { krb = true } = {}) {
            layers = hazards; if (!krb) state.krb = null;
            layers.opacity = state.pekat / 100;
            if (state.basemap !== 'raksa') { const input = $(`[data-basemap][value="${state.basemap}"]`); if (input) { input.checked = true; base.setBasemap(state.basemap); } }
            if (state.krb) layers.setKrb(state.krb);
            for (const box of all('[data-line]')) if (state.garis[box.dataset.line]) { box.checked = true; layers.setLine(box.dataset.line, true); }
            for (const input of all('[data-layer]')) layers.show(input.dataset.layer, input.checked);
            if (state.angin) setWind(state.angin);
            if (state.tiga) set3d(true);
            paintKrb();
        },
        previewWind, set3d,
        counts(volcanoes) { for (const node of all('[data-level-count]')) node.textContent = volcanoes.filter(v => (v.activity_level ?? 0) === Number(node.dataset.levelCount)).length; },
    };
}
