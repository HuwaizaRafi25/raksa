// Hitungan di bola bumi. Murni, tanpa DOM, supaya bisa diuji.
export const EARTH_KM = 6371.0088;
const rad = deg => deg * Math.PI / 180;
const deg = value => value * 180 / Math.PI;

export function distanceKm(a, b) {
    const dLat = rad(b.lat - a.lat), dLon = rad(b.lon - a.lon);
    const h = Math.sin(dLat / 2) ** 2 + Math.cos(rad(a.lat)) * Math.cos(rad(b.lat)) * Math.sin(dLon / 2) ** 2;
    return 2 * EARTH_KM * Math.asin(Math.min(1, Math.sqrt(h)));
}

export function destination({ lat, lon }, km, bearing) {
    const d = km / EARTH_KM, b = rad(bearing), p = rad(lat);
    const q = Math.asin(Math.sin(p) * Math.cos(d) + Math.cos(p) * Math.sin(d) * Math.cos(b));
    return { lat: deg(q), lon: lon + deg(Math.atan2(Math.sin(b) * Math.sin(d) * Math.cos(p), Math.cos(d) - Math.sin(p) * Math.sin(q))) };
}

export function bearingDeg(a, b) {
    const dLon = rad(b.lon - a.lon), p = rad(a.lat), q = rad(b.lat);
    return (deg(Math.atan2(Math.sin(dLon) * Math.cos(q), Math.cos(p) * Math.sin(q) - Math.sin(p) * Math.cos(q) * Math.cos(dLon))) + 360) % 360;
}

export const compass = bearing => ['utara', 'timur laut', 'timur', 'tenggara', 'selatan', 'barat daya', 'barat', 'barat laut'][Math.round(bearing / 45) % 8];

export function circle(center, km, steps = 72) {
    const ring = Array.from({ length: steps + 1 }, (_, i) => { const p = destination(center, km, i * 360 / steps); return [p.lon, p.lat]; });
    return { type: 'Polygon', coordinates: [ring] };
}

export const feature = (geometry, properties = {}) => ({ type: 'Feature', geometry, properties });
export const point = ({ lat, lon }, properties) => feature({ type: 'Point', coordinates: [lon, lat] }, properties);
export const collection = features => ({ type: 'FeatureCollection', features });

export function boundsOf(geometry) {
    let west = 180, south = 90, east = -180, north = -90;
    (function walk(value) {
        if (typeof value[0] === 'number') {
            west = Math.min(west, value[0]); east = Math.max(east, value[0]); south = Math.min(south, value[1]); north = Math.max(north, value[1]);
        } else value.forEach(walk);
    })(geometry.coordinates);
    return [[west, south], [east, north]];
}
