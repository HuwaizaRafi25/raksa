<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Raksa\RaksaResponseHelper;
use App\Services\Upstream\ResilientUpstreamProxy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WindProfileController extends Controller
{
    private const LEVELS = [925, 850, 700, 600, 500, 400, 300, 250, 200, 150];

    public function __construct(
        private readonly ResilientUpstreamProxy $proxy,
        private readonly RaksaResponseHelper $responder
    ) {}

    /**
     * GET /api/v1/raksa/wind-profile?lat=..&lon=..
     * Prakiraan angin 25 jam per ketinggian (Open-Meteo) untuk simulasi sebaran abu.
     */
    public function show(Request $request): JsonResponse
    {
        $input = $request->validate([
            'lat' => ['required', 'numeric', 'between:-11.5,6.5'],
            'lon' => ['required', 'numeric', 'between:94.5,141.5'],
        ]);
        $lat = round((float) $input['lat'], 1);
        $lon = round((float) $input['lon'], 1);

        $fields = [];
        foreach (self::LEVELS as $hpa) {
            array_push($fields, "wind_speed_{$hpa}hPa", "wind_direction_{$hpa}hPa", "geopotential_height_{$hpa}hPa");
        }

        $res = $this->proxy->fetch(
            cacheKey: "wind-profile:{$lat},{$lon}",
            url: (string) config('raksa.external.open_meteo_forecast_url'),
            query: ['latitude' => $lat, 'longitude' => $lon, 'hourly' => implode(',', $fields), 'forecast_hours' => 25, 'timezone' => 'UTC'],
            ttlSeconds: 900,
            requiresMagmaAuth: false,
            primarySource: 'Open-Meteo (CC BY 4.0)'
        );

        $hourly = is_array($res['data']['hourly'] ?? null) ? $res['data']['hourly'] : null;
        if (! $res['ok'] || $hourly === null) {
            return response()->json(['message' => 'Prakiraan angin sedang tidak tersedia.'], 503);
        }

        $hours = [];
        foreach ($hourly['time'] ?? [] as $i => $time) {
            $layers = [];
            foreach (self::LEVELS as $hpa) {
                $height = $hourly["geopotential_height_{$hpa}hPa"][$i] ?? null;
                $speed = $hourly["wind_speed_{$hpa}hPa"][$i] ?? null;
                $from = $hourly["wind_direction_{$hpa}hPa"][$i] ?? null;
                if (is_numeric($height) && is_numeric($speed) && is_numeric($from)) {
                    $layers[] = ['height_m' => (int) $height, 'speed_kmh' => (float) $speed, 'from_deg' => (int) $from];
                }
            }
            if ($layers !== []) {
                $hours[] = ['time' => "{$time}:00Z", 'layers' => $layers];
            }
        }

        return $this->responder->json(payload: ['lat' => $lat, 'lon' => $lon, 'hours' => $hours], freshness: $res['freshness']);
    }
}
