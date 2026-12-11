<?php

return [
    'magma' => [
        // Ganti MAGMA_BASE_URL di .env saat pindah dari mock ke live tanpa ubah kode
        'base_url' => rtrim((string) env('MAGMA_BASE_URL', 'https://mock-magma.huwaiza.tech/data'), '/'),
        'app_id' => env('MAGMA_APP_ID'),
        'secret_key' => env('MAGMA_SECRET_KEY'),
        // Kunci jeda keras 65 menit (batas panitia maksimal 1x login/jam)
        'login_lock_minutes' => 65,
        'timeout_seconds' => 15,
    ],

    'external' => [
        'bmkg_tews_base' => 'https://data.bmkg.go.id/DataMKG/TEWS',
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
        'timeout_seconds' => 5,
    ],

    'attribution' => [
        'primary_source' => 'MAGMA Indonesia, PVMBG',
        'supplementary_sources' => ['BMKG', 'Open-Meteo (CC BY 4.0)'],
        'disclaimer' => 'Aplikasi RAKSA bukan merupakan kanal peringatan resmi PVMBG. Selalu ikuti arahan resmi PVMBG dan BPBD setempat.',
    ],
];