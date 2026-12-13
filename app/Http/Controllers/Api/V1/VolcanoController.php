<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\HazardEvent;
use App\Models\Volcano;
use App\Services\Magma\MagmaClient;
use App\Services\Physics\AshPlumeCalculator;
use App\Services\Physics\RainSlopeIndexCalculator;
use App\Services\Raksa\RaksaResponseHelper;
use App\Services\Raksa\WeatherSnapshotService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

class VolcanoController extends Controller
{
    public function __construct(
        private readonly MagmaClient $magma,
        private readonly WeatherSnapshotService $weather,
        private readonly AshPlumeCalculator $ashPlume,
        private readonly RainSlopeIndexCalculator $rainSlope,
        private readonly RaksaResponseHelper $responder
    ) {}

    /**
     * GET /api/v1/raksa/volcanoes/{code}
     */
    public function show(string $code): JsonResponse
    {
        $volcano = Volcano::find(strtoupper(trim($code)));
        if (! $volcano) {
            return response()->json([
                'message' => 'Kode gunung api tidak ditemukan.',
            ], 404);
        }

        $recentVen = HazardEvent::query()
            ->where('domain', 'volcano_ven')
            ->where('volcano_code', $volcano->code)
            ->orderByDesc('official_published_at')
            ->limit(5)
            ->get();

        $recentVona = HazardEvent::query()
            ->where('domain', 'volcano_vona')
            ->where('volcano_code', $volcano->code)
            ->orderByDesc('official_published_at')
            ->limit(5)
            ->get();

        // Snapshot cuaca & slope di koordinat kawah
        $weatherSnap = $this->weather->getOrRefresh(
            targetKey: "volcano:{$volcano->code}",
            lat: (float) $volcano->lat,
            lon: (float) $volcano->lon
        );

        // Hitung estimasi sebaran abu dari VONA/VEN 24 jam terakhir yang memiliki tinggi kolom abu
        $ashSource = $recentVona->first(fn (HazardEvent $e) => (float) $e->metric_primary > 0 && $e->official_published_at?->gte(now()->subHours(24)))
            ?? $recentVen->first(fn (HazardEvent $e) => (float) $e->metric_primary > 0 && $e->official_published_at?->gte(now()->subHours(24)));

        $ashHeightM = $ashSource ? (float) $ashSource->metric_primary : 0.0;
        $ashPlumeEstimate = $weatherSnap === null ? null : $this->ashPlume->calculate(
            ventLat: (float) $volcano->lat,
            ventLon: (float) $volcano->lon,
            ashHeightAboveSummitM: $ashHeightM,
            windSpeedKmh: (float) $weatherSnap->wind_speed_kmh,
            windFromDeg: (float) $weatherSnap->wind_from_deg
        );

        // KRB tidak diturunkan dari level aktivitas: KRB hanya berasal dari peta resmi PVMBG.
        $rainSlopeIndex = $weatherSnap === null ? null : $this->rainSlope->calculate(
            zkgtLevel: null,
            volcanoKrbIndga: null,
            hasVolcanoAdvisory: false,
            nearestVolcanoLevel: $volcano->activity_level,
            nearestVolcanoDistanceKm: 0.0,
            rain1hMm: (float) $weatherSnap->rain_1h_mm,
            rain24hMm: (float) $weatherSnap->rain_24h_mm,
            slopeDeg: $weatherSnap->slope_deg !== null ? (float) $weatherSnap->slope_deg : null
        );

        // On-demand: Kamera CCTV/IRCAM/Thermal (page=0) & Helicorder (page=0)
        $visualCameras = $this->fetchVisualCameras($volcano->code);
        $helicorders = $this->fetchHelicorders($volcano->code);

        $var = is_array($volcano->latest_var_json) ? $volcano->latest_var_json : [];

        return $this->responder->json(
            payload: [
                'volcano' => [
                    'code' => $volcano->code,
                    'smithsonian_id' => $volcano->smithsonian_id,
                    'name' => $volcano->name,
                    'province' => $volcano->province,
                    'regency' => $volcano->regency,
                    'lat' => (float) $volcano->lat,
                    'lon' => (float) $volcano->lon,
                    'elevation_m' => (int) $volcano->elevation_m,
                    'activity_level' => $volcano->activity_level,
                    'status_label' => $volcano->status_label,
                    'status_since' => $volcano->status_since?->toDateString(),
                    'has_vona' => (bool) $volcano->has_vona,
                    'parsed_radius_km' => $volcano->parsed_radius_km !== null ? (float) $volcano->parsed_radius_km : null,
                    'official_published_at' => $volcano->official_published_at?->timezone('Asia/Jakarta')->toIso8601String(),
                ],
                'official_var' => [
                    'noticenumber' => $volcano->latest_var_notice,
                    'visual' => $var['visual'] ?? null,
                    'climatology' => $var['klimatologi'] ?? null,
                    'seismicity_raw' => $var['seismicity_raw'] ?? [],
                    'seismicity_parsed' => $var['seismicity_parsed'] ?? [],
                    'recommendation_verbatim' => $var['recommendation_verbatim'] ?? null,
                    'url' => $var['url'] ?? null,
                ],
                'recent_ven' => $recentVen->map(static fn (HazardEvent $e): array => [
                    'id' => (string) $e->id,
                    'external_id' => $e->external_id,
                    'title' => $e->title,
                    'severity_code' => $e->severity_code,
                    'ash_height_m' => $e->metric_primary !== null ? (float) $e->metric_primary : null,
                    'amplitude_mm' => $e->metric_secondary !== null ? (float) $e->metric_secondary : null,
                    'summary_text' => $e->summary_text,
                    'recommendation_text' => $e->recommendation_text,
                    'photo_url' => $e->photo_url,
                    'has_cap_polygon' => $e->polygon_geojson !== null,
                    'official_published_at' => $e->official_published_at?->timezone('Asia/Jakarta')->toIso8601String(),
                ])->values()->all(),
                'recent_vona' => $recentVona->map(static fn (HazardEvent $e): array => [
                    'id' => (string) $e->id,
                    'external_id' => $e->external_id,
                    'title' => $e->title,
                    'color_code' => $e->severity_code,
                    'ash_height_above_summit_m' => $e->metric_primary !== null ? (float) $e->metric_primary : null,
                    'summary_text' => $e->summary_text,
                    'official_published_at' => $e->official_published_at?->timezone('Asia/Jakarta')->toIso8601String(),
                ])->values()->all(),
                'ash_plume_estimate' => $ashPlumeEstimate,
                'rain_slope_index' => $rainSlopeIndex,
                'visual_cameras' => $visualCameras,
                'helicorders' => $helicorders,
            ],
            freshness: $this->responder->buildDbFreshness($volcano->synced_at, $volcano->official_published_at)
        );
    }

