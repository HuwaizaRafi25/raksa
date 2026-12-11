@extends('layouts.app')
@section('title', 'Paspor Siaga')
@section('content')
<div class="raksa-container">
    <x-raksa.page-intro eyebrow="Kesiapsiagaan keluarga" title="Paspor Siaga Saku" description="Siapkan titik pantau, kontak darurat, dan rencana kesiapsiagaan keluarga pada perangkat Anda." icon="shield-check" />
    <div class="grid gap-4 lg:grid-cols-2">
        <section class="raksa-card" aria-labelledby="watchlist-title">
            <div class="raksa-card-header"><h2 id="watchlist-title">Watchlist keluarga</h2></div>
            <div class="raksa-card-body"><div class="raksa-empty-state"><x-raksa.icon name="map-pin" class="size-8"/><p>Fitur penyimpanan titik pantau belum tersedia.</p><small>Penambahan dan pengelolaan lokasi diaktifkan pada Phase 05.</small></div></div>
        </section>
        <section class="raksa-card" aria-labelledby="passport-title">
            <div class="raksa-card-header"><h2 id="passport-title">Rencana keluarga</h2></div>
            <div class="raksa-card-body">
                <p>Ruang untuk titik kumpul, kontak luar kota dan kebutuhan khusus.</p>
                <p class="raksa-disclaimer text-sm">Formulir lokal, cetak dan QR belum tersedia. Jangan masukkan data pribadi pada halaman ini sebelum penyimpanan lokal siap.</p>
                <div class="flex flex-wrap gap-2"><button class="raksa-btn raksa-btn-secondary" type="button" disabled><x-raksa.icon name="printer"/> Cetak</button><button class="raksa-btn raksa-btn-secondary" type="button" disabled><x-raksa.icon name="qr-code"/> Bagikan QR</button></div>
            </div>
        </section>
    </div>
</div>
@endsection
