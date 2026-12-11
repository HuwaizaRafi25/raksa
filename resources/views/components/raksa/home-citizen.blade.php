<section id="raksa-citizen-report" class="raksa-card" aria-labelledby="report-title">
    <div class="raksa-card-header"><div><p class="text-xs font-semibold uppercase tracking-wide">Rapor lokasi</p><h2 id="report-title">Rapor 4 Bahaya</h2></div></div>
    <div class="raksa-card-body">
        <p class="text-sm">Belum ada lokasi yang diperiksa. Ketiadaan data tidak berarti lokasi aman.</p>
        @php($hazards = [['Gunung api','mountain'],['Gempa bumi','activity'],['Tsunami','waves'],['Gerakan tanah','layers']])
        @foreach ($hazards as [$hazard, $icon])
            <div class="flex min-w-0 flex-wrap items-center gap-3 rounded-raksa-md border border-border-default bg-surface-secondary p-3">
                <x-raksa.icon :name="$icon" class="size-6 text-text-secondary"/>
                <div class="min-w-0 flex-1"><h3 class="text-base">{{ $hazard }}</h3><p class="text-xs">Data belum tersedia</p></div>
                <span class="raksa-status raksa-status-unavailable text-xs">Belum dinilai</span>
            </div>
        @endforeach
        <div class="raksa-disclaimer"><x-raksa.icon name="wind"/><div><p class="font-semibold text-sm">Analisis Pendukung Lokal RAKSA — Bukan Status Resmi PVMBG</p><p class="text-sm">Indeks hujan–lereng belum tersedia.</p></div></div>
        <p class="text-xs">Publikasi resmi: —<br>Sinkronisasi server: —</p>
        <p class="text-sm">Untuk informasi saat ini, rujuk <a href="https://magma.esdm.go.id/">MAGMA Indonesia</a> dan <a href="https://www.bmkg.go.id/">BMKG</a>.</p>
    </div>
</section>
