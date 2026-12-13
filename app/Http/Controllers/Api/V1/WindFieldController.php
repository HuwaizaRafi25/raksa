<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Upstream\ResilientUpstreamProxy;
use Illuminate\Http\JsonResponse;

class WindFieldController extends Controller
{
    /** Lebih luas dari Indonesia, supaya layar lebar dan peta miring tetap terisi sampai tepi. */
    private const WEST = 74;

    private const NORTH = 26;

    private const STEP = 4;

    private const COLUMNS = 24;

    private const ROWS = 15;

    /** Satu pengambilan memuat beberapa jam: 360 titik dihitung 360 panggilan dari jatah harian Open-Meteo. */
    private const HOURS = 4;

    /** Nama di RAKSA => akhiran nama peubah Open-Meteo. */
    private const LEVELS = ['10m' => '10m', '1500m' => '850hPa', '5800m' => '500hPa', '10800m' => '250hPa'];

    public function __construct(
        private readonly ResilientUpstreamProxy $proxy
    ) {}

    /**
     * GET /api/v1/raksa/wind-field
     * Prakiraan angin jam ini di kisi 4 derajat, dari Samudra Hindia sampai Pasifik, untuk digambar di peta.
     */
    public function show(): JsonResponse
    {
        $lats = [];
        $lons = [];
        for ($row = 0; $row < self::ROWS; $row++) {
            for ($column = 0; $column < self::COLUMNS; $column++) {
                $lats[] = self::NORTH - $row * self::STEP;
                $lons[] = self::WEST + $column * self::STEP;
            }
        }

        $fields = [];
        foreach (self::LEVELS as $suffix) {
            array_push($fields, "wind_speed_{$suffix}", "wind_direction_{$suffix}");
        }

        $res = $this->proxy->fetch(
            cacheKey: 'wind-field:v2',
            url: (string) config('raksa.external.open_meteo_forecast_url'),
            query: [
                'latitude' => implode(',', $lats), 'longitude' => implode(',', $lons), 'hourly' => implode(',', $fields),
                'forecast_hours' => self::HOURS, 'timezone' => 'UTC', 'wind_speed_unit' => 'ms',
            ],
            ttlSeconds: (self::HOURS - 1) * 3600,
            requiresMagmaAuth: false,
            primarySource: 'Open-Meteo (CC BY 4.0)'
        );

        $points = is_array($res['data']) && array_is_list($res['data']) ? $res['data'] : [];
        if (! $res['ok'] || count($points) !== self::ROWS * self::COLUMNS) {
            return response()->json(['message' => 'Prakiraan angin sedang tidak tersedia.'], 503);
        }

        $times = $points[0]['hourly']['time'] ?? [];
        $hour = array_search(now()->utc()->startOfHour()->format('Y-m-d\TH:i'), $times, true);
        // Simpanan lama tidak boleh tampil sebagai angin sekarang.
        if ($hour === false) {
            return response()->json(['message' => 'Prakiraan angin terbaru sedang tidak tersedia.'], 503);
        }

        $levels = [];
        foreach (self::LEVELS as $name => $suffix) {
            foreach ($points as $point) {
                $speed = $point['hourly']["wind_speed_{$suffix}"][$hour] ?? null;
                $from = $point['hourly']["wind_direction_{$suffix}"][$hour] ?? null;
                $known = is_numeric($speed) && is_numeric($from);
                // Arah angin menyebut asalnya; vektor menunjuk ke tujuannya.
                $levels[$name]['u'][] = $known ? round(-(float) $speed * sin(deg2rad((float) $from)), 2) : null;
                $levels[$name]['v'][] = $known ? round(-(float) $speed * cos(deg2rad((float) $from)), 2) : null;
            }
        }

        return response()->json([
            'grid' => ['west' => self::WEST, 'north' => self::NORTH, 'step' => self::STEP, 'columns' => self::COLUMNS, 'rows' => self::ROWS, 'levels' => $levels],
            'time' => $times[$hour] . ':00Z',
            'source_label' => 'Open-Meteo (CC BY 4.0)',
        ]);
    }
}
