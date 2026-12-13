// Hitungan batas pandang. Tanpa DOM dan tanpa MapLibre, supaya bisa diuji.

// Kotak pandang awal, dan batas terjauh yang masih boleh dilihat [barat, selatan, timur, utara].
export const INDONESIA = [94.2, -11.6, 141.6, 7.2];
export const LIMIT = [86, -17.5, 150, 13.5];
// Bagian yang terlihat selalu kembali ke kotak ini: Indonesia dan laut di sekitarnya.
export const HOME = [92, -13.5, 144, 9.5];

export const mercY = lat => Math.log(Math.tan(Math.PI / 4 + lat * Math.PI / 360));
export const invY = y => (Math.atan(Math.exp(y)) * 360 / Math.PI) - 90;
const clamp = (value, min, max) => Math.max(min, Math.min(max, value));
const CENTER_Y = (mercY(INDONESIA[1]) + mercY(INDONESIA[3])) / 2, CENTER_X = (INDONESIA[0] + INDONESIA[2]) / 2;

/** Zoom terjauh: seluruh Indonesia tetap terlihat, dan tepi data tidak pernah kelihatan. */
export function farthestZoom(width, height) {
    const zoomFor = ([w, s, e, n], pick) => Math.log2(pick(width / ((e - w) / 360), height / ((mercY(n) - mercY(s)) / (2 * Math.PI))) / 512);
    const [w, s, e, n] = INDONESIA;
    return Math.min(zoomFor([w - 2, s - 1, e + 2, n + 1], Math.min), zoomFor(LIMIT, Math.max));
}

/** Titik tengah terdekat yang masih di dalam batas. */
export function inside(lng, y, zoom, width, height) {
    const [west, south, east, north] = HOME, top = mercY(north), bottom = mercY(south), world = 512 * 2 ** zoom;
    const halfX = width / world * 180, halfY = height / world * Math.PI;
    return {
        lng: halfX * 2 >= east - west ? CENTER_X : clamp(lng, west + halfX, east - halfX),
        y: halfY * 2 >= top - bottom ? CENTER_Y : clamp(y, bottom + halfY, top - halfY),
    };
}

const PULL = 0.4, REACH = 0.28, ZOOM_SLACK = 0.45;

/**
 * Batas pandang seperti karet: jari boleh menarik peta sedikit keluar dari Indonesia, makin jauh makin berat,
 * lalu peta kembali sendiri saat dilepas.
 */
export class RubberBand {
    constructor(container, { LngLat, duration, padding = () => ({ top: 0, bottom: 0, left: 0, right: 0 }) }) {
        this.container = container; this.padding = padding; this.LngLat = LngLat; this.duration = duration;
        this.mode = 'diam'; this.stretch = { x: 0, y: 0 };
        this.constrain = this.constrain.bind(this);
    }

    /** Bagian peta yang tidak tertutup panel: ukurannya, dan geseran titik tengahnya dari tengah layar (px). */
    free() {
        const { top, bottom, left, right } = this.padding(), width = this.container.clientWidth || 1024, height = this.container.clientHeight || 640;
        return { width: Math.max(160, width - left - right), height: Math.max(160, height - top - bottom), x: (left - right) / 2, y: (top - bottom) / 2 };
    }

    /** Tarikan di luar batas diredam. Nilai yang sama menghasilkan jawaban yang sama, karena MapLibre memanggilnya berulang. */
    damp(axis, over, max) {
        const last = this.stretch[axis];
        let next = over;
        if (over * last < 0) next = 0;
        else if (Math.abs(over) > Math.abs(last)) next = last + (over - last) * PULL * Math.max(0, 1 - Math.abs(last) / max);
        next = clamp(next, -max, max);
        this.stretch[axis] = next;
        return next;
    }

    constrain(center, zoom) {
        if (this.mode === 'kembali') return { center, zoom };
        const free = this.free(), { width, height } = free, far = farthestZoom(width, height), soft = this.mode === 'tarik';
        const z = Math.max(zoom, soft ? far - ZOOM_SLACK : far), world = 512 * 2 ** z, dx = free.x / world * 360, dy = -free.y / world * 2 * Math.PI;
        // Yang dijaga tetap di Indonesia adalah tengah bagian yang terlihat, bukan tengah layar.
        const x = center.lng + dx, y = mercY(clamp(center.lat, -85, 85)) + dy, at = inside(x, y, z, width, height);
        if (!soft) return { center: new this.LngLat(at.lng - dx, invY(at.y - dy)), zoom: z };
        const lng = at.lng + this.damp('x', x - at.lng, width / world * 360 * REACH), yy = at.y + this.damp('y', y - at.y, height / world * 2 * Math.PI * REACH);
        return { center: new this.LngLat(lng - dx, invY(yy - dy)), zoom: z };
    }

    attach(map) {
        // MapLibre baru tahu tombol dilepas di atas panel saat tetikus bergerak lagi. Beri tahu sekarang, supaya peta tidak tertahan di luar batas.
        window.addEventListener('mouseup', event => {
            if (this.mode !== 'tarik' || map.getCanvasContainer().contains(event.target)) return;
            document.dispatchEvent(new MouseEvent('mousemove', { buttons: 0, clientX: event.clientX, clientY: event.clientY }));
        });
        map.on('movestart', event => { if (event.originalEvent && this.mode === 'diam') { this.mode = 'tarik'; this.stretch = { x: 0, y: 0 }; } });
        map.on('mousedown', () => { if (this.mode === 'kembali') { this.mode = 'diam'; map.stop(); } });
        map.on('moveend', () => {
            if (this.mode === 'kembali') { this.mode = 'diam'; return; }
            if (this.mode !== 'tarik') return;
            const free = this.free(), center = map.getCenter(), zoom = Math.max(map.getZoom(), farthestZoom(free.width, free.height)), world = 512 * 2 ** zoom;
            const dx = free.x / world * 360, dy = -free.y / world * 2 * Math.PI, x = center.lng + dx, y = mercY(center.lat) + dy, at = inside(x, y, zoom, free.width, free.height);
            const target = new this.LngLat(at.lng - dx, invY(at.y - dy)), away = Math.hypot((x - at.lng) / 360, (y - at.y) / (2 * Math.PI)) * world;
            if (away < 2 && zoom - map.getZoom() < 0.01) { this.mode = 'diam'; return; }
            this.mode = 'kembali';
            map.easeTo({ center: target, zoom, duration: this.duration(420), easing: t => 1 - (1 - t) ** 3, essential: true });
        });
    }
}
