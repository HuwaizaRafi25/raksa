<?php

declare(strict_types=1);

namespace App\Services\Raksa;

use App\Models\WeatherSnapshot;
use App\Services\External\ExternalDataClient;
use App\Services\Physics\TerrainSlopeCalculator;
use Carbon\Carbon;

class WeatherSnapshotService
{
    private const FRESH_MINUTES = 30;

    private const MAX_AGE_HOURS = 3;

    public function __construct(
        private readonly ExternalDataClient $external,
        private readonly TerrainSlopeCalculator $slopeCalculator
    ) {}

    /**
     * Mengambil atau menyegarkan snapshot cuaca + kemiringan lereng untuk satu target koordinat.
     * Null berarti cuaca tidak tersedia; pemanggil tidak boleh menganggapnya "tanpa hujan".
     */
    public function getOrRefresh(string $targetKey, float $lat, float $lon): ?WeatherSnapshot
    {
        $existing = WeatherSnapshot::where('target_key', $targetKey)->first();
        if (
            $existing !== null
            && $existing->fetched_at !== null
            && $existing->fetched_at->gt(now()->subMinutes(self::FRESH_MINUTES))
        ) {
            return $existing;
        }

        $weatherRes = $this->external->getOpenMeteoWeather($lat, $lon);
        $current = $weatherRes['data']['current'] ?? null;

        if (! $weatherRes['ok'] || ! is_array($current)) {
            return $existing?->fetched_at?->gt(now()->subHours(self::MAX_AGE_HOURS)) ? $existing : null;
        }

        $hourly = is_array($weatherRes['data']['hourly'] ?? null) ? $weatherRes['data']['hourly'] : [];
        $rain1h = (float) ($current['precipitation'] ?? ($current['rain'] ?? 0.0));
        $windSpeed = (float) ($current['wind_speed_10m'] ?? 0.0);
        $windFrom = (int) round((float) ($current['wind_direction_10m'] ?? 0.0));
        $rain24h = $this->sumLast24HoursPrecipitation($hourly, $rain1h);
        $syncedAt = $weatherRes['freshness']['server_synced_at'] ?? null;
        $fetchedAt = is_string($syncedAt) ? Carbon::parse($syncedAt)->utc() : now();

        if ($fetchedAt->lt(now()->subHours(self::MAX_AGE_HOURS))) {
            return null;
        }

        // Hitung elevasi & slope hanya jika belum tersimpan (topografi sifatnya tetap)
        $elevationM = $existing?->elevation_m;
        $slopeDeg = $existing?->slope_deg !== null ? (float) $existing->slope_deg : null;

        if ($elevationM === null || $slopeDeg === null) {
            $elevRes = $this->external->getOpenMeteoElevation5Points($lat, $lon);
            if ($elevRes['ok'] && is_array($elevRes['data']['elevation'] ?? null)) {
                $slopeData = $this->slopeCalculator->calculateFromFivePoints($elevRes['data']['elevation']);
                if ($slopeData !== null) {
                    $elevationM = $slopeData['elevation_m'];
                    $slopeDeg = $slopeData['slope_deg'];
                }
            }
        }

        return WeatherSnapshot::updateOrCreate(
            ['target_key' => $targetKey],
            [
                'lat' => round($lat, 6),
                'lon' => round($lon, 6),
                'rain_1h_mm' => round(max(0.0, $rain1h), 2),
                'rain_24h_mm' => round(max(0.0, $rain24h), 2),
                'wind_speed_kmh' => round(max(0.0, $windSpeed), 2),
                'wind_from_deg' => (($windFrom % 360) + 360) % 360,
                'elevation_m' => $elevationM,
                'slope_deg' => $slopeDeg,
                'source' => 'open-meteo',
                'fetched_at' => $fetchedAt,
            ]
        );
    }

    /**
     * Cuaca tersimpan (paling tua 3 jam) tanpa menunggu server cuaca; penyegarannya berjalan setelah jawaban dikirim.
     * `$wait` false: bila belum ada simpanan, jawab null sekarang dan ambil untuk permintaan berikutnya.
     */
    public function storedOrRefresh(string $targetKey, float $lat, float $lon, bool $wait = true): ?WeatherSnapshot
    {
        $existing = WeatherSnapshot::where('target_key', $targetKey)->first();
        if (! $wait && ($existing?->fetched_at === null || $existing->fetched_at->lt(now()->subHours(self::MAX_AGE_HOURS)))) {
            defer(fn () => $this->getOrRefresh($targetKey, $lat, $lon), "cuaca:{$targetKey}");

            return null;
        }
        if ($existing?->fetched_at === null || $existing->fetched_at->lt(now()->subHours(self::MAX_AGE_HOURS))) {
            return $this->getOrRefresh($targetKey, $lat, $lon);
        }
        if ($existing->fetched_at->lt(now()->subMinutes(self::FRESH_MINUTES))) {
            defer(fn () => $this->getOrRefresh($targetKey, $lat, $lon), "cuaca:{$targetKey}");
        }

        return $existing;
    }

    /**
     * Menjumlahkan curah hujan 24 jam terakhir (hingga jam WIB saat ini) dari data per jam Open-Meteo.
     *
     * @param  array<string, mixed>  $hourly
     */
    private function sumLast24HoursPrecipitation(array $hourly, float $fallback1h): float
    {
        $times = $hourly['time'] ?? null;
        $precips = $hourly['precipitation'] ?? null;

        if (! is_array($times) || ! is_array($precips) || $times === []) {
            return $fallback1h;
        }

        $nowWib = now('Asia/Jakarta');
        $cutoffWib = $nowWib->copy()->subHours(24);
        $total = 0.0;
        $matched = 0;

        $count = min(count($times), count($precips));
        for ($i = 0; $i < $count; $i++) {
            if (! is_string($times[$i]) || ! is_numeric($precips[$i])) {
                continue;
            }
            try {
                $t = Carbon::parse($times[$i], 'Asia/Jakarta');
                if ($t->gte($cutoffWib) && $t->lte($nowWib)) {
                    $total += max(0.0, (float) $precips[$i]);
                    $matched++;
                }
            } catch (\Throwable) {
                continue;
            }
        }

        return $matched > 0 ? $total : $fallback1h;
    }
}