<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Magma\MagmaClient;
use App\Services\Raksa\ZoneLevel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NearbyHazardController extends Controller
{
    private const SIZE = 7;

    public function __construct(
        private readonly MagmaClient $magma
    ) {}

    /**
     * GET /api/v1/raksa/nearby-hazards?lat=..&lon=..&radius_km=6
     * Contoh 7x7 titik dari peta kerawanan resmi di sekitar lokasi. Ini contoh titik, bukan batas zona.
     */
    public function show(Request $request): JsonResponse
    {
        $input = $request->validate([
            'lat' => ['required', 'numeric', 'between:-11.5,6.5'],
            'lon' => ['required', 'numeric', 'between:94.5,141.5'],
            'radius_km' => ['sometimes', 'integer', 'in:3,6,12'],
        ]);

        // Pusat dibulatkan supaya warga satu kampung memakai hasil yang sama dan tidak membebani server PVMBG.
        $lat = round((float) $input['lat'], 2);
        $lon = round((float) $input['lon'], 2);
        $radiusKm = (int) ($input['radius_km'] ?? 6);
        $stepLat = ($radiusKm * 2 / (self::SIZE - 1)) / 110.574;
        $stepLon = ($radiusKm * 2 / (self::SIZE - 1)) / (111.32 * cos(deg2rad($lat)));
        $half = intdiv(self::SIZE, 2);

        $points = [];
        for ($row = -$half; $row <= $half; $row++) {
            for ($col = -$half; $col <= $half; $col++) {
                $points[] = [
                    'lat' => max(-11.5, min(6.5, round($lat + $row * $stepLat, 3))),
                    'lon' => max(94.5, min(141.5, round($lon + $col * $stepLon, 3))),
                ];
            }
        }

        $zones = $this->magma->getMyLocations($points);
        $cells = [];
        foreach ($points as $i => $point) {
            $cells[] = [...$point, 'available' => $zones[$i] !== null, 'levels' => ZoneLevel::all($zones[$i] ?? [])];
        }

        return response()->json([
            'center' => ['lat' => $lat, 'lon' => $lon],
            'radius_km' => $radiusKm,
            'step_lat' => $stepLat,
            'step_lon' => $stepLon,
            'items' => $cells,
            'missing' => count(array_filter($zones, static fn (mixed $zone): bool => $zone === null)),
            'source_label' => config('raksa.attribution.primary_source'),
            'note' => 'Contoh titik dari peta kerawanan resmi PVMBG. Batas zona yang tepat ada di peta PVMBG.',
        ]);
    }
}
