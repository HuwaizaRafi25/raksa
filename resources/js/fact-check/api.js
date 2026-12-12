import {
    request,
    isObject,
    validId,
    timestamp,
    label,
    stateOf,
    stateLabel,
    officialLabel,
    disclaimer,
} from '../dashboard/api.js';

export { stateOf, stateLabel, officialLabel, disclaimer, timestamp, label };

const ALLOWED_HTTPS_HOSTS = new Set(['vsi.esdm.go.id', 'magma.esdm.go.id']);
const VOLCANO_CODE_RE = /^[A-Za-z0-9_-]{2,12}$/;

/**
 * Validasi URL tautan dan media agar hanya menerima same-origin HTTP(S)
 * atau HTTPS dari host resmi PVMBG / MAGMA.
 */
export function safeOfficialUrl(raw) {
    if (typeof raw !== 'string') return null;
    const trimmed = raw.trim();
    if (!trimmed) return null;
    try {
        const parsed = new URL(trimmed, location.origin);
        if (parsed.origin === location.origin && (parsed.protocol === 'http:' || parsed.protocol === 'https:')) {
            return parsed.href;
        }
        if (parsed.protocol === 'https:' && ALLOWED_HTTPS_HOSTS.has(parsed.hostname.toLowerCase())) {
            return parsed.href;
        }
        return null;
    } catch {
        return null;
    }
}

export function cleanText(value, fallback = '') {
    return typeof value === 'string' && value.trim() ? value.trim() : fallback;
}

export function cleanVolcanoCode(value) {
    if (typeof value !== 'string') return null;
    const code = value.trim().toUpperCase();
    return VOLCANO_CODE_RE.test(code) ? code : null;
}

export function normalizeFactCheckItem(raw) {
    if (!isObject(raw)) return null;
    const title = cleanText(raw.title);
    if (!title) return null;

    const tags = Array.isArray(raw.tags)
        ? raw.tags.map((t) => cleanText(t)).filter(Boolean).slice(0, 8)
        : [];

    return {
        id: cleanText(String(raw.id ?? ''), title.slice(0, 40)),
        route: cleanText(raw.route),
        title,
        letter_number: cleanText(raw.letter_number),
        is_hoax: typeof raw.is_hoax === 'boolean' ? raw.is_hoax : null,
        tags,
        volcano_code: cleanVolcanoCode(raw.volcano_code),
        official_published_at: timestamp(raw.official_published_at),
        thumbnail_url: safeOfficialUrl(raw.thumbnail_url),
        detail_url: safeOfficialUrl(raw.detail_url),
        summary_plain: cleanText(raw.summary_plain),
    };
}

export function normalizeCamera(raw, fallbackVolcano = null) {
    if (!isObject(raw)) return null;
    const imageUrl = safeOfficialUrl(raw.image_url);
    const capturedAt = timestamp(raw.captured_at);
    const hasValidTime = capturedAt !== '—';
    const isStale = typeof raw.is_camera_stale === 'boolean'
        ? raw.is_camera_stale
        : !hasValidTime;

    return {
        id: cleanText(String(raw.id ?? ''), `${cleanText(raw.station, 'cam')}-${capturedAt}`),
        volcano_code: cleanVolcanoCode(raw.volcano_code ?? fallbackVolcano?.code),
        volcano_name: cleanText(raw.volcano_name ?? fallbackVolcano?.name, 'Gunung api'),
        station: cleanText(raw.station, 'Pos pemantauan'),
        sensor: cleanText(raw.sensor, 'Visual'),
        captured_at: capturedAt,
        has_valid_time: hasValidTime,
        is_camera_stale: isStale,
        image_url: imageUrl,
    };
}

export function normalizeHelicorder(raw) {
    if (!isObject(raw)) return null;
    const thumbUrl = safeOfficialUrl(raw.thumb_url);
    const fullUrl = safeOfficialUrl(raw.full_url) || thumbUrl;
    if (!thumbUrl && !fullUrl) return null;

    return {
        scnl: cleanText(raw.scnl, 'SCNL tidak tercantum'),
        station: cleanText(raw.station, 'Stasiun seismograf'),
        thumb_url: thumbUrl || fullUrl,
        full_url: fullUrl,
    };
}

export async function fetchFactCheck(signal) {
    const { data, meta } = await request('fact-check', { signal, withFreshness: true });
    const state = stateOf(meta);
    const items = Array.isArray(data.items)
        ? data.items.map(normalizeFactCheckItem).filter(Boolean)
        : [];
    const sampleCameras = Array.isArray(data.sample_cameras)
        ? data.sample_cameras.map((cam) => normalizeCamera(cam)).filter(Boolean)
        : [];

    return { meta, state, items, sampleCameras };
}

export async function fetchVolcanoVisuals(code, signal) {
    const normalizedCode = cleanVolcanoCode(code);
    if (!normalizedCode || !validId(normalizedCode)) {
        throw new Error('Kode gunung api tidak valid.');
    }

    const { data, meta } = await request(`volcanoes/${encodeURIComponent(normalizedCode)}`, {
        signal,
        withFreshness: true,
    });
    const state = stateOf(meta);
    const volcanoInfo = isObject(data.volcano)
        ? {
            code: cleanVolcanoCode(data.volcano.code) || normalizedCode,
            name: cleanText(data.volcano.name, normalizedCode),
            status_label: cleanText(data.volcano.status_label, 'Status belum tersedia'),
        }
        : { code: normalizedCode, name: normalizedCode, status_label: 'Status belum tersedia' };

    const cameras = Array.isArray(data.visual_cameras)
        ? data.visual_cameras.map((cam) => normalizeCamera(cam, volcanoInfo)).filter(Boolean)
        : [];
    const helicorders = Array.isArray(data.helicorders)
        ? data.helicorders.map(normalizeHelicorder).filter(Boolean)
        : [];

    return { meta, state, volcano: volcanoInfo, cameras, helicorders };
}

/**
 * Daftar pilihan gunung api diambil on-demand (bukan memanggil detail semua gunung sekaligus).
 */
export async function fetchVolcanoChoices(signal) {
    const { data, meta } = await request('layers/volcanoes', { signal, withFreshness: true });
    const state = stateOf(meta);
    const list = Array.isArray(data.items)
        ? data.items
            .filter(isObject)
            .map((item) => ({
                code: cleanVolcanoCode(item.id),
                label: cleanText(item.label, cleanText(item.id)),
            }))
            .filter((item) => Boolean(item.code))
            .sort((a, b) => a.label.localeCompare(b.label, 'id'))
        : [];
    return { meta, state, list };
}