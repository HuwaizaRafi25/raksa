import maplibregl from 'maplibre-gl';
import 'maplibre-gl/dist/maplibre-gl.css';
import { hazardPaint, MAP_THEME } from './palette.js';
import { Camera3d } from './camera.js';
import { INDONESIA, RubberBand } from './view.js';
import { exaggeration, setRelief, sharpness, tuneTerrain } from './terrain.js';

// Garis kasar mengelilingi Indonesia, hanya untuk menyaring nama tempat negara tetangga.
const LABEL_AREA = { type: 'Polygon', coordinates: [[[94, 6.4], [97.8, 5.8], [99.6, 3.9], [100.6, 2.95], [101.3, 2.3], [102.2, 1.85], [102.9, 1.5], [103.45, 1.17], [104.2, 1.21], [104.8, 1.6], [105, 4.3], [107.5, 5.3], [109.1, 5], [109.3, 2.6], [109.66, 2.08], [109.55, 1.75], [110.05, 1.2], [110.6, 0.88], [111.4, 1.02], [112.1, 1.42], [113, 1.48], [114, 1.48], [114.75, 2.15], [115.1, 2.75], [115.55, 3.2], [115.65, 4.1], [115.95, 4.35], [117, 4.33], [117.6, 4.17], [119.5, 4], [124.5, 4.3], [126.3, 5.8], [127.2, 5.8], [128.6, 3.5], [132, 1.5], [135, 1], [141, -1.6], [141, -6.3], [140.86, -6.7], [141, -7], [141, -9.6], [134, -9.3], [129.5, -8.9], [127.5, -8.22], [126, -8.02], [125.3, -8.3], [125.02, -8.6], [124.93, -8.95], [125.12, -9.4], [125, -9.8], [124.2, -11.1], [121, -11.6], [112, -9.5], [104, -8.5], [100, -5], [95, -0.5], [94, 6.4]]] };

const pointOf = (name, lon, lat, rank = 9) => ({ type: 'Feature', properties: { name, rank }, geometry: { type: 'Point', coordinates: [lon, lat] } });
const ISLANDS = { type: 'FeatureCollection', features: [['Sumatera', 101.6, -0.6], ['Jawa', 109.9, -7.15], ['Kalimantan', 114, -0.6], ['Sulawesi', 120.4, -2.2], ['Papua', 138.2, -4.4], ['Maluku', 129.4, -3.1], ['Nusa Tenggara', 121.3, -8.65]].map(row => pointOf(...row)) };
const SEAS = { type: 'FeatureCollection', features: [['Samudra Hindia', 101.5, -8.6], ['Laut Jawa', 110.8, -5], ['Laut Banda', 126.5, -5.4], ['Laut Natuna', 107.6, 3.2], ['Samudra Pasifik', 134.5, 3.2], ['Laut Flores', 121, -7.4], ['Laut Arafura', 135.5, -8.2]].map(row => pointOf(...row)) };
// Kota yang namanya muncul lebih dulu saat seluruh Indonesia terlihat.
const MAJOR = ['Jakarta', 'Medan', 'Surabaya', 'Makassar', 'Jayapura', 'Palembang', 'Denpasar', 'Padang', 'Pontianak', 'Manado', 'Ambon', 'Banda Aceh', 'Kupang', 'Balikpapan', 'Bandung', 'Palu', 'Kendari', 'Ternate', 'Sorong', 'Semarang', 'Yogyakarta', 'Merauke', 'Mataram'];

// Tepi relief memudar ke warna laut, jadi peta yang dimiringkan tidak pernah terlihat terpotong.
const EDGE = { type: 'FeatureCollection', features: Array.from({ length: 28 }, (_, i) => {
    const t = i / 27, box = [84 - 5 * t, -18 - 3.5 * t, 151 + 6 * t, 15 + 6.5 * t], ring = ([w, s, e, n]) => [[w, s], [e, s], [e, n], [w, n], [w, s]];
    return { type: 'Feature', properties: {}, geometry: { type: 'Polygon', coordinates: [ring([20, -60, 220, 65]), ring(box).reverse()] } };
}) };

