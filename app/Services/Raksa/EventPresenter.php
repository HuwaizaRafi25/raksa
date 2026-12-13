<?php

declare(strict_types=1);

namespace App\Services\Raksa;

use App\Models\HazardEvent;
use App\Models\Volcano;
use App\Services\Physics\AshPlumeCalculator;
use Illuminate\Support\Collection;

/** Mengubah satu kejadian resmi menjadi kalimat singkat untuk peta, daftar, dan halaman laporan. */
class EventPresenter
{
    /** Jenis laporan yang dikenal publik => domain di database. */
    public const TYPES = [
        'letusan' => ['label' => 'Letusan gunung api', 'short' => 'Letusan', 'domains' => ['volcano_ven']],
        'abu-penerbangan' => ['label' => 'Peringatan abu penerbangan (VONA)', 'short' => 'Abu penerbangan', 'domains' => ['volcano_vona']],
        'gempa' => ['label' => 'Gempa bumi', 'short' => 'Gempa', 'domains' => ['earthquake_bmkg', 'earthquake_magma']],
        'gerakan-tanah' => ['label' => 'Gerakan tanah', 'short' => 'Gerakan tanah', 'domains' => ['landslide']],
        'siaran-pers' => ['label' => 'Siaran pers PVMBG', 'short' => 'Siaran pers', 'domains' => ['press_release']],
    ];

    private const ZONES = ['Asia/Jakarta' => 'WIB', 'Asia/Makassar' => 'WITA', 'Asia/Jayapura' => 'WIT'];

    /** @var Collection<string, Volcano>|null */
    private ?Collection $volcanoes = null;

    public static function typeOf(string $domain): string
    {
        foreach (self::TYPES as $type => $info) {
            if (in_array($domain, $info['domains'], true)) {
                return $type;
            }
        }

        return 'siaran-pers';
    }

    /** @return array<string, mixed> */
    public function present(HazardEvent $event): array
    {
        $raw = is_array($event->raw_payload) ? $event->raw_payload : [];
        $volcano = $event->volcano_code !== null ? $this->volcano($event->volcano_code) : null;
        $type = self::typeOf($event->domain);
        $zone = $volcano?->timezone ?? 'Asia/Jakarta';
        $name = $volcano !== null ? "Gunung {$volcano->name}" : $this->nameFromTitle($event->title);

        [$headline, $facts] = match ($type) {
            'letusan' => ["{$name} meletus", $this->eruptionFacts($event, $raw)],
            'abu-penerbangan' => ["{$name}, kode penerbangan {$this->color($event->severity_code)}", $this->ashFacts($event)],
            'gempa' => [$this->quakeHeadline($event), $this->quakeFacts($event, $raw)],
            default => [$event->title, []],
        };

        return [
            'id' => (string) $event->id,
            'type' => $type,
            'type_label' => self::TYPES[$type]['label'],
            'headline' => $headline,
            'place' => $this->place($event, $raw, $volcano),
            'facts' => $facts,
            'summary' => $this->plain($event->summary_text),
            'lat' => $event->lat !== null ? (float) $event->lat : null,
            'lon' => $event->lon !== null ? (float) $event->lon : null,
            'volcano_code' => $event->volcano_code,
            'magnitude' => $type === 'gempa' ? $event->metric_primary : null,
            'depth_km' => $type === 'gempa' ? $event->metric_secondary : null,
            'ash_height_m' => in_array($type, ['letusan', 'abu-penerbangan'], true) ? $event->metric_primary : null,
            'ash_direction' => $raw['ash_direction'] ?? null,
            'tsunami_potential' => (bool) $event->tsunami_potential,
            'severity_code' => $event->severity_code,
            'polygon' => $event->polygon_geojson,
            'source_label' => $event->source_label,
            'source_url' => $event->source_url,
            'photo_url' => $event->photo_url,
            'photos' => array_values(array_filter($raw['detail']['foto'] ?? [], static fn (mixed $url): bool => is_string($url) && str_starts_with($url, 'https://'))),
            'published_at' => $event->official_published_at?->toIso8601String(),
            'published_local' => $event->official_published_at?->timezone($zone)->locale('id')->isoFormat('D MMM YYYY, HH.mm') . ' ' . (self::ZONES[$zone] ?? 'WIB'),
            // Daftar memakai satu zona waktu supaya urutannya terbaca lurus.
            'published_wib' => $event->official_published_at?->timezone('Asia/Jakarta')->locale('id')->isoFormat('D MMM YYYY, HH.mm') . ' WIB',
            'url' => route('laporan.show', $event->id),
        ];
    }

