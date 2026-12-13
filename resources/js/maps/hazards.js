import { addIcons } from './icons.js';
import { circle, collection, feature, point } from './geo.js';
import { KRB_LAYERS, LINE_LAYERS, registerOfficialProtocol, tileSource } from './official.js';
import { hazardPaint, ZONE_COLORS } from './palette.js';
import { WindLayer } from './wind.js';
import { maplibregl, theme } from './basemap.js';
import { el } from '../dashboard/api.js';

const GROUPS = {
    gunung: ['gunung', 'gunung-nama'],
    zona: ['zona-isi', 'zona-arsir', 'zona-garis'],
    radius: ['radius-isi', 'radius-garis'],
    abu: ['abu-isi', 'abu-garis'],
    gempa: ['gempa'],
    longsor: ['gerakan-tanah'],
    hujan: ['hujan-isi', 'hujan-garis'],
};
const empty = collection([]);
// Semua bidang dan garis di bawah nama tempat. Di peta 3D, bidang yang berselang-seling dengan nama digambar dua kali.
const BELOW_NAMES = 'nama-laut-jauh';

/** Semua lapisan bahaya RAKSA di atas peta dasar. */
export class HazardLayers {
    constructor(map) {
        this.map = map;
        this.pulses = [];
        addIcons(map);
        registerOfficialProtocol(maplibregl);
        this.krb = null; this.opacity = 0.72; this.wind = new WindLayer(map);
        for (const id of ['gunung', 'kejadian', 'zona', 'radius', 'abu', 'petak', 'lokasi', 'hujan']) map.addSource(id, { type: 'geojson', data: empty });

        const paint = hazardPaint(theme());
        map.addLayer({ id: 'petak', type: 'fill', source: 'petak', paint: { 'fill-color': ['match', ['get', 'level'], ...Object.entries(ZONE_COLORS).flatMap(([level, color]) => [Number(level), color]), '#9AA8B0'], 'fill-opacity': ['case', ['==', ['get', 'level'], 0], 0.25, 0.72], 'fill-outline-color': '#FFFFFF' } }, BELOW_NAMES);
        map.addLayer({ id: 'petak-angka', type: 'symbol', source: 'petak', minzoom: 9.5, layout: { 'text-field': ['case', ['<', ['get', 'level'], 0], '?', ['to-string', ['get', 'level']]], 'text-font': ['noto-bold'], 'text-size': 13 }, paint: { 'text-color': '#10242F', 'text-halo-color': '#FFFFFF', 'text-halo-width': 1.5 } });
        map.addLayer({ id: 'hujan-isi', type: 'fill', source: 'hujan', paint: { 'fill-color': '#4B2E9E', 'fill-opacity': 0.3 } }, BELOW_NAMES);
        map.addLayer({ id: 'hujan-garis', type: 'line', source: 'hujan', paint: { 'line-color': '#4B2E9E', 'line-width': ['interpolate', ['linear'], ['zoom'], 4, 3, 8, 1.2] } }, BELOW_NAMES);
        map.addLayer({ id: 'abu-isi', type: 'fill', source: 'abu', paint: { ...paint['abu-isi'], 'fill-opacity': 0.3 } }, BELOW_NAMES);
        map.addLayer({ id: 'abu-garis', type: 'line', source: 'abu', paint: { ...paint['abu-garis'], 'line-width': 1.4, 'line-dasharray': [2, 2] } }, BELOW_NAMES);
        map.addLayer({ id: 'radius-isi', type: 'fill', source: 'radius', paint: { 'fill-color': '#D55E00', 'fill-opacity': 0.08 } }, BELOW_NAMES);
        map.addLayer({ id: 'radius-garis', type: 'line', source: 'radius', paint: { 'line-color': '#B34E00', 'line-width': 2, 'line-dasharray': [3, 2] } }, BELOW_NAMES);
        map.addLayer({ id: 'zona-isi', type: 'fill', source: 'zona', paint: { 'fill-color': '#A3123A', 'fill-opacity': 0.16 } }, BELOW_NAMES);
        map.addLayer({ id: 'zona-arsir', type: 'fill', source: 'zona', minzoom: 8, paint: { 'fill-pattern': 'arsir', 'fill-opacity': 0.55 } }, BELOW_NAMES);
        map.addLayer({ id: 'zona-garis', type: 'line', source: 'zona', paint: { 'line-color': '#A3123A', 'line-width': 1.8 } }, BELOW_NAMES);
        map.addLayer({
            id: 'gempa', type: 'circle', source: 'kejadian', filter: ['==', ['get', 'type'], 'gempa'], layout: { 'circle-sort-key': ['get', 'magnitude'] },
            paint: {
                // Luas lingkaran mengikuti magnitudo; yang lama memudar.
                'circle-radius': ['interpolate', ['exponential', 1.6], ['get', 'magnitude'], 2, 4, 5, 10, 6, 15, 7, 24, 8, 36],
                ...paint.gempa, 'circle-opacity': ['interpolate', ['linear'], ['get', 'ageDays'], 0, 0.4, 7, 0.14, 30, 0.05],
                'circle-stroke-width': ['case', ['get', 'tsunami'], 3.5, 2], 'circle-stroke-opacity': ['interpolate', ['linear'], ['get', 'ageDays'], 0, 1, 7, 0.7, 30, 0.4],
            },
        });
        map.addLayer({ id: 'gerakan-tanah', type: 'symbol', source: 'kejadian', filter: ['==', ['get', 'type'], 'gerakan-tanah'], layout: { 'icon-image': 'gerakan-tanah', 'icon-allow-overlap': true } });
        map.addLayer({ id: 'gunung', type: 'symbol', source: 'gunung', layout: { 'icon-image': ['concat', 'gunung-', ['get', 'level']], 'icon-allow-overlap': true, 'symbol-sort-key': ['get', 'level'], 'icon-size': ['interpolate', ['linear'], ['zoom'], 4, 0.8, 8, 1.15] } });
        map.addLayer({
            id: 'gunung-nama', type: 'symbol', source: 'gunung', filter: ['any', ['>=', ['get', 'level'], 2], ['>=', ['zoom'], 7]],
            layout: { 'text-field': ['get', 'name'], 'text-font': ['noto-bold'], 'text-size': 12.5, 'text-offset': [0, 1.15], 'text-anchor': 'top', 'text-optional': true, 'symbol-sort-key': ['-', ['get', 'level']] },
            paint: { 'text-color': '#10242F', 'text-halo-color': '#FFFFFF', 'text-halo-width': 1.8 },
        });
        map.addLayer({ id: 'lokasi', type: 'circle', source: 'lokasi', paint: { 'circle-radius': 8, 'circle-color': '#0072B2', 'circle-stroke-color': '#FFFFFF', 'circle-stroke-width': 3 } });
    }

