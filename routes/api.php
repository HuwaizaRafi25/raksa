<?php

use App\Http\Controllers\Api\V1\DeviceSubscriptionController;
use App\Http\Controllers\Api\V1\ExplainController;
use App\Http\Controllers\Api\V1\FactCheckController;
use App\Http\Controllers\Api\V1\HazardMapController;
use App\Http\Controllers\Api\V1\LocationAuditController;
use App\Http\Controllers\Api\V1\SitrepController;
use App\Http\Controllers\Api\V1\VolcanoController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/raksa')->middleware('throttle:120,1')->group(function (): void {
    // 1. Ringkasan & 4 Layer Peta (kompatibel 100% dengan hazardLayerManager.js)
    Route::get('/summary', [HazardMapController::class, 'summary']);
    Route::get('/layers/volcanoes', [HazardMapController::class, 'volcanoesLayer']);
    Route::get('/layers/zones', [HazardMapController::class, 'zonesLayer']);
    Route::get('/layers/earthquakes', [HazardMapController::class, 'earthquakesLayer']);
    Route::get('/layers/landslides', [HazardMapController::class, 'landslidesLayer']);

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
        ->middleware('throttle:20,1');

    // 6. Ekspor Laporan Situasi (JSON) & Common Alerting Protocol (CAP v1.2 XML)
    Route::get('/sitrep/{domain}/{id}', [SitrepController::class, 'show']);

    // 7. Langganan Perangkat Anonim & Replay Alarm 30 Menit Terakhir (Web & Android)
    Route::post('/devices/subscribe', [DeviceSubscriptionController::class, 'subscribe'])
        ->middleware('throttle:30,1');
    Route::delete('/devices/{device_uuid}', [DeviceSubscriptionController::class, 'unsubscribe']);
    Route::get('/devices/{device_uuid}/recent-alerts', [DeviceSubscriptionController::class, 'recentAlerts']);
});