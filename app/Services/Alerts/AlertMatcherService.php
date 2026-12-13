<?php

declare(strict_types=1);

namespace App\Services\Alerts;

use App\Events\CriticalAlertEvent;
use App\Models\AlertDispatch;
use App\Models\DeviceSubscription;
use App\Models\HazardEvent;
use App\Models\Volcano;
use App\Services\Magma\MagmaClient;
use App\Services\Physics\AshPlumeCalculator;
use App\Services\Physics\RainSlopeIndexCalculator;
use App\Services\Raksa\WeatherSnapshotService;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Throwable;

class AlertMatcherService
{
    private const SHORT_DISCLAIMER = 'Bukan kanal peringatan resmi PVMBG';

    public function __construct(
        private readonly AshPlumeCalculator $ashPlume,
        private readonly RainSlopeIndexCalculator $rainSlope,
        private readonly WeatherSnapshotService $weather,
        private readonly MagmaClient $magma
    ) {}

    /**
     * Mengevaluasi daftar ID kejadian baru (VEN, VONA, Gempa) terhadap semua perangkat terdaftar.
     * Hanya kejadian segar (maks. 2 jam terakhir) yang boleh memicu alarm kritis.
     *
     * @param  array<int, string>  $eventIds
     */
    public function evaluateHazardEventsByIds(array $eventIds): int
    {
        if ($eventIds === []) {
            return 0;
        }

        $subscriptions = DeviceSubscription::query()
            ->whereNotNull('watch_points')
            ->get();

        if ($subscriptions->isEmpty()) {
            return 0;
        }

        $events = HazardEvent::query()
            ->whereIn('id', $eventIds)
            ->whereIn('domain', ['volcano_ven', 'volcano_vona', 'earthquake_magma', 'earthquake_bmkg'])
            ->where('official_published_at', '>=', now()->subHours(2))
            ->get();

        $dispatchedCount = 0;

        foreach ($events as $event) {
            if (in_array($event->domain, ['volcano_ven', 'volcano_vona'], true)) {
                $dispatchedCount += $this->matchVolcanoEvent($event, $subscriptions);
            } else {
                $dispatchedCount += $this->matchEarthquakeEvent($event, $subscriptions);
            }
        }

        return $dispatchedCount;
    }

    /**
     * Kenaikan tingkat ke Level III atau IV memberi alarm walaupun belum ada laporan letusan atau VONA.
     *
     * @param  array<string, int|null>  $previousLevels  tingkat per kode gunung sebelum sinkronisasi
     */
    public function evaluateLevelRises(array $previousLevels): int
    {
        $raised = Volcano::query()->where('activity_level', '>=', 3)->get()->filter(
            // Tingkat lama yang belum diketahui bukan "naik": database baru tidak boleh membunyikan semua gunung.
            static fn (Volcano $v): bool => isset($previousLevels[$v->code]) && $v->activity_level > $previousLevels[$v->code]
        );

        if ($raised->isEmpty()) {
            return 0;
        }

        $subscriptions = DeviceSubscription::query()->whereNotNull('watch_points')->get();
        $baseUrl = rtrim((string) config('app.url', 'https://raksa.huwaiza.tech'), '/');
        $dispatched = 0;

        foreach ($raised as $volcano) {
            $radiusKm = max(15.0, (float) $volcano->parsed_radius_km, (float) $volcano->sectoralKm());
            $fingerprint = hash('sha256', "volcano_status|{$volcano->code}|{$volcano->activity_level}|" . now('Asia/Jakarta')->toDateString());
            $publishedAt = $volcano->official_published_at;

            foreach ($subscriptions as $sub) {
                [$slots, $distance] = $this->pointsWithin($sub, (float) $volcano->lat, (float) $volcano->lon, $radiusKm);

                if ($slots === []) {
                    continue;
                }

                $payload = [
                    'fingerprint' => $fingerprint,
                    'severity' => 'CRITICAL',
                    'volcano_code' => $volcano->code,
                    'volcano_level' => (int) $volcano->activity_level,
                    'red_vona' => false,
                    'domain' => 'volcano_status',
                    'title' => "Status Gunung {$volcano->name} naik",
                    'official_status' => $volcano->status_label,
                    'official_source' => (string) config('raksa.attribution.primary_source'),
                    // Hanya jam terbit laporan yang masih baru; jam lama atau jam sinkron tidak dipasang sebagai jam terbit.
                    'official_published_at' => $publishedAt?->gte(now()->subDay()) ? $publishedAt->timezone('Asia/Jakarta')->toIso8601String() : null,
                    'disclaimer' => self::SHORT_DISCLAIMER,
                    'matched_slots' => $slots,
                    'distance_km' => round($distance, 1),
                    'in_ash_sector' => false,
                    'ash_eta_minutes' => null,
                    'actions_3_steps' => $this->volcanoActions($volcano, $distance, [
                        'Siapkan masker dan tas siaga sekarang.',
                        'Ikuti arahan evakuasi PVMBG dan BPBD setempat.',
                        'Jauhi lembah dan bantaran sungai yang berhulu di puncak gunung.',
                    ]),
                    'map_url' => "{$baseUrl}/?" . http_build_query(['focus' => $volcano->code, 'lat' => round((float) $volcano->lat, 4), 'lon' => round((float) $volcano->lon, 4)]),
                ];

                if ($this->dispatchOnce($sub->device_uuid, $fingerprint, $slots, $payload)) {
                    $dispatched++;
                }
            }
        }

        return $dispatched;
    }

