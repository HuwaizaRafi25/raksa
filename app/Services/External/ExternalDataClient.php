<?php

declare(strict_types=1);

namespace App\Services\External;

use App\Models\VillageKemendagri;
use App\Services\Upstream\ResilientUpstreamProxy;

class ExternalDataClient
{
    public function __construct(
        private readonly ResilientUpstreamProxy $proxy
    ) {}

    /** @return array{ok: bool, data: mixed, freshness: array<string, mixed>, http_status: int|null} */
    public function getBmkgAutoGempa(): array
    {
        $base = rtrim((string) config('raksa.external.bmkg_tews_base'), '/');

        return $this->proxy->fetch(
            cacheKey: 'bmkg:tews:autogempa',
            url: "{$base}/autogempa.json",
            ttlSeconds: 120, // 2 menit
            requiresMagmaAuth: false,
            primarySource: 'BMKG (data.bmkg.go.id)',
        );
    }

    /** @return array{ok: bool, data: mixed, freshness: array<string, mixed>, http_status: int|null} */
    public function getBmkgGempaTerkini(): array
    {
        $base = rtrim((string) config('raksa.external.bmkg_tews_base'), '/');

        return $this->proxy->fetch(
            cacheKey: 'bmkg:tews:gempaterkini',
            url: "{$base}/gempaterkini.json",
            ttlSeconds: 120,
            requiresMagmaAuth: false,
            primarySource: 'BMKG (data.bmkg.go.id)',
        );
    }

    /** @return array{ok: bool, data: mixed, freshness: array<string, mixed>, http_status: int|null} */
    public function getBmkgGempaDirasakan(): array
    {
        $base = rtrim((string) config('raksa.external.bmkg_tews_base'), '/');

        return $this->proxy->fetch(
            cacheKey: 'bmkg:tews:gempadirasakan',
            url: "{$base}/gempadirasakan.json",
            ttlSeconds: 120,
            requiresMagmaAuth: false,
            primarySource: 'BMKG (data.bmkg.go.id)',
        );
    }

    /**
     * Prakiraan cuaca desa BMKG berdasarkan kode wilayah Kemendagri level 4 (`adm4`).
     *
     * @return array{ok: bool, data: mixed, freshness: array<string, mixed>, http_status: int|null}
     */
    public function getBmkgVillageWeather(string $adm4): array
    {
        return $this->proxy->fetch(
            cacheKey: "bmkg:weather:adm4:{$adm4}",
            url: (string) config('raksa.external.bmkg_weather_url'),
            query: ['adm4' => $adm4],
            ttlSeconds: 1800, // 30 menit
            requiresMagmaAuth: false,
            primarySource: 'BMKG (api.bmkg.go.id)',
        );
    }

    /**
     * Cuaca aktual & histori 24 jam + angin dari Open-Meteo (CC BY 4.0).
     * Di-bucket per grid 0.01 derajat (~1.1 km) selama 30 menit.
     *
     * @return array{ok: bool, data: mixed, freshness: array<string, mixed>, http_status: int|null}
     */
    public function getOpenMeteoWeather(float $lat, float $lon): array
    {
        $gridLat = number_format(round($lat, 2), 2, '.', '');
        $gridLon = number_format(round($lon, 2), 2, '.', '');

        return $this->proxy->fetch(
            cacheKey: "openmeteo:forecast:{$gridLat},{$gridLon}",
            url: (string) config('raksa.external.open_meteo_forecast_url'),
            query: [
                'latitude' => round($lat, 4),
                'longitude' => round($lon, 4),
                'current' => 'precipitation,rain,wind_speed_10m,wind_direction_10m',
                'hourly' => 'precipitation,wind_speed_80m,wind_direction_80m',
                'past_days' => 1,
                'forecast_days' => 1,
                'timezone' => 'Asia/Jakarta',
            ],
            ttlSeconds: 1800, // 30 menit
            requiresMagmaAuth: false,
            primarySource: 'Open-Meteo (CC BY 4.0)',
        );
    }

