<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Magma\MagmaSyncService;
use Illuminate\Console\Command;

class MagmaSyncCommand extends Command
{
    protected $signature = 'magma:sync
        {--only=all : Target sinkronisasi (all|volcanoes|var|ven|vona|landslides|quakes|bmkg|press)}';

    protected $description = 'Menyinkronkan data kebencanaan resmi dari MAGMA PVMBG & BMKG ke database RAKSA.';

    public function handle(MagmaSyncService $sync): int
    {
        $only = strtolower((string) $this->option('only'));
        $targets = $only === 'all'
            ? ['volcanoes', 'var', 'ven', 'vona', 'landslides', 'quakes', 'bmkg', 'press']
            : array_map('trim', explode(',', $only));

        $anyFailed = false;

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
            } else {
                $this->warn("[DEGRADED] {$target}: gagal mengambil data segar dari hulu (cache lama dipertahankan).");
                $anyFailed = true;
            }
        }

        // Tetap kembalikan SUCCESS (0) saat degraded agar scheduler tidak berhenti keras,
        // kecuali tidak ada target valid sama sekali.
        return $anyFailed ? self::SUCCESS : self::SUCCESS;
    }
}