    /** @return array{0: array<int, int>, 1: float|null} slot yang berada dalam radius dan jarak terdekatnya */
    private function pointsWithin(DeviceSubscription $sub, float $lat, float $lon, float $radiusKm): array
    {
        $slots = [];
        $nearest = null;

        foreach (is_array($sub->watch_points) ? $sub->watch_points : [] as $pt) {
            if (! is_array($pt) || ! isset($pt['slot'], $pt['lat'], $pt['lon'])) {
                continue;
            }

            $distance = $this->ashPlume->haversineKm($lat, $lon, (float) $pt['lat'], (float) $pt['lon']);
            if ($distance <= $radiusKm) {
                $slots[] = (int) $pt['slot'];
                $nearest = min($nearest ?? $distance, $distance);
            }
        }

        sort($slots);

        return [array_values(array_unique($slots)), $nearest];
    }

    /**
     * Keluar dari radius resmi selalu langkah pertama; masker tidak melindungi dari awan panas.
     *
     * @param  array<int, string>  $steps
     * @return array<int, string>
     */
    private function volcanoActions(?Volcano $volcano, float $distanceKm, array $steps): array
    {
        $km = static fn (float $value): string => rtrim(rtrim(number_format($value, 1, ',', '.'), '0'), ',');
        $radius = (float) $volcano?->parsed_radius_km;
        $sectoral = (float) $volcano?->sectoralKm();

        if ($radius > 0 && $distanceKm <= $radius) {
            array_unshift($steps, "Keluar dari radius {$km($radius)} km dari kawah Gunung {$volcano->name} dan ikuti arahan evakuasi BPBD.");
        } elseif ($sectoral > 0 && $distanceKm <= $sectoral) {
            array_unshift($steps, "Rekomendasi Gunung {$volcano->name} menyebut jarak sampai {$km($sectoral)} km untuk arah atau sungai tertentu. Bila tempat ini termasuk, segera pergi.");
        }

        return array_slice($steps, 0, 3);
    }

