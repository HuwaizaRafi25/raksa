<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ExplainRequest;
use App\Models\HazardEvent;
use App\Models\Volcano;
use App\Services\Raksa\GroundedExplainerService;
use App\Services\Raksa\RaksaResponseHelper;
use Illuminate\Http\JsonResponse;

class ExplainController extends Controller
{
    public function __construct(
        private readonly GroundedExplainerService $explainer,
        private readonly RaksaResponseHelper $responder
    ) {}

    /**
     * POST /api/v1/raksa/explain
     */
    public function explain(ExplainRequest $request): JsonResponse
    {
        $domain = (string) $request->validated('domain');
        $id = trim((string) $request->validated('id'));
        $audience = (string) ($request->validated('audience') ?? 'citizen');

        if (in_array($domain, ['volcano', 'volcano_var'], true)) {
            $volcano = Volcano::find(strtoupper($id));
            if (! $volcano) {
                return response()->json(['message' => 'Data gunung api tidak ditemukan.'], 404);
            }

            $var = is_array($volcano->latest_var_json) ? $volcano->latest_var_json : [];
            $visual = (string) ($var['visual']['deskripsi'] ?? '');
            $clima = (string) ($var['klimatologi']['deskripsi'] ?? '');
            $gempa = implode('; ', is_array($var['seismicity_raw'] ?? null) ? $var['seismicity_raw'] : []);
            $sourceText = trim(implode(' ', array_filter([$visual, $clima, $gempa])));

            $result = $this->explainer->explain(
                title: "Gunung {$volcano->name} ({$volcano->province})",
                officialStatus: $volcano->status_label,
                sourceText: $sourceText !== '' ? $sourceText : "Pemantauan aktivitas Gunung {$volcano->name}.",
                recommendationText: $var['recommendation_verbatim'] ?? null,
                audience: $audience,
                officialSource: (string) config('raksa.attribution.primary_source')
            );

            return $this->responder->json(
                payload: $result,
                freshness: $this->responder->buildDbFreshness($volcano->synced_at, $volcano->official_published_at)
            );
        }

        $event = HazardEvent::query()
            ->where('domain', $domain)
            ->where(function ($q) use ($id): void {
                $q->where('id', $id)->orWhere('external_id', $id);
            })
            ->first();

        if (! $event) {
            return response()->json(['message' => 'Data kejadian bencana tidak ditemukan.'], 404);
        }

        $result = $this->explainer->explain(
            title: $event->title,
            officialStatus: $event->severity_code,
            sourceText: mb_substr(strip_tags((string) ($event->summary_text ?? $event->title)), 0, 6000),
            recommendationText: $event->recommendation_text !== null ? mb_substr(strip_tags($event->recommendation_text), 0, 4000) : null,
            audience: $audience,
            officialSource: $event->source_label
        );

        return $this->responder->json(
            payload: $result,
            freshness: $this->responder->buildDbFreshness($event->synced_at, $event->official_published_at, primarySource: $event->source_label)
        );
    }
}