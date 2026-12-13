<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\HazardEvent;
use App\Models\Volcano;
use App\Services\Physics\AshPlumeCalculator;
use App\Services\Raksa\RaksaResponseHelper;
use App\Services\Raksa\WeatherSnapshotService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

class HazardMapController extends Controller
{
    // Palet warna ramah buta warna Okabe-Ito (Bab 9.1)
    private const VOLCANO_COLORS = [
        1 => '#009E73', // Level I Normal
        2 => '#E69F00', // Level II Waspada
        3 => '#D55E00', // Level III Siaga
        4 => '#B91C1C', // Level IV Awas
    ];

    private const VOLCANO_SIZES = [
        1 => 7,
        2 => 9,
        3 => 11,
        4 => 13,
    ];

    public function __construct(
        private readonly RaksaResponseHelper $responder,
        private readonly AshPlumeCalculator $ashPlume,
        private readonly WeatherSnapshotService $weather
    ) {}

    /**
     * GET /api/v1/raksa/summary
     */
    public function summary(): JsonResponse
    {
        $levelCounts = Volcano::query()
            ->whereNotNull('activity_level')
            ->selectRaw('activity_level, COUNT(*) as total')
            ->groupBy('activity_level')
            ->pluck('total', 'activity_level');

        $since24h = now()->subHours(24);
        $since7d = now()->subDays(7);
        $since30d = now()->subDays(30);

        $ven24h = HazardEvent::where('domain', 'volcano_ven')
            ->where('official_published_at', '>=', $since24h)
            ->count();

        $vona24h = HazardEvent::where('domain', 'volcano_vona')
            ->where('official_published_at', '>=', $since24h)
            ->count();

        $quakes7d = HazardEvent::whereIn('domain', ['earthquake_magma', 'earthquake_bmkg'])
            ->where('official_published_at', '>=', $since7d)
            ->count();

        $landslides30d = HazardEvent::where('domain', 'landslide')
            ->where('official_published_at', '>=', $since30d)
            ->count();

        $latestHighlights = HazardEvent::query()
            ->whereIn('domain', ['volcano_ven', 'volcano_vona', 'earthquake_magma', 'earthquake_bmkg', 'landslide'])
            ->orderByDesc('official_published_at')
            ->limit(6)
            ->get()
            ->map(static fn (HazardEvent $e): array => [
                'id' => (string) $e->id,
                'domain' => $e->domain,
                'volcano_code' => $e->volcano_code,
                'title' => $e->title,
                'severity_code' => $e->severity_code,
                'tsunami_potential' => (bool) $e->tsunami_potential,
                'source_label' => $e->source_label,
                'official_published_at' => $e->official_published_at?->timezone('Asia/Jakarta')->toIso8601String(),
            ])
            ->values()
            ->all();

        $latestSynced = $this->latestSyncTimestamp();
        $latestPublished = $this->latestPublishedTimestamp();

        return $this->responder->json(
            payload: [
                'counts' => [
                    'level_4' => (int) ($levelCounts[4] ?? 0),
                    'level_3' => (int) ($levelCounts[3] ?? 0),
                    'level_2' => (int) ($levelCounts[2] ?? 0),
                    'level_1' => (int) ($levelCounts[1] ?? 0),
                    'ven_24h' => $ven24h,
                    'vona_24h' => $vona24h,
                    'quakes_7d' => $quakes7d,
                    'landslides_30d' => $landslides30d,
                ],
                'latest_highlights' => $latestHighlights,
            ],
            freshness: $this->responder->buildDbFreshness($latestSynced, $latestPublished)
        );
    }

    /**
     * GET /api/v1/raksa/layers/volcanoes
     */
    public function volcanoesLayer(): JsonResponse
    {
        // Gunung tanpa laporan resmi tidak boleh tampil sebagai "Normal".
        $volcanoes = Volcano::query()
            ->whereNotNull('activity_level')
            ->orderByDesc('activity_level')
            ->orderBy('name')
            ->get();

        $items = $volcanoes->map(function (Volcano $v): array {
            $level = max(1, min(4, (int) $v->activity_level));
            $roman = match ($level) {
                4 => 'IV',
                3 => 'III',
                2 => 'II',
                default => 'I',
            };

            return [
                'id' => $v->code,
                'lat' => (float) $v->lat,
                'lon' => (float) $v->lon,
                'label' => "{$v->name} (Lv.{$roman})",
                'color' => self::VOLCANO_COLORS[$level],
                'pixelSize' => self::VOLCANO_SIZES[$level],
                'domain' => 'volcano',
                'level' => $level,
                'status_label' => $v->status_label,
                'province' => $v->province,
                'regency' => $v->regency,
                'elevation_m' => (int) $v->elevation_m,
                'has_vona' => (bool) $v->has_vona,
                'parsed_radius_km' => $v->parsed_radius_km !== null ? (float) $v->parsed_radius_km : null,
                'official_published_at' => $v->official_published_at?->timezone('Asia/Jakarta')->toIso8601String(),
            ];
        })->values()->all();

        $syncedAt = $volcanoes->max('synced_at');
        $publishedAt = $volcanoes->max('official_published_at');

        return $this->responder->json(
            payload: ['items' => $items],
            freshness: $this->responder->buildDbFreshness(
                $syncedAt ? Carbon::parse($syncedAt) : null,
                $publishedAt ? Carbon::parse($publishedAt) : null
            )
        );
    }

