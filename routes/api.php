<?php

use App\Http\Controllers\Api\V1\AskController;
use App\Http\Controllers\Api\V1\DeviceSubscriptionController;
use App\Http\Controllers\Api\V1\EventController;
use App\Http\Controllers\Api\V1\ExplainController;
use App\Http\Controllers\Api\V1\FactCheckController;
use App\Http\Controllers\Api\V1\HazardMapController;
use App\Http\Controllers\Api\V1\LocationAuditController;
use App\Http\Controllers\Api\V1\MapDetailController;
use App\Http\Controllers\Api\V1\NearbyHazardController;
use App\Http\Controllers\Api\V1\SitrepController;
use App\Http\Controllers\Api\V1\VolcanoController;
use App\Http\Controllers\Api\V1\WeatherWarningController;
use App\Http\Controllers\Api\V1\WindFieldController;
use App\Http\Controllers\Api\V1\WindProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/raksa')->middleware('throttle:120,1')->group(function (): void {
    // 1. Ringkasan & 4 Layer Peta (kompatibel 100% dengan hazardLayerManager.js)
    Route::get('/summary', [HazardMapController::class, 'summary']);
    Route::get('/layers/volcanoes', [HazardMapController::class, 'volcanoesLayer']);
    Route::get('/layers/zones', [HazardMapController::class, 'zonesLayer']);
    Route::get('/layers/earthquakes', [HazardMapController::class, 'earthquakesLayer']);
    Route::get('/layers/landslides', [HazardMapController::class, 'landslidesLayer']);

    // Peta & laporan situs web: semua kejadian, daftar gunung, kerawanan sekitar, dan angin simulasi
    Route::get('/events', [EventController::class, 'index']);
    Route::get('/events/{id}', [MapDetailController::class, 'event'])->whereUuid('id');
    Route::get('/volcanoes', [EventController::class, 'volcanoes']);
    Route::get('/volcanoes/{code}/summary', [MapDetailController::class, 'volcano'])->where('code', '[A-Za-z0-9_-]{2,10}');
    Route::get('/nearby-hazards', [NearbyHazardController::class, 'show'])->middleware('throttle:10,1,nearby');
    Route::get('/weather-warnings', WeatherWarningController::class);
    Route::get('/wind-field', [WindFieldController::class, 'show'])->middleware('throttle:30,1,wind');
    Route::get('/wind-profile', [WindProfileController::class, 'show'])->middleware('throttle:30,1,wind');

    // 2. Detail Gunung Api (Mode Warga & Mode Pakar)
    Route::get('/volcanoes/{code}', [VolcanoController::class, 'show'])
        ->where('code', '[A-Za-z0-9_-]{2,10}');

    // 3. Rapor 4 Bahaya Lokasi & Pencarian 83.000+ Desa Kemendagri
    Route::get('/audit-location', [LocationAuditController::class, 'audit']);
    Route::get('/villages', [LocationAuditController::class, 'villages']);

    // 4. Ruang Cek Fakta Anti-Hoaks & Verifikasi Visual CCTV
    Route::get('/fact-check', [FactCheckController::class, 'index']);

    // 5. Penerjemah Literasi Terpandu (LLM Open-Weight + Fallback Rule-Based)
    Route::post('/explain', [ExplainController::class, 'explain'])
        ->middleware('throttle:20,1,explain');

    // Tanya RAKSA: dijawab dari laporan resmi, model bahasa hanya membaca pertanyaannya
    Route::post('/ask', AskController::class)->middleware('throttle:30,1,ask');

    // 6. Ekspor Laporan Situasi (JSON) & Common Alerting Protocol (CAP v1.2 XML)
    Route::get('/sitrep/{domain}/{id}', [SitrepController::class, 'show']);

    // 7. Langganan Perangkat Anonim & Replay Alarm 30 Menit Terakhir (Web & Android)
    Route::post('/devices/subscribe', [DeviceSubscriptionController::class, 'subscribe'])
        ->middleware('throttle:30,1,subscribe');
    Route::delete('/devices/{device_uuid}', [DeviceSubscriptionController::class, 'unsubscribe']);
    Route::get('/devices/{device_uuid}/recent-alerts', [DeviceSubscriptionController::class, 'recentAlerts']);
});