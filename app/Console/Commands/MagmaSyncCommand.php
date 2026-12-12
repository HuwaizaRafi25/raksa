<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Alerts\AlertMatcherService;
use App\Services\Magma\MagmaSyncService;
use Illuminate\Console\Command;

class MagmaSyncCommand extends Command
{
    protected $signature = 'magma:sync
        {--only=all : Target sinkronisasi (all|volcanoes|var|ven|vona|landslides|quakes|bmkg|press)}';

    protected $description = 'Menyinkronkan data kebencanaan resmi dari MAGMA PVMBG & BMKG ke database RAKSA serta mengevaluasi alarm perangkat.';

    public function handle(MagmaSyncService $sync, AlertMatcherService $alertMatcher): int
    {
        $only = strtolower((string) $this->option('only'));
        $targets = $only === 'all'
            ? ['volcanoes', 'var', 'ven', 'vona', 'landslides', 'quakes', 'bmkg', 'press']
            : array_map('trim', explode(',', $only));

        $newEventIds = [];

        foreach ($targets as $target) {
            $result = match ($target) {
                'volcanoes' => $sync->syncVolcanoList(),
                'var' => $sync->syncVolcanoVar(),
                'ven' => $sync->syncVolcanoVen(),
                'vona' => $sync->syncVolcanoVona(),
                'landslides' => $sync->syncGroundMovements(),
                'quakes' => $sync->syncEarthquakeMagma(),
                'bmkg' => $sync->syncEarthquakeBmkg(),
                'press' => $sync->syncPressReleases(),
                default => null,
            };

            if ($result === null) {
                $this->warn("Target tidak dikenal: {$target}");
                continue;
            }

            if ($result['ok']) {
                $this->info("[OK] {$target}: {$result['synced']} data tersinkronisasi.");
                if (! empty($result['newly_created_ids'])) {
                    array_push($newEventIds, ...$result['newly_created_ids']);
                }
            } else {
                $this->warn("[DEGRADED] {$target}: gagal mengambil data segar dari hulu (cache lama dipertahankan).");
            }
        }

        // Evaluasi kejadian baru terhadap seluruh perangkat terdaftar (Laravel Reverb + recent-alerts)
        if ($newEventIds !== []) {
            $sent = $alertMatcher->evaluateHazardEventsByIds(array_values(array_unique($newEventIds)));
            $this->info("[ALERT] {$sent} alarm kritis dikirimkan ke perangkat terdampak.");
        }

        return self::SUCCESS;
    }
}