    /**
     * Rincian laporan untuk halaman laporan. Hanya isi yang memang ada di sumber.
     *
     * @return array<string, string>
     */
    public function details(HazardEvent $event): array
    {
        $raw = is_array($event->raw_payload) ? $event->raw_payload : [];
        $type = self::typeOf($event->domain);
        $number = static fn (mixed $value, string $unit): ?string => is_numeric($value)
            ? rtrim(rtrim(number_format((float) $value, 1, ',', '.'), '0'), ',') . " {$unit}"
            : null;
        $text = static fn (mixed $value): ?string => is_string($value) && trim($value) !== '' ? trim($value) : null;
        $ash = in_array($type, ['letusan', 'abu-penerbangan'], true);

        return array_filter([
            'Tingkat aktivitas' => $type === 'letusan' ? $text($event->severity_code) : null,
            'Kode warna penerbangan' => $type === 'abu-penerbangan' ? $this->color($event->severity_code) : null,
            'Tinggi abu di atas puncak' => $ash ? ($event->metric_primary > 0 ? $number($event->metric_primary, 'meter') : 'Tidak teramati') : null,
            'Arah abu' => $text($raw['ash_direction'] ?? null),
            'Warna abu' => $text($raw['ash_color'] ?? null),
            'Ketebalan abu' => $text($raw['ash_intensity'] ?? null),
            'Amplitudo maksimum' => $number($raw['amplitude_mm'] ?? null, 'mm'),
            'Durasi' => $number($raw['duration_s'] ?? null, 'detik'),
            'Nomor VONA' => $text($raw['notice_number'] ?? null),
            'Magnitudo' => $type === 'gempa' ? $number($event->metric_primary, 'M') : null,
            'Kedalaman' => $type === 'gempa' ? $number($event->metric_secondary, 'km') : null,
            'Dirasakan' => $text($raw['Dirasakan'] ?? null),
            'Potensi tsunami' => $type === 'gempa' ? ($text($raw['Potensi'] ?? null) ?? ($event->tsunami_potential ? 'Berpotensi' : null)) : null,
            'Gunung api terdekat' => $type === 'gempa' ? $this->nearestVolcano($event) : null,
            'Koordinat' => $event->lat !== null && $event->lon !== null
                ? number_format(abs($event->lat), 3, ',', '.') . ($event->lat < 0 ? ' LS, ' : ' LU, ') . number_format($event->lon, 3, ',', '.') . ' BT'
                : null,
        ], static fn (?string $value): bool => $value !== null);
    }

    /** Teks biasa dari sumber; baris baru dipertahankan. */
    public function plain(mixed $html): ?string
    {
        if (! is_string($html)) {
            return null;
        }

        $text = html_entity_decode(strip_tags((string) preg_replace('~<(?:br|/p|/li|/h\d)[^>]*>~i', "\n", $html)), ENT_QUOTES | ENT_HTML5);
        $text = trim((string) preg_replace(["/[ \t\x{00A0}]+/u", "/ ?\n[ \n]*/u"], [' ', "\n"], $text));

        return $text !== '' ? $text : null;
    }

    /**
     * Memecah rekomendasi "1. ... 2. ..." menjadi butir. Kata-katanya tidak diubah.
     *
     * @return array<int, string>
     */
    public function points(mixed $text): array
    {
        if (is_string($text) && str_starts_with(ltrim($text), '[')) {
            $text = json_decode($text, true) ?? $text;
        }
        if (is_array($text)) {
            return array_values(array_filter(array_map(fn (mixed $line): ?string => $this->plain($line), $text)));
        }

        $plain = $this->plain($text);
        if ($plain === null) {
            return [];
        }

        $plain = (string) preg_replace('/^Rekomendasi\s*:?\s*/iu', '', $plain);
        $parts = preg_split('/(?:^|\s)\(?\d{1,2}[.)]\s+|\n+/u', $plain, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_filter(array_map(trim(...), $parts)));
    }

    /** Nama daerah yang di sumbernya huruf besar semua dibuat enak dibaca: "KABUPATEN GARUT" menjadi "Kabupaten Garut". */
    public static function area(?string ...$parts): ?string
    {
        $names = array_map(static fn (string $part): string => mb_strtoupper($part) === $part ? str_replace(['Dki ', 'Di '], ['DKI ', 'DI '], mb_convert_case($part, MB_CASE_TITLE)) : $part, array_filter($parts));

        return implode(', ', $names) ?: null;
    }

    /** @param array<string, mixed> $raw */
    private function place(HazardEvent $event, array $raw, ?Volcano $volcano): ?string
    {
        if ($volcano !== null) {
            return self::area($volcano->regency, $volcano->province);
        }
        if ($event->domain === 'landslide') {
            return self::area($raw['kabupaten_kota'] ?? null, $raw['provinsi'] ?? null);
        }

        return is_string($raw['area'] ?? null) ? $raw['area'] : $this->quakePlace($raw['Wilayah'] ?? $raw['kota_terdekat'] ?? null);
    }

