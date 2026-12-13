<?php

declare(strict_types=1);

namespace App\Services\Alerts;

use App\Models\DeviceSubscription;
use App\Services\Physics\AshPlumeCalculator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Simulasi bencana dari server tiruan, untuk merasakan alarm sungguhan tanpa bencana sungguhan.
 * Hanya sampai ke perangkat yang menyalakan "Ikut simulasi". Datanya tidak pernah masuk ke arsip laporan,
 * peta, atau pembanding alarm asli, dan setiap pesan bertulisan SIMULASI.
 *
 * @phpstan-type Drill array{id: string, kind: string, lat: float, lon: float, magnitude: float, depth: float, at: Carbon}
 */
class DrillService
{
    /** Simulasi yang lebih lama dari ini tidak dikirim lagi. */
    private const FRESH_MINUTES = 10;

    private const DISCLAIMER = 'SIMULASI memakai data tiruan RAKSA. Tidak ada bencana sungguhan.';

    /** jenis => [tingkat, radius km, langkah] */
    private const KINDS = [
        'gempa' => ['CRITICAL', 150.0, AlertSteps::QUAKE],
        'tsunami' => ['CRITICAL', 350.0, AlertSteps::TSUNAMI],
        'erupsi' => ['CRITICAL', 15.0, AlertSteps::ERUPTION],
        'awas' => ['CRITICAL', 15.0, AlertSteps::LEVEL_RISE],
        'abu' => ['WARNING', 15.0, AlertSteps::ERUPTION],
        'longsor' => ['ADVISORY', 5.0, AlertSteps::RAIN_SLOPE],
    ];

    public function __construct(
        private readonly AlertDispatcher $dispatcher,
        private readonly AshPlumeCalculator $geo
    ) {}

    public function enabled(): bool
    {
        return (string) config('raksa.drill_url') !== '';
    }

    /** Ambil simulasi yang sedang berjalan lalu kirim. Mengembalikan jumlah alarm baru. */
    public function run(): int
    {
        if (! $this->enabled()) {
            return 0;
        }

        $subscriptions = DeviceSubscription::query()->where('accepts_drills', true)->whereNotNull('watch_points')->get();

        if ($subscriptions->isEmpty()) {
            return 0;
        }

        $items = Http::timeout(10)->acceptJson()->get((string) config('raksa.drill_url'))->throw()->json('data');
        $sent = 0;

        foreach (array_slice(is_array($items) ? $items : [], 0, 20) as $item) {
            $drill = is_array($item) ? $this->read($item) : null;
            if ($drill === null) {
                continue;
            }

            foreach ($subscriptions as $sub) {
                $sent += $this->send($drill, $sub) ? 1 : 0;
            }
        }

        return $sent;
    }

    /**
     * Server tiruan tetap dianggap masukan luar: apa pun yang tidak wajar dilewati.
     *
     * @param  array<string, mixed>  $item
     * @return Drill|null
     */
    private function read(array $item): ?array
    {
        $id = $item['id'] ?? null;
        $kind = $item['jenis'] ?? null;
        $created = $item['dibuat'] ?? null;
        $number = static fn (string $key): ?float => is_numeric($item[$key] ?? null) ? (float) $item[$key] : null;
        $lat = $number('lat');
        $lon = $number('lon');

        if (! is_string($id) || $id === '' || strlen($id) > 64 || ! is_string($kind) || ! isset(self::KINDS[$kind]) || ! is_string($created)
            || $lat === null || $lon === null || $lat < -15 || $lat > 10 || $lon < 90 || $lon > 145) {
            return null;
        }

        try {
            $at = Carbon::parse($created);
        } catch (Throwable) {
            return null;
        }

        if ($at->lt(now()->subMinutes(self::FRESH_MINUTES)) || $at->gt(now()->addMinutes(2))) {
            return null;
        }

        return [
            'id' => $id,
            'kind' => $kind,
            'lat' => $lat,
            'lon' => $lon,
            'magnitude' => min(9.5, max(1.0, $number('magnitudo') ?? 6.4)),
            'depth' => min(700.0, max(1.0, $number('kedalaman_km') ?? 10.0)),
            'at' => $at,
        ];
    }

    /** @param  Drill  $drill */
    private function send(array $drill, DeviceSubscription $sub): bool
    {
        [$severity, $radiusKm, $steps] = self::KINDS[$drill['kind']];
        $near = collect($sub->watch_points)
            ->filter(static fn ($pt): bool => is_array($pt) && isset($pt['slot'], $pt['lat'], $pt['lon']))
            ->map(fn (array $pt): array => ['slot' => (int) $pt['slot'], 'km' => $this->geo->haversineKm($drill['lat'], $drill['lon'], (float) $pt['lat'], (float) $pt['lon'])])
            ->filter(static fn (array $pt): bool => $pt['km'] <= $radiusKm);

        if ($near->isEmpty()) {
            return false;
        }

        $slots = $near->pluck('slot')->unique()->sort()->values()->all();
        $fingerprint = hash('sha256', "simulasi|{$drill['id']}");
        $magnitude = number_format($drill['magnitude'], 1, ',', '');
        // Gunungnya sengaja fiktif: nama gunung asli dapat menyebar sebagai kabar bohong.
        [$title, $status] = match ($drill['kind']) {
            'gempa' => ["Gempa M {$magnitude}", 'Gempa kuat, kedalaman ' . round($drill['depth']) . ' km'],
            'tsunami' => ["Gempa M {$magnitude} berpotensi tsunami", 'Berpotensi tsunami'],
            'erupsi' => ['Gunung Simulasi meletus', 'Level III (Siaga)'],
            'awas' => ['Status Gunung Simulasi naik', 'Level IV (Awas)'],
            'abu' => ['Abu letusan Gunung Simulasi', 'Level II (Waspada), abu tipis'],
            default => ['Hujan lebat di daerah lereng', 'Waspada longsor dan lahar'],
        };

        return $this->dispatcher->once($sub->device_uuid, $fingerprint, $slots, [
            'fingerprint' => $fingerprint,
            'severity' => $severity,
            // Domain "test" mengecualikan simulasi dari riwayat peringatan asli di semua klien.
            'domain' => 'test',
            'drill' => true,
            'drill_kind' => $drill['kind'],
            'title' => "SIMULASI: {$title}",
            'official_status' => "SIMULASI: {$status}",
            'official_source' => 'Server tiruan RAKSA',
            'official_published_at' => $drill['at']->copy()->timezone('Asia/Jakarta')->toIso8601String(),
            'disclaimer' => self::DISCLAIMER,
            'matched_slots' => $slots,
            'distance_km' => round((float) $near->min('km'), 1),
            'in_ash_sector' => false,
            'ash_eta_minutes' => null,
            'actions_3_steps' => $steps,
            'map_url' => rtrim((string) config('app.url'), '/') . '/?lat=' . round($drill['lat'], 4) . '&lon=' . round($drill['lon'], 4),
        ]);
    }
}
