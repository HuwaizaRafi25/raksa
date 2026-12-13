<?php

declare(strict_types=1);

namespace App\Services\Magma;

use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Throwable;

/** Menyimpan ubin WMS publik PVMBG apa adanya. Pewarnaan ulang terjadi di peramban, jadi arsip ini tetap data asli. */
class OfficialTileStore
{
    public const MIN_ZOOM = 4;

    public const MAX_ZOOM = 13;

    /** [barat, selatan, timur, utara] */
    private const BBOX = [94.5, -11.6, 141.2, 6.6];

    private const HALF_WORLD = 20037508.342789244;

    public function covers(string $layer, int $z, int $x, int $y): bool
    {
        if (! isset($this->layers()[$layer]) || $z < self::MIN_ZOOM || $z > self::MAX_ZOOM) {
            return false;
        }
        [$x0, $y0, $x1, $y1] = $this->range($z);

        return $x >= $x0 && $x <= $x1 && $y >= $y0 && $y <= $y1;
    }

    public function stored(string $layer, int $z, int $x, int $y): ?string
    {
        $path = $this->path($layer, $z, $x, $y);

        return is_file($path) ? (string) file_get_contents($path) : null;
    }

    public function download(string $layer, int $z, int $x, int $y): ?string
    {
        try {
            $response = Http::withUserAgent((string) config('raksa.external.user_agent'))->timeout(12)->get($this->url(), $this->query($layer, $z, $x, $y));
        } catch (Throwable) {
            return null;
        }

        return $this->keep($response, $layer, $z, $x, $y);
    }

    /**
     * Ambil semua ubin satu tingkat zoom yang belum tersimpan.
     *
     * @return array{new: int, failed: int}
     */
    public function warm(string $layer, int $z): array
    {
        [$x0, $y0, $x1, $y1] = $this->range($z);
        $missing = [];
        for ($x = $x0; $x <= $x1; $x++) {
            for ($y = $y0; $y <= $y1; $y++) {
                if (! is_file($this->path($layer, $z, $x, $y))) {
                    $missing["{$x}-{$y}"] = [$x, $y];
                }
            }
        }

        $new = 0;
        foreach (array_chunk($missing, 8, true) as $batch) {
            $responses = Http::pool(fn (Pool $pool): array => array_map(
                fn (array $tile, string $key) => $pool->as($key)->withUserAgent((string) config('raksa.external.user_agent'))->timeout(15)->get($this->url(), $this->query($layer, $z, ...$tile)),
                $batch,
                array_keys($batch)
            ));
            foreach ($batch as $key => [$x, $y]) {
                $new += ($responses[$key] ?? null) instanceof Response && $this->keep($responses[$key], $layer, $z, $x, $y) !== null ? 1 : 0;
            }
            // Jeda supaya server PVMBG tidak terbebani.
            usleep(150_000);
        }

        return ['new' => $new, 'failed' => count($missing) - $new];
    }

    public function clear(): void
    {
        File::deleteDirectory($this->root());
    }

    /** @return array<string, string> */
    public function layers(): array
    {
        return (array) config('raksa.map_layers');
    }

    /** @return array{0: int, 1: int, 2: int, 3: int} */
    private function range(int $z): array
    {
        [$west, $south, $east, $north] = self::BBOX;
        $n = 2 ** $z;
        $column = static fn (float $lon): int => (int) floor(($lon + 180) / 360 * $n);
        $row = static fn (float $lat): int => (int) floor((1 - asinh(tan(deg2rad($lat))) / M_PI) / 2 * $n);

        return [$column($west), $row($north), $column($east), $row($south)];
    }

    /** @return array<string, string|int> */
    private function query(string $layer, int $z, int $x, int $y): array
    {
        $size = 2 * self::HALF_WORLD / 2 ** $z;
        $west = -self::HALF_WORLD + $x * $size;
        $north = self::HALF_WORLD - $y * $size;

        return [
            'service' => 'WMS', 'version' => '1.1.1', 'request' => 'GetMap', 'layers' => $this->layers()[$layer], 'styles' => '',
            'srs' => 'EPSG:3857', 'bbox' => implode(',', [$west, $north - $size, $west + $size, $north]),
            'width' => 256, 'height' => 256, 'format' => 'image/png', 'transparent' => 'true', 'tiled' => 'true',
        ];
    }

    private function keep(Response $response, string $layer, int $z, int $x, int $y): ?string
    {
        $png = $response->body();
        if (! $response->successful() || ! str_starts_with($png, "\x89PNG")) {
            return null;
        }

        // Folder yang tidak bisa ditulis hanya membuat peta lebih lambat, bukan gagal.
        try {
            $path = $this->path($layer, $z, $x, $y);
            File::ensureDirectoryExists(dirname($path));
            File::replace($path, $png);
        } catch (Throwable $e) {
            report($e);
        }

        return $png;
    }

    private function url(): string
    {
        return rtrim((string) config('raksa.magma.public_base_url'), '/') . '/api/public/geohazard/map-layer/wms';
    }

    private function root(): string
    {
        return (string) config('raksa.tile_path', public_path('peta'));
    }

    private function path(string $layer, int $z, int $x, int $y): string
    {
        return "{$this->root()}/{$layer}/{$z}/{$x}/{$y}.png";
    }
}
