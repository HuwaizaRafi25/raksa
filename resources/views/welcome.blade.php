@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
    <div class="raksa-container">
        {{-- Halaman pengujian layout, bukan dashboard kebencanaan final. --}}
        <section class="raksa-card mb-6" aria-labelledby="intro-title">
            <div class="raksa-card-body grid items-center gap-6 md:grid-cols-[minmax(0,1fr)_minmax(0,0.55fr)]">
                <div class="min-w-0 space-y-4">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-text-secondary">Pemantauan geologi Indonesia</p>
                    <h1 id="intro-title">Pantau. Pahami. Lindungi.</h1>
                    <p>RAKSA membantu masyarakat memahami informasi gunung api, gempa bumi, tsunami, dan gerakan tanah untuk mendukung kesiapsiagaan keluarga.</p>
                    <div class="raksa-empty-state items-start text-left" role="status">
                        <span class="raksa-status raksa-status-unavailable whitespace-normal">Data kebencanaan belum tersedia</span>
                        <p class="text-sm">Kondisi bahaya di lokasi Anda belum dapat dinilai melalui RAKSA. Untuk informasi terkini, rujuk kanal resmi PVMBG dan BMKG.</p>
                        <div class="flex flex-wrap gap-x-5 gap-y-1 text-sm">
                            <a class="underline" href="https://magma.esdm.go.id/">MAGMA Indonesia</a>
                            <a class="underline" href="https://www.bmkg.go.id/">BMKG</a>
                        </div>
                    </div>
                </div>
                <div class="flex flex-col items-center justify-center gap-2">
                    <img class="raksa-mascot max-h-64 w-auto" src="{{ asset('images/mascot/mascot-elang-siaga.webp') }}" alt="Agra, maskot Elang Jawa RAKSA dalam pose siaga">
                    <span class="text-sm font-semibold text-text-secondary">Agra · Sahabat siaga</span>
                </div>
            </div>
        </section>

        <p class="text-sm text-text-secondary">Pengaturan tema, kontras, dan mode pengguna kini tersedia pada header.</p>
    </div>
@endsection
