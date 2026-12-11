<section id="raksa-location-panel" class="raksa-card" aria-labelledby="location-title">
    <div class="raksa-card-body">
        <h2 id="location-title" class="text-lg">Periksa lokasi Anda</h2>
        <div class="flex flex-wrap items-end gap-3">
            <div class="min-w-0 flex-1 basis-60">
                <label for="raksa-village-search" class="raksa-field-label">Desa / kelurahan</label>
                <input id="raksa-village-search" type="search" class="raksa-input" placeholder="Cari nama desa atau kelurahan" aria-describedby="raksa-location-help" disabled autocomplete="off" />
            </div>
            <button id="raksa-gps-trigger" type="button" class="raksa-btn raksa-btn-primary" disabled aria-describedby="raksa-location-help"><x-raksa.icon name="locate-fixed"/> Gunakan GPS</button>
        </div>
        <p id="raksa-location-help" class="text-sm">Pencarian desa dan GPS belum diaktifkan. Rapor belum dapat menilai lokasi Anda.</p>
    </div>
</section>
