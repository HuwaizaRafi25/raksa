const STOPS = ['kecil', 'tengah', 'penuh'];

/**
 * Panel di atas peta. Layar lebar: melayang di kiri dan bisa dilipat. Ponsel: lembar bawah yang bisa ditarik.
 * Peta selalu memenuhi layar; `padding()` memberi tahu peta bagian mana yang tertutup panel.
 */
export function mountShell(root) {
    const panel = root.querySelector('.mapapp-panel'), handle = root.querySelector('[data-sheet-handle]'), toggle = root.querySelector('[data-panel-toggle]');
    const wide = window.matchMedia('(min-width: 64rem)'), solo = () => document.documentElement.classList.contains('map-solo');
    let stop = 'kecil', folded = false, drag = null, moved = false;

    const sheetHeight = () => ({ kecil: 168, tengah: Math.round(root.clientHeight * 0.52), penuh: root.clientHeight - 12 })[stop];
    const paint = () => {
        root.dataset.sheet = stop; root.dataset.folded = String(folded);
        root.style.setProperty('--sheet', `${sheetHeight()}px`);
        toggle.setAttribute('aria-expanded', String(!folded)); toggle.setAttribute('aria-label', folded ? 'Buka panel' : 'Lipat panel');
        handle.setAttribute('aria-label', stop === 'penuh' ? 'Kecilkan panel' : 'Besarkan panel');
        panel.inert = wide.matches && folded;
    };
    const setStop = next => { stop = next; paint(); if (next === 'kecil') panel.scrollTop = 0; };

    toggle.addEventListener('click', () => { folded = !folded; paint(); });
    handle.addEventListener('click', () => { if (!moved) setStop(STOPS[(STOPS.indexOf(stop) + 1) % STOPS.length]); });
    handle.addEventListener('pointerdown', event => {
        if (wide.matches) return;
        drag = { y: event.clientY, from: sheetHeight(), at: event.timeStamp }; moved = false;
        handle.setPointerCapture(event.pointerId); root.classList.add('is-dragging');
    });
    handle.addEventListener('pointermove', event => {
        if (!drag) return;
        const dy = event.clientY - drag.y;
        if (Math.abs(dy) > 5) moved = true;
        root.style.setProperty('--sheet', `${Math.max(120, Math.min(root.clientHeight - 12, drag.from - dy))}px`);
    });
    const drop = event => {
        if (!drag) return;
        const dy = event.clientY - drag.y, speed = dy / Math.max(1, event.timeStamp - drag.at), at = drag.from - dy;
        drag = null; root.classList.remove('is-dragging');
        if (!moved) { paint(); return; }
        // Sentakan cepat pindah satu langkah; tarikan pelan berhenti di langkah terdekat.
        if (Math.abs(speed) > 0.5) setStop(STOPS[Math.max(0, Math.min(2, STOPS.indexOf(stop) + (speed < 0 ? 1 : -1)))]);
        else { const heights = { kecil: 168, tengah: root.clientHeight * 0.52, penuh: root.clientHeight }; setStop(STOPS.reduce((a, b) => (Math.abs(heights[b] - at) < Math.abs(heights[a] - at) ? b : a))); }
    };
    handle.addEventListener('pointerup', drop); handle.addEventListener('pointercancel', drop);
    // Mengetik di ponsel butuh ruang: lembar dibuka penuh.
    panel.addEventListener('focusin', event => { if (!wide.matches && event.target.matches('input:not([type="range"], [type="checkbox"], [type="radio"])')) setStop('penuh'); });
    wide.addEventListener('change', paint); window.addEventListener('resize', paint);
    paint();

    return {
        padding() {
            if (solo()) return { top: 16, bottom: 16, left: 16, right: 16 };
            if (wide.matches) return { top: 64, bottom: 24, left: folded ? 16 : panel.offsetWidth + 24, right: root.dataset.detail === 'true' ? 432 : 72 };
            if (root.dataset.detail === 'true') return { top: 64, bottom: Math.round(root.clientHeight * 0.62), left: 8, right: 56 };
            return { top: 64, bottom: Math.min(stop === 'penuh' ? 168 : sheetHeight(), root.clientHeight * 0.55) + 8, left: 8, right: 56 };
        },
        /** Buka panel sampai isinya terbaca, tanpa menutup seluruh peta di ponsel. */
        reveal() { if (folded) folded = false; if (stop !== 'tengah') stop = 'tengah'; paint(); panel.scrollTop = 0; },
        showMap() { if (stop === 'penuh') setStop('tengah'); },
        isWide: () => wide.matches,
    };
}
