import { sharpness } from './terrain.js';

const SLOW_MS = 38, FRAMES = 24, STEPS = [1, 0.8, 0.65], HOVER_MS = 90;
const COMPASS = ['utara', 'timur laut', 'timur', 'tenggara', 'selatan', 'barat daya', 'barat', 'barat laut'];

export const direction = bearing => COMPASS[Math.round((((bearing % 360) + 360) % 360) / 45) % 8];

/** Kamera peta 3D: berputar penuh, miring sampai sejajar tanah, dan menurunkan ketajaman sendiri bila perangkat tidak kuat. */
export class Camera3d {
    constructor(map, container, motion) {
        this.map = map; this.motion = motion; this.on = false; this.spinning = 0; this.step = 0; this.frames = []; this.last = 0;
        // Setiap gerak tetikus di peta 3D membuat MapLibre membaca balik GPU; cukup belasan kali per detik.
        let hover = 0;
        container.addEventListener('mousemove', event => {
            if (!this.on || event.buttons) return;
            if (event.timeStamp - hover < HOVER_MS) event.stopPropagation(); else hover = event.timeStamp;
        }, true);
        map.on('render', () => this.measure());
        map.on('moveend', () => this.adapt());
        for (const name of ['mousedown', 'touchstart', 'wheel']) map.on(name, () => this.spin(false));
    }

    start() { this.on = true; this.frames = []; }
    stop() { this.on = false; this.spin(false); }

    measure() {
        const now = performance.now(), gap = now - this.last; this.last = now;
        if (this.on && this.map.isMoving() && gap < 500) { this.frames.push(gap); if (this.frames.length > FRAMES) this.frames.shift(); }
    }

    /** Dinilai setelah gerakan berhenti, supaya ukuran gambar tidak berubah di tengah tarikan. */
    adapt() {
        if (!this.on || this.frames.length < FRAMES || this.spinning) return;
        const middle = [...this.frames].sort((a, b) => a - b)[FRAMES / 2]; this.frames = [];
        // Sekali lambat bisa karena ubin baru dimuat; dua kali berturut-turut berarti perangkatnya yang tidak kuat.
        this.slow = middle < SLOW_MS ? 0 : (this.slow ?? 0) + 1;
        if (this.slow < 2 || this.step >= STEPS.length - 1) return;
        this.step += 1; this.slow = 0;
        // Ditunda: mengubah ukuran di dalam `moveend` memicu `moveend` lagi.
        setTimeout(() => { if (this.on) this.map.setPixelRatio(sharpness(true) * STEPS[this.step]); }, 60);
    }

    tilt(pitch) { this.spin(false); this.map.easeTo({ pitch, duration: this.motion(700) }); }
    face(bearing) { this.spin(false); this.map.easeTo({ bearing, duration: this.motion(700) }); }
    /** Geseran kendali bundar: mendatar memutar, tegak memiringkan. */
    turn(dx, dy) { this.spin(false); this.map.jumpTo({ bearing: this.map.getBearing() + dx * 0.9, pitch: Math.max(0, Math.min(this.map.getMaxPitch(), this.map.getPitch() - dy * 0.6)) }); }

    /** Mengelilingi titik tengah peta, satu putaran dalam 45 detik. */
    spin(on) {
        cancelAnimationFrame(this.spinning); this.spinning = 0; this.onSpin?.(on);
        if (!on) return;
        let before = performance.now();
        const tick = now => {
            if (!document.hidden) this.map.jumpTo({ bearing: this.map.getBearing() + Math.min(100, now - before) * 0.008 });
            before = now; this.spinning = requestAnimationFrame(tick);
        };
        this.spinning = requestAnimationFrame(tick);
    }
}

/** Kendali kamera di layar: bola putar, tiga kemiringan, dan tombol kelilingi. */
export function mountCamera(root, camera) {
    const pad = root.querySelector('[data-cam-pad]'), needle = root.querySelector('[data-cam-needle]'), text = root.querySelector('[data-cam-text]'), orbit = root.querySelector('[data-cam-spin]');
    const { map } = camera;
    let drag = null;
    const paint = () => {
        if (root.hidden) return;
        const bearing = map.getBearing(), pitch = map.getPitch();
        needle.style.transform = `rotateX(${Math.min(45, pitch * 0.6)}deg) rotate(${-bearing}deg)`;
        text.textContent = `Menghadap ${direction(bearing)}`;
        for (const button of root.querySelectorAll('[data-cam-tilt]')) button.setAttribute('aria-pressed', String(Math.abs(pitch - Number(button.dataset.camTilt)) < 6));
    };
    pad.addEventListener('pointerdown', event => { drag = { x: event.clientX, y: event.clientY, moved: false }; pad.setPointerCapture(event.pointerId); });
    pad.addEventListener('pointermove', event => {
        if (!drag) return;
        const dx = event.clientX - drag.x, dy = event.clientY - drag.y;
        if (!drag.moved && Math.hypot(dx, dy) < 4) return;
        camera.turn(dx, dy); drag = { x: event.clientX, y: event.clientY, moved: true };
    });
    pad.addEventListener('pointerup', () => { if (drag && !drag.moved) camera.face(0); drag = null; });
    pad.addEventListener('pointercancel', () => { drag = null; });
    pad.addEventListener('keydown', event => {
        const step = { ArrowLeft: [-12, 0], ArrowRight: [12, 0], ArrowUp: [0, -10], ArrowDown: [0, 10] }[event.key];
        if (step) { event.preventDefault(); camera.turn(...step); }
        if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); camera.face(0); }
    });
    for (const button of root.querySelectorAll('[data-cam-tilt]')) button.addEventListener('click', () => camera.tilt(Number(button.dataset.camTilt)));
    orbit.addEventListener('click', () => camera.spin(!camera.spinning));
    camera.onSpin = on => orbit.setAttribute('aria-pressed', String(on));
    map.on('rotate', paint); map.on('pitch', paint);
    return { show(on) { root.hidden = !on; paint(); } };
}
