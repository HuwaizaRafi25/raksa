<?php

declare(strict_types=1);

namespace App\Services\Raksa;

use App\Models\HazardEvent;
use App\Models\Volcano;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Menyusun jawaban dari laporan resmi yang tersimpan. Semua angka berasal dari basis data.
 * Tidak pernah menyatakan suatu tempat aman; yang disebut hanya apa yang tercatat.
 *
 * @phpstan-import-type Reading from QuestionReader
 *
 * @phpstan-type Answer array{title: string, text: string, tone: string, level?: ?int, points?: array<int, string>, reports?: Collection<int, array<string, mixed>>, links: array<string, string>}
 */
class QuestionAnswerer
{
    public const LEVELS = [1 => 'Normal', 2 => 'Waspada', 3 => 'Siaga', 4 => 'Awas'];

    private const GUIDES = ['gempa' => 'gempa', 'tsunami' => 'tsunami', 'letusan' => 'erupsi', 'gerakan-tanah' => 'longsor'];

    private const QUAKES = ['earthquake_bmkg', 'earthquake_magma'];

    public function __construct(
        private readonly EventPresenter $presenter,
        private readonly VolcanoFacts $facts
    ) {}

    /**
     * @param  Reading  $q
     * @return array<int, Answer>
     */
    public function answer(array $q): array
    {
        if ($q['intent'] === 'ramalan') {
            return [];
        }
        // "bedanya siaga sama waspada": dua tingkat dijelaskan bersebelahan.
        if ($q['intent'] === 'arti' && preg_match_all('/\b(normal|waspada|siaga|awas)\b/u', $q['text'], $names) > 1) {
            return array_values(array_filter(array_map(fn (string $name): ?array => $this->meaning($name), array_slice(array_unique($names[1]), 0, 2))));
        }
        if ($q['intent'] === 'arti' && ($meaning = $this->meaning($q['text'])) !== null) {
            return [$meaning];
        }
        if ($q['intent'] === 'panduan') {
            return [$this->guide(preg_match('/\b(lahar|banjir lahar)\b/u', $q['text']) === 1 ? 'lahar' : (self::GUIDES[$q['topic']] ?? null))];
        }
        if ($q['volcanoes']->isNotEmpty()) {
            return $q['volcanoes']->take(3)->map(fn (Volcano $v): array => $this->volcano($v, $q))->all();
        }
        if ($q['topic'] === 'gempa' || $q['topic'] === 'tsunami') {
            return [$this->quakes($q)];
        }
        if ($q['topic'] === 'gerakan-tanah') {
            return [$this->landslides($q)];
        }
        if ($q['place'] !== null) {
            return [$this->near($q)];
        }
        if ($q['topic'] === 'letusan') {
            return [$this->erupting($q)];
        }
        if ($q['level'] !== null || in_array($q['intent'], ['daftar', 'jumlah'], true) || str_contains($q['text'], 'gunung')) {
            return [$this->levels($q['level'])];
        }

        return [];
    }