const name = ['coalesce', ['get', 'name:id'], ['get', 'name:latin'], ['get', 'name']];
const inIndonesia = ['within', LABEL_AREA];
const BOLD = ['noto-bold'], PLAIN = ['noto-regular'], ITALIC = ['noto-italic'];
// Sampai zoom ini peta memakai berkas sendiri saja; ubin jalan dan desa baru diminta sesudahnya.
const LOCAL = 6.5;

export const isDark = () => document.documentElement.dataset.theme === 'dark';
export const theme = () => MAP_THEME[isDark() ? 'dark' : 'light'];
const reliefTiles = () => [`${location.origin}/data/relief/${isDark() ? 'gelap' : 'terang'}/{z}/{x}/{y}.webp`];

const DEM = { type: 'raster-dem', tiles: ['https://tiles.mapterhorn.com/{z}/{x}/{y}.webp'], tileSize: 512, encoding: 'terrarium', maxzoom: 12, attribution: '<a href="https://mapterhorn.com/attribution">Mapterhorn</a>' };

/** Peta dasar selain peta RAKSA sendiri. Semua gambar, jadi lapisan jalan dan bangunan kita disembunyikan. */
export const BASEMAPS = Object.freeze({
    raksa: null,
    satelit: { tiles: ['https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}'], maxzoom: 17, attribution: 'Citra © Esri, Maxar, Earthstar Geographics', labels: true },
    osm: { tiles: ['https://tile.openstreetmap.org/{z}/{x}/{y}.png'], maxzoom: 18, attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>' },
    kontur: { tiles: ['a', 'b', 'c'].map(s => `https://${s}.tile.opentopomap.org/{z}/{x}/{y}.png`), maxzoom: 16, attribution: '© <a href="https://opentopomap.org/about">OpenTopoMap</a> (CC BY-SA)' },
});
const OWN = ['tepi', 'darat', 'relief-jauh', 'relief', 'hutan', 'permukiman', 'perairan', 'sungai', 'jalan-kecil', 'jalan-tepi', 'jalan-utama', 'gedung', 'garis-pantai'];
const NAMES = ['nama-laut', 'nama-laut-jauh', 'nama-jalan', 'nama-desa', 'nama-kecamatan', 'nama-pulau', 'nama-provinsi', 'nama-kota', 'nama-kota-jauh', 'batas-provinsi', 'batas-provinsi-jauh', 'batas-kabupaten', 'batas-negara'];

function baseStyle(c) {
    const label = (id, filter, size, options = {}) => ({
        id, type: 'symbol', source: 'omt', 'source-layer': 'place', filter: ['all', filter, inIndonesia], minzoom: options.minzoom ?? LOCAL, maxzoom: options.maxzoom ?? 24,
        layout: { 'text-field': name, 'text-font': options.bold ? BOLD : PLAIN, 'text-size': size, 'text-max-width': 8, 'symbol-sort-key': ['coalesce', ['get', 'rank'], 99], 'text-padding': 4 },
        paint: { 'text-color': options.subtle ? c.subtle : c.text, 'text-halo-color': c.halo, 'text-halo-width': 1.4 },
    });
    const road = (id, classes, widths, color, minzoom) => ({
        id, type: 'line', source: 'omt', 'source-layer': 'transportation', minzoom, filter: ['in', ['get', 'class'], ['literal', classes]],
        layout: { 'line-cap': 'round', 'line-join': 'round' }, paint: { 'line-color': color, 'line-width': ['interpolate', ['exponential', 1.5], ['zoom'], ...widths] },
    });
    const border = (id, level, minzoom, color, width, dash) => ({
        id, type: 'line', source: 'omt', 'source-layer': 'boundary', minzoom, filter: ['all', ['==', ['get', 'admin_level'], level], ['!=', ['get', 'maritime'], 1]],
        paint: { 'line-color': color, 'line-width': width, ...(dash ? { 'line-dasharray': dash } : {}) },
    });
    const far = (id, source, font, size, color, options = {}) => ({
        id, type: 'symbol', source, minzoom: options.minzoom ?? 0, maxzoom: options.maxzoom ?? LOCAL,
        layout: { 'text-field': ['get', 'name'], 'text-font': font, 'text-size': size, 'text-max-width': 7, 'text-letter-spacing': options.spacing ?? 0, 'symbol-sort-key': ['get', 'rank'], 'text-padding': options.padding ?? 4 },
        paint: { 'text-color': color, 'text-halo-color': options.halo ?? c.halo, 'text-halo-width': 1.4 },
    });

    return {
        version: 8,
        glyphs: `${location.origin}/fonts/{fontstack}/{range}.pbf`,
        sources: {
            omt: { type: 'vector', url: 'https://tiles.openfreemap.org/planet', attribution: '<a href="https://openfreemap.org">OpenFreeMap</a> © <a href="https://www.openmaptiles.org/">OpenMapTiles</a> Data <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>' },
            'relief-jauh': { type: 'raster', tiles: reliefTiles(), tileSize: 512, minzoom: 3, maxzoom: 5, bounds: [78.75, -21.9, 157.5, 21.9], attribution: '<a href="https://registry.opendata.aws/terrain-tiles/">Terrain Tiles</a>' },
            indonesia: { type: 'geojson', data: '/data/indonesia.json', tolerance: 0.5 },
            tetangga: { type: 'geojson', data: '/data/tetangga.json', tolerance: 0.5 },
            provinsi: { type: 'geojson', data: '/data/provinsi.json', tolerance: 0.5 },
            pulau: { type: 'geojson', data: ISLANDS },
            laut: { type: 'geojson', data: SEAS }, tepi: { type: 'geojson', data: EDGE, tolerance: 0 },
            kota: { type: 'geojson', data: { type: 'FeatureCollection', features: [] } },
        },
        layers: [
            { id: 'latar', type: 'background', paint: { 'background-color': ['step', ['zoom'], c.sea, 7, c.land] } },
            { id: 'darat', type: 'fill', source: 'indonesia', maxzoom: 7, paint: { 'fill-color': c.land } },
            { id: 'relief-jauh', type: 'raster', source: 'relief-jauh', maxzoom: 8.5, paint: { 'raster-fade-duration': 0, 'raster-opacity': ['interpolate', ['linear'], ['zoom'], 7, 1, 8.4, 0] } },
            { id: 'hutan', type: 'fill', source: 'omt', 'source-layer': 'landcover', minzoom: 8, filter: ['==', ['get', 'class'], 'wood'], paint: { 'fill-color': c.wood, 'fill-opacity': ['interpolate', ['linear'], ['zoom'], 8, 0, 9, 0.8], 'fill-antialias': false } },
            { id: 'permukiman', type: 'fill', source: 'omt', 'source-layer': 'landuse', minzoom: 9, filter: ['==', ['get', 'class'], 'residential'], paint: { 'fill-color': c.town } },
            { id: 'perairan', type: 'fill', source: 'omt', 'source-layer': 'water', minzoom: 7, filter: ['!=', ['get', 'brunnel'], 'tunnel'], paint: { 'fill-color': c.sea, 'fill-opacity': ['interpolate', ['linear'], ['zoom'], 7, 0, 8, 1] } },
            { id: 'sungai', type: 'line', source: 'omt', 'source-layer': 'waterway', minzoom: 9, paint: { 'line-color': c.river, 'line-width': ['interpolate', ['linear'], ['zoom'], 9, 0.6, 14, 2.5] } },
            road('jalan-kecil', ['minor', 'service', 'track', 'tertiary'], [11, 0.4, 14, 2.2, 18, 12], c.road, 11),
            road('jalan-tepi', ['motorway', 'trunk', 'primary', 'secondary'], [7, 0.6, 10, 2.4, 14, 6, 18, 22], c.roadEdge, 7),
            road('jalan-utama', ['motorway', 'trunk', 'primary', 'secondary'], [8, 0.4, 10, 1.4, 14, 4.2, 18, 18], c.road, 8),
            { id: 'gedung', type: 'fill', source: 'omt', 'source-layer': 'building', minzoom: 14, paint: { 'fill-color': c.roadEdge, 'fill-opacity': 0.55 } },
            { id: 'negara-lain', type: 'fill', source: 'tetangga', paint: { 'fill-color': c.other, 'fill-opacity': 0.88 } },
            { id: 'tepi', type: 'fill', source: 'tepi', maxzoom: 8, paint: { 'fill-color': c.sea, 'fill-opacity': 0.13, 'fill-antialias': false } },
            { id: 'garis-pantai', type: 'line', source: 'indonesia', maxzoom: 7, paint: { 'line-color': c.coast, 'line-width': 0.7 } },
            border('batas-kabupaten', 5, 7.5, c.regency, 0.8, [3, 2]),
            { id: 'batas-provinsi-jauh', type: 'line', source: 'provinsi', maxzoom: LOCAL, paint: { 'line-color': c.province, 'line-width': 0.7, 'line-opacity': 0.8 } },
            border('batas-provinsi', 4, LOCAL, c.province, ['interpolate', ['linear'], ['zoom'], 6, 0.8, 9, 1.4]),
            border('batas-negara', 2, LOCAL, c.subtle, 1.2),
            far('nama-laut-jauh', 'laut', ITALIC, 12, c.seaText, { spacing: 0.08, halo: c.sea, maxzoom: LOCAL, padding: 2 }),
            { id: 'nama-laut', type: 'symbol', source: 'omt', 'source-layer': 'water_name', minzoom: LOCAL, maxzoom: 9, filter: ['all', ['==', ['geometry-type'], 'Point'], ['in', ['get', 'class'], ['literal', ['ocean', 'sea', 'bay', 'strait']]], inIndonesia], layout: { 'text-field': name, 'text-font': ITALIC, 'text-size': 12, 'text-max-width': 7, 'text-letter-spacing': 0.08 }, paint: { 'text-color': c.seaText, 'text-halo-color': c.sea, 'text-halo-width': 1 } },
            { id: 'nama-jalan', type: 'symbol', source: 'omt', 'source-layer': 'transportation_name', minzoom: 13, layout: { 'symbol-placement': 'line', 'text-field': name, 'text-font': PLAIN, 'text-size': 11 }, paint: { 'text-color': c.subtle, 'text-halo-color': c.halo, 'text-halo-width': 1.2 } },
            label('nama-desa', ['in', ['get', 'class'], ['literal', ['village', 'suburb', 'hamlet', 'quarter', 'neighbourhood']]], 12, { minzoom: 11, subtle: true }),
            label('nama-kecamatan', ['==', ['get', 'class'], 'town'], ['interpolate', ['linear'], ['zoom'], 7, 11, 12, 14], { minzoom: 8 }),
            far('nama-kota-jauh', 'kota', BOLD, ['interpolate', ['linear'], ['zoom'], 3, 10.5, 6.5, 14], c.text, { minzoom: 3.4, padding: 5 }),
            far('nama-pulau', 'pulau', PLAIN, 14, c.subtle, { spacing: 0.14, halo: c.land, maxzoom: 5.6, padding: 2 }),
            label('nama-provinsi', ['in', ['get', 'class'], ['literal', ['state', 'province']]], 12, { maxzoom: 7.5, subtle: true }),
            label('nama-kota', ['==', ['get', 'class'], 'city'], ['interpolate', ['linear'], ['zoom'], 6, 13, 8, 15, 12, 18], { bold: true }),
        ],
    };
}

// Peta gambar dari luar selalu terang; di tema gelap diredupkan supaya tidak menyilaukan.
const dim = () => ({ 'raster-brightness-max': isDark() ? 0.72 : 1, 'raster-saturation': isDark() ? -0.25 : 0 });
const reliefPaint = c => ({ 'hillshade-exaggeration': ['interpolate', ['linear'], ['zoom'], 7, 0, 8.4, 0.4, 12, 0.32], 'hillshade-shadow-color': c.shade, 'hillshade-highlight-color': c.shine, 'hillshade-accent-color': c.slope });

/** Peta dasar RAKSA: muncul dari berkas sendiri, hanya Indonesia, dan berganti warna mengikuti tema. */
export class Basemap {
    constructor(container, options = {}) {
        this.container = container; this.mode = 'raksa'; this.is3d = false; this.home3d = null;
        const [west, south, east, north] = INDONESIA;
        this.padding = () => ({ top: 0, bottom: 0, left: 0, right: 0, ...(options.padding?.() ?? {}) });
        const band = new RubberBand(container, { LngLat: maplibregl.LngLat, duration: motion, padding: this.padding });
        this.map = new maplibregl.Map({
            container, style: baseStyle(theme()),
            bounds: [[west, south], [east, north]], fitBoundsOptions: { padding: this.padding() },
            maxZoom: 17, maxPitch: 84, renderWorldCopies: false, transformConstrain: band.constrain,
            dragRotate: false, fadeDuration: 120, maxTileCacheZoomLevels: 6, refreshExpiredTiles: false,
            // Layar rapat tetap tajam, tetapi GPU ponsel murah tidak dipaksa menggambar 3x lipat.
            pixelRatio: sharpness(false),
            attributionControl: false,
        });
        const { map } = this;
        band.attach(map);
        map.touchZoomRotate.disableRotation();
        map.addControl(new maplibregl.AttributionControl({ compact: true }), 'bottom-right');
        // Atribusi terbuka dulu, lalu menciut menjadi tombol (i) agar tidak menutupi peta kecil.
        window.setTimeout(() => { const note = container.querySelector('.maplibregl-ctrl-attrib'); note?.classList.remove('maplibregl-compact-show'); note?.removeAttribute('open'); }, 6000);
        if (options.scale !== false) map.addControl(new maplibregl.ScaleControl({ unit: 'metric' }), 'bottom-right');
        map.once('load', () => {
            this.ready = true; this.hillshade();
            fetch('/data/kota.json').then(r => r.json()).then(rows => map.getSource('kota')?.setData({ type: 'FeatureCollection', features: rows.map(([city, lat, lon]) => pointOf(city, lon, lat, MAJOR.includes(city) ? MAJOR.indexOf(city) : 50)) })).catch(() => { /* Nama kota muncul setelah diperbesar. */ });
        });
        map.on('zoomend', () => { if (this.is3d) setRelief(map, exaggeration(map.getZoom())); });
        this.camera = new Camera3d(map, container, motion);
        this.observer = new MutationObserver(() => this.applyTheme());
        this.observer.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
        this.resizer = new ResizeObserver(() => map.resize());
        this.resizer.observe(container);
    }

    // Peta dasar berganti warna; lapisan bahaya hanya diterangkan bila perlu, bentuk dan artinya tetap.
    applyTheme() {
        const { map } = this, c = theme();
        if (!map.getLayer('latar')) return;
        map.getSource('relief-jauh').setTiles(reliefTiles());
        for (const layer of [...baseStyle(c).layers, ...Object.keys(BASEMAPS).map(mode => ({ id: `dasar-${mode}`, paint: dim() })), { id: 'relief', paint: reliefPaint(c) }, ...Object.entries(hazardPaint(c)).map(([id, paint]) => ({ id, paint }))]) {
            if (!map.getLayer(layer.id)) continue;
            for (const [key, value] of Object.entries(layer.paint ?? {})) map.setPaintProperty(layer.id, key, value);
        }
        if (this.is3d) this.sky();
    }

    hillshade() {
        const { map } = this;
        if (map.getSource('dem')) return;
        map.addSource('dem', DEM);
        map.addLayer({ id: 'relief', type: 'hillshade', source: 'dem', minzoom: 7, paint: reliefPaint(theme()) }, 'perairan');
    }

    /** raksa, satelit, osm, atau kontur. */
    setBasemap(mode) {
        const { map } = this;
        if (!(mode in BASEMAPS) || mode === this.mode) return;
        const previous = this.mode, next = BASEMAPS[mode];
        this.mode = mode;
        const show = (id, on) => { if (map.getLayer(id)) map.setLayoutProperty(id, 'visibility', on ? 'visible' : 'none'); };
        if (next && !map.getSource(`dasar-${mode}`)) {
            map.addSource(`dasar-${mode}`, { type: 'raster', tiles: next.tiles, tileSize: 256, maxzoom: next.maxzoom, attribution: next.attribution });
            map.addLayer({ id: `dasar-${mode}`, type: 'raster', source: `dasar-${mode}`, paint: { 'raster-fade-duration': 150, ...dim() } }, map.getStyle().layers.find(layer => layer.id.startsWith('krb-'))?.id ?? 'negara-lain');
        }
        if (next) show(`dasar-${mode}`, true);
        if (BASEMAPS[previous]) show(`dasar-${previous}`, false);
        OWN.forEach(id => show(id, !next));
        NAMES.forEach(id => show(id, !next || next.labels));
        // Peta lain sudah menggambar negara tetangga; penutup polos di atasnya malah terlihat seperti lubang.
        show('negara-lain', !next);
        this.container.dataset.basemap = mode;
    }

    sky() {
        const c = theme();
        this.map.setSky({ 'sky-color': c.sky, 'horizon-color': c.horizon, 'fog-color': c.horizon, 'sky-horizon-blend': 0.7, 'horizon-fog-blend': 0.6, 'fog-ground-blend': 0.75 });
    }

    /** Gunung dan lembah berdiri. Kamera bebas berputar dan miring: klik kanan, dua jari, atau kendali kamera. */
    set3d(on) {
        const { map } = this;
        if (on === this.is3d) return;
        this.is3d = on;
        if (on) {
            if (!map.getSource('dem-3d')) map.addSource('dem-3d', { ...DEM, attribution: '' });
            map.setPixelRatio(sharpness(true));
            map.setTerrain({ source: 'dem-3d', exaggeration: exaggeration(map.getZoom()) });
            tuneTerrain(map); this.camera.start(); this.sky(); map.dragRotate.enable(); map.touchZoomRotate.enableRotation(); map.touchPitch.enable();
            map.easeTo({ pitch: map.getZoom() < 6 ? 42 : 62, bearing: map.getZoom() < 6 ? 0 : -18, duration: motion(900) });
        } else {
            this.camera.stop(); map.dragRotate.disable(); map.touchZoomRotate.disableRotation(); map.touchPitch.disable();
            map.easeTo({ pitch: 0, bearing: 0, duration: motion(600) });
            map.once('moveend', () => { if (!this.is3d) { map.setTerrain(null); map.setSky(null); map.setPixelRatio(sharpness(false)); } });
        }
    }

    fit(bounds, options = {}) {
        const extra = options.padding ?? 24, side = this.padding();
        this.map.fitBounds(bounds, { duration: motion(800), ...options, padding: { top: side.top + extra, bottom: side.bottom + extra, left: side.left + extra, right: side.right + extra } });
    }

    fly(lat, lon, zoom) {
        const side = this.padding();
        this.map.flyTo({ center: [lon, lat], zoom, offset: [(side.left - side.right) / 2, (side.top - side.bottom) / 2], duration: motion(1100) });
    }

    home(options = {}) {
        const [west, south, east, north] = INDONESIA;
        this.fit([[west, south], [east, north]], { padding: 0, duration: motion(600), ...options });
    }

    destroy() { this.camera.stop(); this.observer.disconnect(); this.resizer.disconnect(); this.map.remove(); }
}

export const motion = ms => (window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : ms);
export { INDONESIA, maplibregl };
