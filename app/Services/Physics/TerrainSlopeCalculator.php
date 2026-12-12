<?php

declare(strict_types=1);

namespace App\Services\Physics;

class TerrainSlopeCalculator
{
    /**
     * Jarak total Utara-Selatan dan Timur-Barat (2 x 500 meter = 1000 meter) sesuai Bab 7.3.
     */
    private const SPAN_METERS = 1000.0;

    /**
     * Menghitung elevasi pusat dan kemiringan lereng (derajat) dari 5 titik elevasi Open-Meteo:
     * indeks [0] = pusat, [1] = Utara, [2] = Selatan, [3] = Timur, [4] = Barat.
     *
     * @param  array<int, mixed>  $elevations
     * @return array{elevation_m: int, slope_deg: float, slope_class: string}|null
     */
    public function calculateFromFivePoints(array $elevations): ?array
    {
        if (count($elevations) < 5) {
            return null;
        }

        for ($i = 0; $i < 5; $i++) {
            if (! is_numeric($elevations[$i])) {
                return null;
            }
        }

        $z0 = (float) $elevations[0];
        $zN = (float) $elevations[1];
        $zS = (float) $elevations[2];
        $zE = (float) $elevations[3];
        $zW = (float) $elevations[4];

        $dzDy = ($zN - $zS) / self::SPAN_METERS;
        $dzDx = ($zE - $zW) / self::SPAN_METERS;

        $gradient = sqrt(($dzDx ** 2) + ($dzDy ** 2));
        $slopeDeg = rad2deg(atan($gradient));

        return [
            'elevation_m' => (int) round($z0),
            'slope_deg' => round($slopeDeg, 2),
            'slope_class' => $this->classifySlope($slopeDeg),
        ];
    }

    public function classifySlope(float $slopeDeg): string
    {
        return match (true) {
            $slopeDeg >= 30.0 => 'Curam/Terjal',
            $slopeDeg >= 15.0 => 'Agak Curam',
            $slopeDeg >= 5.0 => 'Landai',
            default => 'Datar',
        };
    }

    /**
     * Menghitung jarak hiposenter (3D) dan estimasi jeda gelombang S - P (detik)
     * menggunakan kecepatan rata-rata kerak bumi vP = 6.0 km/s dan vS = 3.5 km/s.
     *
     * @return array{surface_distance_km: float, hypocenter_km: float, sp_lead_time_sec: float}
     */
    public function estimateSeismicArrival(float $surfaceDistanceKm, float $depthKm): array
    {
        $safeSurface = max(0.0, $surfaceDistanceKm);
        $safeDepth = max(0.0, $depthKm);
        $hypocenterKm = sqrt(($safeSurface ** 2) + ($safeDepth ** 2));

        // Selisih waktu tiba gelombang S (merusak) setelah gelombang P (awal)
        $spSeconds = $hypocenterKm * ((1.0 / 3.5) - (1.0 / 6.0));

        return [
            'surface_distance_km' => round($safeSurface, 1),
            'hypocenter_km' => round($hypocenterKm, 1),
            'sp_lead_time_sec' => round($spSeconds, 1),
        ];
    }
}