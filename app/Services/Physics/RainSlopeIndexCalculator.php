<?php

declare(strict_types=1);

namespace App\Services\Physics;

class RainSlopeIndexCalculator
{
    private const DISCLAIMER = 'Analisis Pendukung Lokal RAKSA — Bukan Status Resmi PVMBG';

    /**
     * Menghitung Indeks Kewaspadaan Hujan-Lereng skala 1..5 (Bab 7.2).
     *
     * @return array{
     *     score_1_to_5: int,
     *     label: string,
     *     raw_score: float,
     *     factors: array{geology_ng: float, rain_np: float, slope_ns: float},
     *     rain_1h_mm: float,
     *     rain_24h_mm: float,
     *     slope_deg: float|null,
     *     should_trigger_alarm: bool,
     *     disclaimer: string
     * }
     */
    public function calculate(
        ?string $zkgtLevel,
        ?int $volcanoKrbIndga,
        bool $hasVolcanoAdvisory,
        ?int $nearestVolcanoLevel,
        ?float $nearestVolcanoDistanceKm,
        float $rain1hMm,
        float $rain24hMm,
        ?float $slopeDeg
    ): array {
        $ng = $this->normalizeGeology(
            zkgtLevel: $zkgtLevel,
            volcanoKrbIndga: $volcanoKrbIndga,
            hasVolcanoAdvisory: $hasVolcanoAdvisory,
            nearestVolcanoLevel: $nearestVolcanoLevel,
            nearestVolcanoDistanceKm: $nearestVolcanoDistanceKm
        );

        $safeRain1h = max(0.0, $rain1hMm);
        $safeRain24h = max(0.0, $rain24hMm);
        $np = $this->normalizeRainfall($safeRain1h, $safeRain24h);
        $ns = $this->normalizeSlope($slopeDeg);

        $rawScore = (0.40 * $ng) + (0.40 * $np) + (0.20 * $ns);
        [$score, $label] = $this->mapScoreAndLabel($rawScore);

        // Aturan anti-alarm palsu Bab 7.2: hanya picu alarm jika Skor >= 4 DAN hujan benar-benar lebat
        $shouldTriggerAlarm = $score >= 4 && ($safeRain1h >= 10.0 || $safeRain24h >= 50.0);

        return [
            'score_1_to_5' => $score,
            'label' => $label,
            'raw_score' => round($rawScore, 3),
            'factors' => [
                'geology_ng' => $ng,
                'rain_np' => $np,
                'slope_ns' => $ns,
            ],
            'rain_1h_mm' => round($safeRain1h, 2),
            'rain_24h_mm' => round($safeRain24h, 2),
            'slope_deg' => $slopeDeg !== null ? round($slopeDeg, 2) : null,
            'should_trigger_alarm' => $shouldTriggerAlarm,
            'disclaimer' => self::DISCLAIMER,
        ];
    }

    /**
     * Normalisasi faktor geologi N_G (bobot 40%) sesuai tabel Bab 7.2.
     */
    private function normalizeGeology(
        ?string $zkgtLevel,
        ?int $volcanoKrbIndga,
        bool $hasVolcanoAdvisory,
        ?int $nearestVolcanoLevel,
        ?float $nearestVolcanoDistanceKm
    ): float {
        $zkgt = mb_strtolower(trim((string) $zkgtLevel));

        // 1.0 (Sangat Tinggi): ZKGT Tinggi ATAU KRB III ATAU Gunung Level III-IV (<= 15 km)
        $isNearHighAlertVolcano = $nearestVolcanoLevel !== null
            && $nearestVolcanoLevel >= 3
            && $nearestVolcanoDistanceKm !== null
            && $nearestVolcanoDistanceKm <= 15.0;

        if ($zkgt === 'tinggi' || $volcanoKrbIndga === 3 || $isNearHighAlertVolcano) {
            return 1.0;
        }

        // 0.70 (Tinggi): ZKGT Menengah ATAU KRB I/II ATAU volcano_advisory (Pemodelan Lahar)
        if ($zkgt === 'menengah' || in_array($volcanoKrbIndga, [1, 2], true) || $hasVolcanoAdvisory) {
            return 0.70;
        }

        // 0.35 (Sedang): ZKGT Rendah ATAU Gunung Level II (> 10 km atau sekitar gunung)
        if ($zkgt === 'rendah' || ($nearestVolcanoLevel !== null && $nearestVolcanoLevel === 2)) {
            return 0.35;
        }

        // 0.0 (Rendah): Luar zona / ZKGT Sangat Rendah & Gunung Level I
        return 0.0;
    }

    /**
     * Normalisasi curah hujan aktual N_P (bobot 40%) sesuai tabel Bab 7.2.
     */
    private function normalizeRainfall(float $rain1hMm, float $rain24hMm): float
    {
        if ($rain1hMm >= 15.0 || $rain24hMm >= 70.0) {
            return 1.0;
        }

        if ($rain1hMm >= 5.0 || $rain24hMm >= 30.0) {
            return 0.70;
        }

        if ($rain1hMm >= 1.0 || $rain24hMm >= 10.0) {
            return 0.35;
        }

        return 0.0;
    }

    /**
     * Normalisasi kemiringan lereng N_S (bobot 20%) sesuai tabel Bab 7.2.
     */
    private function normalizeSlope(?float $slopeDeg): float
    {
        if ($slopeDeg === null || $slopeDeg < 5.0) {
            return 0.0;
        }

        if ($slopeDeg >= 30.0) {
            return 1.0;
        }

        if ($slopeDeg >= 15.0) {
            return 0.70;
        }

        return 0.35;
    }

    /**
     * @return array{0: int, 1: string}
     */
    private function mapScoreAndLabel(float $rawScore): array
    {
        return match (true) {
            $rawScore >= 0.80 => [5, 'Kewaspadaan Kritis Lokal'],
            $rawScore >= 0.60 => [4, 'Siaga Lahar/Longsor'],
            $rawScore >= 0.40 => [3, 'Waspada Cuaca-Lereng'],
            $rawScore >= 0.20 => [2, 'Perhatian'],
            default => [1, 'Normal'],
        };
    }
}