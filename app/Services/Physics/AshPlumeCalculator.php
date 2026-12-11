<?php

declare(strict_types=1);

namespace App\Services\Physics;

class AshPlumeCalculator
{
    private const EARTH_RADIUS_KM = 6371.0;

    private const HALF_SPREAD_DEG = 22.5;

    private const DISCLAIMER = 'Analisis Pendukung Lokal RAKSA — Bukan Status Resmi PVMBG';

    /**
     * Menghitung estimasi sektor sebaran abu vulkanik (Bab 7.1).
     *
     * @return array{
     *     disclaimer: string,
     *     height_above_summit_m: float,
     *     wind_from_deg: float,
     *     wind_to_deg: float,
     *     wind_speed_kmh: float,
     *     reach_km: float,
     *     shape: string|null,
     *     polygon_geojson: array<string, mixed>|null,
     *     polygon_coords_flat: array<int, float>|null
     * }
     */
    public function calculate(
        float $ventLat,
        float $ventLon,
        float $ashHeightAboveSummitM,
        float $windSpeedKmh,
        float $windFromDeg
    ): array {
        $windToDeg = $this->normalizeBearing($windFromDeg + 180.0);
        $safeWindSpeed = max(0.0, $windSpeedKmh);
        $safeHeight = max(0.0, $ashHeightAboveSummitM);

        // Edge-case 1: Tidak ada abu teramati -> jangan buat poligon
        if ($safeHeight <= 0.0) {
            return [
                'disclaimer' => self::DISCLAIMER,
                'height_above_summit_m' => 0.0,
                'wind_from_deg' => round($this->normalizeBearing($windFromDeg), 1),
                'wind_to_deg' => round($windToDeg, 1),
                'wind_speed_kmh' => round($safeWindSpeed, 1),
                'reach_km' => 0.0,
                'shape' => null,
                'polygon_geojson' => null,
                'polygon_coords_flat' => null,
            ];
        }

        // Edge-case 2: Angin tenang (< 3 km/jam) -> lingkaran 36 titik radius 3..10 km
        if ($safeWindSpeed < 3.0) {
            $reachKm = max(3.0, min(10.0, $safeHeight / 200.0));
            $ring = [];
            for ($i = 0; $i < 36; $i++) {
                $bearing = $i * 10.0;
                [$lat2, $lon2] = $this->destinationPoint($ventLat, $ventLon, $reachKm, $bearing);
                $ring[] = [round($lon2, 6), round($lat2, 6)];
            }
            $ring[] = $ring[0]; // Tutup cincin GeoJSON

            return [
                'disclaimer' => self::DISCLAIMER,
                'height_above_summit_m' => round($safeHeight, 1),
                'wind_from_deg' => round($this->normalizeBearing($windFromDeg), 1),
                'wind_to_deg' => round($windToDeg, 1),
                'wind_speed_kmh' => round($safeWindSpeed, 1),
                'reach_km' => round($reachKm, 2),
                'shape' => 'circle',
                'polygon_geojson' => [
                    'type' => 'Polygon',
                    'coordinates' => [$ring],
                ],
                'polygon_coords_flat' => $this->ringToFlatLonLat($ring),
            ];
        }

        // Kasus utama: Angin >= 3 km/jam -> poligon kipas (kawah -> 9 titik busur -> kawah)
        $reachKm = min(80.0, max(5.0, ($safeWindSpeed * 2.0) + ($safeHeight / 250.0)));
        $ventPoint = [round($ventLon, 6), round($ventLat, 6)];

        $ring = [$ventPoint];
        $arcSteps = 9;
        $startDeg = $windToDeg - self::HALF_SPREAD_DEG;
        $stepDeg = (self::HALF_SPREAD_DEG * 2.0) / ($arcSteps - 1);

        for ($i = 0; $i < $arcSteps; $i++) {
            $bearing = $this->normalizeBearing($startDeg + ($i * $stepDeg));
            [$lat2, $lon2] = $this->destinationPoint($ventLat, $ventLon, $reachKm, $bearing);
            $ring[] = [round($lon2, 6), round($lat2, 6)];
        }
        $ring[] = $ventPoint; // Tutup cincin kembali ke kawah

        return [
            'disclaimer' => self::DISCLAIMER,
            'height_above_summit_m' => round($safeHeight, 1),
            'wind_from_deg' => round($this->normalizeBearing($windFromDeg), 1),
            'wind_to_deg' => round($windToDeg, 1),
            'wind_speed_kmh' => round($safeWindSpeed, 1),
            'reach_km' => round($reachKm, 2),
            'shape' => 'fan',
            'polygon_geojson' => [
                'type' => 'Polygon',
                'coordinates' => [$ring],
            ],
            'polygon_coords_flat' => $this->ringToFlatLonLat($ring),
        ];
    }

