<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\HazardEvent;
use App\Models\Volcano;
use App\Services\Raksa\EventPresenter;
use App\Services\Raksa\RaksaResponseHelper;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EventController extends Controller
{
    public function __construct(
        private readonly EventPresenter $presenter,
        private readonly RaksaResponseHelper $responder
    ) {}

    /**
     * GET /api/v1/raksa/events?days=7
     */
    public function index(Request $request): JsonResponse
    {
        $days = (int) ($request->validate(['days' => ['sometimes', 'integer', 'between:1,30']])['days'] ?? 7);

        $events = HazardEvent::query()
            ->whereIn('domain', ['volcano_ven', 'volcano_vona', 'earthquake_bmkg', 'earthquake_magma', 'landslide'])
            ->where('official_published_at', '>=', now()->subDays($days))
            ->orderByDesc('official_published_at')
            ->limit(300)
            ->get();

        return $this->responder->json(
            payload: ['items' => $events->map(fn (HazardEvent $event): array => $this->brief($this->presenter->present($event)))->all()],
            freshness: $this->responder->buildDbFreshness(
                $this->parse(HazardEvent::query()->max('synced_at')),
                $events->first()?->official_published_at,
                primarySource: 'MAGMA Indonesia, PVMBG dan BMKG'
            )
        );
    }

    /**
     * Daftar peta cukup ringkasannya; isi lengkap laporan bisa puluhan kilobita dan ada di halaman laporan.
     *
     * @param  array<string, mixed>  $event
     * @return array<string, mixed>
     */
    private function brief(array $event): array
    {
        unset($event['photos']);

        return [...$event, 'summary' => $event['summary'] !== null ? Str::limit($event['summary'], 280) : null];
    }

    /**
     * GET /api/v1/raksa/volcanoes
     * Termasuk gunung yang tingkatnya belum diketahui (activity_level null).
     */
    public function volcanoes(): JsonResponse
    {
        $volcanoes = Volcano::query()->orderBy('name')->get();

        return $this->responder->json(
            payload: ['items' => $volcanoes->map(static fn (Volcano $v): array => [
                'code' => $v->code,
                'name' => $v->name,
                'regency' => $v->regency,
                'province' => $v->province,
                'lat' => $v->lat,
                'lon' => $v->lon,
                'elevation_m' => $v->elevation_m,
                'activity_level' => $v->activity_level,
                'status_label' => $v->status_label,
                'radius_km' => $v->parsed_radius_km,
                'sectoral_km' => $v->sectoralKm(),
                'url' => route('gunung-api.show', $v->code),
            ])->all()],
            freshness: $this->responder->buildDbFreshness(
                $this->parse($volcanoes->whereNotNull('activity_level')->max('synced_at')),
                $this->parse($volcanoes->max('official_published_at'))
            )
        );
    }

    private function parse(mixed $value): ?Carbon
    {
        return $value !== null ? Carbon::parse($value) : null;
    }
}
