<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\AskRequest;
use App\Models\HazardEvent;
use App\Services\Raksa\ChatResponder;
use App\Services\Raksa\RaksaResponseHelper;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

class AskController extends Controller
{
    /** POST /api/v1/raksa/ask. Pertanyaan tidak disimpan dan tidak dicatat di log. */
    public function __invoke(AskRequest $request, ChatResponder $chat, RaksaResponseHelper $responder): JsonResponse
    {
        $syncedAt = HazardEvent::query()->max('synced_at');

        return $responder->json(
            payload: $chat->reply(trim($request->validated('question')), $request->validated('context') ?? []),
            freshness: $responder->buildDbFreshness($syncedAt !== null ? Carbon::parse($syncedAt) : null, primarySource: 'MAGMA Indonesia, PVMBG dan BMKG')
        );
    }
}
