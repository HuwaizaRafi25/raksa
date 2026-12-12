<section class="raksa-card" aria-labelledby="rp-watch-title">
    <div class="raksa-card-header"><h2 id="rp-watch-title">Watchlist keluarga</h2><span data-watch-count>0 / 5</span></div>
    <div class="raksa-card-body space-y-4">
        <p class="text-sm">Simpan hingga lima lokasi. Label dan koordinat tersimpan lokal; pencarian desa dan resolusi ADM4 memerlukan internet.</p>
        <div data-watch-list class="space-y-2" aria-live="polite"></div>
        <form data-watch-form autocomplete="off">
            <fieldset disabled data-watch-fields class="space-y-3">
                <legend class="font-semibold" data-watch-legend>Tambah titik pantau</legend>
                <div><label class="raksa-field-label" for="rp-label">Label lokasi</label><input class="raksa-input w-full" id="rp-label" maxlength="100" required placeholder="Contoh: Rumah utama"></div>
                <div><label class="raksa-field-label" for="rp-village">Cari desa (opsional)</label><input class="raksa-input w-full" id="rp-village" maxlength="100" placeholder="Minimal 3 karakter nama desa"><div class="space-y-1 mt-2" data-watch-results></div></div>
                <button class="raksa-btn raksa-btn-secondary" type="button" data-watch-gps><x-raksa.icon name="locate-fixed"/> Gunakan GPS</button>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <div><label class="raksa-field-label" for="rp-lat">Latitude</label><input class="raksa-input w-full" id="rp-lat" type="number" step="any" min="-11.5" max="6.5" required></div>
                    <div><label class="raksa-field-label" for="rp-lon">Longitude</label><input class="raksa-input w-full" id="rp-lon" type="number" step="any" min="94.5" max="141.5" required></div>
                </div>
                <p class="text-sm" data-watch-adm4>ADM4: belum diketahui</p>
                <p class="text-sm" data-watch-help role="status" aria-live="polite"></p>
                <div class="flex flex-wrap gap-2"><button type="submit" class="raksa-btn raksa-btn-primary" data-watch-save>Simpan lokasi</button><button type="button" class="raksa-btn raksa-btn-secondary" data-watch-cancel hidden>Batal edit</button></div>
            </fieldset>
        </form>
    </div>
</section>
