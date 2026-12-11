<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CriticalAlertEvent implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public readonly string $deviceUuid,
        public readonly array $payload
    ) {}

    /**
     * Addendum A.4: Public Channel berbasis UUIDv4 128-bit (tanpa auth/login).
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new Channel("raksa.device.{$this->deviceUuid}"),
        ];
    }

    /**
     * Addendum A.4: Nama event di frame mentah Pusher Protocol v7 tepat "raksa.alert.critical".
     */
    public function broadcastAs(): string
    {
        return 'raksa.alert.critical';
    }

    /**
     * Payload JSON yang dikirim ke Android & Web (100% identik dengan Bab 6 & endpoint recent-alerts).
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return $this->payload;
    }
}