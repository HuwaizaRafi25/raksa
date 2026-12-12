<section id="raksa-hazard-controls" class="border-t border-border-default p-3 space-y-3" aria-labelledby="hazard-layer-title">
    <div class="flex flex-wrap items-center justify-between gap-2"><h3 id="hazard-layer-title">Lapisan bahaya</h3><button type="button" id="raksa-hazard-refresh" class="raksa-btn raksa-btn-secondary" disabled>Perbarui data</button></div>
    <p id="raksa-hazard-banner" role="status" class="raksa-alert raksa-alert-warning">Data belum tersedia. Tidak adanya simbol bukan tanda aman.</p>
    <fieldset id="raksa-hazard-toggle" class="grid grid-cols-1 gap-2 sm:grid-cols-2" disabled>
        <legend class="raksa-field-label">Tampilkan layer</legend>
        @foreach (['volcanoes'=>'Gunung api','earthquakes'=>'Gempa bumi','landslides'=>'Gerakan tanah','cap'=>'Zona resmi CAP VEN','ash'=>'Estimasi sektor abu (analisis)'] as $key => $label)
        <label class="flex min-h-11 items-center gap-2 rounded-raksa-md border border-border-default p-2 text-sm"><input type="checkbox" data-hazard-key="{{ $key }}" checked><span>{{ $label }}</span></label>
        @endforeach
    </fieldset>
    <div class="flex flex-wrap gap-2 text-xs" aria-label="Legenda tingkat aktivitas gunung api">
        @foreach ([1=>'Normal',2=>'Waspada',3=>'Siaga',4=>'Awas'] as $level=>$label)
        <span class="raksa-status raksa-status-level-{{ $level }}">{{ $level }} · {{ $label }}</span>
        @endforeach
    </div>
    <p class="text-xs">Legenda saja, bukan status aktual. Gempa: biru/lingkaran; gerakan tanah: ungu/persegi; zona CAP: merah; estimasi abu: jingga.</p>
    <div id="raksa-layer-status" class="space-y-1 text-sm" role="status"></div>
    <label class="raksa-field-label" for="raksa-feature-select">Pilih objek peta (alternatif keyboard)</label>
    <select id="raksa-feature-select" class="raksa-select" disabled><option value="">Belum ada objek tersedia</option></select>
    <div id="raksa-feature-detail" class="raksa-card-body border border-border-default rounded-raksa-md" aria-live="polite"><p>Pilih objek untuk melihat informasi sumber dan waktu publikasi.</p></div>
    <p class="text-xs">Sumber data resmi: MAGMA Indonesia, PVMBG. Analisis pendukung bukan status resmi PVMBG.</p>
</section>