    /**
     * GET /api/v1/raksa/layers/zones
     * Menggabungkan Poligon Resmi CAP VEN + Estimasi Sektor Sebaran Abu (VONA/VEN aktif 24 jam).
     */
    public function zonesLayer(): JsonResponse
    {
        $items = [];
        $since24h = now()->subHours(24);

        // 1. Poligon resmi CAP VEN (is_official: true)
        $venWithPolygons = HazardEvent::query()
            ->where('domain', 'volcano_ven')
            ->whereNotNull('polygon_geojson')
            ->where('official_published_at', '>=', now()->subDays(7))
            ->orderByDesc('official_published_at')
            ->limit(20)
            ->get();

        foreach ($venWithPolygons as $ven) {
            $rings = $this->extractOuterRings($ven->polygon_geojson);
            foreach ($rings as $idx => $ring) {
                $flat = $this->ashPlume->ringToFlatLonLat($ring);
                if (count($flat) < 6) {
                    continue;
                }

                $code = $ven->volcano_code ?? (string) $ven->id;
                $items[] = [
                    'id' => "cap-{$code}-{$ven->id}-{$idx}",
                    'geometry_type' => 'Polygon',
                    'polygonCoords' => $flat,
                    'label' => "Zona Erupsi Resmi CAP ({$code})",
                    'color' => '#B91C1C',
                    'domain' => 'cap_ven_zone',
                    'volcano_code' => $ven->volcano_code,
                    'is_official' => true,
                    'source_label' => $ven->source_label,
                    'official_published_at' => $ven->official_published_at?->timezone('Asia/Jakarta')->toIso8601String(),
                ];
            }
        }

        // 2. Estimasi Sektor Sebaran Abu untuk VONA / VEN 24 jam terakhir yang memiliki tinggi abu > 0
        $recentAshEvents = HazardEvent::query()
            ->whereIn('domain', ['volcano_vona', 'volcano_ven'])
            ->where('official_published_at', '>=', $since24h)
            ->whereNotNull('volcano_code')
            ->where('metric_primary', '>', 0)
            ->orderByDesc('official_published_at')
            ->get()
            ->unique('volcano_code')
            ->take(10);

        foreach ($recentAshEvents as $ev) {
            $volcano = Volcano::find($ev->volcano_code);
            if (! $volcano) {
                continue;
            }

            $snap = $this->weather->storedOrRefresh(
                targetKey: "volcano:{$volcano->code}",
                lat: (float) $volcano->lat,
                lon: (float) $volcano->lon
            );
            if ($snap === null) {
                continue;
            }

            $plume = $this->ashPlume->calculate(
                ventLat: (float) $volcano->lat,
                ventLon: (float) $volcano->lon,
                ashHeightAboveSummitM: (float) $ev->metric_primary,
                windSpeedKmh: (float) $snap->wind_speed_kmh,
                windFromDeg: (float) $snap->wind_from_deg
            );

            if ($plume['polygon_coords_flat'] === null || count($plume['polygon_coords_flat']) < 6) {
                continue;
            }

            $items[] = [
                'id' => "plume-{$volcano->code}",
                'geometry_type' => 'Polygon',
                'polygonCoords' => $plume['polygon_coords_flat'],
                'label' => "Estimasi Sektor Abu {$volcano->name}",
                'color' => '#E69F00',
                'domain' => 'ash_plume_estimate',
                'volcano_code' => $volcano->code,
                'reach_km' => $plume['reach_km'],
                'wind_to_deg' => $plume['wind_to_deg'],
                'height_above_summit_m' => $plume['height_above_summit_m'],
                'is_official' => false,
                'disclaimer' => $plume['disclaimer'],
                'official_published_at' => $ev->official_published_at?->timezone('Asia/Jakarta')->toIso8601String(),
            ];
        }

        return $this->responder->json(
            payload: ['items' => $items],
            freshness: $this->responder->buildDbFreshness($this->latestSyncTimestamp(), $this->latestPublishedTimestamp())
        );
    }

