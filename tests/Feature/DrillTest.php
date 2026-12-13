<?php

declare(strict_types=1);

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

class DrillTest extends TestCase
{
    use RefreshDatabase;

    private const FEED = 'https://tiruan.test/data/api/public/simulasi';

    protected function setUp(): void
    {
        parent::setUp();

        config(['raksa.drill_url' => self::FEED, 'raksa.magma.base_url' => 'https://vsi.esdm.go.id/data', 'raksa.demo' => false]);
        Http::preventStrayRequests();
        Event::fake([CriticalAlertEvent::class]);
    }

    private function device(bool $accepts = true, float $lat = -7.25, float $lon = 112.75): string
    {
        $uuid = (string) Str::uuid();
        $this->postJson('/api/v1/raksa/devices/subscribe', ['device_uuid' => $uuid, 'accepts_drills' => $accepts, 'watch_points' => [['slot' => 1, 'lat' => $lat, 'lon' => $lon]]])->assertOk();

        return $uuid;
    }

    /** @param  array<string, mixed>  $changes */
    private function feed(array $changes = []): void
    {
        Http::fake([self::FEED => Http::response(['data' => [[
            'id' => 'sim-1', 'jenis' => 'gempa', 'lat' => -7.3, 'lon' => 112.7, 'magnitudo' => 6.4, 'kedalaman_km' => 10, 'dibuat' => now()->toIso8601String(), ...$changes,
        ]]])]);
    }

    #[TestWith(['gempa', 'CRITICAL'])]
    #[TestWith(['tsunami', 'CRITICAL'])]
    #[TestWith(['erupsi', 'CRITICAL'])]
    #[TestWith(['awas', 'CRITICAL'])]
    #[TestWith(['abu', 'WARNING'])]
    #[TestWith(['longsor', 'ADVISORY'])]
    public function test_every_kind_reaches_the_phone_and_says_it_is_a_simulation(string $kind, string $severity): void
    {
        $uuid = $this->device();
        $this->feed(['jenis' => $kind, 'lat' => -7.26, 'lon' => 112.76]);

        $this->artisan('raksa:simulasi')->assertSuccessful();

        $payload = AlertDispatch::sole()->payload;
        $this->assertSame($severity, $payload['severity']);
        $this->assertSame('test', $payload['domain']);
        $this->assertStringStartsWith('SIMULASI: ', $payload['title']);
        $this->assertStringStartsWith('SIMULASI: ', $payload['official_status']);
        $this->assertStringNotContainsString('PVMBG', $payload['official_source']);
        $this->assertCount(3, $payload['actions_3_steps']);
        Event::assertDispatched(CriticalAlertEvent::class, static fn (CriticalAlertEvent $e): bool => $e->deviceUuid === $uuid);
    }

    public function test_a_phone_that_did_not_opt_in_never_gets_a_simulation(): void
    {
        $this->device(accepts: false);
        $this->feed();

        $this->artisan('raksa:simulasi')->assertSuccessful();

        $this->assertSame(0, AlertDispatch::count());
        Http::assertNothingSent();
    }

    public function test_a_distant_phone_is_left_alone_and_one_simulation_rings_once(): void
    {
        $near = $this->device();
        $this->device(lat: 3.6, lon: 98.7);
        $this->feed();

        $this->artisan('raksa:simulasi')->assertSuccessful();
        $this->artisan('raksa:simulasi')->assertSuccessful();

        $this->assertSame($near, AlertDispatch::sole()->device_uuid);
    }

    /** @param  array<string, mixed>  $changes */
    #[TestWith([['jenis' => 'banjir']])]
    #[TestWith([['lat' => 'x']])]
    #[TestWith([['lat' => 51.5]])]
    #[TestWith([['dibuat' => '2020-01-01T00:00:00Z']])]
    #[TestWith([['dibuat' => 'kapan-kapan']])]
    #[TestWith([['id' => '']])]
    public function test_odd_or_old_items_are_skipped(array $changes): void
    {
        $this->device();
        $this->feed($changes);

        $this->artisan('raksa:simulasi')->assertSuccessful();

        $this->assertSame(0, AlertDispatch::count());
    }

