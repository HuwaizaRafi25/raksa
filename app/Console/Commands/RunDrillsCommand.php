<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Alerts\DrillService;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;

class RunDrillsCommand extends Command
{
    protected $signature = 'raksa:simulasi';

    protected $description = 'Mengirim simulasi bencana dari server tiruan ke perangkat yang ikut simulasi.';

    public function handle(DrillService $drills): int
    {
        if (! $drills->enabled()) {
            $this->info('Simulasi mati: RAKSA_DRILL_URL kosong.');

            return self::SUCCESS;
        }

        try {
            $this->info($drills->run() . ' alarm simulasi terkirim.');
        } catch (ConnectionException|RequestException) {
            $this->error('Server simulasi tidak bisa dihubungi.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
