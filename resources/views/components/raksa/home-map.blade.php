<section class="raksa-map-panel" aria-labelledby="map-title">
    <div class="raksa-card-header rounded-t-raksa-lg">
        <div class="flex items-center gap-2"><x-raksa.icon name="map"/><h2 id="map-title" class="text-lg">Peta kebencanaan</h2></div>
        <span class="raksa-status raksa-status-unavailable">Belum tersedia</span>
    </div>
    {{-- Target pemasangan MapLibre pada Phase 03. Bukan peta atau data sintetis. --}}
    <div id="raksa-map" class="flex min-h-64 flex-1 flex-col items-center justify-center gap-3 bg-surface-secondary px-6 py-12 text-center" aria-label="Area peta kebencanaan">
        <x-raksa.icon name="map" class="size-12 text-text-muted" />
        <h3>Peta belum terhubung</h3>
        <p class="max-w-md text-sm">Peta interaktif dan lapisan bahaya belum diaktifkan. Area ini tidak menunjukkan zona aman maupun zona berbahaya.</p>
    </div>
    <div class="px-4 py-3 text-xs text-text-secondary">Sumber layer dan waktu publikasi akan ditampilkan ketika data resmi tersedia.</div>
</section>
