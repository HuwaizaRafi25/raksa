<!DOCTYPE html>
<html lang="id" data-theme="light" data-contrast="normal" data-mode="warga">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="RAKSA membantu masyarakat memahami informasi kebencanaan geologi dan mempersiapkan keselamatan keluarga.">
    <title>@yield('title', 'Beranda') | RAKSA</title>
    <link rel="icon" type="image/png" href="{{ asset('images/brand/logo-raksa.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="raksa-shell">
    <a href="#main-content" class="raksa-skip-link">Lewati ke konten utama</a>

    <header class="raksa-header border-t-4 border-raksa-navy dark:border-raksa-orange">
        <div class="raksa-header-pattern" aria-hidden="true"></div>
        <div class="raksa-container py-2" data-raksa-header-content>
            @include('components.raksa.header')
        </div>
    </header>

    <main id="main-content" tabindex="-1" class="raksa-main">
        @yield('content')
    </main>

    {{-- Footer sementara; komponen final dikerjakan pada STEP 02.6. --}}
    <footer class="raksa-footer">
        <div class="raksa-container">
            @hasSection('footer')
                @yield('footer')
            @else
                <p class="text-sm leading-relaxed">Sumber data resmi: MAGMA Indonesia, PVMBG (Kementerian ESDM) | Pelengkap: BMKG &amp; Open-Meteo (CC BY 4.0). Aplikasi RAKSA bukan kanal peringatan resmi PVMBG.</p>
            @endif
        </div>
    </footer>
    @stack('scripts')
</body>
</html>
