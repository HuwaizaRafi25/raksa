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

    {{-- Header sementara; komponen final dikerjakan pada STEP 02.5. --}}
    <header class="raksa-header">
        <div class="raksa-header-pattern" aria-hidden="true"></div>
        <div class="raksa-container py-3" data-raksa-header-content>
            @hasSection('header')
                @yield('header')
            @else
                <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3">
                    <a href="{{ url('/') }}" class="flex min-h-11 min-w-0 items-center gap-3 rounded-raksa-md" aria-label="RAKSA — Beranda">
                        <img src="{{ asset('images/brand/logo-raksa.webp') }}" alt="" width="48" height="48" class="size-12 shrink-0 object-contain">
                        <span class="min-w-0">
                            <span class="block text-xl font-bold tracking-[0.12em] text-text-primary">RAKSA</span>
                            <span class="block text-xs leading-snug text-text-secondary sm:text-sm">Pelindung dan Penjaga Kehidupan</span>
                        </span>
                    </a>
                    <span class="raksa-freshness" data-state="UNAVAILABLE">
                        <span aria-hidden="true" class="size-2 shrink-0 rounded-full bg-current"></span>
                        Data belum tersedia
                    </span>
                </div>
            @endif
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