    /**
     * GET /api/v1/raksa/layers/earthquakes
     */
    public function earthquakesLayer(): JsonResponse
    {
        $quakes = HazardEvent::query()
            ->whereIn('domain', ['earthquake_magma', 'earthquake_bmkg'])
            ->whereNotNull('lat')
            ->whereNotNull('lon')
            ->where('official_published_at', '>=', now()->subDays(7))
            ->orderByDesc('official_published_at')
            ->limit(60)
            ->get();

        $items = $quakes->map(static function (HazardEvent $q): array {
            $mag = (float) ($q->metric_primary ?? 4.0);
            $pixelSize = (int) min(16, max(6, round($mag * 1.8)));
            $shortLoc = mb_strimwidth((string) $q->title, 0, 32, '...');

            return [
                'id' => (string) $q->id,
                'lat' => (float) $q->lat,
                'lon' => (float) $q->lon,
                'label' => str_starts_with($shortLoc, 'M') ? $shortLoc : 'M' . number_format($mag, 1) . " {$shortLoc}",
                'color' => $q->tsunami_potential ? '#B91C1C' : '#0072B2',
                'pixelSize' => $pixelSize,
                'domain' => 'earthquake',
                'sub_domain' => $q->domain,
                'title' => $q->title,
                'magnitude' => $q->metric_primary !== null ? (float) $q->metric_primary : null,
                'depth_km' => $q->metric_secondary !== null ? (float) $q->metric_secondary : null,
                'tsunami_potential' => (bool) $q->tsunami_potential,
                'source_label' => $q->source_label,
                'source_url' => $q->source_url,
                'official_published_at' => $q->official_published_at?->timezone('Asia/Jakarta')->toIso8601String(),
            ];
        })->values()->all();

        $syncedAt = $quakes->max('synced_at');
        $publishedAt = $quakes->max('official_published_at');

        return $this->responder->json(
            payload: ['items' => $items],
            freshness: $this->responder->buildDbFreshness(
                $syncedAt ? Carbon::parse($syncedAt) : $this->latestSyncTimestamp(),
                $publishedAt ? Carbon::parse($publishedAt) : null
            )
        );
    }

    /**
     * GET /api/v1/raksa/layers/landslides
     */
    public function landslidesLayer(): JsonResponse
    {
        $slides = HazardEvent::query()
            ->where('domain', 'landslide')
            ->whereNotNull('lat')
            ->whereNotNull('lon')
            ->where('official_published_at', '>=', now()->subDays(30))
            ->orderByDesc('official_published_at')
            ->limit(60)
            ->get();

        $items = $slides->map(static function (HazardEvent $s): array {
            $raw = is_array($s->raw_payload) ? $s->raw_payload : [];

            return [
                'id' => (string) $s->id,
                'lat' => (float) $s->lat,
                'lon' => (float) $s->lon,
                'label' => mb_strimwidth((string) $s->title, 0, 32, '...'),
                'color' => '#CC79A7',
                'pixelSize' => 8,
                'domain' => 'landslide',
                'title' => $s->title,
                'province' => $raw['provinsi'] ?? null,
                'regency' => $raw['kabupaten_kota'] ?? null,
                'zkgt_level' => $s->severity_code,
                'summary_text' => $s->summary_text !== null ? mb_strimwidth(trim((string) preg_replace('/\s+/u', ' ', strip_tags($s->summary_text))), 0, 420, '...') : null,
                'source_label' => $s->source_label,
                'source_url' => $s->source_url,
                'official_published_at' => $s->official_published_at?->timezone('Asia/Jakarta')->toIso8601String(),
            ];
        })->values()->all();

        $syncedAt = $slides->max('synced_at');
        $publishedAt = $slides->max('official_published_at');

        return $this->responder->json(
            payload: ['items' => $items],
            freshness: $this->responder->buildDbFreshness(
                $syncedAt ? Carbon::parse($syncedAt) : $this->latestSyncTimestamp(),
                $publishedAt ? Carbon::parse($publishedAt) : null
            )
        );
    }

    /**
     * Mengekstrak daftar outer ring [[lon, lat], ...] dari GeoJSON Polygon maupun MultiPolygon.
     *
     * @param  array<string, mixed>|null  $geoJson
     * @return array<int, array<int, array{0: float, 1: float}>>
     */
    private function extractOuterRings(?array $geoJson): array
    {
        if (! is_array($geoJson) || empty($geoJson['type']) || ! is_array($geoJson['coordinates'] ?? null)) {
            return [];
        }

        if ($geoJson['type'] === 'Polygon' && is_array($geoJson['coordinates'][0] ?? null)) {
            return [$geoJson['coordinates'][0]];
        }

        if ($geoJson['type'] === 'MultiPolygon') {
            $rings = [];
            foreach ($geoJson['coordinates'] as $poly) {
                if (is_array($poly[0] ?? null)) {
                    $rings[] = $poly[0];
                }
            }

            return $rings;
        }

        return [];
    }

    /**
     * Detak sinkronisasi MAGMA. BMKG sengaja tidak dihitung agar sinkronisasi BMKG
     * tidak menutupi gangguan MAGMA.
     */
    private function latestSyncTimestamp(): ?Carbon
    {
        $max = Volcano::max('synced_at')
            ?? HazardEvent::where('domain', '!=', 'earthquake_bmkg')->max('synced_at');

        return $max !== null ? Carbon::parse($max) : null;
    }

    private function latestPublishedTimestamp(): ?Carbon
    {
        $vPub = Volcano::max('official_published_at');
        $ePub = HazardEvent::max('official_published_at');
        $max = max((string) $vPub, (string) $ePub);

        return $max !== '' ? Carbon::parse($max) : null;
    }
}