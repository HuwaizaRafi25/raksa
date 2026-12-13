// Tautan lokasi: ?lat=&lon=&periksa=1 membuka rapor; tautan dari aplikasi/alarm hanya mengarahkan peta.
export function locationUrl({ lat, lon }, origin = window.location.origin) {
    return `${origin}/?lat=${lat.toFixed(5)}&lon=${lon.toFixed(5)}&periksa=1`;
}

export function parseLocationLink(search) {
    const params = new URLSearchParams(search);
    const lat = Number.parseFloat(params.get('lat'));
    const lon = Number.parseFloat(params.get('lon'));
    if (!Number.isFinite(lat) || !Number.isFinite(lon)) return null;

    return { lat, lon, audit: params.get('periksa') === '1' };
}

export async function shareLocation(location, button) {
    const url = locationUrl(location);
    try {
        if (navigator.share) {
            await navigator.share({ title: 'Rapor lokasi RAKSA', url });
            return;
        }
        await navigator.clipboard.writeText(url);
        button.textContent = 'Tautan disalin';
    } catch (error) {
        if (error?.name !== 'AbortError') button.textContent = 'Gagal menyalin tautan';
    }
}