    /**
     * Mengecek apakah titik lokasi (rumah/desa) berada di dalam sektor atau radius sebaran abu.
     *
     * @param  array{reach_km: float, shape: string|null, wind_to_deg: float}  $plume
     */
    public function isPointInPlume(
        float $ventLat,
        float $ventLon,
        float $targetLat,
        float $targetLon,
        array $plume
    ): bool {
        if ($plume['shape'] === null || $plume['reach_km'] <= 0.0) {
            return false;
        }

        $distanceKm = $this->haversineKm($ventLat, $ventLon, $targetLat, $targetLon);
        if ($distanceKm > $plume['reach_km']) {
            return false;
        }

        if ($plume['shape'] === 'circle' || $distanceKm < 0.5) {
            return true;
        }

        $bearingToTarget = $this->initialBearingDeg($ventLat, $ventLon, $targetLat, $targetLon);
        $diff = abs($this->angularDifferenceDeg($bearingToTarget, (float) $plume['wind_to_deg']));

        return $diff <= self::HALF_SPREAD_DEG;
    }

    /**
     * Memperkirakan waktu tiba hujan abu (dalam menit) berdasarkan jarak & kecepatan angin.
     */
    public function estimateAshEtaMinutes(float $distanceKm, float $windSpeedKmh): ?int
    {
        if ($distanceKm <= 0.0) {
            return 0;
        }

        $effectiveSpeed = max(3.0, $windSpeedKmh);

        return (int) max(1, round(($distanceKm / $effectiveSpeed) * 60.0));
    }

    /**
     * Rumus Destination Point pada bola bumi (Bab 7.1).
     *
     * @return array{0: float, 1: float} [latDeg, lonDeg]
     */
    public function destinationPoint(float $latDeg, float $lonDeg, float $distanceKm, float $bearingDeg): array
    {
        $phi1 = deg2rad($latDeg);
        $lambda1 = deg2rad($lonDeg);
        $beta = deg2rad($bearingDeg);
        $delta = $distanceKm / self::EARTH_RADIUS_KM;

        $sinPhi2 = (sin($phi1) * cos($delta)) + (cos($phi1) * sin($delta) * cos($beta));
        $sinPhi2 = max(-1.0, min(1.0, $sinPhi2));
        $phi2 = asin($sinPhi2);

        $y = sin($beta) * sin($delta) * cos($phi1);
        $x = cos($delta) - (sin($phi1) * sin($phi2));
        $lambda2 = $lambda1 + atan2($y, $x);

        return [rad2deg($phi2), rad2deg($lambda2)];
    }

    /**
     * Menghitung jarak permukaan bumi antara 2 titik koordinat (km) dengan rumus Haversine.
     */
    public function haversineKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $phi1 = deg2rad($lat1);
        $phi2 = deg2rad($lat2);

        $a = (sin($dLat / 2.0) ** 2)
            + (cos($phi1) * cos($phi2) * (sin($dLon / 2.0) ** 2));
        $c = 2.0 * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));

        return self::EARTH_RADIUS_KM * $c;
    }

    /**
     * Menghitung sudut arah kompas awal (0..360 derajat) dari titik 1 menuju titik 2.
     */
    public function initialBearingDeg(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $phi1 = deg2rad($lat1);
        $phi2 = deg2rad($lat2);
        $dLon = deg2rad($lon2 - $lon1);

        $y = sin($dLon) * cos($phi2);
        $x = (cos($phi1) * sin($phi2)) - (sin($phi1) * cos($phi2) * cos($dLon));

        return $this->normalizeBearing(rad2deg(atan2($y, $x)));
    }

    /**
     * Mengubah cincin GeoJSON [[lon, lat], ...] menjadi array datar [lon1, lat1, lon2, lat2, ...]
     * agar 100% kompatibel dengan `hazardLayerManager.js`.
     *
     * @param  array<int, array{0: float, 1: float}>  $ring
     * @return array<int, float>
     */
    public function ringToFlatLonLat(array $ring): array
    {
        $flat = [];
        foreach ($ring as $pt) {
            if (isset($pt[0], $pt[1])) {
                $flat[] = (float) $pt[0];
                $flat[] = (float) $pt[1];
            }
        }

        return $flat;
    }

    private function normalizeBearing(float $deg): float
    {
        $mod = fmod($deg, 360.0);

        return $mod < 0.0 ? $mod + 360.0 : $mod;
    }

    private function angularDifferenceDeg(float $a, float $b): float
    {
        $diff = fmod(($a - $b + 540.0), 360.0) - 180.0;

        return $diff < -180.0 ? $diff + 360.0 : $diff;
    }
}