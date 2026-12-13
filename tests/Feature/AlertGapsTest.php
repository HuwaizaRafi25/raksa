<?php

namespace Tests\Feature;

use App\Events\CriticalAlertEvent;
use App\Models\AlertDispatch;
use App\Models\DeviceSubscription;
use App\Models\HazardEvent;
use App\Models\Volcano;
use App\Services\Alerts\AlertMatcherService;
use App\Services\Magma\MagmaSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class AlertGapsTest extends TestCase
{
    use RefreshDatabase;

    private string $device;

    protected function setUp(): void
    {
        parent::setUp();
        config(['raksa.magma.base_url' => 'https://vsi.esdm.go.id/data', 'raksa.demo' => false]);
        Event::fake([CriticalAlertEvent::class]);
        $this->device = (string) Str::uuid();
        DeviceSubscription::create(['device_uuid' => $this->device, 'platform' => 'android', 'watch_points' => [['slot' => 1, 'lat' => -8.12, 'lon' => 112.93]], 'last_seen_at' => now()]);
    }

    public function test_bmkg_quake_that_turns_into_a_tsunami_alerts_again_and_survives_the_felt_feed(): void
    {
        $quake = ['DateTime' => now()->toIso8601String(), 'Coordinates' => '-8.3,113.0', 'Magnitude' => '6.0', 'Kedalaman' => '10 km', 'Wilayah' => 'Jawa Timur'];
        $potential = 'Tidak berpotensi tsunami';
        Http::fake(function ($request) use ($quake, &$potential) {
            $row = str_contains($request->url(), 'dirasakan') ? $quake : $quake + ['Potensi' => $potential];

            return Http::response(['Infogempa' => ['gempa' => str_contains($request->url(), 'autogempa') ? $row : [$row]]]);
        });
        $sync = app(MagmaSyncService::class);
        $alerts = app(AlertMatcherService::class);

        $alerts->evaluateHazardEventsByIds($sync->syncEarthquakeBmkg()['newly_created_ids']);
        $potential = 'Berpotensi tsunami untuk diteruskan pada masyarakat';
        Cache::flush();
        $alerts->evaluateHazardEventsByIds($sync->syncEarthquakeBmkg()['newly_created_ids']);

        $this->assertTrue(HazardEvent::sole()->tsunami_potential);
        $this->assertSame([false, true], AlertDispatch::orderBy('id')->get()->pluck('payload.tsunami_potential')->all());
    }

    public function test_the_same_quake_from_two_agencies_alerts_once(): void
    {
        $time = now();
        $ids = collect(['earthquake_bmkg', 'earthquake_magma'])->map(fn (string $domain): string => HazardEvent::create(['domain' => $domain, 'external_id' => $domain, 'title' => 'Gempa', 'metric_primary' => 6.0, 'lat' => -8.3, 'lon' => 113.0, 'raw_payload' => [], 'source_label' => 'BMKG', 'official_published_at' => $time, 'synced_at' => $time])->id)->all();

        app(AlertMatcherService::class)->evaluateHazardEventsByIds($ids);

        $this->assertSame(1, AlertDispatch::count());
    }

    public function test_rise_to_level_four_alerts_and_tells_people_inside_the_radius_to_leave(): void
    {
        Volcano::create(['code' => 'SMR', 'name' => 'Semeru', 'province' => 'Jawa Timur', 'regency' => 'Lumajang', 'lat' => -8.108, 'lon' => 112.922, 'elevation_m' => 3676, 'activity_level' => 4, 'status_label' => 'Level IV (Awas)', 'parsed_radius_km' => 8, 'synced_at' => now()]);
        $alerts = app(AlertMatcherService::class);

        $this->assertSame(0, $alerts->evaluateLevelRises(['SMR' => null]));
        $this->assertSame(0, $alerts->evaluateLevelRises(['SMR' => 4]));
        $this->assertSame(1, $alerts->evaluateLevelRises(['SMR' => 3]));

        $payload = AlertDispatch::sole()->payload;
        $this->assertSame('CRITICAL', $payload['severity']);
        $this->assertStringStartsWith('Keluar dari radius 8 km', $payload['actions_3_steps'][0]);
        $this->assertNull($payload['official_published_at']);
    }

    public function test_drill_is_labelled_and_reaches_only_registered_devices(): void
    {
        $this->artisan('raksa:test-alert', ['device_uuid' => (string) Str::uuid()])->assertFailed();
        $this->artisan('raksa:test-alert', ['device_uuid' => $this->device])->assertSuccessful();

        $this->assertStringStartsWith('LATIHAN', AlertDispatch::sole()->payload['title']);
    }
}
