<?php

declare(strict_types=1);

namespace App\Services\Alerts;

use App\Events\CriticalAlertEvent;
use App\Models\AlertDispatch;
use App\Services\Upstream\DataOrigin;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Throwable;

class AlertDispatcher
{
    /**
     * Anti-spam atomik: simpan ke `alert_dispatches` (unique device_uuid + event_fingerprint),
     * lalu broadcast ke Laravel Reverb hanya jika rekor benar-benar baru dibuat.
     *
     * @param  array<int, int>  $matchedSlots
     * @param  array<string, mixed>  $payload
     */
    public function once(string $deviceUuid, string $fingerprint, array $matchedSlots, array $payload): bool
    {
        $payload = $this->labelDemo($payload);

        try {
            $record = AlertDispatch::firstOrCreate(
                [
                    'device_uuid' => $deviceUuid,
                    'event_fingerprint' => $fingerprint,
                ],
                [
                    'matched_slots' => $matchedSlots,
                    'payload' => $payload,
                    'dispatched_at' => now(),
                ]
            );
        } catch (QueryException) {
            // Race condition duplicate key -> sudah dikirim oleh proses paralel
            return false;
        }

        if (! $record->wasRecentlyCreated) {
            return false;
        }

        // Bungkus broadcast agar jika Reverb sedang restart, rekor `recent-alerts` tetap aman tersimpan
        try {
            broadcast(new CriticalAlertEvent($deviceUuid, $payload));
        } catch (Throwable $e) {
            Log::warning('Broadcast Reverb gagal sementara (payload tetap tersimpan untuk recent-alerts).', [
                'device_uuid' => $deviceUuid,
                'fingerprint' => $fingerprint,
                'exception' => class_basename($e),
            ]);
        }

        return true;
    }

    /**
     * Dengan RAKSA_DEMO=true laporan berasal dari server tiruan, jadi alarmnya tidak boleh menyebut sumber resmi.
     * Gempa BMKG dan analisis hujan tetap data sungguhan.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function labelDemo(array $payload): array
    {
        if (! DataOrigin::isDemo() || in_array($payload['domain'] ?? null, ['test', 'earthquake_bmkg', 'rain_slope'], true)) {
            return $payload;
        }

        return [
            ...$payload,
            'title' => 'DATA CONTOH: ' . ($payload['title'] ?? ''),
            'official_source' => 'Server tiruan RAKSA',
            'disclaimer' => 'DATA CONTOH. Bukan peringatan bencana.',
        ];
    }
}
