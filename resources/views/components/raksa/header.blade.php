{{-- Navigasi tetap dapat digunakan ketika JavaScript tidak aktif. --}}
@php
    $links = [
        ['home', 'Beranda', 'house'],
        ['paspor-siaga', 'Paspor Siaga', 'shield-check'],
        ['cek-fakta', 'Cek Fakta', 'search'],
        ['edukasi', 'Edukasi', 'book-open'],
    ];
@endphp
<div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2">
    <a href="{{ url('/') }}" class="flex min-h-11 min-w-0 items-center gap-3 rounded-raksa-md no-underline" aria-label="RAKSA — Beranda">
        <img src="{{ asset('images/brand/logo-raksa.webp') }}" alt="" width="44" height="44" class="size-11 shrink-0 object-contain">
        <span class="min-w-0">
            <span class="block text-xl font-bold tracking-[0.13em] text-text-primary">RAKSA</span>
            <span class="block text-xs leading-snug text-text-secondary">Pelindung dan Penjaga Kehidupan</span>
        </span>
    </a>
    @include('components.raksa.freshness')
    <div x-data x-cloak class="flex min-w-0 flex-wrap items-center gap-2" aria-label="Pengaturan tampilan">
        <div class="raksa-mode-switch max-w-full flex-wrap" role="group" aria-label="Mode pengguna">
            <button type="button" class="raksa-mode-option" aria-pressed="true" x-bind:aria-pressed="$store.raksa.mode === 'warga' ? 'true' : 'false'" x-on:click="$store.raksa.setMode('warga')">Mode Warga</button>
            <button type="button" class="raksa-mode-option" aria-pressed="false" x-bind:aria-pressed="$store.raksa.mode === 'pakar' ? 'true' : 'false'" x-on:click="$store.raksa.setMode('pakar')">Mode Pakar</button>
        </div>
        <button type="button" class="raksa-icon-btn" aria-label="Tema gelap" title="Tema gelap" aria-pressed="false" x-bind:aria-pressed="$store.raksa.theme === 'dark' ? 'true' : 'false'" x-on:click="$store.raksa.toggleTheme()">
            <span x-show="$store.raksa.theme !== 'dark'"><x-raksa.icon name="moon" /></span>
            <span x-show="$store.raksa.theme === 'dark'"><x-raksa.icon name="sun" /></span>
        </button>
        <button type="button" class="raksa-btn raksa-btn-secondary" aria-label="Kontras tinggi" aria-pressed="false" x-bind:aria-pressed="$store.raksa.contrast === 'high' ? 'true' : 'false'" x-on:click="$store.raksa.toggleContrast()">
            <x-raksa.icon name="contrast" /> <span>Aa+ Kontras</span>
        </button>
        <button type="button" class="raksa-icon-btn" aria-label="Reset preferensi tampilan" title="Reset preferensi" x-on:click="$store.raksa.resetPreferences()"><x-raksa.icon name="rotate-ccw" /></button>
    </div>
</div>
<div class="mt-2 flex flex-wrap items-center justify-between gap-2 border-t border-border-default pt-2">
    <nav class="raksa-nav" aria-label="Navigasi utama">
        @foreach ($links as [$routeName, $label, $icon])
            @php($active = request()->routeIs($routeName) || ($routeName === 'home' && request()->is('/')))
            @if ($routeName === 'home' || \Illuminate\Support\Facades\Route::has($routeName))
                <a href="{{ $routeName === 'home' ? url('/') : route($routeName) }}" class="raksa-nav-link" @if($active) aria-current="page" @endif>
                    <x-raksa.icon :name="$icon" class="size-4" />{{ $label }}
                </a>
            @else
                <span class="raksa-nav-link opacity-60" aria-disabled="true" title="Halaman belum tersedia"><x-raksa.icon :name="$icon" class="size-4" />{{ $label }} <span class="raksa-sr-only">(belum tersedia)</span></span>
            @endif
        @endforeach
    </nav>
    
{{-- Phase 07 — Panduan interaktif Driver.js --}}
<button
    type="button"
    id="raksa-guide-trigger"
    class="raksa-btn raksa-btn-secondary"
    data-raksa-tour-trigger
    title="Buka panduan interaktif RAKSA"
    aria-label="Buka panduan interaktif RAKSA"
>
    <x-raksa.icon name="circle-help" class="size-4" />
    <span>Panduan</span>
</button>

</div>