    data(id, features) { this.map.getSource(id)?.setData(collection(features)); }

    show(group, visible) {
        for (const id of GROUPS[group] ?? [group]) if (this.map.getLayer(id)) this.map.setLayoutProperty(id, 'visibility', visible ? 'visible' : 'none');
        if (group === 'gunung') this.pulses.forEach(marker => { marker.getElement().hidden = !visible; });
    }

    /** Satu peta kerawanan pada satu waktu, supaya warnanya tidak pernah bertumpuk. `null` = tidak ada. */
    setKrb(key) {
        const { map } = this;
        if (this.krb && map.getLayer(`krb-${this.krb}`)) map.setLayoutProperty(`krb-${this.krb}`, 'visibility', 'none');
        this.krb = KRB_LAYERS[key] ? key : null;
        if (!this.krb) return;
        const id = `krb-${key}`;
        if (!map.getSource(id)) {
            map.addSource(id, tileSource(key));
            map.addLayer({ id, type: 'raster', source: id, paint: { 'raster-fade-duration': 120, 'raster-resampling': 'linear' } }, 'negara-lain');
        }
        map.setLayoutProperty(id, 'visibility', 'visible');
        this.setOpacity(this.opacity);
    }

    setOpacity(value) { this.opacity = value; if (this.krb) this.map.setPaintProperty(`krb-${this.krb}`, 'raster-opacity', value); }

