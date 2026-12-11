<section id="raksa-citizen-report" class="raksa-card" aria-labelledby="report-title">
    <div class="raksa-card-header"><div><p class="text-xs font-semibold uppercase tracking-wide">Rapor lokasi</p><h2 id="report-title">Rapor 4 Bahaya</h2></div></div>
    <div class="raksa-card-body">
        <p id="raksa-audit-state" class="raksa-alert raksa-alert-warning" role="status">Data belum tersedia</p>
        <div id="raksa-audit-content" class="space-y-3"><p>Belum ada lokasi yang diperiksa. Ketiadaan data bukan tanda aman.</p>@foreach (['Gunung api','Gempa bumi','Tsunami','Gerakan tanah'] as $hazard)<div class="raksa-metric"><h3>{{ $hazard }}</h3><p>Belum tersedia</p></div>@endforeach</div>
        <div class="flex flex-wrap gap-2"><button type="button" id="raksa-audit-speak" class="raksa-btn raksa-btn-primary" disabled>Bacakan panduan</button><button type="button" id="raksa-audit-stop" class="raksa-btn raksa-btn-secondary">Hentikan suara</button></div>
        <p id="raksa-audit-meta" class="text-xs whitespace-pre-wrap">Sumber data resmi: MAGMA Indonesia, PVMBG. Publikasi: —. Sinkronisasi: —.</p>
        <p class="text-sm">Rujuk <a href="https://magma.esdm.go.id/">MAGMA Indonesia</a> dan <a href="https://www.bmkg.go.id/">BMKG</a>.</p>
    </div>
</section>
