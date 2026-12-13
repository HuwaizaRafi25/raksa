<!DOCTYPE html>
<html lang="id" data-theme="light" data-contrast="normal" data-text="normal">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    @php($description = View::yieldContent('description', 'Cek risiko gunung api, gempa, tsunami, dan gerakan tanah di tempatmu, lalu siapkan keluarga.'))
    <meta name="description" content="{{ $description }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="RAKSA">
    <meta property="og:title" content="@yield('title', 'Beranda') | RAKSA">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('images/brand/logo-raksa.png') }}">
    <meta name="theme-color" content="#07395A">
    <link rel="manifest" href="/manifest.webmanifest">
    <title>@yield('title', 'Beranda') | RAKSA</title>
    <link rel="icon" type="image/png" href="{{ asset('images/brand/logo-raksa.png') }}">
    {{-- Terapkan pilihan tampilan sebelum halaman digambar agar tidak berkedip. --}}
    <script>try{Object.assign(document.documentElement.dataset,JSON.parse(localStorage.getItem('raksa.ui.preferences.v2')||'{}'))}catch{}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="raksa-shell @yield('shell')">
    <a href="#main-content" class="raksa-skip-link">Lewati ke konten utama</a>
    @if (\App\Services\Upstream\DataOrigin::isDemo())
    <p class="raksa-demo" role="note">Data contoh dari server tiruan. Bukan kejadian nyata.</p>
    @endif
    <header class="raksa-header">@include('components.raksa.header')</header>

    <main id="main-content" tabindex="-1" class="raksa-main">@yield('content')</main>

    @unless (View::hasSection('shell'))
    <footer class="raksa-footer">@include('components.raksa.footer')</footer>
    @endunless

    <nav class="raksa-bottom-nav" aria-label="Menu cepat">
        @foreach ([['home', 'Peta', 'map', ['home']], ['laporan', 'Laporan', 'file-text', ['laporan', 'laporan.*', 'gunung-api', 'gunung-api.*']], ['simulasi', 'Simulasi', 'play', ['simulasi']], ['cek-fakta', 'Cek kabar', 'message', ['cek-fakta']], ['edukasi', 'Siap siaga', 'shield-check', ['edukasi', 'paspor-siaga']]] as [$name, $label, $icon, $routes])
        <a href="{{ route($name) }}" @if (request()->routeIs(...$routes)) aria-current="page" @endif><x-raksa.icon :name="$icon" />{{ $label }}</a>
        @endforeach
    </nav>
    <x-raksa.finder />
    <x-raksa.chat />
    @stack('scripts')
</body>
</html>
