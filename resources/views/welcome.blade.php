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

        <section class="raksa-card raksa-no-print" aria-labelledby="preferences-title">
            <div class="raksa-card-header">
                <h2 id="preferences-title">Pengaturan tampilan</h2>
            </div>
            <div class="raksa-card-body">
                <p class="text-sm">Pilih mode pengguna, tema, dan kontras secara terpisah sesuai kenyamanan Anda.</p>
                <noscript><p>JavaScript tidak aktif. Pengaturan tampilan tidak dapat diubah, tetapi informasi di atas tetap dapat dibaca.</p></noscript>
                <div x-data x-cloak class="grid min-w-0 gap-5 md:grid-cols-2">
                    <div class="min-w-0 space-y-2">
                        <h3 id="mode-label">Mode pengguna</h3>
                        <div class="raksa-mode-switch flex-wrap" role="group" aria-labelledby="mode-label">
                            <button type="button" class="raksa-mode-option" aria-pressed="true"
                                x-bind:aria-pressed="$store.raksa.mode === 'warga' ? 'true' : 'false'"
                                x-on:click="$store.raksa.setMode('warga')">Mode Warga</button>
                            <button type="button" class="raksa-mode-option" aria-pressed="false"
                                x-bind:aria-pressed="$store.raksa.mode === 'pakar' ? 'true' : 'false'"
                                x-on:click="$store.raksa.setMode('pakar')">Mode Pakar</button>
                        </div>
                        <p class="text-sm" x-text="$store.raksa.mode === 'warga' ? 'Mode Warga: informasi dan langkah kesiapsiagaan yang mudah dipahami.' : 'Mode Pakar: ruang bagi informasi teknis dan visualisasi geospasial.'"></p>
                    </div>
                    <div class="min-w-0 space-y-2">
                        <h3 id="appearance-label">Tema dan aksesibilitas</h3>
                        <div class="flex flex-wrap gap-2" role="group" aria-labelledby="appearance-label">
                            <button type="button" class="raksa-btn raksa-btn-secondary" aria-pressed="false"
                                x-bind:aria-pressed="$store.raksa.theme === 'dark' ? 'true' : 'false'"
                                x-on:click="$store.raksa.toggleTheme()">Tema gelap</button>
                            <button type="button" class="raksa-btn raksa-btn-secondary" aria-pressed="false"
                                x-bind:aria-pressed="$store.raksa.contrast === 'high' ? 'true' : 'false'"
                                x-on:click="$store.raksa.toggleContrast()">Kontras tinggi</button>
                            <button type="button" class="raksa-btn raksa-btn-ghost" x-on:click="$store.raksa.resetPreferences()">Reset preferensi</button>
                        </div>
                        <p class="text-sm" aria-live="polite" x-text="'Tema: ' + ($store.raksa.theme === 'dark' ? 'gelap' : 'terang') + ' | Kontras: ' + ($store.raksa.contrast === 'high' ? 'tinggi' : 'normal')"></p>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
