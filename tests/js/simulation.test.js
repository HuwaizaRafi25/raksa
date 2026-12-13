import assert from 'node:assert/strict';
import { test } from 'node:test';
import { ashArrival, cellAt, drainage, fallSpeed, intensity, intensityRadius, laharBand, simulateAsh, simulateLahar, simulateTsunami, tsunamiArrival, windAt, xToLon, yToLat, lonToX, latToY } from '../../resources/js/simulation/physics.js';

const near = (actual, expected, tolerance) => assert.ok(Math.abs(actual - expected) <= tolerance, `${actual} bukan ${expected} ± ${tolerance}`);
const calm = (speed, from) => [{ layers: [{ height_m: 800, speed_kmh: speed, from_deg: from }, { height_m: 12000, speed_kmh: speed, from_deg: from }] }];

/** Kisi berpusat di satu titik; `elevation(col, row)` dalam meter. */
function grid(center, z, size, elevation) {
    const data = new Float32Array(size * size);
    for (let r = 0; r < size; r++) for (let c = 0; c < size; c++) data[r * size + c] = elevation(c, r);
    return { z, width: size, height: size, x0: Math.floor(lonToX(center.lon, z)) - size / 2, y0: Math.floor(latToY(center.lat, z)) - size / 2, data };
}

test('shaking weakens with distance and grows with magnitude', () => {
    assert.ok(intensity(6, 20) > intensity(6, 100));
    assert.ok(intensity(7, 50) > intensity(6, 50));
});

test('the radius of an intensity is where that intensity is reached', () => {
    const radius = intensityRadius(7, 15, 6);

    near(intensity(7, Math.hypot(radius, 15)), 6, 0.01);
});

test('a deep small quake never reaches damaging shaking', () => {
    assert.equal(intensityRadius(4, 150, 6), 0);
});

test('wind direction is where the wind comes from', () => {
    const [east, north] = windAt(calm(36, 270), 0, 3000);

    near(east, 10, 0.01);
    near(north, 0, 0.01);
});

test('coarser ash falls faster', () => {
    assert.ok(fallSpeed(1000) > fallSpeed(100) && fallSpeed(100) > fallSpeed(10));
});

test('ash travels downwind and never reaches the upwind side', () => {
    const volcano = { lat: -8.1, lon: 112.9 };
    const ash = simulateAsh({ ...volcano, summitM: 3600, ashHeightM: 3000, durationMin: 10, hours: calm(36, 270), totalHours: 6, count: 1500 });

    const downwind = ashArrival(ash, { lat: -8.1, lon: 113.5 });
    assert.ok(downwind.overhead > 60 && downwind.overhead < 180);
    assert.deepEqual(ashArrival(ash, { lat: -8.1, lon: 112.3 }), { fallen: null, overhead: null });
});

test('water leaves a closed pit instead of stopping in it', () => {
    const size = 12, data = new Float32Array(size * size).map((_, i) => 100 + (i % size));
    data[6 * size + 6] = 20;
    const down = drainage({ width: size, height: size, data });

    let cell = 6 * size + 6, steps = 0;
    while (down[cell] >= 0 && steps++ < 200) cell = down[cell];
    assert.ok(cell % size === 0 || cell % size === size - 1 || cell < size || cell >= size * (size - 1));
});

test('lahar follows the valley and reports time and distance', () => {
    const summit = { lat: -7.54, lon: 110.45 }, size = 300, half = size / 2;
    // Kerucut dengan satu lembah berbentuk V lurus ke timur.
    const cone = grid(summit, 11, size, (c, r) => 3000 - Math.hypot(c - half, r - half) * 14 - (c > half ? Math.max(0, 300 - Math.abs(r - half) * 20) : 0));
    const paths = simulateLahar(cone, summit, { maxKm: 8 });

    // Titik alur terdekat dari dasar lembah, 0,06 derajat di timur puncak (1 derajat = 111,32 km).
    const metres = p => Math.hypot(p.lat - summit.lat, (p.lon - summit.lon - 0.06) * Math.cos(summit.lat * Math.PI / 180)) * 111320;
    const eastern = paths.flat().reduce((best, p) => (metres(p) < metres(best) ? p : best));
    assert.ok(metres(eastern) < 400);
    assert.ok(eastern.km > 3 && eastern.minutes > 3);
});

test('the lahar band covers land near the path, skips the sea and fades at the far end', () => {
    const summit = { lat: -7.54, lon: 110.45 }, size = 300, mid = size / 2;
    // Daratan di atas baris 155, laut di bawahnya.
    const coast = grid(summit, 11, size, (c, r) => (r > mid + 5 ? -20 : 100));
    const path = Array.from({ length: 60 }, (_, k) => ({ lat: yToLat(coast.y0 + mid + 0.5, 11), lon: xToLon(coast.x0 + mid + k + 0.5, 11), km: k * 0.075, minutes: k }));
    const band = laharBand(coast, [path, path], { maxKm: 4.4 }), at = (c, r) => band[(mid + r) * size + mid + c];

    assert.equal(at(30, 0), 255);
    assert.equal(at(30, 4), 255);
    assert.equal(at(30, 6), 0);
    assert.equal(at(30, -12), 0);
    assert.ok(at(-5, 0) < at(0, 0) && at(0, 0) < 200);
    assert.ok(at(59, 0) < 200 && at(64, 0) < 30);
});

test('tsunami speed follows ocean depth and land blocks it', () => {
    const center = { lat: 0, lon: 120 }, size = 200;
    const sea = grid(center, 6, size, c => (c === 150 ? 50 : -4000));
    const times = simulateTsunami(sea, center, 7);

    // 4000 m dalam = 713 km/jam.
    const x = sea.x0 + 140, place = { lat: yToLat(sea.y0 + size / 2, 6), lon: xToLon(x + 0.5, 6) };
    near(times[cellAt(sea, place)], (40 * 2.446 - 17) / 713 * 60, 1.2);
    assert.equal(tsunamiArrival(sea, times, { lat: 0, lon: xToLon(sea.x0 + 180, 6) }, 5), null);
});
