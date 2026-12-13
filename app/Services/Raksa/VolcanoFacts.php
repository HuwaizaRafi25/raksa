<?php

declare(strict_types=1);

namespace App\Services\Raksa;

use App\Models\HazardEvent;
use App\Models\Volcano;
use App\Services\Physics\AshPlumeCalculator;
use Illuminate\Support\Collection;

/** Data satu gunung api dalam pasangan nama dan nilai. Dipakai kartu peta dan halaman gunung supaya angkanya selalu sama. */
class VolcanoFacts
{
    private const ZONES = ['Asia/Jakarta' => 'WIB', 'Asia/Makassar' => 'WITA', 'Asia/Jayapura' => 'WIT'];

    private const QUAKE_KM = 100;

    public function __construct(
        private readonly EventPresenter $presenter,
        private readonly AshPlumeCalculator $geo
    ) {}

    /** @return array<string, string> */
    public function identity(Volcano $v): array
    {
        return array_filter([
            'Koordinat kawah' => self::coordinates($v->lat, $v->lon),
            'Ketinggian' => $v->elevation_m ? $this->number($v->elevation_m) . ' mdpl' : null,
            'Kabupaten' => EventPresenter::area($v->regency),
            'Provinsi' => EventPresenter::area($v->province),
            'Zona waktu' => self::ZONES[$v->timezone] ?? null,
            'Kode PVMBG' => $v->code,
            'Nomor Smithsonian GVP' => $v->smithsonian_id !== null ? (string) $v->smithsonian_id : null,
        ]);
    }

    /** @return array<string, string> */
    public function activity(Volcano $v): array
    {
        $events = $this->events($v, 30);
        $eruptions = $events->where('domain', 'volcano_ven');
        $week = $eruptions->filter(static fn (HazardEvent $e): bool => $e->official_published_at->gte(now()->subDays(7)));
        $last = $eruptions->first();
        $vona = $events->firstWhere('domain', 'volcano_vona');

        return array_filter([
            'Letusan tercatat' => $week->where('official_published_at', '>=', now()->subDay())->count() . ' dalam 24 jam, ' . $week->count() . ' dalam 7 hari, ' . $eruptions->count() . ' dalam 30 hari',
            'Letusan terakhir' => $last !== null ? implode('. ', array_filter([$this->presenter->present($last)['published_local'], $this->presenter->present($last)['facts'][0] ?? null])) : null,
            'Abu tertinggi 7 hari' => $week->max('metric_primary') > 0 ? $this->number($week->max('metric_primary')) . ' m di atas puncak' : null,
            'Kode penerbangan terakhir' => $vona !== null ? ucfirst($this->presenter->details($vona)['Kode warna penerbangan']) . ', ' . $this->presenter->present($vona)['published_local'] : null,
            'Laporan aktivitas' => $v->official_published_at !== null ? $v->official_published_at->timezone($v->timezone ?? 'Asia/Jakarta')->locale('id')->isoFormat('D MMM YYYY, HH.mm') . ' ' . (self::ZONES[$v->timezone] ?? 'WIB') : null,
        ]);
    }

    /** @return array<string, string> */
    public function surroundings(Volcano $v): array
    {
        if ($v->lat === null || $v->lon === null) {
            return [];
        }
        $quakes = HazardEvent::query()->whereIn('domain', EventPresenter::TYPES['gempa']['domains'])
            ->where('official_published_at', '>=', now()->subDays(30))->whereNotNull('lat')->whereNotNull('lon')->get()
            ->filter(fn (HazardEvent $e): bool => $this->geo->haversineKm($v->lat, $v->lon, $e->lat, $e->lon) <= self::QUAKE_KM);
        $near = Volcano::query()->whereKeyNot($v->code)->whereNotNull('lat')->get()
            ->map(fn (Volcano $o): array => [$o->name, $this->geo->haversineKm($v->lat, $v->lon, $o->lat, $o->lon)])->sortBy(1)->first();

        return array_filter([
            'Gempa dalam ' . self::QUAKE_KM . ' km' => $quakes->isEmpty() ? 'Tidak ada yang dilaporkan dalam 30 hari' : $quakes->count() . ' dilaporkan dalam 30 hari, terkuat M ' . $this->number($quakes->max('metric_primary'), 1),
            'Gunung api terdekat' => $near !== null ? "{$near[0]}, " . $this->number($near[1]) . ' km' : null,
        ]);
    }

    /**
     * Kegempaan dari laporan pos, dipendekkan menjadi "6 kali gempa Hembusan".
     *
     * @return array<int, string>
     */
    public function tremors(Volcano $v): array
    {
        return array_map(
            static fn (string $line): string => trim((string) preg_split('/\s+dengan\s+/iu', $line, 2)[0], " ,.\n"),
            $this->presenter->points($v->latest_var_json['seismicity_raw'] ?? null)
        );
    }

    public static function coordinates(?float $lat, ?float $lon): ?string
    {
        return $lat === null || $lon === null ? null
            : number_format(abs($lat), 3, ',', '.') . ($lat < 0 ? ' LS, ' : ' LU, ') . number_format($lon, 3, ',', '.') . ' BT';
    }

    /** @return Collection<int, HazardEvent> */
    private function events(Volcano $v, int $days): Collection
    {
        return HazardEvent::query()->where('volcano_code', $v->code)->whereIn('domain', ['volcano_ven', 'volcano_vona'])
            ->where('official_published_at', '>=', now()->subDays($days))->orderByDesc('official_published_at')->get();
    }

    private function number(float|int $value, int $digits = 0): string
    {
        return number_format((float) $value, $digits, ',', '.');
    }
}
