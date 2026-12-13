import { request } from '../dashboard/api.js';
import { isDark, maplibregl } from './basemap.js';

const COUNT = 1100, LIFE = 70, FRAME_MS = 33;

/** Angin di satu titik dari kisi: [timur, utara] dalam m/detik, rata-rata berbobot empat titik terdekat. */
export function sampleWind(grid, level, lon, lat) {
    const x = (lon - grid.west) / grid.step, y = (grid.north - lat) / grid.step, c = Math.floor(x), r = Math.floor(y);
    if (c < 0 || r < 0 || c >= grid.columns - 1 || r >= grid.rows - 1) return null;
    const { u, v } = grid.levels[level], i = r * grid.columns + c, fx = x - c, fy = y - r;
    const mix = a => (a[i] * (1 - fx) + a[i + 1] * fx) * (1 - fy) + (a[i + grid.columns] * (1 - fx) + a[i + grid.columns + 1] * fx) * fy;
    const east = mix(u), north = mix(v);
    return Number.isFinite(east) && Number.isFinite(north) ? [east, north] : null;
}

/** Garis-garis kecil yang hanyut mengikuti prakiraan angin. Berhenti sendiri saat tab disembunyikan. */
export class WindLayer {
    constructor(map) {
        this.map = map; this.grid = null; this.level = '10m'; this.on = false; this.frame = 0; this.last = 0;
        this.canvas = document.createElement('canvas'); this.canvas.className = 'wind-canvas'; this.canvas.setAttribute('aria-hidden', 'true'); this.canvas.hidden = true;
        map.getCanvasContainer().append(this.canvas);
        this.ctx = this.canvas.getContext('2d');
        this.still = window.matchMedia('(prefers-reduced-motion: reduce)');
        const wipe = () => { if (this.on) { this.clear(); this.seed(); } };
        map.on('move', () => { if (this.on) this.clear(); });
        map.on('moveend', wipe); map.on('resize', () => { this.size(); wipe(); });
    }

    async load() {
        if (this.grid && Date.now() - this.loadedAt < 18e5) return this.grid;
        const { data } = await request('wind-field', { withFreshness: false });
        this.grid = data.grid; this.time = data.time; this.loadedAt = Date.now();
        return this.grid;
    }

    /** `level` null mematikan. Mengembalikan waktu prakiraan. */
    async show(level) {
        if (!level) { this.on = false; this.canvas.hidden = true; cancelAnimationFrame(this.frame); return null; }
        await this.load();
        this.level = level in this.grid.levels ? level : '10m';
        const wasOn = this.on;
        this.on = true; this.canvas.hidden = false; this.size(); this.clear(); this.seed();
        if (!wasOn) this.loop();
        return this.time;
    }

    size() { const box = this.map.getContainer(); this.canvas.width = box.clientWidth; this.canvas.height = box.clientHeight; }
    clear() { this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height); }

    // Lewat `transform`, bukan map.project/unproject: di peta 3D keduanya membaca balik GPU untuk setiap garis.
    spawn(p) {
        const at = this.map.transform.screenPointToLocation(new maplibregl.Point(Math.random() * this.canvas.width, this.top + Math.random() * (this.canvas.height - this.top)));
        p.lon = at.lng; p.lat = at.lat; p.age = Math.random() * LIFE; p.x = null;
        return p;
    }
    rim({ lon, lat }) { const g = this.grid; return Math.min(lon - g.west, g.west + (g.columns - 1) * g.step - lon, g.north - lat, lat - g.north + (g.rows - 1) * g.step) / g.step + 0.05; }
    seed() {
        // Di atas cakrawala tidak ada peta, jadi tidak ada garis yang disebar di sana.
        this.top = this.canvas.height * Math.max(0, Math.min(0.6, (this.map.getPitch() - 58) / 45));
        const amount = Math.min(this.map.getTerrain() ? COUNT / 2 : COUNT, Math.round(this.canvas.width * this.canvas.height / 1500));
        this.particles = Array.from({ length: amount }, () => this.spawn({}));
        if (this.still.matches) { for (let i = 0; i < 22; i++) this.step(false); cancelAnimationFrame(this.frame); }
    }

    loop() {
        if (!this.on || this.still.matches) return;
        this.frame = requestAnimationFrame(now => {
            if (!document.hidden && now - this.last >= FRAME_MS && !this.map.isMoving()) { this.last = now; this.step(true); }
            this.loop();
        });
    }

    step(fade) {
        const { ctx, map, canvas } = this;
        if (fade) { ctx.globalCompositeOperation = 'destination-in'; ctx.fillStyle = 'rgba(0,0,0,0.9)'; ctx.fillRect(0, 0, canvas.width, canvas.height); ctx.globalCompositeOperation = 'source-over'; }
        // Langkah mengikuti zoom supaya gerak di layar selalu terbaca, bukan kecepatan sebenarnya.
        const scale = 0.011 * 2 ** (5 - map.getZoom()), pale = isDark() || map.getContainer().dataset.basemap === 'satelit';
        ctx.lineWidth = 1.5; ctx.lineCap = 'round';
        const bins = [[], [], []];
        for (const p of this.particles) {
            const wind = p.age++ > LIFE ? null : sampleWind(this.grid, this.level, p.lon, p.lat);
            // Makin dekat tepi data makin jarang, supaya tidak berhenti di satu garis lurus.
            if (!wind || Math.random() > this.rim(p) * 3) { this.spawn(p); p.age = 0; continue; }
            p.lon += wind[0] * scale; p.lat += wind[1] * scale;
            const { x, y } = map.transform.locationToScreenPoint(new maplibregl.LngLat(p.lon, p.lat));
            if (p.x !== null) bins[Math.min(2, Math.floor(Math.hypot(...wind) / 6))].push(p.x, p.y, x, y);
            p.x = x; p.y = y;
        }
        bins.forEach((lines, i) => {
            ctx.strokeStyle = pale ? `rgba(255,255,255,${[0.4, 0.6, 0.85][i]})` : `rgba(9,52,82,${[0.3, 0.45, 0.62][i]})`;
            ctx.beginPath();
            for (let k = 0; k < lines.length; k += 4) { ctx.moveTo(lines[k], lines[k + 1]); ctx.lineTo(lines[k + 2], lines[k + 3]); }
            ctx.stroke();
        });
    }
}
