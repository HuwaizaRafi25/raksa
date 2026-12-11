@extends('layouts.app')
@section('title', 'Cek Fakta')
@section('content')
<div class="raksa-container">
    <x-raksa.page-intro eyebrow="Verifikasi informasi" title="Ruang Cek Fakta" description="Rujuk klarifikasi dan informasi pemantauan resmi sebelum membagikan kabar kebencanaan." icon="search" />
    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,0.65fr)]">
        <section class="raksa-card" aria-labelledby="release-title">
            <div class="raksa-card-header"><h2 id="release-title">Klarifikasi PVMBG</h2></div>
            <div class="raksa-card-body"><div class="raksa-empty-state"><x-raksa.icon name="file-text" class="size-8"/><p>Feed klarifikasi belum tersedia.</p><a class="raksa-btn raksa-btn-secondary" href="https://magma.esdm.go.id/">Buka MAGMA Indonesia</a></div></div>
        </section>
        <section class="raksa-card" aria-labelledby="camera-title">
            <div class="raksa-card-header"><h2 id="camera-title">Verifikasi visual</h2></div>
            <div class="raksa-card-body items-center"><img src="{{ asset('images/mascot/mascot-elang-cekfakta.webp') }}" alt="Agra mengajak memeriksa fakta" class="raksa-mascot max-h-40 w-auto"/><p class="text-center text-sm">Galeri CCTV belum terhubung. Kamera teknis dan rekaman seismograf diaktifkan pada fase integrasi.</p></div>
        </section>
    </div>
</div>
@endsection
