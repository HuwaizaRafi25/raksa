import { el, request, timestamp } from '../dashboard/api.js';

const isHttps = url => typeof url === 'string' && url.startsWith('https://');

/** Kamera pos dan rekaman seismograf hanya muncul bila PVMBG memberikannya. */
export async function mountCameras(root) {
    const { data } = await request(`volcanoes/${encodeURIComponent(root.dataset.volcanoCameras)}`);
    const items = [
        ...(data.visual_cameras ?? []).map(c => [c.image_url, `Kamera ${c.station || c.sensor}`, `${c.is_camera_stale ? 'Gambar lama, ' : ''}${timestamp(c.captured_at)}`]),
        ...(data.helicorders ?? []).map(h => [h.thumb_url, `Rekaman getaran ${h.station}`, h.channel, h.full_url]),
    ].filter(([url]) => isHttps(url));
    if (!items.length) return;
    root.querySelector('[data-camera-list]').append(...items.map(([url, title, note, full]) => {
        const figure = el('figure'), image = el('img'), link = el('a');
        image.src = url; image.alt = title; image.loading = 'lazy'; link.href = isHttps(full) ? full : url; link.append(image);
        figure.append(link, el('figcaption', [title, note].filter(Boolean).join('. ')));
        return figure;
    }));
    root.hidden = false;
}