    /**
     * @param  Reading  $q
     * @return Answer
     */
    private function volcano(Volcano $v, array $q): array
    {
        $hours = $q['hours'] ?? 24 * 7;
        $eruptions = $this->since(['volcano_ven'], $hours)->where('volcano_code', $v->code)->orderByDesc('official_published_at')->get();
        $recommendations = $this->presenter->points($v->latest_var_json['recommendation_verbatim'] ?? null);
        $level = $v->activity_level;

        $sentences = [];
        if ($level === null) {
            $sentences[] = 'RAKSA belum punya tingkat resminya. Itu bukan berarti Normal.';
        }
        if ($v->parsed_radius_km > 0) {
            $sentences[] = 'PVMBG meminta orang menjauhi radius ' . $this->number($v->parsed_radius_km) . ' km dari kawah' . ($v->sectoralKm() !== null ? ', dan lebih jauh di arah tertentu: rekomendasinya menyebut jarak sampai ' . $this->number($v->sectoralKm()) . ' km.' : '.');
        } elseif ($q['intent'] === 'boleh') {
            $sentences[] = 'Baca rekomendasi lengkapnya sebelum berangkat.';
        }
        $highest = $eruptions->max('metric_primary');
        $sentences[] = $eruptions->isEmpty()
            ? 'Tidak ada laporan letusan yang tercatat dalam ' . $this->period($hours) . ' terakhir.'
            : "Tercatat {$eruptions->count()} laporan letusan dalam " . $this->period($hours) . ' terakhir' . ($highest > 0 ? ', abu tertinggi ' . $this->number($highest) . ' m di atas puncak.' : '.');
        if ($q['intent'] === 'boleh' || str_contains($q['text'], 'aman')) {
            $sentences[] = 'RAKSA tidak bisa menyatakan aman. Izin mendaki ditentukan pengelola kawasan dan pemerintah daerah.';
        }

        return [
            'title' => "Gunung {$v->name}" . ($level !== null ? ': tingkat ' . ['', 'I', 'II', 'III', 'IV'][$level] . ' ' . self::LEVELS[$level] : ''),
            'text' => implode(' ', $sentences), 'tone' => $level >= 3 ? 'alert' : 'info', 'level' => $level,
            'points' => preg_match('/\b(koordinat\w*|letak\w*|lokasi\w*|dimana|di mana|mdpl|ketinggian\w*|tinggi gunung|tingginya)\b/u', $q['text']) === 1
                ? collect($this->facts->identity($v))->map(static fn (string $value, string $label): string => "{$label}: {$value}")->values()->all()
                : array_slice($recommendations, 0, 2),
            'reports' => $this->present($eruptions->take(3)),
            'links' => ["Semua tentang Gunung {$v->name}" => route('gunung-api.show', $v->code), 'Lihat di peta' => route('home', ['focus' => $v->code]), 'Simulasi abu' => route('simulasi', ['jenis' => 'abu', 'gunung' => $v->code])],
        ];
    }

    /**
     * @param  Reading  $q
     * @return Answer
     */
    private function quakes(array $q): array
    {
        $hours = $q['hours'] ?? ($q['intent'] === 'terkuat' ? 24 * 30 : 24 * 7);
        $events = $this->since(self::QUAKES, $hours)->whereNotNull('metric_primary')->orderByDesc('official_published_at')->limit(500)->get();
        $where = '';
        if ($q['place'] !== null) {
            $events = $this->around($events, $q['place'], 250);
            $where = " dalam 250 km dari {$q['place']['name']}";
        }
        if ($q['topic'] === 'tsunami') {
            $events = $events->where('tsunami_potential', true)->values();
        }
        $links = ['Semua laporan gempa' => route('laporan', ['jenis' => 'gempa']), 'Data BMKG' => 'https://www.bmkg.go.id/gempabumi/gempabumi-terkini'];
        $span = $this->period($hours);

        if ($events->isEmpty()) {
            return ['title' => $q['topic'] === 'tsunami' ? "Tidak ada laporan gempa berpotensi tsunami{$where}" : "Tidak ada gempa yang tercatat{$where}", 'text' => "Dalam {$span} terakhir di arsip RAKSA. Arsip hanya memuat gempa yang diumumkan BMKG dan PVMBG, jadi gempa kecil bisa tidak tercatat.", 'tone' => 'info', 'links' => $links];
        }

        $strongest = $events->sortByDesc('metric_primary')->first();
        $main = $q['intent'] === 'terkuat' ? $strongest : $events->first();
        $shown = $this->presenter->present($main);
        $text = $q['intent'] === 'jumlah' || $q['intent'] === 'daftar'
            ? "Terkuat M {$this->number($strongest->metric_primary, 1)}, {$this->presenter->present($strongest)['place']}."
            : implode('. ', array_filter([$shown['place'], ...$shown['facts'], $shown['published_wib']])) . '.';

        return [
            'title' => match (true) {
                $q['topic'] === 'tsunami' => "Ada {$events->count()} laporan gempa berpotensi tsunami{$where}",
                $q['intent'] === 'jumlah', $q['intent'] === 'daftar' => "{$events->count()} gempa tercatat{$where}",
                $q['intent'] === 'terkuat' => "Terkuat{$where}: {$shown['headline']}",
                default => "Terbaru{$where}: {$shown['headline']}",
            },
            'text' => $text . ($q['intent'] === 'terbaru' ? '' : " Dihitung dari {$span} terakhir."), 'tone' => $q['topic'] === 'tsunami' ? 'alert' : 'info',
            'reports' => $this->present($q['intent'] === 'terkuat' ? $events->sortByDesc('metric_primary')->take(5) : $events->take(5)), 'links' => $links,
        ];
    }