    /**
     * Evaluasi berkala Indeks Hujan-Lereng (Bab 7.2) untuk perangkat yang aktif dalam 7 hari terakhir.
     */
    public function evaluateRainSlopeForActiveDevices(): int
    {
        $subscriptions = DeviceSubscription::query()
            ->where('last_seen_at', '>=', now()->subDays(7))
            ->whereNotNull('watch_points')
            ->get();

        if ($subscriptions->isEmpty()) {
            return 0;
        }

        $volcanoes = Volcano::all();
        $dispatchedCount = 0;
        // Bucket waktu 3 jam agar hujan deras yang sama tidak membunyikan alarm berulang-ulang
        $windowBucket = now('Asia/Jakarta')->format('Y-m-d') . '-B' . intdiv((int) now('Asia/Jakarta')->format('H'), 3);

        foreach ($subscriptions as $sub) {
            $watchPoints = is_array($sub->watch_points) ? $sub->watch_points : [];
            $minScore = max(3, min(5, (int) ($sub->alert_rain_slope_min ?? 4)));

            foreach ($watchPoints as $pt) {
                if (! is_array($pt) || ! isset($pt['slot'], $pt['lat'], $pt['lon'])) {
                    continue;
                }

                $slot = (int) $pt['slot'];
                $lat = (float) $pt['lat'];
                $lon = (float) $pt['lon'];

                $gridKey = sprintf('grid:%.2f,%.2f', round($lat, 2), round($lon, 2));
                $snap = $this->weather->getOrRefresh($gridKey, $lat, $lon);

                // Shortcut hemat: jika hujan belum lebat (aturan Bab 7.2), skip tanpa perlu panggil my-location
                if ($snap === null || ((float) $snap->rain_1h_mm < 10.0 && (float) $snap->rain_24h_mm < 50.0)) {
                    continue;
                }

                $myLocRes = $this->magma->getMyLocation($lat, $lon);
                $myLoc = ($myLocRes['ok'] && is_array($myLocRes['data']['data'] ?? null))
                    ? $myLocRes['data']['data']
                    : [];

                $nearestLevel = null;
                $nearestDist = null;
                foreach ($volcanoes as $v) {
                    $d = $this->ashPlume->haversineKm($lat, $lon, (float) $v->lat, (float) $v->lon);
                    if ($nearestDist === null || $d < $nearestDist) {
                        $nearestDist = $d;
                        $nearestLevel = $v->activity_level;
                    }
                }

                $index = $this->rainSlope->calculate(
                    zkgtLevel: is_string($myLoc['ground_movement']['unsur'] ?? null) ? $myLoc['ground_movement']['unsur'] : null,
                    volcanoKrbIndga: isset($myLoc['volcano']['indga']) ? (int) $myLoc['volcano']['indga'] : null,
                    hasVolcanoAdvisory: is_array($myLoc['volcano_advisory'] ?? null),
                    nearestVolcanoLevel: $nearestLevel,
                    nearestVolcanoDistanceKm: $nearestDist,
                    rain1hMm: (float) $snap->rain_1h_mm,
                    rain24hMm: (float) $snap->rain_24h_mm,
                    slopeDeg: $snap->slope_deg !== null ? (float) $snap->slope_deg : null
                );

                if (! $index['should_trigger_alarm'] || $index['score_1_to_5'] < $minScore) {
                    continue;
                }

                $fingerprint = hash('sha256', "rain_slope|{$gridKey}|{$windowBucket}|{$index['score_1_to_5']}");
                $baseUrl = rtrim((string) config('app.url', 'https://raksa.huwaiza.tech'), '/');

                $payload = [
                    'fingerprint' => $fingerprint,
                    // Analisis lokal bukan peringatan resmi, jadi tidak pernah memakai tingkat darurat.
                    'severity' => 'ADVISORY',
                    'domain' => 'rain_slope',
                    'title' => "Kewaspadaan Hujan-Lereng: {$index['label']} (Skor {$index['score_1_to_5']}/5)",
                    'official_status' => 'Analisis Pendukung Lokal RAKSA — Bukan Status Resmi PVMBG',
                    'official_source' => 'MAGMA Indonesia, PVMBG & Open-Meteo (CC BY 4.0)',
                    'official_published_at' => now('Asia/Jakarta')->toIso8601String(),
                    'disclaimer' => self::SHORT_DISCLAIMER,
                    'matched_slots' => [$slot],
                    'distance_km' => 0.0,
                    'in_ash_sector' => false,
                    'ash_eta_minutes' => null,
                    'actions_3_steps' => [
                        'Waspadai potensi lahar hujan atau tanah longsor di sekitar lokasi pantau saat hujan lebat ini.',
                        'Jauhi tebing curam, bantaran sungai berhulu gunung, dan jembatan rendah.',
                        'Periksa tanda retakan tanah atau suara gemuruh; segera evakuasi ke area datar aman bila tampak gejala.',
                    ],
                    'map_url' => "{$baseUrl}/?lat=" . round($lat, 5) . '&lon=' . round($lon, 5),
                ];

                if ($this->dispatchOnce($sub->device_uuid, $fingerprint, [$slot], $payload)) {
                    $dispatchedCount++;
                }
            }
        }

        return $dispatchedCount;
    }

