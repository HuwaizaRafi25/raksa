@extends('layouts.app')
@section('title', 'Peta bahaya geologi Indonesia')
@section('description', 'Lihat letusan, gempa, dan gerakan tanah terbaru di Indonesia, lalu periksa kerawanan resmi di tempat tinggalmu.')
@section('shell', 'map-shell')

@section('content')
<h1 class="raksa-sr-only">Peta bahaya geologi Indonesia</h1>
<div class="mapapp" data-raksa-home>
    <section class="mapapp-stage" aria-label="Peta" data-onboarding="map">
        <div id="raksa-map" class="mapapp-map"></div>
        <p class="map-notice" data-map-notice role="status" hidden></p>

        <x-raksa.map-controls />
        <ul class="map-key" aria-label="Keterangan simbol"><li><i class="level-icon" data-level="3" aria-hidden="true">III</i>Gunung api</li><li><i class="raksa-mark" data-type="gempa" aria-hidden="true"></i>Gempa</li><li><i class="raksa-mark" data-type="gerakan-tanah" aria-hidden="true"></i>Gerakan tanah</li></ul>
        <aside class="map-detail" data-map-detail aria-label="Ringkasan objek di peta" tabindex="-1" hidden></aside>
    </section>

    <x-raksa.map-panel label="Kejadian dan lokasi">
        <div data-onboarding="place"><x-raksa.place-search label="Seberapa rawan tempat tinggalmu?" /></div>

        <section data-view="feed" aria-labelledby="feed-title">
            <div class="now" data-onboarding="now"><h2 id="feed-title" data-now-title>Memuat kejadian terbaru…</h2><p data-now-text></p><p class="raksa-source-label" data-now-meta></p></div>
            <div class="rain-note" data-rain hidden></div>
            <div class="feed-tools" data-onboarding="feed">
                <div class="raksa-seg" role="group" aria-label="Rentang waktu">
                    @foreach ([1 => '24 jam', 3 => '3 hari', 7 => '7 hari', 30 => '30 hari'] as $days => $name)<button type="button" data-days="{{ $days }}" aria-pressed="{{ $days === 7 ? 'true' : 'false' }}">{{ $name }}</button>@endforeach
                </div>
                <div class="feed-types" role="group" aria-label="Jenis kejadian">
                    @foreach (['letusan' => 'Letusan', 'gempa' => 'Gempa', 'gerakan-tanah' => 'Gerakan tanah'] as $type => $name)<button type="button" class="raksa-chip" data-type-filter="{{ $type }}" aria-pressed="false"><i class="raksa-mark" data-type="{{ $type }}" aria-hidden="true"></i>{{ $name }}</button>@endforeach
                </div>
            </div>
            <ol class="feed" data-feed aria-live="off"></ol>
            <a class="raksa-btn raksa-btn-secondary w-full" href="{{ route('laporan') }}">Buka semua laporan</a>
        </section>

        <section data-view="report" aria-labelledby="report-title" aria-live="polite" hidden></section>

        <div class="mt-8"><x-raksa.emergency /></div>
        <p class="raksa-source-label mt-6">Sumber: MAGMA Indonesia (PVMBG) dan BMKG. RAKSA bukan kanal peringatan resmi. <a href="{{ route('tentang') }}">Tentang data</a></p>
    </x-raksa.map-panel>
</div>
@endsection