    /**
     * @param  Reading  $q
     * @return Answer
     */
    private function landslides(array $q): array
    {
        $hours = $q['hours'] ?? 24 * 30;
        $events = $this->since(['landslide'], $hours)->orderByDesc('official_published_at')->get();
        $where = '';
        if ($q['place'] !== null) {
            $events = $this->around($events, $q['place'], 100);
            $where = " dalam 100 km dari {$q['place']['name']}";
        }

        return [
            'title' => $events->isEmpty() ? "Tidak ada laporan gerakan tanah{$where}" : "{$events->count()} laporan gerakan tanah{$where}",
            'text' => 'Dalam ' . $this->period($hours) . ' terakhir. PVMBG hanya melaporkan kejadian yang ditanggapinya, jadi longsor kecil bisa tidak tercatat.', 'tone' => 'info',
            'reports' => $this->present($events->take(5)), 'links' => ['Semua laporan gerakan tanah' => route('laporan', ['jenis' => 'gerakan-tanah']), 'Cek kerawanan tempatmu' => route('home')],
        ];
    }

    /**
     * @param  Reading  $q
     * @return Answer
     */
    private function erupting(array $q): array
    {
        $hours = $q['hours'] ?? 24;
        $events = $this->since(['volcano_ven'], $hours)->whereNotNull('volcano_code')->orderByDesc('official_published_at')->get();
        $names = Volcano::query()->whereIn('code', $events->pluck('volcano_code')->unique())->pluck('name', 'code');
        $counts = $events->countBy('volcano_code')->sortDesc()->map(fn (int $n, string $code): string => ($names[$code] ?? $code) . ", {$n} laporan letusan");

        return [
            'title' => $counts->isEmpty() ? 'Tidak ada laporan letusan' : "{$counts->count()} gunung meletus dalam {$this->period($hours)} terakhir",
            'text' => $counts->isEmpty() ? "Dalam {$this->period($hours)} terakhir di arsip RAKSA. Gunung yang tidak meletus pun bisa berstatus Waspada atau Siaga." : 'Menurut laporan letusan (VEN) PVMBG.',
            'tone' => 'info', 'points' => $counts->values()->all(),
            'reports' => $this->present($events->unique('volcano_code')->take(5)), 'links' => ['Semua laporan letusan' => route('laporan', ['jenis' => 'letusan']), 'Tingkat semua gunung' => route('gunung-api')],
        ];
    }

    /** @return Answer */
    private function levels(?int $level): array
    {
        $volcanoes = Volcano::query()->whereNotNull('activity_level')->when($level !== null, fn (Builder $query) => $query->where('activity_level', $level))->orderByDesc('activity_level')->orderBy('name')->get();
        $points = $volcanoes->where('activity_level', '>=', $level ?? 2)->groupBy('activity_level')->map(fn (Collection $group, int $number): string => self::LEVELS[$number] . " ({$group->count()}): " . $group->pluck('name')->join(', '))->values()->all();

        return [
            'title' => $level !== null ? ($volcanoes->isEmpty() ? 'Tidak ada gunung berstatus ' . self::LEVELS[$level] : "{$volcanoes->count()} gunung berstatus " . self::LEVELS[$level]) : "{$volcanoes->where('activity_level', '>=', 2)->count()} gunung di atas Normal",
            'text' => 'Menurut laporan aktivitas terakhir dari PVMBG.', 'tone' => $level === 4 && $volcanoes->isNotEmpty() ? 'alert' : 'info', 'points' => $points,
            'links' => ['Lihat semua gunung api' => route('gunung-api'), 'Lihat di peta' => route('home')],
        ];
    }

