<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AlertDispatch;
use App\Models\DeviceSubscription;
use App\Models\HazardEvent;
use App\Models\Volcano;
use App\Services\Alerts\AlertMatcherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class VolcanoSirenCooldownTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_second_eruption_of_the_same_volcano_does_not_sound_the_siren_again(): void
    {
        $volcano = Volcano::forceCreate(['code' => 'SMR', 'name' => 'Semeru', 'lat' => -8.108, 'lon' => 112.922, 'activity_level' => 3, 'status_label' => 'Level III (Siaga)']);
        DeviceSubscription::create(['device_uuid' => (string) Str::uuid(), 'platform' => 'android', 'watch_points' => [['slot' => 1, 'lat' => -8.15, 'lon' => 112.92]]]);

        $this->erupt($volcano, 'a');
        $this->erupt($volcano, 'b');
        $volcano->forceFill(['activity_level' => 4])->save();
        $this->erupt($volcano, 'c');

        $this->assertSame(['CRITICAL', 'WARNING', 'CRITICAL'], AlertDispatch::orderBy('id')->get()->pluck('payload.severity')->all());
    }

    private function erupt(Volcano $volcano, string $id): void
    {
        $event = HazardEvent::forceCreate([
            'domain' => 'volcano_ven', 'external_id' => $id, 'volcano_code' => $volcano->code, 'title' => 'Erupsi Semeru',
            'source_label' => 'PVMBG', 'official_published_at' => now(), 'synced_at' => now(), 'raw_payload' => [],
        ]);

        app(AlertMatcherService::class)->evaluateHazardEventsByIds([$event->id]);
    }
}
