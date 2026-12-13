<?php

declare(strict_types=1);

namespace App\Services\External;

use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Peringatan dini cuaca BMKG (nowcast, format CAP) yang sedang berlaku, lengkap dengan batas wilayahnya.
 * Data terbuka BMKG: https://www.bmkg.go.id/data/cap
 *
 * @phpstan-type Warning array{id: string, event: string, headline: string, province: string, districts: ?string, effective: string, expires: string, url: string, polygons: array<int, array<int, array{0: float, 1: float}>>}
 */
class BmkgWarnings
{
    private const LIMIT = 40;

    /** @return array{items: array<int, Warning>, unread: int, fetched_at: string}|null null = BMKG tidak bisa dihubungi. */
    public function active(): ?array
    {
        $saved = Cache::get('bmkg:warnings');
        if (! is_array($saved) || Carbon::parse($saved['fetched_at'])->lt(now()->subMinutes(5))) {
            $fresh = $this->fetch();
            if ($fresh !== null) {
                // Simpanan cadangan dipakai paling lama 20 menit; setelah itu lebih baik berkata tidak tahu.
                Cache::put('bmkg:warnings', $saved = $fresh, now()->addMinutes(20));
            }
        }
        if (! is_array($saved)) {
            return null;
        }

        return [...$saved, 'items' => array_values(array_filter($saved['items'], static fn (array $w): bool => Carbon::parse($w['expires'])->isFuture()))];
    }

    /** @return array{items: array<int, Warning>, unread: int, fetched_at: string}|null */
    private function fetch(): ?array
    {
        $base = (string) config('raksa.external.bmkg_warning_url');
        try {
            $feed = Http::timeout(8)->get("{$base}/rss.xml");
        } catch (ConnectionException) {
            return null;
        }
        $rss = $feed->successful() ? $this->xml($feed->body()) : null;
        if ($rss === null || ! isset($rss->channel)) {
            return null;
        }

        $links = [];
        foreach ($rss->channel->item as $item) {
            $link = trim((string) $item->link);
            // Hanya dokumen peringatan di alamat BMKG yang boleh diambil.
            if (preg_match('#^' . preg_quote($base, '#') . '/[A-Za-z0-9_]+\.xml$#', $link) === 1) {
                $links[] = $link;
            }
        }
        $links = array_slice(array_values(array_unique($links)), 0, self::LIMIT);

        // Dokumen CAP tidak berubah setelah terbit, jadi hanya yang baru yang diambil.
        $documents = array_filter(array_combine($links, array_map(static fn (string $link): mixed => Cache::get('bmkg:cap:' . sha1($link)), $links)), is_array(...));
        $missing = array_values(array_diff($links, array_keys($documents)));
        $responses = $missing === [] ? [] : Http::pool(static fn (Pool $pool): array => array_map(static fn (string $link) => $pool->as($link)->timeout(8)->get($link), $missing));
        $unread = 0;
        foreach ($missing as $link) {
            $response = $responses[$link] ?? null;
            $warning = $response instanceof Response && $response->successful() ? $this->parse($response->body(), $link) : null;
            if ($warning === null) {
                // Dihitung dan ditampilkan, agar daftar yang kurang tidak dibaca "daerahku tidak termasuk".
                $unread++;

                continue;
            }
            Cache::put('bmkg:cap:' . sha1($link), $warning, now()->addHours(6));
            $documents[$link] = $warning;
        }

        return ['items' => array_values($documents), 'unread' => $unread, 'fetched_at' => now()->toIso8601String()];
    }

    /** @return Warning|null */
    private function parse(string $body, string $link): ?array
    {
        $info = $this->xml(str_replace(' xmlns="urn:oasis:names:tc:emergency:cap:1.2"', '', $body))?->info;
        if ($info === null || strtotime((string) $info->expires) === false || strtotime((string) $info->effective) === false) {
            return null;
        }

        $polygons = [];
        foreach ($info->area as $area) {
            foreach ($area->polygon as $polygon) {
                preg_match_all('/(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/', (string) $polygon, $pairs, PREG_SET_ORDER);
                // CAP menulis lintang dulu; GeoJSON bujur dulu.
                $ring = array_map(static fn (array $pair): array => [(float) $pair[2], (float) $pair[1]], $pairs);
                if (count($ring) >= 3) {
                    $polygons[] = $ring[0] === $ring[count($ring) - 1] ? $ring : [...$ring, $ring[0]];
                }
            }
        }
        $districts = preg_match('/khususnya di ([^.]+)\./u', (string) $info->description, $m) === 1 ? mb_convert_case(trim($m[1]), MB_CASE_TITLE) : null;

        return [
            'id' => basename($link, '_alert.xml'),
            'event' => trim((string) $info->event),
            'headline' => trim((string) $info->headline),
            'province' => trim((string) $info->area[0]?->areaDesc),
            'districts' => $districts,
            'effective' => Carbon::parse((string) $info->effective)->toIso8601String(),
            'expires' => Carbon::parse((string) $info->expires)->toIso8601String(),
            'url' => $link,
            'polygons' => $polygons,
        ];
    }

    private function xml(string $body): ?\SimpleXMLElement
    {
        $previous = libxml_use_internal_errors(true);
        $xml = simplexml_load_string(trim($body), \SimpleXMLElement::class, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $xml === false ? null : $xml;
    }
}
