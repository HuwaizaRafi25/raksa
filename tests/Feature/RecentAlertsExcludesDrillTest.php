<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AlertDispatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class RecentAlertsExcludesDrillTest extends TestCase
{
    use RefreshDatabase;

    public function test_recent_alerts_never_returns_drill_alerts(): void
    {
        $uuid = (string) Str::uuid();
        $this->postJson('/api/v1/raksa/devices/subscribe', ['device_uuid' => $uuid, 'watch_points' => [['slot' => 1, 'lat' => -7.5, 'lon' => 110.4]]])->assertOk();

        AlertDispatch::create(['device_uuid' => $uuid, 'event_fingerprint' => 'latihan-1', 'matched_slots' => [1], 'payload' => ['fingerprint' => 'latihan-1', 'severity' => 'CRITICAL', 'domain' => 'test'], 'dispatched_at' => now()]);
        AlertDispatch::create(['device_uuid' => $uuid, 'event_fingerprint' => 'nyata-1', 'matched_slots' => [1], 'payload' => ['fingerprint' => 'nyata-1', 'severity' => 'CRITICAL', 'domain' => 'volcano_status'], 'dispatched_at' => now()]);

        $alerts = $this->getJson("/api/v1/raksa/devices/{$uuid}/recent-alerts")->assertOk()->json('alerts');

        $this->assertCount(1, $alerts);
        $this->assertSame('nyata-1', $alerts[0]['fingerprint']);
    }
}