    /**
     * Mengambil elevasi 5 titik (Pusat, Utara, Selatan, Timur, Barat) dengan jarak d = 0.0045 derajat (~500m)
     * untuk menghitung kemiringan lereng (slope) sesuai Bab 7.3.
     *
     * @return array{ok: bool, data: mixed, freshness: array<string, mixed>, http_status: int|null}
     */
    public function getOpenMeteoElevation5Points(float $lat, float $lon): array
    {
        $d = 0.0045;
        $gridLat = number_format(round($lat, 3), 3, '.', '');
        $gridLon = number_format(round($lon, 3), 3, '.', '');

        $lats = implode(',', [
            round($lat, 5),
            round($lat + $d, 5), // Utara
            round($lat - $d, 5), // Selatan
            round($lat, 5),      // Timur
            round($lat, 5),      // Barat
        ]);

        $lons = implode(',', [
            round($lon, 5),
            round($lon, 5),
            round($lon, 5),
            round($lon + $d, 5), // Timur
            round($lon - $d, 5), // Barat
        ]);

        return $this->proxy->fetch(
            cacheKey: "openmeteo:elev5:{$gridLat},{$gridLon}",
            url: (string) config('raksa.external.open_meteo_elevation_url'),
            query: [
                'latitude' => $lats,
                'longitude' => $lons,
            ],
            ttlSeconds: 2592000, // 30 hari (topografi tidak berubah cepat)
            requiresMagmaAuth: false,
            primarySource: 'Open-Meteo (CC BY 4.0)',
        );
    }

    /**
     * Fallback geocoding via Nominatim OpenStreetMap (Addendum A.5) bila API BMKG sedang gangguan.
     *
     * @return array{ok: bool, data: mixed, freshness: array<string, mixed>, http_status: int|null}
     */
    public function geocodeNominatim(string $query): array
    {
        return $this->proxy->fetch(
            cacheKey: 'nominatim:search:' . md5(mb_strtolower(trim($query))),
            url: (string) config('raksa.external.nominatim_url'),
            query: [
                'format' => 'json',
                'limit' => 1,
                'countrycodes' => 'id',
                'q' => $query,
            ],
            ttlSeconds: 2592000, // 30 hari
            requiresMagmaAuth: false,
            primarySource: 'OpenStreetMap Nominatim (ODbL)',
        );
    }

    /**
     * Menyelesaikan kode desa Kemendagri (`adm4`) menjadi koordinat (lat, lon).
     * Jalur Utama: API Cuaca Desa BMKG (`lokasi.lat`, `lokasi.lon`).
     * Jalur Cadangan (Addendum A.5): Nominatim OSM menggunakan nama kecamatan + kabupaten + provinsi.
     *
     * @return array{lat: float, lon: float, source: string, bmkg_weather: array<string, mixed>|null}|null
     */
    public function resolveVillageCoordinates(VillageKemendagri $village): ?array
    {
        // 1. Jalur Utama: BMKG Prakiraan Cuaca Desa
        $bmkg = $this->getBmkgVillageWeather($village->adm4_code);
        if ($bmkg['ok'] && is_array($bmkg['data'])) {
            $lokasi = $bmkg['data']['lokasi'] ?? ($bmkg['data']['data'][0]['lokasi'] ?? null);
            if (is_array($lokasi) && isset($lokasi['lat'], $lokasi['lon'])) {
                $lat = (float) $lokasi['lat'];
                $lon = (float) $lokasi['lon'];
                if ($this->isInIndonesia($lat, $lon)) {
                    return [
                        'lat' => $lat,
                        'lon' => $lon,
                        'source' => 'bmkg',
                        'bmkg_weather' => $bmkg['data'],
                    ];
                }
            }
        }

        // 2. Jalur Cadangan (Fallback): Nominatim OpenStreetMap
        $queries = [
            "{$village->village_name}, {$village->district_name}, {$village->regency_name}",
            "{$village->district_name}, {$village->regency_name}, {$village->province_name}",
        ];

        foreach ($queries as $q) {
            $nom = $this->geocodeNominatim($q);
            if ($nom['ok'] && is_array($nom['data']) && isset($nom['data'][0]['lat'], $nom['data'][0]['lon'])) {
                $lat = (float) $nom['data'][0]['lat'];
                $lon = (float) $nom['data'][0]['lon'];
                if ($this->isInIndonesia($lat, $lon)) {
                    return [
                        'lat' => $lat,
                        'lon' => $lon,
                        'source' => 'nominatim',
                        'bmkg_weather' => null,
                    ];
                }
            }
        }

        return null;
    }

    private function isInIndonesia(float $lat, float $lon): bool
    {
        return $lat >= -11.5 && $lat <= 6.5 && $lon >= 94.5 && $lon <= 141.5;
    }
}