    public function test_a_failing_simulation_server_is_reported(): void
    {
        $this->device();
        Http::fake([self::FEED => Http::response('', 500)]);

        $this->artisan('raksa:simulasi')->assertFailed();
    }

    public function test_no_request_is_made_when_the_address_is_empty(): void
    {
        config(['raksa.drill_url' => '']);
        $this->device();

        $this->artisan('raksa:simulasi')->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_a_simulated_quake_never_silences_a_real_one(): void
    {
        $this->device();
        $this->feed(['magnitudo' => 5.5]);
        $this->artisan('raksa:simulasi')->assertSuccessful();

        $real = HazardEvent::create(['domain' => 'earthquake_bmkg', 'external_id' => 'nyata', 'title' => 'Gempa M 5,5', 'lat' => -7.3, 'lon' => 112.7, 'metric_primary' => 5.5, 'raw_payload' => [], 'source_label' => 'BMKG', 'official_published_at' => now(), 'synced_at' => now()]);

        $this->assertSame(1, app(AlertMatcherService::class)->evaluateHazardEventsByIds([$real->id]));
    }

    public function test_tests_are_returned_for_ten_minutes_only_when_asked(): void
    {
        $uuid = $this->device();
        $this->artisan('raksa:test-alert', ['device_uuid' => $uuid])->assertSuccessful();

        $this->assertCount(0, $this->getJson("/api/v1/raksa/devices/{$uuid}/recent-alerts")->json('alerts'));
        $this->assertCount(1, $this->getJson("/api/v1/raksa/devices/{$uuid}/recent-alerts?include_tests=1")->json('alerts'));

        $this->travel(11)->minutes();
        $this->assertCount(0, $this->getJson("/api/v1/raksa/devices/{$uuid}/recent-alerts?include_tests=1")->json('alerts'));
    }

    public function test_quake_threshold_is_the_same_for_every_phone(): void
    {
        DeviceSubscription::create(['device_uuid' => (string) Str::uuid(), 'platform' => 'android', 'watch_points' => [['slot' => 1, 'lat' => -7.25, 'lon' => 112.75]], 'min_quake_mag' => 8.0, 'last_seen_at' => now()]);
        $quake = static fn (string $id, float $mag): HazardEvent => HazardEvent::create(['domain' => 'earthquake_bmkg', 'external_id' => $id, 'title' => "Gempa {$id}", 'lat' => -7.3, 'lon' => 112.7, 'metric_primary' => $mag, 'raw_payload' => [], 'source_label' => 'BMKG', 'official_published_at' => now(), 'synced_at' => now()]);

        $this->assertSame(0, app(AlertMatcherService::class)->evaluateHazardEventsByIds([$quake('kecil', 4.9)->id]));
        $this->assertSame(1, app(AlertMatcherService::class)->evaluateHazardEventsByIds([$quake('cukup', 5.0)->id]));
    }

    public function test_alerts_built_from_the_mock_server_do_not_claim_an_official_source(): void
    {
        config(['raksa.magma.base_url' => 'https://tiruan.test/data', 'raksa.demo' => true]);
        $this->device(lat: -8.12, lon: 112.93);
        Volcano::create(['code' => 'SMR', 'name' => 'Semeru', 'province' => 'Jawa Timur', 'regency' => 'Lumajang', 'lat' => -8.108, 'lon' => 112.922, 'elevation_m' => 3676, 'activity_level' => 3, 'status_label' => 'Level III', 'synced_at' => now(), 'origin' => 'tiruan.test']);
        $event = HazardEvent::create(['domain' => 'volcano_ven', 'external_id' => 'ven-1', 'volcano_code' => 'SMR', 'title' => 'Erupsi Semeru', 'raw_payload' => [], 'source_label' => 'MAGMA Indonesia, PVMBG', 'official_published_at' => now(), 'synced_at' => now(), 'origin' => 'tiruan.test']);

        app(AlertMatcherService::class)->evaluateHazardEventsByIds([$event->id]);

        $payload = AlertDispatch::sole()->payload;
        $this->assertStringStartsWith('DATA CONTOH: ', $payload['title']);
        $this->assertSame('Server tiruan RAKSA', $payload['official_source']);
    }
}
