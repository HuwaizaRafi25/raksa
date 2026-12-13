@php
    // Satu menu = satu tujuan. Halaman kedua ada di subnav halaman itu.
    $links = [
        ['Peta', 'home', ['home']], ['Laporan', 'laporan', ['laporan', 'laporan.*', 'gunung-api', 'gunung-api.*']], ['Simulasi', 'simulasi', ['simulasi']],
        ['Cek kabar', 'cek-fakta', ['cek-fakta']], ['Siap siaga', 'edukasi', ['edukasi', 'paspor-siaga']],
    ];
@endphp
<div class="raksa-header-row">
    <a href="{{ route('home') }}" class="raksa-brand" aria-label="RAKSA, ke peta">
        <img src="{{ asset('images/brand/logo-raksa.webp') }}" alt="" width="36" height="36">RAKSA
    </a>
    <nav class="raksa-nav" aria-label="Menu utama">
        @foreach ($links as [$label, $name, $routes])
        <a href="{{ route($name) }}" class="raksa-nav-link" @if (request()->routeIs(...$routes)) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    <div class="raksa-header-tools">
        <button type="button" class="raksa-search-btn" data-finder-open data-onboarding="finder" aria-keyshortcuts="Control+K"><x-raksa.icon name="search" class="size-5" /><span>Cari gunung, desa, atau tanya</span><kbd>Ctrl K</kbd></button>
        <details x-data class="raksa-menu" x-on:click.outside="$el.open = false" x-on:keydown.escape="$el.open = false; $el.querySelector('summary').focus()">
            <summary class="raksa-head-btn" aria-label="Tampilan dan bantuan" title="Tampilan dan bantuan"><x-raksa.icon name="settings" class="size-5" /></summary>
            <div class="raksa-menu-list">
                @foreach (['theme' => ['Tema gelap', 'dark', 'light'], 'contrast' => ['Kontras tinggi', 'high', 'normal'], 'text' => ['Huruf besar', 'large', 'normal']] as $key => [$label, $on, $off])
                <button type="button" role="switch" aria-checked="false" x-bind:aria-checked="$store.raksa.{{ $key }} === '{{ $on }}' ? 'true' : 'false'" x-on:click="$store.raksa.toggle('{{ $key }}')">{{ $label }}<i class="switch-dot" aria-hidden="true"></i></button>
                @endforeach
                <hr>
                <button type="button" data-raksa-tour-trigger>Cara memakai halaman ini</button>
                <a href="{{ route('tentang') }}">Tentang dan sumber data</a>
            </div>
        </details>
        <a href="tel:112" class="raksa-head-btn raksa-call" aria-label="Telepon darurat 112"><x-raksa.icon name="phone" class="size-4" />112</a>
    </div>
</div>