    /**
     * @param  Reading  $q
     * @return Answer
     */
    private function near(array $q): array
    {
        ['name' => $name, 'lat' => $lat, 'lon' => $lon] = $q['place'];
        $hours = $q['hours'] ?? 24 * 7;
        $volcanoes = Volcano::query()->whereNotNull('lat')->get()->map(fn (Volcano $v): array => ['v' => $v, 'km' => $this->distance($lat, $lon, $v->lat, $v->lon)])->filter(static fn (array $row): bool => $row['km'] <= 100)->sortBy('km');
        $quakes = $this->around($this->since(self::QUAKES, $hours)->orderByDesc('official_published_at')->limit(500)->get(), $q['place'], 200);
        $slides = $this->around($this->since(['landslide'], 24 * 30)->orderByDesc('official_published_at')->get(), $q['place'], 100);

        return [
            'title' => "Yang tercatat di sekitar {$name}",
            'text' => 'RAKSA tidak bisa menyatakan aman atau tidak. Ini yang ada di laporan resmi. Untuk kerawanan rumahmu, cari nama desanya di peta.', 'tone' => 'info',
            'points' => [
                $volcanoes->isEmpty() ? 'Tidak ada gunung api yang dipantau dalam 100 km.' : 'Gunung api dalam 100 km: ' . $volcanoes->take(5)->map(fn (array $row): string => "{$row['v']->name} (" . round($row['km']) . ' km, ' . (self::LEVELS[$row['v']->activity_level] ?? 'tingkat belum diketahui') . ')')->join(', ') . '.',
                $quakes->isEmpty() ? "Tidak ada gempa yang tercatat dalam 200 km selama {$this->period($hours)} terakhir." : "{$quakes->count()} gempa dalam 200 km selama {$this->period($hours)} terakhir, terkuat M {$this->number($quakes->max('metric_primary'), 1)}.",
                $slides->isEmpty() ? 'Tidak ada laporan gerakan tanah dalam 100 km selama 30 hari terakhir.' : "{$slides->count()} laporan gerakan tanah dalam 100 km selama 30 hari terakhir.",
            ],
            'reports' => $this->present($quakes->concat($slides)->sortByDesc('official_published_at')->take(4)),
            'links' => ['Cek kerawanan titik ini' => route('home', ['lat' => round($lat, 3), 'lon' => round($lon, 3), 'periksa' => 1])],
        ];
    }

