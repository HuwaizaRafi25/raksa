import assert from 'node:assert/strict';
import test from 'node:test';
import { until, warningsAt } from '../../resources/js/home/rain.js';

const now = Date.parse('2026-12-13T02:00:00Z');
const warning = { event: 'Hujan Lebat', expires: '2026-12-13T03:40:00Z', polygons: [[[105, -7], [106, -7], [106, -6], [105, -6], [105, -7]]] };

test('peringatan hanya berlaku di dalam batas wilayahnya', () => {
    assert.equal(warningsAt([warning], { lat: -6.5, lon: 105.5 }, now).length, 1);
    assert.equal(warningsAt([warning], { lat: -6.5, lon: 106.5 }, now).length, 0);
});

test('peringatan yang lewat waktunya hilang walau halaman tetap terbuka', () => {
    assert.equal(warningsAt([warning], { lat: -6.5, lon: 105.5 }, now + 2 * 3600e3).length, 0);
    assert.equal(until(warning.expires), '10.40 WIB');
});
