<?php

return [
    // true = tampilkan data server tiruan (MAGMA_BASE_URL selain alamat resmi) dengan tanda data contoh.
    'demo' => (bool) env('RAKSA_DEMO', false),

    // Alamat simulasi bencana di server tiruan. Kosong = mati. Hanya sampai ke HP yang memilih ikut simulasi.
    'drill_url' => (string) env('RAKSA_DRILL_URL', ''),

    'magma' => [
        // Endpoint publik resmi PVMBG: kerawanan titik, CAP, dan ubin peta. Tidak perlu login.
        'public_base_url' => rtrim((string) env('MAGMA_PUBLIC_BASE_URL', 'https://vsi.esdm.go.id/data'), '/'),
        // Ganti MAGMA_BASE_URL di .env saat pindah dari mock ke live tanpa ubah kode
        'base_url' => rtrim((string) env('MAGMA_BASE_URL', 'https://mock-magma.huwaiza.tech/data'), '/'),
        'app_id' => env('MAGMA_APP_ID'),
        'secret_key' => env('MAGMA_SECRET_KEY'),
        // Token hasil login di perangkat lain; dipakai bila database belum punya token.
        'token' => env('MAGMA_TOKEN'),
        // Kunci jeda keras 65 menit (batas panitia maksimal 1x login/jam)
        'login_lock_minutes' => 65,
        'timeout_seconds' => 15,
    ],

    // Peta kerawanan resmi dari WMS publik PVMBG: nama di RAKSA => nama lapisan di server PVMBG.
    // Lapisan yang sama dipakai Portal MBG (https://vsi.esdm.go.id/portalmbg).
    'map_layers' => [
        'krb-gunung' => 'pmbgi:KRB_GA_2023_KSP',
        'krb-gempa' => 'pmbgi:krb_gempa_bumi_indonesia',
        'krb-tsunami' => 'pmbgi:krb_tsunami_indonesia',
        'krb-longsor' => 'pmbgi:zkgt_indonesia',
        'krb-likuefaksi' => 'pmbgi:likuefaksi_indonesia',
        'tinggi-tsunami' => 'pmbgi:peta_potensi_tsunami_indonesia',
        'patahan' => 'pmbgi:patahan_pusgen_indonesia',
        'megathrust' => 'pmbgi:patahan_pusgen_zona_megathrust',
    ],

    'external' => [
        'bmkg_tews_base' => 'https://data.bmkg.go.id/DataMKG/TEWS',
        'bmkg_warning_url' => 'https://www.bmkg.go.id/alerts/nowcast/id',
        'bmkg_weather_url' => 'https://api.bmkg.go.id/publik/prakiraan-cuaca',
        'open_meteo_forecast_url' => 'https://api.open-meteo.com/v1/forecast',
        'open_meteo_elevation_url' => 'https://api.open-meteo.com/v1/elevation',
        'nominatim_url' => 'https://nominatim.openstreetmap.org/search',
        'user_agent' => 'RAKSA-Mitigation/1.0 (MAGMA API Hackathon 2026)',
    ],

    'llm' => [
        'api_url' => env('LLM_API_URL'),
        'api_key' => env('LLM_API_KEY'),
        'model' => env('LLM_MODEL'),
        'timeout_seconds' => (int) env('LLM_TIMEOUT', 5),
    ],

    'attribution' => [
        'primary_source' => 'MAGMA Indonesia, PVMBG',
        'supplementary_sources' => ['BMKG', 'Open-Meteo (CC BY 4.0)'],
        'disclaimer' => 'Aplikasi RAKSA bukan merupakan kanal peringatan resmi PVMBG. Selalu ikuti arahan resmi PVMBG dan BPBD setempat.',
    ],
];