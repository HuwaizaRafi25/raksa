import assert from 'node:assert/strict';
import { test } from 'node:test';
import { eruptionsOf, linkedEruption, reportedBearing, reportedQuake, reportedSeconds, steer } from '../../resources/js/simulation/reports.js';

const eruption = (id, at, height, rest = {}) => ({ id, type: 'letusan', volcano_code: 'SMR', published_at: at, ash_height_m: height, facts: [], ...rest });
const hours = Array.from({ length: 25 }, () => ({ layers: [{ height_m: 1000, speed_kmh: 10, from_deg: 130 }, { height_m: 5000, speed_kmh: 30, from_deg: 90 }] }));

test('only eruptions with an observed ash height can start a simulation', () => {
    const events = [eruption('a', '2026-12-13T12:30:00Z', null), eruption('b', '2026-12-13T12:02:00Z', 800), eruption('c', '2026-12-13T09:28:00Z', 700, { volcano_code: 'IBU' })];

    const { seen, unseen } = eruptionsOf(events, 'SMR');

    assert.deepEqual(seen.map(event => event.id), ['b']);
    assert.equal(unseen, 1);
});

test('an aviation notice opens the eruption it describes, not the newest one', () => {
    const notice = { id: 'vona', type: 'abu-penerbangan', volcano_code: 'SMR', published_at: '2026-12-13T09:30:00Z' };
    const events = [eruption('new', '2026-12-13T12:02:00Z', 800), notice, eruption('match', '2026-12-13T09:28:00Z', 800)];

    assert.equal(linkedEruption(events, 'vona').id, 'match');
});

test('duration is read from the report and never guessed', () => {
    assert.equal(reportedSeconds({ facts: ['Abu 800 m di atas puncak', 'Durasi 1.127 detik'] }), 1127);
    assert.equal(reportedSeconds({ facts: ['Tinggi abu tidak teramati'] }), null);
});

test('an unknown ash direction is not turned into a bearing', () => {
    assert.equal(reportedBearing('Barat Daya'), 225);
    assert.equal(reportedBearing('tidak teramati'), null);
    assert.equal(reportedBearing(null), null);
});

test('ash starts in the reported direction and follows the forecast after six hours', () => {
    const steered = steer(hours, 310, 180);

    assert.equal((steered[0].layers[0].from_deg + 180) % 360, 180);
    assert.equal(steered[0].layers[0].speed_kmh, 10);
    assert.equal(steered[6].layers[0].from_deg, 130);
    assert.equal(steered[24].layers[1].from_deg, 90);
});

test('a quake changed by the user no longer counts as the official report', () => {
    const report = { id: 'q', type: 'gempa', lat: -8.123, lon: 110.456, magnitude: 5.1, depth_km: 10 }, source = { lat: -8.123, lon: 110.456, magnitude: 5.1, depthKm: 10 };

    assert.equal(reportedQuake([report], source)?.id, 'q');
    assert.equal(reportedQuake([report], { ...source, magnitude: 7 }), null);
    assert.equal(reportedQuake([report], { ...source, lat: -8.3 }), null);
});