    /** Patahan aktif dan zona megathrust: garis di atas peta kerawanan. */
    setLine(key, visible) {
        const { map } = this, id = `garis-${key}`;
        if (!(key in LINE_LAYERS)) return;
        if (visible && !map.getSource(id)) {
            map.addSource(id, tileSource(key));
            map.addLayer({ id, type: 'raster', source: id, paint: { 'raster-fade-duration': 120 } }, 'nama-laut-jauh');
        }
        if (map.getLayer(id)) map.setLayoutProperty(id, 'visibility', visible ? 'visible' : 'none');
    }

    setVolcanoes(volcanoes) {
        this.volcanoes = volcanoes;
        this.data('gunung', volcanoes.map(v => point(v, { code: v.code, name: v.name, level: v.activity_level ?? 0 })));
        this.data('radius', volcanoes.filter(v => v.radius_km && v.activity_level >= 2).map(v => feature(circle(v, v.radius_km), { code: v.code })));
    }

    /** Tampilkan hanya tingkat yang dicentang. */
    filterLevels(levels) {
        const match = ['in', ['get', 'level'], ['literal', levels]];
        this.map.setFilter('gunung', match);
        this.map.setFilter('gunung-nama', ['all', match, ['any', ['>=', ['get', 'level'], 2], ['>=', ['zoom'], 7]]]);
    }

    setEvents(events, now = Date.now()) {
        this.data('kejadian', events.filter(e => e.lat !== null && ['gempa', 'gerakan-tanah'].includes(e.type)).map(e => point(e, { id: e.id, type: e.type, magnitude: e.magnitude ?? 3, tsunami: e.tsunami_potential, ageDays: (now - Date.parse(e.published_at)) / 864e5 })));
    }

    /** Denyut hanya untuk gunung yang meletus dalam 24 jam terakhir. */
    setErupting(codes) {
        this.pulses.forEach(marker => marker.remove());
        this.pulses = (this.volcanoes ?? []).filter(v => codes.includes(v.code)).slice(0, 5).map(v => {
            const node = el('span', undefined, 'map-pulse');
            node.setAttribute('aria-hidden', 'true');
            return new maplibregl.Marker({ element: node }).setLngLat([v.lon, v.lat]).addTo(this.map);
        });
    }

    setZones(items) {
        const toFeature = item => {
            const ring = [];
            for (let i = 0; i < item.polygonCoords.length; i += 2) ring.push([item.polygonCoords[i], item.polygonCoords[i + 1]]);
            return feature({ type: 'Polygon', coordinates: [ring] }, { code: item.volcano_code, time: item.official_published_at ?? '' });
        };
        // Satu gunung bisa punya puluhan laporan; hanya zona dari laporan terbaru yang digambar.
        const official = items.filter(item => item.is_official), newest = {};
        for (const item of official) if (!newest[item.volcano_code] || item.official_published_at > newest[item.volcano_code]) newest[item.volcano_code] = item.official_published_at;
        this.data('zona', official.filter(item => item.official_published_at === newest[item.volcano_code]).map(toFeature));
        this.data('abu', items.filter(item => !item.is_official).map(toFeature));
    }

    /** Wilayah peringatan dini hujan lebat BMKG. */
    setRain(items) { this.data('hujan', items.map(item => feature({ type: 'MultiPolygon', coordinates: item.polygons.map(ring => [ring]) }, { id: item.id }))); }

    setLocation(location) { this.data('lokasi', location ? [point(location)] : []); }

    setGrid(result, hazard) {
        const features = (result?.items ?? []).map(cell => {
            const w = result.step_lon / 2, h = result.step_lat / 2, { lat, lon } = cell;
            const level = cell.available ? cell.levels[hazard].level ?? -1 : -1;
            return feature({ type: 'Polygon', coordinates: [[[lon - w, lat - h], [lon + w, lat - h], [lon + w, lat + h], [lon - w, lat + h], [lon - w, lat - h]]] }, { level });
        });
        this.data('petak', features);
    }
}
