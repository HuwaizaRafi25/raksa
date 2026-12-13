<?php

declare(strict_types=1);

namespace App\Services\Raksa;

use App\Models\HazardEvent;
use App\Models\Volcano;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Mencocokkan kabar yang diterima warga dengan laporan resmi yang tersimpan.
 * Hanya menyatakan "cocok" atau "belum ada yang cocok"; tidak pernah memvonis kabar sebagai hoaks.
 */
class RumorChecker
{
    public const WINDOW_DAYS = 7;

    private const TOPICS = [
        'letusan' => '/\b(meletus|letusan|erupsi|awan panas|guguran|lava|abu vulkanik|hujan abu)\b/u',
        'gempa' => '/\b(gempa|guncangan|magnitudo|skala richter)\b/u',
        'gerakan-tanah' => '/\b(longsor|gerakan tanah|tanah bergerak|tanah ambles)\b/u',
    ];

    private const LEVELS = ['normal' => 1, 'i' => 1, '1' => 1, 'waspada' => 2, 'ii' => 2, '2' => 2, 'siaga' => 3, 'iii' => 3, '3' => 3, 'awas' => 4, 'iv' => 4, '4' => 4];

    /** Kata arah dan sebutan wilayah tidak cukup untuk mengenali satu tempat. */
    private const VAGUE = ['barat', 'timur', 'utara', 'selatan', 'tenggara', 'laut', 'daya', 'tengah', 'kota', 'kabupaten', 'provinsi', 'pulau', 'gunung', 'gempa', 'bumi', 'jawa', 'sumatera', 'sulawesi', 'kalimantan', 'papua', 'maluku', 'darat', 'pusat', 'indonesia'];

    public function __construct(
        private readonly EventPresenter $presenter,
        private readonly QuestionReader $reader
    ) {}

    /** @return array<string, mixed> */
    public function check(string $rumor): array
    {
        $text = $this->reader->plain($rumor);
        $topic = $this->topic($text);
        $volcanoes = $this->reader->volcanoesIn($rumor);

        $since = now()->subDays(self::WINDOW_DAYS);
        $matches = fn (Collection $events): Collection => $events->filter(fn (HazardEvent $e): bool => $this->matches($e, $text, $topic, $volcanoes));

        $recent = $matches(HazardEvent::query()->where('official_published_at', '>=', $since)->orderByDesc('official_published_at')->limit(1000)->get());
        // Kabar lama yang diputar ulang adalah pola umum, jadi laporan lama yang mirip ikut ditunjukkan.
        $older = $recent->isEmpty()
            ? $matches(HazardEvent::query()->where('official_published_at', '<', $since)->orderByDesc('official_published_at')->limit(1000)->get())
            : collect();

        $syncedAt = HazardEvent::query()->max('synced_at');

        return [
            'topic' => $topic,
            'volcanoes' => $volcanoes,
            'claimed_level' => $volcanoes->isNotEmpty() ? $this->claimedLevel($text) : null,
            'recent' => $recent->take(5)->map(fn (HazardEvent $e): array => $this->presenter->present($e))->values(),
            'recent_total' => $recent->count(),
            'older' => $older->take(3)->map(fn (HazardEvent $e): array => $this->presenter->present($e))->values(),
            'mentions_tsunami' => str_contains($text, 'tsunami'),
            'predicts_quake' => str_contains($text, 'gempa') && preg_match('/\b(akan|bakal|diprediksi|prediksi|diramalkan|ramalan|besok|lusa|nanti malam)\b/u', $text) === 1,
            'synced_at' => $syncedAt !== null ? Carbon::parse($syncedAt) : null,
            'understood' => $topic !== null || $volcanoes->isNotEmpty() || str_contains($text, 'tsunami'),
        ];
    }

    /** Arsip yang lama tidak boleh dipakai untuk berkata "tidak ada laporan". */
    public static function isFresh(?CarbonInterface $syncedAt): bool
    {
        return $syncedAt !== null && $syncedAt->gt(now()->subHour());
    }

    private function topic(string $text): ?string
    {
        foreach (self::TOPICS as $type => $pattern) {
            if (preg_match($pattern, $text) === 1) {
                return $type;
            }
        }

        return null;
    }

    private function claimedLevel(string $text): ?int
    {
        // Angka hanya dibaca tepat setelah "level"; nama tingkat boleh terpisah nama gunung ("status Semeru naik jadi Awas").
        $found = preg_match('/\blevel\s+(?:(?:menjadi|jadi|naik|ke)\s+)*(iv|iii|ii|i|[1-4])\b/u', $text, $m) === 1
            || preg_match('/\b(?:level|status|tingkat|naik|turun)\s+(?:\p{L}+\s+){0,5}?(awas|siaga|waspada|normal)\b/u', $text, $m) === 1;

        return $found ? self::LEVELS[$m[1]] : null;
    }

    /** @param Collection<int, Volcano> $volcanoes */
    private function matches(HazardEvent $event, string $text, ?string $topic, Collection $volcanoes): bool
    {
        $type = EventPresenter::typeOf($event->domain);
        // VONA mengulang letusan yang sama untuk penerbangan; cukup laporan letusannya.
        if ($type === 'abu-penerbangan' || ($topic !== null && ! in_array($type, [$topic, 'siaran-pers'], true))) {
            return false;
        }
        if ($event->volcano_code !== null) {
            return $volcanoes->contains('code', $event->volcano_code);
        }
        if ($type === 'gempa' && preg_match('/\b(\d[.,]\d)\b/', $text, $m) === 1 && $event->metric_primary !== null
            && abs((float) str_replace(',', '.', $m[1]) - $event->metric_primary) > 0.3) {
            return false;
        }

        return $this->mentionsPlace($text, $this->presenter->present($event)) || ($type === 'gempa' && $topic === 'gempa' && isset($m[1]) && ! $this->mentionsAnyPlace($text));
    }

    /** @param array<string, mixed> $report */
    private function mentionsPlace(string $text, array $report): bool
    {
        preg_match_all('/\p{L}{4,}/u', mb_strtolower("{$report['place']} " . implode(' ', $report['facts'])), $words);

        foreach (array_diff($words[0], self::VAGUE, ['kedalaman', 'terasa', 'tidak', 'berpotensi', 'tsunami', 'menurut', 'laporan']) as $word) {
            if (preg_match('/\b' . preg_quote($word, '/') . '\b/u', $text) === 1) {
                return true;
            }
        }

        return false;
    }

    /** "di Cianjur", "wilayah Sukabumi": kabar menyebut tempat, jadi magnitudo saja tidak cukup untuk dianggap cocok. */
    private function mentionsAnyPlace(string $text): bool
    {
        return preg_match('/\b(di|dekat|wilayah|daerah|sekitar|guncang|mengguncang)\s+\p{L}{4,}/u', $text) === 1;
    }
}