    /** @return array<int, array<string, mixed>> */
    private function fetchVisualCameras(string $code): array
    {
        $res = $this->magma->getVolcanoVisual($code, 0, 10);
        $list = $res['data']['data']['data'] ?? [];
        if (! $res['ok'] || ! is_array($list)) {
            return [];
        }

        $cameras = [];
        foreach ($list as $cam) {
            if (! is_array($cam)) {
                continue;
            }
            $capturedAtRaw = $cam['captured_at'] ?? null;
            $capturedCarbon = null;
            if (is_string($capturedAtRaw) && trim($capturedAtRaw) !== '') {
                try {
                    $capturedCarbon = Carbon::parse($capturedAtRaw)->timezone('Asia/Jakarta');
                } catch (\Throwable) {
                    $capturedCarbon = null;
                }
            }

            // QUIRK Bab 3.2 #8: kamera pos bisa gangguan / gambar berumur > 2 jam -> tandai is_camera_stale
            $isCameraStale = $capturedCarbon === null || $capturedCarbon->lt(now()->subHours(2));
            $urls = is_array($cam['urls'] ?? null) ? $cam['urls'] : [];

            $cameras[] = [
                'id' => (string) ($cam['id'] ?? ''),
                'station' => (string) ($cam['station'] ?? ''),
                'sensor' => (string) ($cam['sensor'] ?? 'CCTV'),
                'captured_at' => $capturedCarbon?->toIso8601String(),
                'is_camera_stale' => $isCameraStale,
                'image_url' => $urls[0] ?? null,
            ];
        }

        return $cameras;
    }

    /** @return array<int, array<string, mixed>> */
    private function fetchHelicorders(string $code): array
    {
        $res = $this->magma->getVolcanoHelicorder($code, 0, 10);
        $list = $res['data']['data']['data'] ?? [];
        if (! $res['ok'] || ! is_array($list)) {
            return [];
        }

        $items = [];
        foreach ($list as $h) {
            if (! is_array($h)) {
                continue;
            }
            $thumbUrl = $h['preview']['url'] ?? null;
            $fullUrl = is_string($thumbUrl)
                ? preg_replace('/([?&]size=)thumb\b/i', '$1full', $thumbUrl)
                : null;

            $items[] = [
                'scnl' => (string) ($h['scnl'] ?? ''),
                'station' => (string) ($h['station'] ?? ''),
                'channel' => (string) ($h['channel'] ?? ''),
                'thumb_url' => $thumbUrl,
                'full_url' => $fullUrl,
            ];
        }

        return $items;
    }
}