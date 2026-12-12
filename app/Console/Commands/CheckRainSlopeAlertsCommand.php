<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Alerts\AlertMatcherService;
use Illuminate\Console\Command;

class CheckRainSlopeAlertsCommand extends Command
{
    protected $signature = 'raksa:check-rain-alerts';

    protected $description = 'Mengevaluasi Indeks Kewaspadaan Hujan-Lereng (Bab 7.2) bagi seluruh perangkat aktif.';

    public function handle(AlertMatcherService $alertMatcher): int
    {
        $sent = $alertMatcher->evaluateRainSlopeForActiveDevices();
        $this->info("[RAIN-SLOPE] Evaluasi selesai. {$sent} alarm hujan-lereng kritis dikirim.");

        return self::SUCCESS;
    }
}