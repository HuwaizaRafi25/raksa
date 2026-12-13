// Penghematan peta 3D. MapLibre menempel peta ke permukaan gunung lewat tekstur; bawaannya 30 tekstur 2048 x 2048 (sekitar 480 MB).

/** Gunung dilebihkan saat jauh supaya terlihat, dan mendekati bentuk asli saat dekat. */
export function exaggeration(zoom) {
    const stops = [[5, 6], [7, 4], [9, 2.2], [11, 1.35]];
    if (zoom <= stops[0][0]) return stops[0][1];
    for (let i = 1; i < stops.length; i++) {
        const [z0, e0] = stops[i - 1], [z1, e1] = stops[i];
        if (zoom <= z1) return e0 + (e1 - e0) * (zoom - z0) / (z1 - z0);
    }
    return stops.at(-1)[1];
}

/** Titik gambar per piksel layar. Di 3D lebih rendah karena tiap piksel jauh lebih mahal. */
export function sharpness(is3d) {
    const device = window.devicePixelRatio || 1;
    return is3d ? Math.min(device, 1.25) : Math.min(device, window.matchMedia('(pointer: coarse)').matches ? 1.75 : 2);
}

/** Tekstur seperempat ukuran, jaring permukaan lebih renggang, dan ubin di dekat cakrawala lebih kasar. */
export function tuneTerrain(map) {
    const { terrain } = map, pool = map.painter?.renderToTexture?.pool;
    // Bidang dalam MapLibre, bukan API publik. Bila namanya berubah, peta tetap jalan dengan bawaan.
    if (terrain && pool && '_tileSize' in pool) { terrain.meshSize = 64; terrain.qualityFactor = 1; pool._tileSize = terrain.tileManager.tileSize; }
    if (terrain) {
        // Selama kamera bergerak, jangan menunggu GPU hanya untuk tahu tinggi tanah di bawah tetikus atau di balik penanda.
        const point = terrain.pointCoordinate.bind(terrain), depth = terrain.depthAtPoint.bind(terrain);
        terrain.pointCoordinate = at => (map.isMoving() ? null : point(at));
        terrain.depthAtPoint = at => (map.isMoving() ? 1 : depth(at));
    }
    map.setSourceTileLodParams(9, 2);
}

/**
 * Mengganti tinggi relief tanpa memasang ulang permukaan. `setTerrain` yang dipanggil berulang tidak membuang tekstur lamanya,
 * jadi peta makin berat setiap kali zoom.
 */
export function setRelief(map, value) {
    const { terrain } = map;
    if (!terrain || Math.abs(terrain.exaggeration - value) < 0.02) return;
    terrain.exaggeration = value; terrain.options.exaggeration = value;
    map.transform.setElevation(terrain.getElevationForLngLatZoom(map.getCenter(), map.transform.tileZoom));
    map.triggerRepaint();
}
