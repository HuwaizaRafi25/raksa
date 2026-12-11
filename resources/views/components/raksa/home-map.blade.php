<section class="raksa-map-panel" aria-labelledby="map-title" id="raksa-map-panel">
    <div class="raksa-card-header rounded-t-raksa-lg">
        <div class="flex items-center gap-2"><x-raksa.icon name="map"/><h2 id="map-title" class="text-lg">Peta kebencanaan</h2></div>
        <span id="raksa-map-status" role="status" class="text-sm text-text-secondary">Memuat peta…</span>
    </div>
    <div class="flex flex-wrap items-center gap-2 border-b border-border-default px-3 py-2">
        <label for="raksa-basemap" class="raksa-field-label !mb-0">Peta dasar</label>
        <select id="raksa-basemap" class="raksa-select !w-auto max-w-full" disabled>
            <option value="osm">OpenStreetMap</option><option value="topo">OpenTopoMap</option>
        </select>
        <button id="raksa-terrain" type="button" class="raksa-btn raksa-btn-secondary" aria-pressed="false" disabled>Terrain 3D</button>
        <button id="raksa-map-reset" type="button" class="raksa-btn raksa-btn-secondary" disabled>Indonesia</button>
    </div>
    <p id="raksa-map-error" role="status" hidden class="raksa-alert raksa-alert-warning m-2"></p>
    <div id="raksa-map" class="relative h-[28rem] w-full bg-surface-secondary sm:h-[34rem] xl:h-[40rem]" aria-label="Peta interaktif Indonesia"></div>
    <p class="px-3 py-2 text-xs">Peta dasar hanya referensi geografis, bukan penilaian keselamatan. Terrain 3D merupakan visualisasi elevasi, bukan zona bahaya.</p>
    <p class="px-3 pb-2 text-xs">Peta: <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> · <a href="https://opentopomap.org/about">OpenTopoMap</a> · <a href="https://registry.opendata.aws/terrain-tiles/">AWS Terrain Tiles</a> (saat digunakan).</p>
    @includeIf('components.raksa.map-hazards')
    @includeIf('components.raksa.map-wms')
    <p class="px-3 pb-3 text-xs">Aplikasi ini bukan merupakan kanal peringatan resmi PVMBG. Ikuti arahan PVMBG dan BPBD setempat.</p>
    <noscript><p class="raksa-alert raksa-alert-warning m-3">Peta interaktif membutuhkan JavaScript. Gunakan <a href="https://magma.esdm.go.id/">MAGMA Indonesia</a> untuk informasi resmi.</p></noscript>
</section>
