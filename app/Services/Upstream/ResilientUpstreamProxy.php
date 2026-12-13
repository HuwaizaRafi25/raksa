<?php

namespace App\Services\Upstream;

use App\Services\Magma\MagmaTokenManager;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class ResilientUpstreamProxy
{
    public function __construct(
        private readonly MagmaTokenManager $tokenManager
    ) {}

    /**
     * Mengambil data dari API hulu (MAGMA / BMKG / Open-Meteo) dengan perlindungan:
     * 1. Fresh Cache (kembalikan data langsung jika masih segar)
     * 2. Cooldown 429 (tahan request jika server hulu membatasi rate-limit)
     * 3. Single-Flight Lock (request serentak hanya memicu 1 panggilan ke hulu)
     * 4. Serve-Stale-on-Failure (jika hulu error, sajikan cache lama dengan tanda jujur)
     *
     * @param  array<string, mixed>  $query
     * @return array{ok: bool, data: mixed, freshness: array<string, mixed>, http_status: int|null}
     */
    public function fetch(
        string $cacheKey,
        string $url,
        array $query = [],
        int $ttlSeconds = 300,
        bool $requiresMagmaAuth = true,
        bool $expectJson = true,
        ?callable $extractPublishedAt = null,
        string $primarySource = 'MAGMA Indonesia, PVMBG'
    ): array {
        // Cache dipisah per host, supaya data server tiruan tidak pernah tersaji sebagai data resmi.
        $cacheKey = parse_url($url, PHP_URL_HOST) . ":{$cacheKey}";
        $freshKey = "raksa:fresh:{$cacheKey}";
        $staleKey = "raksa:stale:{$cacheKey}";
        $cooldownKey = "raksa:cooldown:{$cacheKey}";
        $lockKey = "raksa:lock:{$cacheKey}";

        // 1. Jika cache segar masih ada, langsung pakai tanpa menembak API hulu
        $freshEntry = Cache::get($freshKey);
        if (is_array($freshEntry)) {
            return [
                'ok' => true,
                'data' => $freshEntry['data'],
                'freshness' => $this->buildFreshness(
                    syncedAt: Carbon::parse($freshEntry['synced_at']),
                    officialPublishedAt: $freshEntry['official_published_at'] ?? null,
                    stale: false,
                    staleReason: null,
                    primarySource: $primarySource
                ),
                'http_status' => 200,
            ];
        }

        // 2. Cek apakah sedang jeda (cooldown) akibat HTTP 429 sebelumnya
        if (Cache::has($cooldownKey)) {
            return $this->serveStaleOrFail(
                staleKey: $staleKey,
                reason: 'Server hulu sedang dalam masa jeda batas permintaan (HTTP 429 cooldown).',
                primarySource: $primarySource,
                httpStatus: 429
            );
        }

        // 3. Single-Flight Cache Lock: hanya 1 proses yang boleh mengambil data ke hulu bersamaan
        $lock = Cache::lock($lockKey, 20);
        $lockAcquired = false;

        try {
            $lockAcquired = $lock->block(5);

            // Cek ulang cache segar jika proses sebelumnya baru selesai mengisi
            $rechecked = Cache::get($freshKey);
            if (is_array($rechecked)) {
                return [
                    'ok' => true,
                    'data' => $rechecked['data'],
                    'freshness' => $this->buildFreshness(
                        syncedAt: Carbon::parse($rechecked['synced_at']),
                        officialPublishedAt: $rechecked['official_published_at'] ?? null,
                        stale: false,
                        staleReason: null,
                        primarySource: $primarySource
                    ),
                    'http_status' => 200,
                ];
            }

            // 4. Siapkan HTTP request & selipkan Bearer Token bila butuh auth MAGMA (/api/v2/*)
            $request = Http::timeout((int) config('raksa.magma.timeout_seconds', 15))
                ->withHeaders([
                    'User-Agent' => (string) config('raksa.external.user_agent'),
                ]);

            if ($expectJson) {
                $request = $request->acceptJson();
            }

            if ($requiresMagmaAuth) {
                $token = $this->tokenManager->getValidToken();
                if (! $token) {
                    return $this->serveStaleOrFail(
                        staleKey: $staleKey,
                        reason: 'Token autentikasi MAGMA belum tersedia atau sudah kedaluwarsa. Jalankan php artisan magma:login.',
                        primarySource: $primarySource,
                        httpStatus: 401
                    );
                }
                $request = $request->withToken($token);
            }

            $response = $request->get($url, $query);

            // 5. Jika kena rate-limit (HTTP 429), pasang cooldown sesuai header Retry-After
            if ($response->status() === 429) {
                $retryAfter = max(30, (int) ($response->header('Retry-After') ?: 60));
                Cache::put($cooldownKey, true, now()->addSeconds($retryAfter));

                Log::warning('Upstream mengembalikan HTTP 429, cooldown diaktifkan.', [
                    'cache_key' => $cacheKey,
                    'retry_after_sec' => $retryAfter,
                ]);

                return $this->serveStaleOrFail(
                    staleKey: $staleKey,
                    reason: 'Batas permintaan server hulu tercapai (HTTP 429). Menampilkan data cache terakhir.',
                    primarySource: $primarySource,
                    httpStatus: 429
                );
            }

            if (! $response->successful()) {
                Log::warning('Upstream mengembalikan status non-2xx.', [
                    'cache_key' => $cacheKey,
                    'status' => $response->status(),
                ]);

                return $this->serveStaleOrFail(
                    staleKey: $staleKey,
                    reason: "Server hulu merespons error HTTP {$response->status()}. Menampilkan data cache terakhir.",
                    primarySource: $primarySource,
                    httpStatus: $response->status()
                );
            }

            $data = $expectJson ? $response->json() : $response->body();
            $syncedAt = now();
            $officialPublishedAt = $extractPublishedAt
                ? $extractPublishedAt($data)
                : null;

            $entry = [
                'data' => $data,
                'synced_at' => $syncedAt->toIso8601String(),
                'official_published_at' => $officialPublishedAt,
            ];

            // Simpan ke cache segar (sesuai TTL) dan cache cadangan 7 hari (Serve-Stale)
            Cache::put($freshKey, $entry, now()->addSeconds($ttlSeconds));
            Cache::put($staleKey, $entry, now()->addDays(7));

            return [
                'ok' => true,
                'data' => $data,
                'freshness' => $this->buildFreshness(
                    syncedAt: $syncedAt,
                    officialPublishedAt: $officialPublishedAt,
                    stale: false,
                    staleReason: null,
                    primarySource: $primarySource
                ),
                'http_status' => $response->status(),
            ];
        } catch (Throwable $e) {
            Log::warning('Gagal mengambil data dari upstream, mencoba serve-stale.', [
                'cache_key' => $cacheKey,
                'exception' => class_basename($e),
            ]);

            return $this->serveStaleOrFail(
                staleKey: $staleKey,
                reason: 'Gangguan jaringan ke server hulu. Menampilkan data cache terakhir.',
                primarySource: $primarySource,
                httpStatus: null
            );
        } finally {
            // Revisi wajib Bab 9.4: hanya lepaskan lock jika memang berhasil kita pegang
            if ($lockAcquired) {
                $lock->release();
            }
        }
    }

    /**
     * Menyajikan cadangan cache terakhir secara jujur jika API hulu bermasalah.
     *
     * @return array{ok: bool, data: mixed, freshness: array<string, mixed>, http_status: int|null}
     */
    private function serveStaleOrFail(
        string $staleKey,
        string $reason,
        string $primarySource,
        ?int $httpStatus
    ): array {
        $staleEntry = Cache::get($staleKey);

        if (is_array($staleEntry)) {
            return [
                'ok' => true,
                'data' => $staleEntry['data'],
                'freshness' => $this->buildFreshness(
                    syncedAt: Carbon::parse($staleEntry['synced_at']),
                    officialPublishedAt: $staleEntry['official_published_at'] ?? null,
                    stale: true,
                    staleReason: $reason,
                    primarySource: $primarySource
                ),
                'http_status' => $httpStatus,
            ];
        }

        $freshness = $this->buildFreshness(
            syncedAt: now(),
            officialPublishedAt: null,
            stale: true,
            staleReason: $reason . ' (Belum ada data cache tersimpan.)',
            primarySource: $primarySource,
            forceExpired: true
        );

        return [
            'ok' => false,
            'data' => null,
            // `never_synced` membedakan "belum pernah ada data" dari cache yang kedaluwarsa.
            'freshness' => [...$freshness, 'never_synced' => true],
            'http_status' => $httpStatus,
        ];
    }

    /**
     * Menyusun blok metadata `freshness` sesuai kontrak Bab 5 & Pasal 8.1/8.4.
     *
     * @return array<string, mixed>
     */
    public function buildFreshness(
        Carbon $syncedAt,
        ?string $officialPublishedAt = null,
        bool $stale = false,
        ?string $staleReason = null,
        string $primarySource = 'MAGMA Indonesia, PVMBG',
        bool $forceExpired = false
    ): array {
        $ageSeconds = max(0, (int) $syncedAt->diffInSeconds(now()));
        $isExpired = $forceExpired || $ageSeconds > 3600;

        if ($isExpired) {
            $state = 'EXPIRED_CACHE';
        } elseif ($stale || $ageSeconds > 900) {
            $state = 'DEGRADED';
        } else {
            $state = 'LIVE';
        }

        return [
            'source' => $primarySource,
            'supplementary_sources' => config('raksa.attribution.supplementary_sources'),
            'disclaimer' => config('raksa.attribution.disclaimer'),
            'state' => $state,
            'stale' => $stale || $isExpired,
            'is_expired' => $isExpired,
            'stale_reason' => $staleReason,
            'official_published_at' => $officialPublishedAt
                ? Carbon::parse($officialPublishedAt)->timezone('Asia/Jakarta')->toIso8601String()
                : null,
            'server_synced_at' => $syncedAt->timezone('Asia/Jakarta')->toIso8601String(),
            'age_seconds' => $ageSeconds,
        ];
    }
}