    /** "169 km BaratLaut PULAUKARATUNG-SULUT" menjadi "169 km barat laut Pulaukaratung, Sulut". Isi tidak diubah. */
    private function quakePlace(mixed $text): ?string
    {
        if (! is_string($text) || trim($text) === '') {
            return null;
        }
        if (preg_match('/^(\d+ km) ([A-Za-z]+) ([^a-z]+)$/', trim($text), $m) !== 1) {
            // BMKG: "Pusat gempa berada di darat 15 km Barat Laut PulauNumfor" menjadi "Di darat, 15 km barat laut Pulau Numfor".
            $plain = (string) preg_replace('/^Pusat gempa berada di (darat|laut)\s+/iu', 'Di $1, ', trim($text));
            $plain = (string) preg_replace_callback('/\b(Barat Laut|Barat Daya|Timur Laut|Tenggara|Barat|Timur|Utara|Selatan)\b/u', static fn (array $m): string => mb_strtolower($m[1]), $plain, 1);

            return (string) preg_replace('/(?<=\p{Ll}{3})(?=\p{Lu}\p{Ll})/u', ' ', $plain);
        }

        $direction = mb_strtolower((string) preg_replace('/(?<=[a-z])(?=[A-Z])/', ' ', $m[2]));
        $parts = array_map(static fn (string $part): string => mb_convert_case(trim($part), MB_CASE_TITLE), explode('-', $m[3]));
        $region = count($parts) > 1 ? array_pop($parts) : null;
        $region = $region !== null && mb_strlen($region) <= 3 ? mb_strtoupper($region) : $region;

        return "{$m[1]} {$direction} " . implode('-', $parts) . ($region !== null ? ", {$region}" : '');
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<int, string>
     */
    private function eruptionFacts(HazardEvent $event, array $raw): array
    {
        $facts = [];
        if ($event->metric_primary > 0) {
            $direction = is_string($raw['ash_direction'] ?? null) ? ' ke ' . mb_strtolower($raw['ash_direction']) : '';
            $facts[] = 'Abu ' . number_format((float) $event->metric_primary, 0, ',', '.') . " m di atas puncak{$direction}";
        } else {
            $facts[] = 'Tinggi abu tidak teramati';
        }
        if (is_numeric($raw['duration_s'] ?? null)) {
            $facts[] = 'Durasi ' . number_format((float) $raw['duration_s'], 0, ',', '.') . ' detik';
        }

        return $facts;
    }

    /** @return array<int, string> */
    private function ashFacts(HazardEvent $event): array
    {
        return [$event->metric_primary > 0
            ? 'Abu ' . number_format((float) $event->metric_primary, 0, ',', '.') . ' m di atas puncak'
            : 'Awan abu tidak teramati'];
    }

    private function quakeHeadline(HazardEvent $event): string
    {
        return $event->metric_primary !== null
            ? 'Gempa M ' . number_format((float) $event->metric_primary, 1, ',', '.')
            : 'Gempa bumi';
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<int, string>
     */
    private function quakeFacts(HazardEvent $event, array $raw): array
    {
        $facts = [];
        if ($event->metric_secondary !== null) {
            $facts[] = 'Kedalaman ' . number_format((float) $event->metric_secondary, 0, ',', '.') . ' km';
        }
        if (is_string($raw['Dirasakan'] ?? null) && trim($raw['Dirasakan']) !== '') {
            $facts[] = 'Terasa: ' . trim($raw['Dirasakan'], ' ,');
        }
        $facts[] = match (true) {
            $event->tsunami_potential => 'Berpotensi tsunami menurut laporan',
            str_contains(mb_strtolower((string) ($raw['Potensi'] ?? '')), 'tidak berpotensi') => 'Tidak berpotensi tsunami',
            default => null,
        };

        return array_values(array_filter($facts));
    }

    private function nearestVolcano(HazardEvent $event): ?string
    {
        if ($event->lat === null || $event->lon === null) {
            return null;
        }
        $geo = app(AshPlumeCalculator::class);
        $near = Volcano::query()->whereNotNull('lat')->get(['name', 'lat', 'lon'])
            ->map(static fn (Volcano $v): array => [$v->name, $geo->haversineKm($event->lat, $event->lon, $v->lat, $v->lon)])
            ->sortBy(1)->first();

        return $near !== null ? "Gunung {$near[0]}, " . number_format($near[1], 0, ',', '.') . ' km' : null;
    }

    private function color(?string $code): string
    {
        return ['RED' => 'merah', 'ORANGE' => 'oranye', 'YELLOW' => 'kuning', 'GREEN' => 'hijau'][strtoupper((string) $code)] ?? 'tidak diketahui';
    }

    private function nameFromTitle(string $title): string
    {
        return str_contains($title, ': ') ? trim(explode(': ', $title, 2)[1]) : $title;
    }

    private function volcano(string $code): ?Volcano
    {
        $this->volcanoes ??= Volcano::query()->get(['code', 'name', 'province', 'regency', 'timezone'])->keyBy('code');

        return $this->volcanoes->get($code);
    }
}