    /** @return Answer|null */
    private function meaning(string $text): ?array
    {
        ['levels' => $levels, 'zones' => $zones, 'actions' => $actions, 'url' => $url] = config('kewaspadaan');
        $links = ['Semua tingkat dan KRB' => route('edukasi') . '#tingkat', 'Permen ESDM 15/2011' => $url];
        // "apa arti waspada" dan "apa itu KRB 3" dijawab dengan bunyi peraturannya.
        if (preg_match('/\bkrb (iii|ii|i|[123])\b/u', $text, $m) === 1) {
            $zone = ['i' => 1, 'ii' => 2, 'iii' => 3][$m[1]] ?? (int) $m[1];

            return ['title' => $zones[$zone][0], 'text' => $zones[$zone][1], 'tone' => 'info', 'points' => array_map(static fn (int $level): string => "Saat {$levels[$level][0]}: {$actions[$zone][$level]}", [2, 3, 4]), 'links' => $links];
        }
        foreach ($levels as $level => [$name, $meaning]) {
            if (preg_match('/\b' . mb_strtolower($name) . '\b/u', $text) === 1) {
                return ['title' => 'Tingkat ' . ['', 'I', 'II', 'III', 'IV'][$level] . " {$name}", 'text' => $meaning, 'tone' => $level >= 3 ? 'alert' : 'info', 'points' => array_map(static fn (int $zone): string => "Di {$zones[$zone][0]}: {$actions[$zone][$level]}", [3, 2, 1]), 'links' => $links];
            }
        }

        $best = null;
        foreach (collect(config('istilah'))->flatten(1) as [$term, $meaning, $use, $source]) {
            // Kata kunci = singkatan dalam kurung dan kata-kata di judul istilah.
            preg_match_all('/\p{L}{3,}/u', mb_strtolower($term), $words);
            $score = collect($words[0])->reject(static fn (string $w): bool => in_array($w, ['dan', 'untuk', 'laporan', 'skala', 'pesan', 'gunung', 'tanah', 'sementara', 'format', 'sampai', 'pusat'], true))
                ->filter(static fn (string $w): bool => preg_match('/\b' . preg_quote($w, '/') . '\b/u', $text) === 1)->count();
            if ($score > 0 && ($best === null || $score > $best[0])) {
                $best = [$score, $term, $meaning, $use, $source];
            }
        }
        if ($best === null && preg_match('/\b(level|status)\b/u', $text) === 1) {
            [$term, $meaning, $use, $source] = config('istilah')['Gunung api'][0];
            $best = [1, $term, $meaning, $use, $source];
        }

        return $best === null ? null : ['title' => $best[1], 'text' => $best[2], 'tone' => 'info', 'points' => [$best[3]], 'links' => ['Arti istilah lain' => route('edukasi') . '#kamus']];
    }

    /** @return Answer */
    private function guide(?string $topic): array
    {
        if ($topic === null) {
            return ['title' => 'Panduan kesiapsiagaan', 'text' => 'Langkah untuk gempa, tsunami, erupsi, lahar, dan longsor ada di halaman Panduan. Dalam keadaan darurat, telepon 112.', 'tone' => 'info', 'links' => ['Buka panduan' => route('edukasi'), 'Buat rencana keluarga' => route('paspor-siaga')]];
        }
        [$name, , , $motto, $source, , $during] = config('panduan')[$topic];

        return [
            'title' => "{$name}: yang dilakukan saat kejadian", 'text' => $motto, 'tone' => 'info', 'points' => [...$during, "Dalam keadaan darurat, telepon 112. Ringkasan dari {$source}."],
            'links' => ['Sebelum dan sesudahnya' => route('edukasi') . "#{$topic}", 'Buat rencana keluarga' => route('paspor-siaga')],
        ];
    }

    /**
     * @param  array<int, string>  $domains
     * @return Builder<HazardEvent>
     */
    private function since(array $domains, int $hours): Builder
    {
        return HazardEvent::query()->whereIn('domain', $domains)->where('official_published_at', '>=', now()->subHours($hours));
    }

    /**
     * @param  Collection<int, HazardEvent>  $events
     * @param  array{name: string, lat: float, lon: float}  $place
     * @return Collection<int, HazardEvent>
     */
    private function around(Collection $events, array $place, float $km): Collection
    {
        return $events->filter(fn (HazardEvent $e): bool => $e->lat !== null && $e->lon !== null && $this->distance($place['lat'], $place['lon'], $e->lat, $e->lon) <= $km)->values();
    }

    /**
     * @param  Collection<int, HazardEvent>  $events
     * @return Collection<int, array<string, mixed>>
     */
    private function present(Collection $events): Collection
    {
        return $events->map(fn (HazardEvent $e): array => $this->presenter->present($e))->values();
    }

    private function distance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $a = sin(deg2rad($lat2 - $lat1) / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin(deg2rad($lon2 - $lon1) / 2) ** 2;

        return 12742.02 * asin(min(1, sqrt($a)));
    }

    private function number(float $value, int $digits = 0): string
    {
        $digits = $digits ?: ($value === floor($value) ? 0 : 1);

        return number_format($value, $digits, ',', '.');
    }

    private function period(int $hours): string
    {
        return $hours <= 48 ? "{$hours} jam" : round($hours / 24) . ' hari';
    }
}
