<?php

declare(strict_types=1);

namespace App\Services\Magma;

use App\Services\Upstream\ResilientUpstreamProxy;

class MagmaClient
{
    public function __construct(
        private readonly ResilientUpstreamProxy $proxy
    ) {}

    private function baseUrl(): string
    {
        return rtrim((string) config('raksa.magma.base_url'), '/');
    }

    /** @return array{ok: bool, data: mixed, freshness: array<string, mixed>, http_status: int|null} */
    public function getVolcanoList(): array
    {
        return $this->proxy->fetch(
            cacheKey: 'magma:volcano:list',
            url: "{$this->baseUrl()}/api/v2/volcano/list",
            ttlSeconds: 1800, // 30 menit
            requiresMagmaAuth: true,
        );
    }

    /** @return array{ok: bool, data: mixed, freshness: array<string, mixed>, http_status: int|null} */
    public function getVolcanoVarLatest(): array
    {
        return $this->proxy->fetch(
            cacheKey: 'magma:volcano:var',
            url: "{$this->baseUrl()}/api/v2/volcano/var",
            ttlSeconds: 300, // 5 menit
            requiresMagmaAuth: true,
        );
    }

    /** @return array{ok: bool, data: mixed, freshness: array<string, mixed>, http_status: int|null} */
    public function getVolcanoVen(int $page = 1): array
    {
        return $this->proxy->fetch(
            cacheKey: "magma:volcano:ven:p{$page}",
            url: "{$this->baseUrl()}/api/v2/volcano/ven",
            query: ['page' => max(1, $page)],
            ttlSeconds: 180, // 3 menit
            requiresMagmaAuth: true,
        );
    }

    /** @return array{ok: bool, data: mixed, freshness: array<string, mixed>, http_status: int|null} */
    public function getVolcanoVona(int $page = 1): array
    {
        return $this->proxy->fetch(
            cacheKey: "magma:volcano:vona:p{$page}",
            url: "{$this->baseUrl()}/api/v2/volcano/vona",
            query: ['page' => max(1, $page)],
            ttlSeconds: 180, // 3 menit
            requiresMagmaAuth: true,
        );
    }

    /** @return array{ok: bool, data: mixed, freshness: array<string, mixed>, http_status: int|null} */
    public function getGroundMovements(int $page = 1): array
    {
        return $this->proxy->fetch(
            cacheKey: "magma:ground-movement:p{$page}",
            url: "{$this->baseUrl()}/api/v2/ground-movement",
            query: ['page' => max(1, $page)],
            ttlSeconds: 900, // 15 menit
            requiresMagmaAuth: true,
        );
    }

    /** @return array{ok: bool, data: mixed, freshness: array<string, mixed>, http_status: int|null} */
    public function getGroundMovementDetail(string $id): array
    {
        return $this->proxy->fetch(
            cacheKey: "magma:ground-movement:detail:{$id}",
            url: "{$this->baseUrl()}/api/v2/ground-movement/" . urlencode($id),
            ttlSeconds: 21600, // 6 jam (on-demand)
            requiresMagmaAuth: true,
        );
    }

    /** @return array{ok: bool, data: mixed, freshness: array<string, mixed>, http_status: int|null} */
    public function getEarthquakeTsunami(int $page = 1): array
    {
        return $this->proxy->fetch(
            cacheKey: "magma:earthquake-tsunami:p{$page}",
            url: "{$this->baseUrl()}/api/v2/earthquake-tsunami",
            query: ['page' => max(1, $page)],
            ttlSeconds: 600, // 10 menit
            requiresMagmaAuth: true,
        );
    }

    /** @return array{ok: bool, data: mixed, freshness: array<string, mixed>, http_status: int|null} */
    public function getEarthquakeTsunamiDetail(string $id): array
    {
        return $this->proxy->fetch(
            cacheKey: "magma:earthquake-tsunami:detail:{$id}",
            url: "{$this->baseUrl()}/api/v2/earthquake-tsunami/" . urlencode($id),
            ttlSeconds: 21600, // 6 jam (on-demand)
            requiresMagmaAuth: true,
        );
    }

    /** @return array{ok: bool, data: mixed, freshness: array<string, mixed>, http_status: int|null} */
    public function getPressReleases(int $page = 1, int $limit = 20): array
    {
        return $this->proxy->fetch(
            cacheKey: "magma:press-release:p{$page}:l{$limit}",
            url: "{$this->baseUrl()}/api/v2/press-release",
            query: [
                'page' => max(1, $page),
                'limit' => min(100, max(1, $limit)),
            ],
            ttlSeconds: 1800, // 30 menit
            requiresMagmaAuth: true,
        );
    }

    /** @return array{ok: bool, data: mixed, freshness: array<string, mixed>, http_status: int|null} */
    public function getPressReleaseDetail(string $route): array
    {
        return $this->proxy->fetch(
            cacheKey: 'magma:press-release:detail:' . md5($route),
            url: "{$this->baseUrl()}/api/v2/press-release/" . rawurlencode($route),
            ttlSeconds: 21600, // 6 jam (on-demand)
            requiresMagmaAuth: true,
        );
    }