    /**
     * @param  \Illuminate\Support\Collection<int, DeviceSubscription>  $subscriptions
     */
    private function matchVolcanoEvent(HazardEvent $event, $subscriptions): int
    {
        $volcano = $event->volcano_code ? Volcano::find($event->volcano_code) : null;
        $ventLat = $volcano ? (float) $volcano->lat : ($event->lat !== null ? (float) $event->lat : null);
        $ventLon = $volcano ? (float) $volcano->lon : ($event->lon !== null ? (float) $event->lon : null);

        if ($ventLat === null || $ventLon === null) {
            return 0;
        }

        // Untuk VONA, hanya level ORANGE atau RED yang memicu alarm kritis darurat
        if ($event->domain === 'volcano_vona' && ! in_array(strtoupper((string) $event->severity_code), ['ORANGE', 'RED'], true)) {
            return 0;
        }

        $ashHeightM = (float) ($event->metric_primary ?? 0.0);
        $plume = null;
        $windSpeedKmh = 0.0;

        if ($ashHeightM > 0.0) {
            $targetKey = $volcano ? "volcano:{$volcano->code}" : sprintf('grid:%.2f,%.2f', round($ventLat, 2), round($ventLon, 2));
            $snap = $this->weather->getOrRefresh($targetKey, $ventLat, $ventLon);
            $windSpeedKmh = (float) ($snap?->wind_speed_kmh ?? 0.0);
            $plume = $snap === null ? null : $this->ashPlume->calculate(
                ventLat: $ventLat,
                ventLon: $ventLon,
                ashHeightAboveSummitM: $ashHeightM,
                windSpeedKmh: $windSpeedKmh,
                windFromDeg: (float) $snap->wind_from_deg
            );
        }

        // Radius kewaspadaan langsung: minimal 15 km atau mengikuti radius rekomendasi resmi jika lebih besar
        $alertRadiusKm = max(15.0, (float) ($volcano?->parsed_radius_km ?? 0.0));
        $fingerprint = hash('sha256', "{$event->domain}|{$event->external_id}|{$event->severity_code}");
        $baseUrl = rtrim((string) config('app.url', 'https://raksa.huwaiza.tech'), '/');
        $focusCode = $volcano?->code ?? $event->volcano_code;

        $dispatched = 0;

        foreach ($subscriptions as $sub) {
            $watchPoints = is_array($sub->watch_points) ? $sub->watch_points : [];
            $matchedSlots = [];
            $minDistance = null;
            $anyInAshSector = false;

            foreach ($watchPoints as $pt) {
                if (! is_array($pt) || ! isset($pt['slot'], $pt['lat'], $pt['lon'])) {
                    continue;
                }

                $lat = (float) $pt['lat'];
                $lon = (float) $pt['lon'];
                $dist = $this->ashPlume->haversineKm($ventLat, $ventLon, $lat, $lon);
                $inAsh = $plume !== null && $this->ashPlume->isPointInPlume($ventLat, $ventLon, $lat, $lon, $plume);

                if ($dist <= $alertRadiusKm || $inAsh) {
                    $matchedSlots[] = (int) $pt['slot'];
                    if ($minDistance === null || $dist < $minDistance) {
                        $minDistance = $dist;
                    }
                    if ($inAsh) {
                        $anyInAshSector = true;
                    }
                }
            }

            if ($matchedSlots === [] || $minDistance === null) {
                continue;
            }

            sort($matchedSlots);
            $ashEta = $anyInAshSector ? $this->ashPlume->estimateAshEtaMinutes($minDistance, $windSpeedKmh) : null;
            $mapQuery = http_build_query(array_filter([
                'focus' => $focusCode,
                'lat' => round($ventLat, 4),
                'lon' => round($ventLon, 4),
            ]));

            $severity = $this->volcanoSeverity($event, $volcano);
            $level = (int) ($volcano?->activity_level ?? 0);
            $isRed = $event->domain === 'volcano_vona' && strtoupper((string) $event->severity_code) === 'RED';
            if ($severity === 'CRITICAL' && $volcano !== null && $this->sirenRecentlySounded($sub->device_uuid, $volcano->code, $level, $isRed)) {
                $severity = 'WARNING';
            }

            $payload = [
                'fingerprint' => $fingerprint,
                'severity' => $severity,
                'volcano_code' => $volcano?->code,
                'volcano_level' => $level,
                'red_vona' => $isRed,
                'domain' => $event->domain,
                'title' => $event->title,
                'official_status' => $volcano?->status_label ?? ($event->severity_code ?? 'Sesuai Laporan MAGMA'),
                'official_source' => $event->source_label,
                'official_published_at' => ($event->official_published_at ?? now())->timezone('Asia/Jakarta')->toIso8601String(),
                'disclaimer' => self::SHORT_DISCLAIMER,
                'matched_slots' => array_values(array_unique($matchedSlots)),
                'distance_km' => round($minDistance, 1),
                'in_ash_sector' => $anyInAshSector,
                'ash_eta_minutes' => $ashEta,
                'actions_3_steps' => $this->volcanoActions($volcano, $minDistance, [
                    'Bangunkan anggota keluarga dan tetap tenang.',
                    'Kenakan masker N95/kain lembap serta tutup jendela dan tandon air.',
                    'Jauhi lembah dan bantaran sungai yang berhulu di puncak gunung.',
                ]),
                'map_url' => "{$baseUrl}/?{$mapQuery}",
            ];

            if ($this->dispatchOnce($sub->device_uuid, $fingerprint, $payload['matched_slots'], $payload)) {
                $dispatched++;
            }
        }

        return $dispatched;
    }

