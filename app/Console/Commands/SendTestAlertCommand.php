<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Events\CriticalAlertEvent;
use App\Models\AlertDispatch;
use App\Models\DeviceSubscription;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class SendTestAlertCommand extends Command
{
    protected $signature = 'raksa:test-alert
        {device_uuid : Perangkat yang sudah terdaftar}
        {--severity=CRITICAL : CRITICAL|WARNING|ADVISORY}';

    protected $description = 'Mengirim peringatan bertulisan LATIHAN ke satu perangkat untuk menguji jalur alarm.';

    public function handle(): int
    {
        $uuid = strtolower((string) $this->argument('device_uuid'));
        $severity = strtoupper((string) $this->option('severity'));

        if (! in_array($severity, ['CRITICAL', 'WARNING', 'ADVISORY'], true) || ! DeviceSubscription::query()->whereKey($uuid)->exists()) {
            $this->error('Perangkat belum terdaftar atau tingkat tidak dikenal.');

            return self::FAILURE;
        }

        // Tanpa nama gunung, kekuatan, atau status: latihan tidak boleh terbaca sebagai kejadian sungguhan.
        $payload = [
            'fingerprint' => hash('sha256', 'latihan|' . Str::uuid()),
            'severity' => $severity,
            'domain' => 'test',
            'title' => 'LATIHAN: ini bukan kejadian sungguhan',
            'official_status' => 'LATIHAN',
            'official_source' => 'RAKSA (latihan)',
            'official_published_at' => now('Asia/Jakarta')->toIso8601String(),
            'disclaimer' => 'LATIHAN. Bukan peringatan bencana.',
            'matched_slots' => [1],
            'distance_km' => null,
            'in_ash_sector' => false,
            'ash_eta_minutes' => null,
            'actions_3_steps' => ['LATIHAN: pastikan sirine terdengar.', 'LATIHAN: tekan tombol matikan.', 'LATIHAN: tidak perlu mengungsi.'],
            'map_url' => rtrim((string) config('app.url'), '/') . '/',
        ];

        AlertDispatch::create(['device_uuid' => $uuid, 'event_fingerprint' => $payload['fingerprint'], 'matched_slots' => [1], 'payload' => $payload, 'dispatched_at' => now()]);
        broadcast(new CriticalAlertEvent($uuid, $payload));
        $this->info('Latihan terkirim.');

        return self::SUCCESS;
    }
}
