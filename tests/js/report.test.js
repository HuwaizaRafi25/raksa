import assert from 'node:assert/strict';
import { test } from 'node:test';
import { conclude, describeZone } from '../../resources/js/dashboard/audit.js';
import { locationUrl, parseLocationLink } from '../../resources/js/dashboard/share.js';
import { stateOf } from '../../resources/js/dashboard/api.js';

const noZones = { volcano_krb: null, earthquake_krb: null, tsunami_krb: null, ground_movement_zkgt: null };
const audit = (overrides = {}) => ({ official_pvmbg_zones: noZones, official_zones_available: true, ...overrides });

test('missing official map never reads as safe', () => {
    assert.equal(conclude(audit({ official_zones_available: false }), 'LIVE').tone, 'unknown');
    assert.equal(describeZone('tsunami_krb', null, false).headline, 'Data peta resmi tidak tersedia');
    assert.equal(describeZone('earthquake_krb', { kelas: 'Kawasan Rawan Bencana Gempabumi Menengah' }, true).headline, 'Kawasan Rawan Bencana Gempa Bumi Menengah');
});

test('old data never reads as safe', () => {
    assert.equal(conclude(audit(), 'DEGRADED').tone, 'unknown');
});

test('complete and current data with no hazard reads as not listed', () => {
    assert.equal(conclude(audit(), 'LIVE').tone, 'clear');
});

test('a hazard stays visible even when the data is old', () => {
    const zones = { ...noZones, ground_movement_zkgt: { unsur: 'Tinggi' } };

    assert.equal(conclude(audit({ official_pvmbg_zones: zones }), 'DEGRADED').tone, 'alert');
});

test('a place inside the official radius is told to leave in the headline', () => {
    assert.equal(conclude(audit({ nearest_volcano: { name: 'Semeru', in_official_radius: true } }), 'LIVE').title, 'Segera keluar dari sini');
});

test('data that was never synced is unavailable rather than old', () => {
    assert.equal(stateOf({ never_synced: true, state: 'EXPIRED_CACHE', age_seconds: 0 }), 'UNAVAILABLE');
});

test('a shared link round-trips and asks for a report', () => {
    const url = new URL(locationUrl({ lat: -7.54, lon: 110.44 }, 'https://raksa.test'));

    assert.deepEqual(parseLocationLink(url.search), { lat: -7.54, lon: 110.44, audit: true });
});

test('links from alerts only point the map and bad input is ignored', () => {
    assert.equal(parseLocationLink('?lat=-7.5&lon=110.4&focus=MER').audit, false);
    assert.equal(parseLocationLink('?lat=abc&lon=110.4'), null);
});
