import assert from 'node:assert/strict';
import { test } from 'node:test';
import { farthestZoom, INDONESIA, inside, invY, LIMIT, mercY, RubberBand } from '../../resources/js/maps/view.js';
import { summarize } from '../../resources/js/home/feed.js';

const screens = [[1440, 836], [390, 700], [820, 1100], [2560, 1300]];

test('farthest zoom shows all of Indonesia without showing past the data', () => {
    for (const [width, height] of screens) {
        const world = 512 * 2 ** farthestZoom(width, height), lon = width / world * 360, lat = height / world * 2 * Math.PI;
        assert.ok(lon <= LIMIT[2] - LIMIT[0] + 0.01 || lat <= mercY(LIMIT[3]) - mercY(LIMIT[1]) + 0.01, `${width}x${height}`);
    }
    const world = 512 * 2 ** farthestZoom(1440, 836);
    assert.ok(1440 / world * 360 >= INDONESIA[2] - INDONESIA[0]);
});

test('a centre far outside is pulled back inside the limit', () => {
    const at = inside(200, mercY(60), 6, 1000, 700);
    assert.ok(at.lng < LIMIT[2] && invY(at.y) < LIMIT[3]);
});

test('dragging past the edge gets heavier, and without a drag there is no slack', () => {
    const LngLat = class { constructor(lng, lat) { Object.assign(this, { lng, lat }); } };
    const band = new RubberBand({ clientWidth: 1000, clientHeight: 700 }, { LngLat, duration: ms => ms });
    const edge = band.constrain({ lng: 170, lat: -2 }, 6).center.lng;
    band.mode = 'tarik';
    const near = band.constrain({ lng: edge + 4, lat: -2 }, 6).center.lng - edge;
    assert.ok(near > 0 && near < 4);
});

test('headline names raised volcanoes and never claims safety', () => {
    const now = Date.parse('2026-12-13T00:00:00Z');
    const quiet = summarize([], [{ name: 'Agung', activity_level: 1 }], now);
    assert.equal(quiet.title, 'Tidak ada laporan gunung Siaga atau Awas');
    assert.doesNotMatch(`${quiet.title} ${quiet.text}`, /aman/i);
    const quake = { type: 'gempa', tsunami_potential: true, magnitude: 7.1, published_at: '2026-12-12T22:00:00Z' };
    assert.equal(summarize([quake], [{ name: 'Awu', activity_level: 3 }], now).title, 'Ada laporan gempa berpotensi tsunami');
});

test('place within the longer sector distance is not called clear', async () => {
    const { conclude } = await import('../../resources/js/dashboard/audit.js');
    const zones = { volcano_krb: null, earthquake_krb: null, tsunami_krb: null, ground_movement_zkgt: null };
    const verdict = conclude({ official_pvmbg_zones: zones, official_zones_available: true, nearest_volcano: { name: 'Semeru', distance_km: 12, in_official_radius: false, sectoral_km: 17 } }, 'LIVE');
    assert.notEqual(verdict.tone, 'clear');
    assert.match(verdict.reasons[0], /17 km/);
});
