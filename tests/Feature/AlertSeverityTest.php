<?php

namespace Tests\Feature;

use App\Events\CriticalAlertEvent;
use App\Models\AlertDispatch;
use App\Models\DeviceSubscription;
use App\Models\HazardEvent;
use App\Models\Volcano;
use App\Services\Alerts\AlertMatcherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AlertSeverityTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith([2, 'WARNING'])]
    #[TestWith([3, 'CRITICAL'])]
    public function test_eruption_report_is_critical_only_from_level_three(int $level, string $severity): void
    {
        config(['raksa.magma.base_url' => 'https://vsi.esdm.go.id/data', 'raksa.demo' => false]);
        Http::preventStrayRequests();
        Event::fake([CriticalAlertEvent::class]);
        Volcano::create(['code' => 'SMR', 'name' => 'Semeru', 'province' => 'Jawa Timur', 'regency' => 'Lumajang', 'lat' => -8.108, 'lon' => 112.922, 'elevation_m' => 3676, 'activity_level' => $level, 'status_label' => "Level {$level}", 'synced_at' => now()]);
        DeviceSubscription::create(['device_uuid' => (string) Str::uuid(), 'platform' => 'android', 'watch_points' => [['slot' => 1, 'lat' => -8.12, 'lon' => 112.93]], 'last_seen_at' => now()]);
        $event = HazardEvent::create(['domain' => 'volcano_ven', 'external_id' => 'ven-1', 'volcano_code' => 'SMR', 'title' => 'Erupsi Semeru', 'raw_payload' => [], 'source_label' => 'MAGMA Indonesia, PVMBG', 'official_published_at' => now(), 'synced_at' => now()]);

        app(AlertMatcherService::class)->evaluateHazardEventsByIds([$event->id]);

        $this->assertSame($severity, AlertDispatch::sole()->payload['severity']);
    }
}
