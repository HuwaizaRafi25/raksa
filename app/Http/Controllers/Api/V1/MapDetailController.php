<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\HazardEvent;
use App\Models\Volcano;
use App\Services\Raksa\EventPresenter;
use App\Services\Raksa\RaksaResponseHelper;
use App\Services\Raksa\VolcanoFacts;
use App\Services\Raksa\WeatherSnapshotService;
use Illuminate\Http\JsonResponse;

/** Isi kartu ringkas di samping peta. Hanya membaca arsip RAKSA, tidak memanggil MAGMA. */
class MapDetailController extends Controller
{
    public function __construct(
        private readonly EventPresenter $presenter,
        private readonly RaksaResponseHelper $responder
    ) {}

    /** GET /api/v1/raksa/volcanoes/{code}/summary */
    public function volcano(string $code, VolcanoFacts $facts, WeatherSnapshotService $weather): JsonResponse
    {
        $volcano = Volcano::query()->findOrFail(strtoupper($code));
        $var = is_array($volcano->latest_var_json) ? $volcano->latest_var_json : [];
        $air = $volcano->lat !== null ? $weather->storedOrRefresh("volcano:{$volcano->code}", $volcano->lat, $volcano->lon, wait: false) : null;

        return $this->responder->json(
            payload: [
                'advice' => array_slice($this->presenter->points($var['recommendation_verbatim'] ?? null), 0, 3),
                'visual' => $this->presenter->plain($var['visual']['deskripsi'] ?? null),
                'tremors' => $facts->tremors($volcano),
                'sections' => array_values(array_filter([
                    ['title' => 'Aktivitas', 'rows' => $facts->activity($volcano), 'source' => 'MAGMA Indonesia, PVMBG'],
                    ['title' => 'Tentang gunung', 'rows' => $facts->identity($volcano), 'source' => null],
                    ['title' => 'Di sekitarnya', 'rows' => $facts->surroundings($volcano), 'source' => 'PVMBG dan BMKG'],
                    $air === null ? null : ['title' => 'Cuaca di kawah', 'rows' => [
                        'Angin' => number_format((float) $air->wind_speed_kmh, 0, ',', '.') . ' km/jam dari ' . $this->compass((int) $air->wind_from_deg),
                        'Hujan 24 jam' => number_format((float) $air->rain_24h_mm, 1, ',', '.') . ' mm',
                    ], 'source' => 'Open-Meteo, ' . $air->fetched_at->timezone('Asia/Jakarta')->format('H.i') . ' WIB'],
                ], static fn (?array $section): bool => $section !== null && $section['rows'] !== [])),
            ],
            freshness: $this->responder->buildDbFreshness($volcano->synced_at, $volcano->official_published_at)
        );
    }

    /** GET /api/v1/raksa/events/{id} */
    public function event(string $id): JsonResponse
    {
        $event = HazardEvent::query()->findOrFail($id);
        $shown = $this->presenter->present($event);

        return $this->responder->json(
            payload: [
                'advice' => array_slice($this->presenter->points($event->recommendation_text), 0, 3),
                // Ringkasan gempa hanya mengulang angka di bawahnya.
                'visual' => $shown['type'] !== 'gempa' && $shown['summary'] !== null ? mb_strimwidth($shown['summary'], 0, 400, '…') : null,
                'photo' => $shown['photos'][0] ?? (str_starts_with((string) $shown['photo_url'], 'https://') ? $shown['photo_url'] : null),
                'sections' => [['title' => 'Data laporan', 'rows' => $this->presenter->details($event), 'source' => $shown['source_label']]],
            ],
            freshness: $this->responder->buildDbFreshness($event->synced_at, $event->official_published_at, primarySource: 'MAGMA Indonesia, PVMBG dan BMKG')
        );
    }

    private function compass(int $degrees): string
    {
        return ['utara', 'timur laut', 'timur', 'tenggara', 'selatan', 'barat daya', 'barat', 'barat laut'][(int) round($degrees / 45) % 8];
    }
}
