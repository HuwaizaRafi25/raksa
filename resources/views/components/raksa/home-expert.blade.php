<div id="raksa-expert-panel" class="space-y-4">
    <section class="raksa-card" aria-labelledby="expert-title">
        <div class="raksa-card-header"><div><p class="text-xs font-semibold uppercase tracking-wide">Mode Pakar</p><h2 id="expert-title">Inspektor geospasial</h2></div><x-raksa.icon name="layers"/></div>
        <div class="raksa-card-body">
            <p class="text-sm">Gunakan kontrol lapisan di panel peta. Ketiadaan simbol tidak berarti wilayah aman.</p>
            <a href="#hazard-layer-title" class="raksa-btn raksa-btn-secondary no-underline">Kontrol lapisan peta</a>
        </div>
    </section>
    <section class="raksa-card" aria-labelledby="official-title">
        <div class="raksa-card-header"><h2 id="official-title" class="text-lg">Laporan resmi PVMBG</h2></div>
        <div class="raksa-card-body">
            <p class="text-sm">Pilih objek pada peta setelah layer resmi tersedia.</p>
            <dl class="grid grid-cols-2 gap-2 text-sm">
                @foreach (['Gunung api','Status aktivitas','Publikasi VAR','Sinkronisasi'] as $metric)
                    <div class="raksa-metric"><dt>{{ $metric }}</dt><dd>—</dd></div>
                @endforeach
            </dl>
            <p class="text-xs">Rekomendasi resmi dan grafik kegempaan VAR belum tersedia.</p>
            <a href="https://magma.esdm.go.id/" class="raksa-btn raksa-btn-secondary no-underline">Sumber resmi MAGMA</a>
        </div>
    </section>
    <section class="raksa-card" aria-labelledby="analysis-title">
        <div class="raksa-card-header"><h2 id="analysis-title" class="text-lg">Analisis pendukung</h2></div>
        <div class="raksa-card-body">
            <p class="raksa-disclaimer">Analisis Pendukung Lokal RAKSA — Bukan Status Resmi PVMBG</p>
            <p class="text-sm">Sebaran abu, hujan–lereng, dan ringkasan pendukung belum tersedia.</p>
            <a href="{{ route('cek-fakta') }}" class="raksa-btn raksa-btn-secondary no-underline"><x-raksa.icon name="camera"/> Verifikasi visual</a>
            <div class="flex flex-wrap gap-2"><button type="button" class="raksa-btn raksa-btn-secondary" disabled>Ekspor SitRep</button><button type="button" class="raksa-btn raksa-btn-secondary" disabled>Ekspor CAP XML</button></div>
            <small>Ekspor belum diaktifkan karena laporan belum tersedia.</small>
        </div>
    </section>
</div>
