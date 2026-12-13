<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\External\BmkgWarnings;
use App\Services\Raksa\RaksaResponseHelper;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

class WeatherWarningController extends Controller
{
    /** GET /api/v1/raksa/weather-warnings. Peringatan dini cuaca BMKG yang masih berlaku. */
    public function __invoke(BmkgWarnings $warnings, RaksaResponseHelper $responder): JsonResponse
    {
        $active = $warnings->active();
        if ($active === null) {
            return response()->json(['message' => 'Peringatan cuaca BMKG sedang tidak bisa diambil. Bukan berarti tidak ada peringatan.'], 503);
        }

        return $responder->json(
            payload: ['items' => $active['items'], 'unread' => $active['unread'], 'source_label' => 'BMKG', 'source_url' => 'https://www.bmkg.go.id/cuaca/peringatan-dini-cuaca'],
            freshness: $responder->buildDbFreshness(Carbon::parse($active['fetched_at']), primarySource: 'BMKG')
        );
    }
}