    /**
     * Kamera CCTV/IRCAM/THERMAL gunung api.
     * QUIRK Bab 3.2: Pagination visual dimulai dari page=0!
     *
     * @return array{ok: bool, data: mixed, freshness: array<string, mixed>, http_status: int|null}
     */
    public function getVolcanoVisual(?string $volcanoCode = null, int $page = 0, int $size = 10): array
    {
        $codeKey = $volcanoCode ? strtoupper($volcanoCode) : 'ALL';
        $query = [
            'page' => max(0, $page),
            'size' => min(50, max(1, $size)),
        ];
        if ($volcanoCode) {
            $query['volcano_code'] = strtoupper($volcanoCode);
        }

        return $this->proxy->fetch(
            cacheKey: "magma:visual:{$codeKey}:p{$query['page']}:s{$query['size']}",
            url: "{$this->baseUrl()}/api/v2/volcano/visual",
            query: $query,
            ttlSeconds: 180, // 3 menit (on-demand)
            requiresMagmaAuth: true,
        );
    }

    /**
     * Rekaman seismograf Helicorder.
     * QUIRK Bab 3.2: Pagination helicorder dimulai dari page=0!
     *
     * @return array{ok: bool, data: mixed, freshness: array<string, mixed>, http_status: int|null}
     */
    public function getVolcanoHelicorder(string $volcanoCode, int $page = 0, int $size = 10): array
    {
        $code = strtoupper($volcanoCode);

        return $this->proxy->fetch(
            cacheKey: "magma:helicorder:{$code}:p" . max(0, $page) . ":s{$size}",
            url: "{$this->baseUrl()}/api/v2/volcano/helicorder",
            query: [
                'volcano_code' => $code,
                'page' => max(0, $page),
                'size' => min(50, max(1, $size)),
            ],
            ttlSeconds: 300, // 5 menit (on-demand)
            requiresMagmaAuth: true,
        );
    }

    /**
     * Audit Point-in-Polygon resmi PVMBG (PUBLIK — TANPA BEARER TOKEN).
     * Cache di-bucket per grid 0.001 derajat (~111 m) selama 12 jam.
     * Catatan Kesepakatan Tim #1: API PVMBG memakai parameter `lng` (bukan `lon`).
     *
     * @return array{ok: bool, data: mixed, freshness: array<string, mixed>, http_status: int|null}
     */
    public function getMyLocation(float $lat, float $lon): array
    {
        $gridLat = number_format(round($lat, 3), 3, '.', '');
        $gridLon = number_format(round($lon, 3), 3, '.', '');

        return $this->proxy->fetch(
            cacheKey: "magma:public:my-location:{$gridLat},{$gridLon}",
            url: "{$this->baseUrl()}/api/public/geohazard/my-location",
            query: [
                'lat' => round($lat, 6),
                'lng' => round($lon, 6), // Diterjemahkan ke `lng` sesuai API resmi PVMBG
            ],
            ttlSeconds: 43200, // 12 jam
            requiresMagmaAuth: false,
        );
    }

    /**
     * Feed Atom XML CAP v1.2 (PUBLIK — TANPA BEARER TOKEN).
     *
     * @return array{ok: bool, data: mixed, freshness: array<string, mixed>, http_status: int|null}
     */
    public function getCapFeed(): array
    {
        return $this->proxy->fetch(
            cacheKey: 'magma:public:cap:feed',
            url: "{$this->baseUrl()}/api/public/cap/feed",
            ttlSeconds: 180, // 3 menit
            requiresMagmaAuth: false,
            expectJson: false,
        );
    }

    /**
     * Dokumen CAP XML VEN berisi <polygon> resmi zona bahaya erupsi (PUBLIK).
     *
     * @return array{ok: bool, data: mixed, freshness: array<string, mixed>, http_status: int|null}
     */
    public function getCapVen(string $uuid): array
    {
        return $this->proxy->fetch(
            cacheKey: "magma:public:cap:ven:{$uuid}",
            url: "{$this->baseUrl()}/api/public/cap/ven/" . urlencode($uuid),
            ttlSeconds: 21600, // 6 jam per UUID
            requiresMagmaAuth: false,
            expectJson: false,
        );
    }

    /**
     * Dokumen CAP XML VONA (PUBLIK).
     *
     * @return array{ok: bool, data: mixed, freshness: array<string, mixed>, http_status: int|null}
     */
    public function getCapVona(string $noticeNumber): array
    {
        return $this->proxy->fetch(
            cacheKey: "magma:public:cap:vona:{$noticeNumber}",
            url: "{$this->baseUrl()}/api/public/cap/vona/" . urlencode($noticeNumber),
            ttlSeconds: 21600, // 6 jam
            requiresMagmaAuth: false,
            expectJson: false,
        );
    }
}