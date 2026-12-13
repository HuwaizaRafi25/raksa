<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Magma\OfficialTileStore;
use Illuminate\Console\Command;

class WarmMapTilesCommand extends Command
{
    protected $signature = 'raksa:peta {--zoom=7 : Zoom terdalam yang disiapkan (4 sampai 9)} {--segarkan : Hapus ubin lama lebih dulu}';

    protected $description = 'Simpan peta kerawanan resmi PVMBG untuk pandangan nasional agar langsung muncul.';

    public function handle(OfficialTileStore $tiles): int
    {
        if ($this->option('segarkan')) {
            $tiles->clear();
        }

        $failed = 0;
        foreach (array_keys($tiles->layers()) as $layer) {
            $new = 0;
            for ($z = OfficialTileStore::MIN_ZOOM; $z <= min(9, (int) $this->option('zoom')); $z++) {
                $result = $tiles->warm($layer, $z);
                $new += $result['new'];
                $failed += $result['failed'];
            }
            $this->line("{$layer}: {$new} ubin baru");
        }
        $this->info($failed === 0 ? 'Peta siap.' : "{$failed} ubin gagal diambil. Jalankan lagi untuk melengkapi.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