    /**
     * Darurat hanya untuk Level III/IV atau VONA merah. Selain itu tetap dikirim sebagai peringatan biasa.
     */
    private function volcanoSeverity(HazardEvent $event, ?Volcano $volcano): string
    {
        $isHighLevel = (int) ($volcano?->activity_level ?? 0) >= 3;
        $isRedVona = $event->domain === 'volcano_vona' && strtoupper((string) $event->severity_code) === 'RED';

        return $isHighLevel || $isRedVona ? 'CRITICAL' : 'WARNING';
    }

    /**
     * @param  \Illuminate\Support\Collection<int, DeviceSubscription>  $subscriptions
     */
    private function matchEarthquakeEvent(HazardEvent $event, $subscriptions): int
    {
        if ($event->lat === null || $event->lon === null) {
            return 0;
        }

        $eqLat = (float) $event->lat;
        $eqLon = (float) $event->lon;
        $mag = (float) ($event->metric_primary ?? 0.0);
        $isTsunami = (bool) $event->tsunami_potential;

        // Status tsunami ikut sidik jari: gempa yang belakangan dinyatakan berpotensi tsunami memberi alarm baru.
        $fingerprint = hash('sha256', "{$event->domain}|{$event->external_id}|{$event->severity_code}" . ($isTsunami ? '|tsunami' : ''));
        $baseUrl = rtrim((string) config('app.url', 'https://raksa.huwaiza.tech'), '/');
        $publishedAt = $event->official_published_at ?? now();
        $dispatched = 0;

        foreach ($subscriptions as $sub) {
            $minMag = (float) ($sub->min_quake_mag ?? 5.0);
            if (! $isTsunami && $mag < $minMag) {
                continue;
            }

            $impactRadiusKm = $isTsunami ? 350.0 : ($mag >= 6.5 ? 300.0 : 150.0);
            $watchPoints = is_array($sub->watch_points) ? $sub->watch_points : [];
            $matchedSlots = [];
            $minDistance = null;

            foreach ($watchPoints as $pt) {
                if (! is_array($pt) || ! isset($pt['slot'], $pt['lat'], $pt['lon'])) {
                    continue;
                }

                $dist = $this->ashPlume->haversineKm($eqLat, $eqLon, (float) $pt['lat'], (float) $pt['lon']);
                if ($dist <= $impactRadiusKm) {
                    $matchedSlots[] = (int) $pt['slot'];
                    if ($minDistance === null || $dist < $minDistance) {
                        $minDistance = $dist;
                    }
                }
            }

            if ($matchedSlots === [] || $minDistance === null || $this->alreadyAlerted($sub->device_uuid, $publishedAt, $mag, $isTsunami)) {
                continue;
            }

            sort($matchedSlots);
            $actions = $isTsunami
                ? [
                    'BERPOTENSI TSUNAMI: Segera menjauh dari pantai menuju dataran tinggi tanpa menunggu air surut.',
                    'Bangunkan seluruh keluarga dan bawa tas siaga bila langsung terjangkau.',
                    'Pantau pembaruan resmi BMKG, PVMBG, dan BPBD setempat di tempat aman.',
                ]
                // Alarm datang beberapa menit sesudah gempa, jadi langkahnya dimulai dari "sesudah" pada panduan BMKG dan BNPB.
                : [
                    'Bila masih berguncang: merunduk, lindungi kepala, berpegangan.',
                    'Periksa luka, lalu keluar dengan tenang. Cek kebocoran gas dan listrik.',
                    'Waspadai gempa susulan, jangan masuk bangunan retak.',
                ];

            $payload = [
                'fingerprint' => $fingerprint,
                'severity' => 'CRITICAL',
                'domain' => $event->domain,
                'title' => $event->title,
                'official_status' => $isTsunami
                    ? 'Berpotensi Tsunami (' . ($event->severity_code ?? 'Gempa Kuat') . ')'
                    : ($event->severity_code ?? 'Gempa Bumi'),
                'official_source' => $event->source_label,
                'official_published_at' => $publishedAt->copy()->timezone('Asia/Jakarta')->toIso8601String(),
                'magnitude' => $mag,
                'tsunami_potential' => $isTsunami,
                'disclaimer' => self::SHORT_DISCLAIMER,
                'matched_slots' => array_values(array_unique($matchedSlots)),
                'distance_km' => round($minDistance, 1),
                'in_ash_sector' => false,
                'ash_eta_minutes' => null,
                'actions_3_steps' => $actions,
                'map_url' => "{$baseUrl}/?lat=" . round($eqLat, 4) . '&lon=' . round($eqLon, 4),
            ];

            if ($this->dispatchOnce($sub->device_uuid, $fingerprint, $payload['matched_slots'], $payload)) {
                $dispatched++;
            }
        }

        return $dispatched;
    }

