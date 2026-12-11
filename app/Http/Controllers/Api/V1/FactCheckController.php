<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\HazardEvent;
use App\Services\Magma\MagmaClient;
use App\Services\Raksa\RaksaResponseHelper;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

class FactCheckController extends Controller
{
    public function __construct(
        private readonly MagmaClient $magma,
        private readonly RaksaResponseHelper $responder
    ) {}

    /**
     * GET /api/v1/raksa/fact-check
     */
    public function index(): JsonResponse
    {
        $releases = HazardEvent::query()
            ->where('domain', 'press_release')
            ->orderByDesc('is_hoax_clarification')
            ->orderByDesc('official_published_at')
            ->limit(25)
            ->get();

        $items = $releases->map(static function (HazardEvent $pr): array {
            $raw = is_array($pr->raw_payload) ? $pr->raw_payload : [];

            return [
                'id' => (string) $pr->id,
                'external_id' => $pr->external_id,
                'route' => $raw['route'] ?? null,
                'title' => $pr->title,
                'letter_number' => $pr->severity_code,
                'is_hoax' => (bool) $pr->is_hoax_clarification,
                'tags' => is_array($raw['tags'] ?? null) ? $raw['tags'] : [],
                'volcano_code' => $pr->volcano_code,
                'official_published_at' => $pr->official_published_at?->timezone('Asia/Jakarta')->toIso8601String(),
                'thumbnail_url' => $pr->photo_url,
                'detail_url' => $pr->source_url,
                'summary_plain' => $pr->summary_text ? mb_strimwidth($pr->summary_text, 0, 420, '...') : null,
                'content_sanitized' => $raw['content_sanitized'] ?? null,
            ];
        })->values()->all();

        // Sampel kamera CCTV/IRCAM/Thermal resmi untuk verifikasi visual anti-hoaks
        $sampleCameras = [];
        $visRes = $this->magma->getVolcanoVisual(null, 0, 8);
        $camList = $visRes['data']['data']['data'] ?? [];
        if ($visRes['ok'] && is_array($camList)) {
            foreach ($camList as $cam) {
                if (! is_array($cam)) {
                    continue;
                }
                $capturedAt = null;
                if (! empty($cam['captured_at']) && is_string($cam['captured_at'])) {
                    try {
                        $capturedAt = Carbon::parse($cam['captured_at'])->timezone('Asia/Jakarta');
                    } catch (\Throwable) {
                        $capturedAt = null;
                    }
                }
                $urls = is_array($cam['urls'] ?? null) ? $cam['urls'] : [];

                $sampleCameras[] = [
                    'id' => (string) ($cam['id'] ?? ''),
                    'volcano_code' => (string) ($cam['volcano_code'] ?? ''),
                    'volcano_name' => (string) ($cam['volcano_name'] ?? ''),
                    'station' => (string) ($cam['station'] ?? ''),
                    'sensor' => (string) ($cam['sensor'] ?? 'CCTV'),
                    'captured_at' => $capturedAt?->toIso8601String(),
                    'is_camera_stale' => $capturedAt === null || $capturedAt->lt(now()->subHours(2)),
                    'image_url' => $urls[0] ?? null,
                ];
            }
        }

        $syncedAt = $releases->max('synced_at');
        $publishedAt = $releases->max('official_published_at');

        return $this->responder->json(
            payload: [
                'items' => $items,
                'sample_cameras' => $sampleCameras,
            ],
            freshness: $this->responder->buildDbFreshness(
                $syncedAt ? Carbon::parse($syncedAt) : null,
                $publishedAt ? Carbon::parse($publishedAt) : null
            )
        );
    }
}