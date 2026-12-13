@extends('layouts.app')
@section('title', 'Gunung ' . $volcano->name)
@section('description', 'Tingkat aktivitas, rekomendasi resmi, dan laporan letusan Gunung ' . $volcano->name . '.')

@php
    $radius = $volcano->parsed_radius_km ? str_replace('.', ',', (string) $volcano->parsed_radius_km) : null;
    $published = $volcano->official_published_at?->timezone('Asia/Jakarta')->locale('id');
    $sectoral = $volcano->sectoralKm();
    $rules = config('kewaspadaan');
    $latestPolygon = $eruptions->first(fn (array $e): bool => $e['polygon'] !== null);
@endphp

@section('content')
<div class="raksa-container raksa-page">
    <a class="back-link" href="{{ route('gunung-api') }}"><x-raksa.icon name="arrow-left" class="size-4" />Semua gunung api</a>
    <header class="volcano-head">
        <div>
            <h1>Gunung {{ $volcano->name }}</h1>
            <p>{{ \App\Services\Raksa\EventPresenter::area($volcano->regency, $volcano->province) }}. {{ number_format((int) $volcano->elevation_m, 0, ',', '.') }} mdpl.</p>
        </div>
        <div class="volcano-status" data-level="{{ $volcano->activity_level ?? 0 }}" data-onboarding="volcano-status">
            <x-raksa.level :level="$volcano->activity_level" />
            @if ($volcano->activity_level === null)
            <p>RAKSA belum menerima laporan tingkat aktivitas gunung ini. Bukan berarti Normal. <a href="https://magma.esdm.go.id/v1/gunung-api/tingkat-aktivitas">Cek di MAGMA Indonesia</a>.</p>
            @else
            <p>@if ($radius)Jauhi radius {{ $radius }} km dari kawah.@if ($sectoral) Di arah tertentu lebih jauh, sampai {{ str_replace('.', ',', (string) $sectoral) }} km. Baca rekomendasi di bawah.@endif @else Baca jarak aman pada rekomendasi di bawah.@endif</p>
            <p class="raksa-source-label">Laporan PVMBG {{ $published?->isoFormat('D MMM YYYY, HH.mm') }} WIB</p>
            @endif
        </div>
    </header>

    <div class="report-layout">
        <div>
            @if ($advice)
            <section class="mb-10" aria-labelledby="rekomendasi">
                <h2 id="rekomendasi">Rekomendasi resmi PVMBG</h2>
                <ol class="raksa-steps mt-4">@foreach ($advice as $line)<li><span>{{ $line }}</span></li>@endforeach</ol>
            </section>
            @else
            <div class="raksa-empty-state mb-10"><p>Belum ada rekomendasi resmi yang diterima RAKSA untuk gunung ini.</p><a class="raksa-btn raksa-btn-secondary" href="https://magma.esdm.go.id/">Buka MAGMA Indonesia</a></div>
            @endif

            @if ($volcano->activity_level)
            <section class="mb-10" aria-labelledby="krb">
                <h2 id="krb">Kalau rumahmu di kawasan rawan (KRB)</h2>
                <p class="mt-2 text-text-secondary">Yang berlaku saat tingkatnya {{ $rules['levels'][$volcano->activity_level][0] }}.</p>
                <dl class="krb-rules mt-4">@foreach ([3, 2, 1] as $zone)<div data-krb="{{ $zone }}"><dt>{{ $rules['zones'][$zone][0] }}</dt><dd>{{ $rules['actions'][$zone][$volcano->activity_level] }}</dd></div>@endforeach</dl>
                <p class="raksa-source-label mt-3">Kutipan <a href="{{ $rules['url'] }}">Permen ESDM 15/2011</a>. Belum tahu KRB rumahmu? <a href="{{ route('home', ['focus' => $volcano->code]) }}">Cek di peta</a>.</p>
            </section>
            @endif

            @if ($eruptions->isNotEmpty())
            <section class="mb-10" aria-labelledby="letusan">
                <h2 id="letusan">Letusan 3 hari terakhir</h2>
                <p class="mt-2 text-text-secondary">{{ $eruptions->count() }} letusan di arsip RAKSA. Tinggi batang menunjukkan tinggi abu di atas puncak.</p>
                <x-raksa.eruption-chart :eruptions="$eruptions" />
            </section>
            @endif

            <section class="mb-10" aria-labelledby="data">
                <h2 id="data">Data gunung</h2>
                @foreach ($facts as $title => $rows)
                <h3 class="mt-5">{{ $title }}</h3>
                <dl class="fact-list">@foreach ($rows as $label => $value)<div><dt>{{ $label }}</dt><dd>@if ($label === 'Nomor Smithsonian GVP')<a href="https://volcano.si.edu/volcano.cfm?vn={{ $value }}">{{ $value }}, riwayat letusan</a>@else{{ $value }}@endif</dd></div>@endforeach</dl>
                @endforeach
                <p class="raksa-source-label mt-3">Sumber: MAGMA Indonesia (PVMBG) dan BMKG, dari arsip RAKSA. Letusan sebelum arsip dimulai tidak terhitung.</p>
            </section>

            @if ($visual || $climatology || $seismicity)
            <section class="mb-10" aria-labelledby="pos">
                <h2 id="pos">Pengamatan pos pemantauan</h2>
                @if ($photo)<img class="report-photo mt-4" src="{{ $photo }}" alt="Foto Gunung {{ $volcano->name }} dari laporan pos pemantauan" loading="lazy" decoding="async">@endif
                @if ($visual)<h3 class="mt-4">Pandangan mata</h3><p class="report-text">{{ $visual }}</p>@endif
                @if ($climatology)<h3 class="mt-4">Cuaca di gunung</h3><p class="report-text">{{ $climatology }}</p>@endif
                @if ($seismicity)<h3 class="mt-4">Kegempaan</h3><ul class="list-disc pl-5">@foreach ($seismicity as $line)<li>{{ $line }}</li>@endforeach</ul>@endif
            </section>
            @endif

            <section class="mb-10" aria-labelledby="dekat">
                <h2 id="dekat">Tinggal di dekat gunung ini?</h2>
                <ul class="raksa-link-list mt-4">
                    <li><a href="{{ route('home', ['focus' => $volcano->code]) }}">Lihat di peta</a><span>Cari desamu, lalu cek jaraknya dari kawah.</span></li>
                    <li><a href="{{ route('edukasi') }}#erupsi">Kalau meletus atau hujan abu</a><span>Yang harus dilakukan sebelum, saat, dan sesudahnya.</span></li>
                    <li><a href="{{ route('edukasi') }}#lahar">Kalau hujan deras di hulu</a><span>Lahar bisa datang lewat sungai walau gunung tidak meletus.</span></li>
                    <li><a href="{{ route('paspor-siaga') }}">Rencana keluarga</a><span>Tempat berkumpul dan kontak bila terpisah.</span></li>
                </ul>
            </section>

            <section data-volcano-cameras="{{ $volcano->code }}" aria-labelledby="kamera" hidden>
                <h2 id="kamera">Kamera dan rekaman getaran</h2>
                <div class="camera-grid mt-4" data-camera-list></div>
            </section>
        </div>

        <aside>
            <div class="mini-map" data-mini-map data-lat="{{ $volcano->lat }}" data-lon="{{ $volcano->lon }}" data-type="gunung" data-level="{{ $volcano->activity_level ?? 0 }}" data-radius="{{ $volcano->parsed_radius_km }}" data-polygon="{{ json_encode($latestPolygon['polygon'] ?? null) }}" role="img" aria-label="Peta Gunung {{ $volcano->name }}"></div>
            <p class="raksa-source-label mt-2">@if ($latestPolygon)Bidang merah: zona bahaya resmi dari laporan letusan terakhir. @endif @if ($radius)Garis putus-putus: radius {{ $radius }} km.@endif</p>
            <div class="report-actions">
                <a class="raksa-btn raksa-btn-primary" href="{{ route('simulasi', ['jenis' => 'abu', 'gunung' => $volcano->code]) }}">Simulasi sebaran abu</a>
                <a class="raksa-btn raksa-btn-secondary" href="{{ route('simulasi', ['jenis' => 'lahar', 'gunung' => $volcano->code]) }}">Simulasi aliran lahar</a>
            </div>
        </aside>
    </div>

    @if ($reports->isNotEmpty())
    <section class="report-day" aria-labelledby="laporan">
        <h2 id="laporan">Laporan terbaru</h2>
        <ul>@foreach ($reports as $item)<x-raksa.report-row :report="$item" dated />@endforeach</ul>
        <a class="raksa-btn raksa-btn-ghost mt-3" href="{{ route('laporan', ['gunung' => $volcano->code]) }}">Semua laporan gunung ini</a>
    </section>
    @endif
</div>
@endsection