    /**
     * BMKG dan PVMBG bisa melaporkan gempa yang sama, dan koreksi koordinat membuat baris baru.
     * Waktu berselisih paling lama 2 menit dengan kekuatan mirip dianggap satu gempa, kecuali baru kini disebut berpotensi tsunami.
     */
    private function alreadyAlerted(string $deviceUuid, CarbonInterface $publishedAt, float $mag, bool $isTsunami): bool
    {
        return AlertDispatch::query()
            ->where('device_uuid', $deviceUuid)
            ->where('dispatched_at', '>=', now()->subHours(3))
            ->get()
            ->contains(static fn (AlertDispatch $d): bool => isset($d->payload['magnitude'], $d->payload['official_published_at'])
                && abs($d->payload['magnitude'] - $mag) <= 0.5
                && abs($publishedAt->getTimestamp() - strtotime($d->payload['official_published_at'])) <= 120
                && (! $isTsunami || ($d->payload['tsunami_potential'] ?? false)));
    }

    /**
     * Satu sirine per gunung per 3 jam. Bunyi lagi hanya bila memburuk: tingkat naik atau VONA merah baru.
     */
    private function sirenRecentlySounded(string $deviceUuid, string $volcanoCode, int $level, bool $isRed): bool
    {
        return AlertDispatch::query()
            ->where('device_uuid', $deviceUuid)
            ->where('dispatched_at', '>=', now()->subHours(3))
            ->get()
            ->contains(static fn (AlertDispatch $d): bool => ($d->payload['severity'] ?? null) === 'CRITICAL'
                && ($d->payload['volcano_code'] ?? null) === $volcanoCode
                && ($d->payload['volcano_level'] ?? 0) >= $level
                && (! $isRed || ($d->payload['red_vona'] ?? false)));
    }

    /**
     * Anti-spam atomik: simpan ke `alert_dispatches` (unique device_uuid + event_fingerprint),
     * lalu broadcast ke Laravel Reverb hanya jika rekor benar-benar baru dibuat.
     *
     * @param  array<int, int>  $matchedSlots
     * @param  array<string, mixed>  $payload
     */
    private function dispatchOnce(string $deviceUuid, string $fingerprint, array $matchedSlots, array $payload): bool
    {
        try {
            $record = AlertDispatch::firstOrCreate(
                [
                    'device_uuid' => $deviceUuid,
                    'event_fingerprint' => $fingerprint,
                ],
                [
                    'matched_slots' => $matchedSlots,
                    'payload' => $payload,
                    'dispatched_at' => now(),
                ]
            );
        } catch (QueryException) {
            // Race condition duplicate key -> sudah dikirim oleh proses paralel
            return false;
        }

        if (! $record->wasRecentlyCreated) {
            return false;
        }

        // Bungkus broadcast agar jika Reverb sedang restart, rekor `recent-alerts` tetap aman tersimpan
        try {
            broadcast(new CriticalAlertEvent($deviceUuid, $payload));
        } catch (Throwable $e) {
            Log::warning('Broadcast Reverb gagal sementara (payload tetap tersimpan untuk recent-alerts).', [
                'device_uuid' => $deviceUuid,
                'fingerprint' => $fingerprint,
                'exception' => class_basename($e),
            ]);
        }

        return true;
    }
}