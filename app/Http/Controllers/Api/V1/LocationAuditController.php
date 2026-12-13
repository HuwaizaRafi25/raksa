<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\AuditLocationRequest;
use App\Models\HazardEvent;
use App\Models\VillageKemendagri;
use App\Models\Volcano;
use App\Services\External\ExternalDataClient;
use App\Services\Magma\MagmaClient;
use App\Services\Physics\AshPlumeCalculator;
use App\Services\Physics\RainSlopeIndexCalculator;
use App\Services\Physics\TerrainSlopeCalculator;
use App\Services\Raksa\RaksaResponseHelper;
use App\Services\Raksa\WeatherSnapshotService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LocationAuditController extends Controller
{
    public function __construct(
        private readonly MagmaClient $magma,
        private readonly ExternalDataClient $external,
        private readonly WeatherSnapshotService $weather,
        private readonly AshPlumeCalculator $ashPlume,
        private readonly TerrainSlopeCalculator $slopeCalculator,
        private readonly RainSlopeIndexCalculator $rainSlope,
        private readonly RaksaResponseHelper $responder
    ) {}

    /**
     * GET /api/v1/raksa/villages?q=kepuharjo
     */
    public function villages(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 3) {
            return response()->json(['items' => []]);
        }

        // Bersihkan operator sintaks FULLTEXT agar aman dari error query MySQL
        $tokens = preg_split('/[^\p{L}\p{N}]+/u', $q, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $tokens = array_values(array_filter($tokens, static fn (string $t): bool => mb_strlen($t) >= 2));

        // Nama desa yang persis sama tampil lebih dulu, lalu yang berawalan sama.
        $name = mb_strtolower($q);
        $closest = static fn (Builder $query): Builder => $query
            ->orderByRaw('CASE WHEN LOWER(village_name) = ? THEN 0 WHEN LOWER(village_name) LIKE ? THEN 1 ELSE 2 END', [$name, addcslashes($name, '%_\\') . '%'])
            ->orderBy('village_name');

        $rows = collect();
        if ($tokens !== [] && DB::getDriverName() === 'mysql') {
            $booleanQuery = implode(' ', array_map(static fn (string $t): string => "+{$t}*", array_slice($tokens, 0, 5)));
            $rows = VillageKemendagri::query()
                ->whereRaw('MATCH(search_text) AGAINST(? IN BOOLEAN MODE)', [$booleanQuery])
                ->tap($closest)
                ->limit(15)
                ->get();
        }

        // Fallback LIKE bila FULLTEXT tidak menemukan kecocokan parsial pendek
        if ($rows->isEmpty()) {
            $safeLike = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
            $rows = VillageKemendagri::query()
                ->where('search_text', 'LIKE', $safeLike)
                ->tap($closest)
                ->limit(15)
                ->get();
        }

        $items = $rows->map(static fn (VillageKemendagri $v): array => [
            'adm4_code' => $v->adm4_code,
            'label' => "{$v->village_name}, {$v->district_name}, {$v->regency_name}, {$v->province_name}",
            'village_name' => $v->village_name,
            'district_name' => $v->district_name,
            'regency_name' => $v->regency_name,
            'province_name' => $v->province_name,
        ])->values()->all();

        return response()->json(['items' => $items]);
    }

    /**
     * GET /api/v1/raksa/audit-location?lat=...&lon=...&adm4=...
     */
    public function audit(AuditLocationRequest $request): JsonResponse
    {
        $adm4 = $request->validated('adm4');
        $lat = $request->validated('lat') !== null ? (float) $request->validated('lat') : null;
        $lon = $request->validated('lon') !== null ? (float) $request->validated('lon') : null;

        $village = $adm4 ? VillageKemendagri::find($adm4) : null;
        $coordSource = 'direct';

        // Kesepakatan Baru #1 & Addendum A.5: Jika hanya adm4 dikirim, resolve lat & lon (BMKG -> fallback Nominatim)
        if (($lat === null || $lon === null) && $village !== null) {
            $resolved = $this->external->resolveVillageCoordinates($village);
            if ($resolved === null) {
                return response()->json([
                    'message' => 'Koordinat desa tidak dapat ditemukan sementara dari BMKG maupun OpenStreetMap. Silakan pilih titik langsung di peta.',
                ], 422);
            }
            $lat = $resolved['lat'];
            $lon = $resolved['lon'];
            $coordSource = $resolved['source'];
        } elseif ($lat === null || $lon === null) {
            return response()->json([
                'message' => 'Kode desa (adm4) tidak ditemukan di database wilayah dan koordinat lat/lon tidak disertakan.',
            ], 404);
        }

        // 1. Audit resmi Point-in-Polygon PVMBG (`my-location`)
        $myLocRes = $this->magma->getMyLocation($lat, $lon);
        $myLocData = ($myLocRes['ok'] && is_array($myLocRes['data']['data'] ?? null))
            ? $myLocRes['data']['data']
            : [];

        // Aturan wajib API.md: Pisahkan `volcano` (KRB resmi) dari `volcano_advisory` (indga: 0, pemodelan sementara)
        $volcanoKrb = is_array($myLocData['volcano'] ?? null) ? $myLocData['volcano'] : null;
        $volcanoAdvisory = is_array($myLocData['volcano_advisory'] ?? null) ? $myLocData['volcano_advisory'] : null;
        $groundMovementZkgt = is_array($myLocData['ground_movement'] ?? null) ? $myLocData['ground_movement'] : null;
        $earthquakeKrb = is_array($myLocData['earthquake'] ?? null) ? $myLocData['earthquake'] : null;
        $tsunamiKrb = is_array($myLocData['tsunami'] ?? null) ? $myLocData['tsunami'] : null;

        // 2. Cuaca lokal & Kemiringan Lereng (grid 0.01 derajat)
        $gridKey = sprintf('grid:%.2f,%.2f', round($lat, 2), round($lon, 2));
        $weatherSnap = $this->weather->getOrRefresh($gridKey, $lat, $lon);

        // 3. Cari gunung api terdekat + cek radius rekomendasi & sektor sebaran abu aktif
        $nearestVolcanoInfo = $this->analyzeNearestVolcano($lat, $lon);

        // 4. Cari gempa bumi terbaru (7 hari) terdekat + hitung jarak hiposenter & jeda S-P
        $nearestQuakeInfo = $this->analyzeNearestRecentQuake($lat, $lon);

        // 5. Indeks Kewaspadaan Hujan-Lereng skala 1..5 (Bab 7.2)
        $rainSlopeResult = $weatherSnap === null ? null : $this->rainSlope->calculate(
            zkgtLevel: is_string($groundMovementZkgt['unsur'] ?? null) ? $groundMovementZkgt['unsur'] : null,
            volcanoKrbIndga: isset($volcanoKrb['indga']) ? (int) $volcanoKrb['indga'] : null,
            hasVolcanoAdvisory: $volcanoAdvisory !== null,
            nearestVolcanoLevel: $nearestVolcanoInfo['activity_level'] ?? null,
            nearestVolcanoDistanceKm: $nearestVolcanoInfo['distance_km'] ?? null,
            rain1hMm: (float) $weatherSnap->rain_1h_mm,
            rain24hMm: (float) $weatherSnap->rain_24h_mm,
            slopeDeg: $weatherSnap->slope_deg !== null ? (float) $weatherSnap->slope_deg : null
        );

        $windToDeg = $weatherSnap === null ? null : round(fmod(((float) $weatherSnap->wind_from_deg) + 180.0, 360.0), 1);

        // 6. Susun 3 langkah aksi warga konkret sesuai profil bahaya di lokasi ini
        $actions = $this->buildCitizenActions(
            volcanoKrb: $volcanoKrb,
            volcanoAdvisory: $volcanoAdvisory,
            groundMovementZkgt: $groundMovementZkgt,
            tsunamiKrb: $tsunamiKrb,
            earthquakeKrb: $earthquakeKrb,
            nearestVolcano: $nearestVolcanoInfo,
            rainSlopeScore: $rainSlopeResult['score_1_to_5'] ?? 0
        );

        return $this->responder->json(
            payload: [
                'location' => [
                    'lat' => round($lat, 6),
                    'lon' => round($lon, 6),
                    'lng' => round($lon, 6), // Alias aman agar Web & Android sama-sama cocok
                    'adm4' => $village?->adm4_code,
                    'province' => $myLocData['provinsi'] ?? $village?->province_name,
                    'regency' => $myLocData['kab_kota'] ?? $village?->regency_name,
                    'district_name' => $village?->district_name,
                    'village_name' => $village?->village_name,
                    'coord_source' => $coordSource,
                ],
                // false = peta resmi tidak bisa diambil; zona null BUKAN berarti di luar kawasan rawan.
                'official_zones_available' => $myLocData !== [],
                'official_pvmbg_zones' => [
                    'volcano_krb' => $volcanoKrb,
                    'volcano_advisory' => $volcanoAdvisory,
                    'ground_movement_zkgt' => $groundMovementZkgt,
                    'earthquake_krb' => $earthquakeKrb,
                    'tsunami_krb' => $tsunamiKrb,
                ],
                'nearest_volcano' => $nearestVolcanoInfo,
                'nearest_recent_quake' => $nearestQuakeInfo,
                'weather_and_compound' => [
                    'available' => $weatherSnap !== null,
                    'rain_1h_mm' => $weatherSnap !== null ? (float) $weatherSnap->rain_1h_mm : null,
                    'rain_24h_mm' => $weatherSnap !== null ? (float) $weatherSnap->rain_24h_mm : null,
                    'wind_speed_kmh' => $weatherSnap !== null ? (float) $weatherSnap->wind_speed_kmh : null,
                    'wind_from_deg' => $weatherSnap !== null ? (int) $weatherSnap->wind_from_deg : null,
                    'wind_to_deg' => $windToDeg,
                    'elevation_m' => $weatherSnap?->elevation_m,
                    'slope_deg' => $weatherSnap?->slope_deg !== null ? (float) $weatherSnap->slope_deg : null,
                    'rain_slope_score_1_to_5' => $rainSlopeResult['score_1_to_5'] ?? null,
                    'rain_slope_label' => $rainSlopeResult['label'] ?? 'Data cuaca tidak tersedia',
                    'should_trigger_alarm' => $rainSlopeResult['should_trigger_alarm'] ?? false,
                    'disclaimer' => $rainSlopeResult['disclaimer'] ?? 'Analisis Pendukung Lokal RAKSA — Bukan Status Resmi PVMBG',
                ],
                'citizen_actions_3_steps' => $actions,
            ],
            freshness: $myLocRes['freshness']
        );
    }

    /** @return array<string, mixed>|null */
    private function analyzeNearestVolcano(float $lat, float $lon): ?array
    {
        $volcanoes = Volcano::all();
        if ($volcanoes->isEmpty()) {
            return null;
        }

        $nearest = null;
        $minDist = PHP_FLOAT_MAX;

        foreach ($volcanoes as $v) {
            $d = $this->ashPlume->haversineKm($lat, $lon, (float) $v->lat, (float) $v->lon);
            if ($d < $minDist) {
                $minDist = $d;
                $nearest = $v;
            }
        }

        if ($nearest === null) {
            return null;
        }

        $radiusKm = $nearest->parsed_radius_km !== null ? (float) $nearest->parsed_radius_km : null;
        $inOfficialRadius = $radiusKm !== null && $minDist <= $radiusKm;

        // Cek apakah gunung terdekat punya VONA/VEN aktif 24 jam dengan kolom abu > 0
        $inAshSector = false;
        $ashEtaMinutes = null;

        $activeAsh = HazardEvent::query()
            ->whereIn('domain', ['volcano_vona', 'volcano_ven'])
            ->where('volcano_code', $nearest->code)
            ->where('official_published_at', '>=', now()->subHours(24))
            ->where('metric_primary', '>', 0)
            ->orderByDesc('official_published_at')
            ->first();

        if ($activeAsh !== null) {
            $ventWeather = $this->weather->getOrRefresh(
                targetKey: "volcano:{$nearest->code}",
                lat: (float) $nearest->lat,
                lon: (float) $nearest->lon
            );

            $plume = $ventWeather === null ? null : $this->ashPlume->calculate(
                ventLat: (float) $nearest->lat,
                ventLon: (float) $nearest->lon,
                ashHeightAboveSummitM: (float) $activeAsh->metric_primary,
                windSpeedKmh: (float) $ventWeather->wind_speed_kmh,
                windFromDeg: (float) $ventWeather->wind_from_deg
            );

            $inAshSector = $plume !== null && $this->ashPlume->isPointInPlume(
                ventLat: (float) $nearest->lat,
                ventLon: (float) $nearest->lon,
                targetLat: $lat,
                targetLon: $lon,
                plume: $plume
            );

            if ($inAshSector) {
                $ashEtaMinutes = $this->ashPlume->estimateAshEtaMinutes($minDist, (float) $ventWeather->wind_speed_kmh);
            }
        }

        return [
            'code' => $nearest->code,
            'name' => $nearest->name,
            'activity_level' => $nearest->activity_level,
            'status_label' => $nearest->status_label,
            'distance_km' => round($minDist, 2),
            'parsed_radius_km' => $radiusKm,
            'in_official_radius' => $inOfficialRadius,
            // Jarak terjauh yang disebut rekomendasi untuk arah atau sungai tertentu (mis. Besuk Kobokan).
            'sectoral_km' => $nearest->sectoralKm(),
            'in_ash_plume_sector' => $inAshSector,
            'ash_eta_minutes' => $ashEtaMinutes,
        ];
    }

    /** @return array<string, mixed>|null */
    private function analyzeNearestRecentQuake(float $lat, float $lon): ?array
    {
        $quakes = HazardEvent::query()
            ->whereIn('domain', ['earthquake_magma', 'earthquake_bmkg'])
            ->whereNotNull('lat')
            ->whereNotNull('lon')
            ->where('official_published_at', '>=', now()->subDays(7))
            ->orderByDesc('official_published_at')
            ->limit(40)
            ->get();

        if ($quakes->isEmpty()) {
            return null;
        }

        $nearest = null;
        $minDist = PHP_FLOAT_MAX;

        foreach ($quakes as $q) {
            $d = $this->ashPlume->haversineKm($lat, $lon, (float) $q->lat, (float) $q->lon);
            if ($d < $minDist) {
                $minDist = $d;
                $nearest = $q;
            }
        }

        if ($nearest === null) {
            return null;
        }

        $depth = (float) ($nearest->metric_secondary ?? 10.0);
        $arrival = $this->slopeCalculator->estimateSeismicArrival($minDist, $depth);

        return [
            'id' => (string) $nearest->id,
            'title' => $nearest->title,
            'magnitude' => $nearest->metric_primary !== null ? (float) $nearest->metric_primary : null,
            'depth_km' => $depth,
            // null, bukan false: aplikasi Android yang terpasang membaca teks "false" sebagai berpotensi tsunami.
            'tsunami_potential' => $nearest->tsunami_potential ? true : null,
            'surface_distance_km' => $arrival['surface_distance_km'],
            'hypocenter_km' => $arrival['hypocenter_km'],
            'sp_lead_time_sec' => $arrival['sp_lead_time_sec'],
            'source_label' => $nearest->source_label,
            'official_published_at' => $nearest->official_published_at?->timezone('Asia/Jakarta')->toIso8601String(),
        ];
    }

    /**
     * @param  array<string, mixed>|null  $volcanoKrb
     * @param  array<string, mixed>|null  $volcanoAdvisory
     * @param  array<string, mixed>|null  $groundMovementZkgt
     * @param  array<string, mixed>|null  $tsunamiKrb
     * @param  array<string, mixed>|null  $earthquakeKrb
     * @param  array<string, mixed>|null  $nearestVolcano
     * @return array<int, string>
     */
    private function buildCitizenActions(
        ?array $volcanoKrb,
        ?array $volcanoAdvisory,
        ?array $groundMovementZkgt,
        ?array $tsunamiKrb,
        ?array $earthquakeKrb,
        ?array $nearestVolcano,
        int $rainSlopeScore
    ): array {
        $actions = [];

        // Keluar dari radius selalu langkah pertama; masker tidak melindungi dari awan panas.
        if (! empty($nearestVolcano['in_official_radius'])) {
            $radius = rtrim(rtrim(number_format((float) $nearestVolcano['parsed_radius_km'], 1, ',', '.'), '0'), ',');
            $actions[] = "Jangan berada di sini. Keluar dari radius {$radius} km dari kawah Gunung {$nearestVolcano['name']} dan ikuti arahan evakuasi BPBD.";
        }
        // Di dalam radius berarti pergi, jadi "tetap di dalam rumah" hanya untuk yang di luar radius.
        if (! empty($nearestVolcano['in_official_radius'])) {
            $actions[] = 'Saat keluar, jauhi lembah dan sungai yang berhulu di gunung. Pakai masker N95 atau masker yang rapat, dan kacamata pelindung.';
        } elseif (! empty($nearestVolcano['in_ash_plume_sector'])) {
            $actions[] = 'Saat hujan abu, tetap di dalam rumah. Tutup pintu, jendela, dan penampung air. Bila harus keluar, pakai masker N95 atau masker yang rapat, dan kacamata pelindung.';
        }

        // Kalimat resmi untuk KRB ini pada tingkat aktivitas sekarang.
        $official = config('kewaspadaan.actions')[(int) ($volcanoKrb['indga'] ?? 0)][(int) ($nearestVolcano['activity_level'] ?? 0)] ?? null;
        if ($official !== null && $nearestVolcano['activity_level'] >= 2) {
            $actions[] = config('kewaspadaan.zones')[(int) $volcanoKrb['indga']][0] . ", saat Gunung {$nearestVolcano['name']} " . config('kewaspadaan.levels')[(int) $nearestVolcano['activity_level']][0] . ": {$official}";
        }
        if (empty($nearestVolcano['in_official_radius']) && empty($nearestVolcano['in_ash_plume_sector']) && ($volcanoKrb !== null || $volcanoAdvisory !== null)) {
            $actions[] = 'Saat hujan, jauhi lembah dan bantaran sungai yang berhulu di gunung.';
        }

        if ($rainSlopeScore >= 4) {
            $actions[] = 'Waspadai retakan tanah, air sungai yang tiba-tiba keruh, atau suara gemuruh. Bila muncul, segera menjauh dari lereng dan ajak tetangga.';
        } elseif ($groundMovementZkgt !== null && in_array(mb_strtolower((string) ($groundMovementZkgt['unsur'] ?? '')), ['tinggi', 'menengah'], true)) {
            $actions[] = 'Jaga saluran air di sekitar lereng tetap lancar. Jangan berteduh di bawah tebing curam saat hujan deras.';
        }

        $quakeProne = $earthquakeKrb !== null && preg_match('/menengah|sedang|tinggi/i', (string) ($earthquakeKrb['kelas'] ?? $earthquakeKrb['unsur'] ?? '')) === 1;
        $drop = 'Saat gempa: merunduk, lindungi kepala di bawah meja kokoh, dan berpegangan sampai guncangan berhenti.';

        if ($tsunamiKrb !== null) {
            $actions[] = ($quakeProne ? "{$drop} " : '') . 'Di pantai, bila gempa terasa kuat atau lama, segera ke tempat tinggi. Jangan menunggu sirene atau laut surut.';
        } elseif ($quakeProne) {
            $actions[] = $drop;
        }

        // Persiapan mengisi sisa tempat, sesudah semua yang menyelamatkan nyawa.
        $defaults = [
            ...($quakeProne ? ['Dari sekarang: tempelkan lemari dan rak ke dinding dengan paku atau pengikat, supaya tidak menimpa orang saat gempa.'] : []),
            ...($tsunamiKrb !== null ? ['Dari sekarang: kenali jalur tercepat ke tempat tinggi, lalu coba jalan kaki bersama keluarga.'] : []),
            'Simpan titik kumpul dan kontak luar kota di Siaga keluarga, supaya tetap bisa dibuka tanpa sinyal.',
            'Siapkan tas siaga untuk tiga hari: air minum, makanan, obat, senter, radio, peluit, masker, dan salinan dokumen.',
            'Ikuti informasi resmi dari PVMBG, BMKG, dan BPBD setempat.',
        ];

        foreach ($defaults as $item) {
            if (count($actions) >= 3) {
                break;
            }
            $actions[] = $item;
        }

        return array_slice($actions, 0, 3);
    }
}