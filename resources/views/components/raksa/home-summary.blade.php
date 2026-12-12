<section class="raksa-card" aria-labelledby="summary-title">
    <div class="raksa-card-header flex flex-wrap items-center justify-between gap-2"><h2 id="summary-title">Ringkasan nasional</h2><button id="raksa-summary-refresh" type="button" class="raksa-btn raksa-btn-secondary"><x-raksa.icon name="rotate-ccw"/> Segarkan</button></div>
    <div class="raksa-card-body">
        <p id="raksa-summary-status" class="raksa-alert raksa-alert-warning" role="status">Data belum tersedia</p>
        <dl class="grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-8">
            @foreach (['level_4'=>'Level IV','level_3'=>'Level III','level_2'=>'Level II','level_1'=>'Level I','ven_24h'=>'VEN / 24 jam','vona_24h'=>'VONA / 24 jam','quakes_7d'=>'Gempa / 7 hari','landslides_30d'=>'Gerakan tanah / 30 hari'] as $key=>$label)
            <div class="raksa-metric min-w-0"><dt class="text-xs">{{ $label }}</dt><dd id="raksa-count-{{ $key }}" class="raksa-mono text-xl font-bold">—</dd></div>
            @endforeach
        </dl>
        <details><summary class="cursor-pointer font-medium">Sorotan terbaru</summary><ul id="raksa-summary-highlights" class="list-disc pl-5 text-sm"><li>Belum tersedia.</li></ul></details>
        <p id="raksa-summary-meta" class="text-xs whitespace-pre-wrap">Sumber data resmi: MAGMA Indonesia, PVMBG. Publikasi resmi: —. Sinkronisasi: —.</p>
    </div>
</section>
