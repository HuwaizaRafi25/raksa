<?php

declare(strict_types=1);

namespace App\Services\Raksa;

use App\Services\Upstream\ResilientUpstreamProxy;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

class RaksaResponseHelper
{
    public function __construct(
        private readonly ResilientUpstreamProxy $proxy
    ) {}

    /**
     * Menyusun blok freshness dari timestamp sinkronisasi database lokal.
     *
     * @return array<string, mixed>
     */
    public function buildDbFreshness(
        ?Carbon $syncedAt,
        ?Carbon $officialPublishedAt = null,
        ?string $staleReason = null,
        string $primarySource = 'MAGMA Indonesia, PVMBG'
    ): array {
        if ($syncedAt === null) {
            $freshness = $this->proxy->buildFreshness(
                syncedAt: now(),
                officialPublishedAt: null,
                stale: true,
                staleReason: $staleReason ?? 'Data belum pernah disinkronkan dari server hulu.',
                primarySource: $primarySource,
                forceExpired: true
            );

            return [...$freshness, 'never_synced' => true];
        }

        return $this->proxy->buildFreshness(
            syncedAt: $syncedAt,
            officialPublishedAt: $officialPublishedAt?->toIso8601String(),
            stale: $staleReason !== null,
            staleReason: $staleReason,
            primarySource: $primarySource
        );
    }

    /**
     * Mengembalikan JsonResponse lengkap dengan header wajib `X-Data-Stale: 0|1`.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $freshness
     */
    public function json(array $payload, array $freshness, int $status = 200): JsonResponse
    {
        $isStale = (bool) ($freshness['stale'] ?? false);

        return response()
            ->json(array_merge(['freshness' => $freshness], $payload), $status)
            ->header('X-Data-Stale', $isStale ? '1' : '0');
    }
}