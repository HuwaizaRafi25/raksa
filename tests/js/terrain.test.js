import test from 'node:test';
import assert from 'node:assert/strict';
import { exaggeration, setRelief } from '../../resources/js/maps/terrain.js';
import { direction } from '../../resources/js/maps/camera.js';

test('relief is exaggerated far away and close to its real shape nearby, without jumps', () => {
    assert.equal(exaggeration(3), 6);
    assert.equal(exaggeration(16), 1.35);
    for (let zoom = 4; zoom < 13; zoom += 0.25) assert.ok(exaggeration(zoom) - exaggeration(zoom + 0.25) <= 0.31);
});

test('changing relief height keeps the same terrain, so no textures are left behind', () => {
    let repaints = 0;
    const terrain = { exaggeration: 4, options: {}, getElevationForLngLatZoom: () => 0 };
    const map = { terrain, transform: { tileZoom: 8, setElevation() {} }, getCenter: () => null, triggerRepaint: () => { repaints += 1; }, setTerrain: () => assert.fail('terrain was rebuilt') };
    setRelief(map, 2); setRelief(map, 2.001);
    assert.equal(terrain.exaggeration, 2);
    assert.equal(repaints, 1);
});

test('compass names follow the bearing in both directions', () => {
    assert.deepEqual([0, 90, -90, 179, 360, -44].map(direction), ['utara', 'timur', 'barat', 'selatan', 'utara', 'barat laut']);
});
