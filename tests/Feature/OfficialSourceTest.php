<?php

namespace Tests\Feature;

use App\Models\HazardEvent;
use App\Models\Volcano;
use App\Services\Magma\MagmaSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/** Endpoint publik PVMBG: CAP, kerawanan titik, dan ubin peta. */
class OfficialSourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Cache::flush();
        config(['raksa.demo' => false, 'raksa.magma.base_url' => 'https://pvmbg.test/data', 'raksa.magma.public_base_url' => 'https://pvmbg.test/data']);
    }

    #[TestWith(['Level III (Siaga)', 3])]
    #[TestWith(['', null])]
    public function test_cap_feed_sets_the_level_only_when_the_report_states_one(string $label, ?int $level): void
    {
        $this->fakeCap($label);

        app(MagmaSyncService::class)->syncCapFeed();

        $this->assertSame('SMR', HazardEvent::sole()->volcano_code);
        $this->assertSame($level, Volcano::findOrFail('SMR')->activity_level);
        $this->assertNull(Volcano::findOrFail('AGU')->activity_level);
    }

    public function test_place_inside_the_official_radius_is_told_to_leave_first(): void
    {
        $this->semeru(['parsed_radius_km' => 5]);
        Http::fake(['pvmbg.test/*' => Http::response(['data' => ['provinsi' => 'JAWA TIMUR', 'volcano' => ['indga' => 3]]]), '*' => Http::response([], 500)]);

        $actions = $this->getJson('/api/v1/raksa/audit-location?lat=-8.1&lon=112.95')->assertOk()->json('citizen_actions_3_steps');

        $this->assertStringContainsString('Keluar dari radius 5 km', $actions[0]);
    }

    public function test_unreachable_hazard_map_is_reported_as_unavailable(): void
    {
        Http::fake(['*' => Http::response([], 500)]);

        $this->getJson('/api/v1/raksa/audit-location?lat=-8.1&lon=112.95')->assertOk()->assertJsonPath('official_zones_available', false);
    }

    public function test_nearby_cells_without_an_answer_are_marked_unavailable(): void
    {
        Http::fake(['*' => Http::response([], 500)]);

        $this->getJson('/api/v1/raksa/nearby-hazards?lat=-8.1&lon=112.95')->assertOk()->assertJsonPath('missing', 49)->assertJsonPath('items.0.available', false);
    }

    public function test_wind_outage_stops_the_ash_simulation_instead_of_guessing(): void
    {
        Http::fake(['*' => Http::response([], 500)]);

        $this->getJson('/api/v1/raksa/wind-profile?lat=-8.1&lon=112.9')->assertStatus(503);
    }

    public function test_wind_for_a_reported_eruption_starts_at_the_hour_of_the_eruption(): void
    {
        $this->travelTo('2026-12-13 13:00:00');
        Http::fake(['*' => Http::response(['hourly' => ['time' => []]])]);

        $this->getJson('/api/v1/raksa/wind-profile?lat=-8.1&lon=112.9&at=2026-12-13T16:28:00%2B07:00')->assertOk();

        Http::assertSent(fn ($request): bool => $request['start_hour'] === '2026-12-13T09:00' && $request['end_hour'] === '2026-12-14T09:00' && ! isset($request['forecast_hours']));
    }

    #[TestWith(['2026-10-01T00:00:00Z'])]
    #[TestWith(['2026-12-14T13:00:00Z'])]
    #[TestWith(['kemarin-sore'])]
    public function test_wind_is_only_given_for_the_last_month(string $at): void
    {
        $this->travelTo('2026-12-13 13:00:00');

        $this->getJson("/api/v1/raksa/wind-profile?lat=-8.1&lon=112.9&at={$at}")->assertUnprocessable();
    }

    #[TestWith(['nearby-hazards'])]
    #[TestWith(['wind-profile'])]
    public function test_place_outside_indonesia_is_rejected(string $path): void
    {
        $this->getJson("/api/v1/raksa/{$path}?lat=35.6&lon=139.7")->assertUnprocessable();
    }

    #[TestWith(['krb-gunung/8/0/0'])]
    #[TestWith(['krb-gunung/15/26000/16900'])]
    #[TestWith(['lapisan-lain/8/203/132'])]
    public function test_tile_outside_indonesia_or_the_known_layers_is_not_requested(string $tile): void
    {
        $this->get("/peta/{$tile}.png")->assertNotFound();

        Http::assertNothingSent();
    }

    public function test_tile_is_fetched_once_and_never_replaced_by_an_error_page(): void
    {
        $this->useTemporaryTiles();
        Http::fake(['*' => Http::sequence()->push('<html>galat</html>')->push("\x89PNG\r\n")]);

        $this->get('/peta/krb-gunung/8/203/132.png')->assertStatus(503);
        $this->get('/peta/krb-gunung/8/203/132.png')->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get('/peta/krb-gunung/8/203/132.png')->assertOk();

        Http::assertSentCount(2);
    }

    public function test_wind_field_points_where_the_wind_goes(): void
    {
        $this->travelTo('2026-12-13 04:20:00');
        $point = ['hourly' => ['time' => ['2026-12-13T03:00', '2026-12-13T04:00']]];
        foreach (['10m', '850hPa', '500hPa', '250hPa'] as $level) {
            $point['hourly'] += ["wind_speed_{$level}" => [99, 10], "wind_direction_{$level}" => [0, 270]];
        }
        Http::fake(['*' => Http::response(array_fill(0, 360, $point))]);

        $grid = $this->getJson('/api/v1/raksa/wind-field')->assertOk()->assertJsonPath('time', '2026-12-13T04:00:00Z')->json('grid');

        $this->assertEqualsWithDelta(10.0, $grid['levels']['10m']['u'][0], 0.01);
        $this->assertEqualsWithDelta(0.0, $grid['levels']['10m']['v'][0], 0.01);
    }

    public function test_outdated_wind_forecast_is_not_shown_as_current_wind(): void
    {
        $this->travelTo('2026-12-13 09:00:00');
        Http::fake(['*' => Http::response(array_fill(0, 360, ['hourly' => ['time' => ['2026-12-13T03:00']]]))]);

        $this->getJson('/api/v1/raksa/wind-field')->assertStatus(503);
    }

    public function test_incomplete_wind_field_is_unavailable_instead_of_shifted(): void
    {
        Http::fake(['*' => Http::response([['hourly' => ['time' => ['2026-12-13T03:00']]]])]);

        $this->getJson('/api/v1/raksa/wind-field')->assertStatus(503);
    }

    public function test_place_in_krb_three_gets_the_official_instruction_for_the_current_level(): void
    {
        $this->semeru([]);
        Http::fake(['pvmbg.test/*' => Http::response(['data' => ['provinsi' => 'JAWA TIMUR', 'volcano' => ['indga' => 3]]]), '*' => Http::response([], 500)]);

        $actions = $this->getJson('/api/v1/raksa/audit-location?lat=-8.1&lon=112.95')->assertOk()->json('citizen_actions_3_steps');

        $this->assertStringContainsString('tidak diperbolehkan melakukan aktivitas dan mulai menyiapkan diri untuk mengungsi', implode(' ', $actions));
    }

    public function test_quake_zone_puts_drop_cover_hold_before_furniture_preparation(): void
    {
        Http::fake(['pvmbg.test/*' => Http::response(['data' => ['provinsi' => 'JAWA TIMUR', 'earthquake' => ['kelas' => 'Kawasan Rawan Bencana Gempabumi Menengah']]]), '*' => Http::response([], 500)]);

        $actions = $this->getJson('/api/v1/raksa/audit-location?lat=-8.1&lon=112.95')->assertOk()->json('citizen_actions_3_steps');

        $this->assertStringStartsWith('Saat gempa: merunduk', $actions[0]);
        $this->assertStringStartsWith('Dari sekarang: tempelkan lemari', $actions[1]);
    }

    public function test_coastal_quake_zone_keeps_both_the_shaking_and_the_tsunami_step(): void
    {
        Http::fake(['pvmbg.test/*' => Http::response(['data' => ['provinsi' => 'JAWA TIMUR', 'earthquake' => ['kelas' => 'Kawasan Rawan Bencana Gempabumi Tinggi'], 'tsunami' => ['kelas' => 'Tinggi']]]), '*' => Http::response([], 500)]);

        $first = $this->getJson('/api/v1/raksa/audit-location?lat=-8.1&lon=112.95')->assertOk()->json('citizen_actions_3_steps.0');

        $this->assertStringContainsString('merunduk', $first);
        $this->assertStringContainsString('segera ke tempat tinggi', $first);
    }

    private function useTemporaryTiles(): void
    {
        $path = sys_get_temp_dir() . '/raksa-ubin-' . bin2hex(random_bytes(6));
        config(['raksa.tile_path' => $path]);
        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($path));
    }

    /** @param array<string, mixed> $attributes */
    private function semeru(array $attributes): void
    {
        Volcano::create(['code' => 'SMR', 'name' => 'Semeru', 'province' => 'Jawa Timur', 'regency' => 'Lumajang', 'lat' => -8.108, 'lon' => 112.922, 'elevation_m' => 3676, 'activity_level' => 3, 'status_label' => 'Siaga', 'synced_at' => now(), ...$attributes]);
    }

    private function fakeCap(string $level): void
    {
        $alert = <<<XML
        <alert xmlns="urn:oasis:names:tc:emergency:cap:1.2"><identifier>urn:magma:ven:uji-0001</identifier><sent>2026-12-12T12:15:00+00:00</sent>
        <info><headline>Semeru — Erupsi</headline><description>Terjadi erupsi.</description><instruction>1. Tidak beraktivitas dalam radius 5 km dari kawah.</instruction>
        <parameter><valueName>alert_level</valueName><value>{$level}</value></parameter>
        <area><areaDesc>Semeru</areaDesc><geocode><valueName>GVP</valueName><value>263300</value></geocode></area></info></alert>
        XML;
        Http::fake([
            '*uji-0001*' => Http::response($alert),
            '*' => Http::response('<feed xmlns="http://www.w3.org/2005/Atom"><entry><id>urn:magma:ven:uji-0001</id></entry></feed>'),
        ]);
    }
}
