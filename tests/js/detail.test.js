import test from 'node:test';
import assert from 'node:assert/strict';
import { coordinates, nearestCities } from '../../resources/js/home/detail.js';

test('coordinates name the hemisphere instead of using minus signs', () => {
    assert.equal(coordinates({ lat: -8.108, lon: 112.92 }), '8,108 LS, 112,920 BT');
    assert.equal(coordinates({ lat: 3, lon: 126.81 }), '3,000 LU, 126,810 BT');
});

test('nearest cities come first with their distance', () => {
    const cities = [['Medan', 3.59, 98.67], ['Malang', -7.98, 112.63], ['Surabaya', -7.26, 112.75]];
    assert.match(nearestCities({ lat: -8.1, lon: 112.9 }, cities, 2), /^Malang \d+ km, Surabaya \d+ km$/);
});
