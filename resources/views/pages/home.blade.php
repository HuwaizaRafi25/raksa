@extends('layouts.app')
@section('title', 'Beranda')
@section('content')
<div class="raksa-container space-y-5">
    <x-raksa.page-intro eyebrow="Pemantauan geologi Indonesia" title="Pantau. Pahami. Lindungi." description="Peta dan informasi kesiapsiagaan untuk memahami kondisi bahaya geologi di sekitar Anda." icon="map" />
    @include('components.raksa.home-location')
    @include('components.raksa.home-summary')
    <div class="raksa-dashboard-grid">
        @include('components.raksa.home-map')
        <aside class="raksa-inspector-panel" aria-label="Rapor dan informasi kebencanaan">
            <div x-data x-show="$store.raksa.mode === 'warga'">
                @include('components.raksa.home-citizen')
            </div>
            <div x-data x-cloak x-show="$store.raksa.mode === 'pakar'">
                @include('components.raksa.home-expert')
            </div>
        </aside>
    </div>
    <section class="raksa-card" aria-labelledby="preparedness-title">
        <div class="raksa-card-body">
            <div class="flex flex-wrap items-center gap-4">
                <img src="{{ asset('images/mascot/mascot-elang-siaga.webp') }}" alt="Agra, sahabat siaga" class="raksa-mascot max-h-24 w-auto" loading="lazy" />
                <div class="min-w-0 flex-1 space-y-2"><h2 id="preparedness-title">Bersiap bersama Agra</h2><p>Kenali materi kesiapsiagaan keluarga dan sumber informasi resmi sebelum terjadi keadaan darurat.</p><div class="flex flex-wrap gap-2"><a href="{{ route('paspor-siaga') }}" class="raksa-btn raksa-btn-primary no-underline"><x-raksa.icon name="shield-check"/> Paspor Siaga</a><a href="{{ route('edukasi') }}" class="raksa-btn raksa-btn-secondary no-underline"><x-raksa.icon name="book-open"/> Edukasi</a></div></div>
            </div>
        </div>
    </section>
</div>
@endsection
