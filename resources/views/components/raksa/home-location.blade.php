<section id="raksa-location-panel" class="raksa-card" aria-labelledby="location-title">
    <div class="raksa-card-body">
        <h2 id="location-title" class="text-lg">Periksa lokasi Anda</h2>
        <div class="flex flex-wrap items-end gap-3">
            <div class="min-w-0 flex-1 basis-60"><label for="raksa-village-search" class="raksa-field-label">Desa / kelurahan</label><input id="raksa-village-search" type="search" class="raksa-input" maxlength="120" placeholder="Ketik minimal 3 karakter" autocomplete="off" aria-describedby="raksa-location-help"/></div>
            <button id="raksa-gps-trigger" type="button" class="raksa-btn raksa-btn-primary"><x-raksa.icon name="locate-fixed"/> Gunakan GPS</button>
            <button id="raksa-map-pick" type="button" class="raksa-btn raksa-btn-secondary" aria-pressed="false" disabled><x-raksa.icon name="map-pin"/> Pilih titik peta</button>
        </div>
        <div id="raksa-village-results" class="grid gap-2 sm:grid-cols-2" aria-label="Hasil pencarian desa"></div>
        <details><summary class="cursor-pointer font-medium">Masukkan koordinat manual</summary><form id="raksa-coordinate-form" class="flex flex-wrap items-end gap-2 mt-2"><div><label for="raksa-lat" class="raksa-field-label">Latitude</label><input id="raksa-lat" type="number" required min="-11.5" max="6.5" step="any" class="raksa-input"/></div><div><label for="raksa-lon" class="raksa-field-label">Longitude</label><input id="raksa-lon" type="number" required min="94.5" max="141.5" step="any" class="raksa-input"/></div><button type="submit" class="raksa-btn raksa-btn-primary">Periksa</button></form></details>
        <p id="raksa-location-help" class="text-sm" role="status">Pilih desa, GPS, titik peta atau koordinat manual.</p>
        <p class="text-xs text-text-secondary">Lokasi yang dipilih dikirim ke server RAKSA untuk audit. Peta dapat meminta tile wilayah tersebut ke penyedia peta. Lokasi tidak disimpan oleh fitur ini.</p>
        <noscript><p>Aktifkan JavaScript untuk memeriksa lokasi.</p></noscript>
    </div>
</section>
