<?php

namespace Tests\Feature;

use App\Models\HazardEvent;
use App\Models\Volcano;
use App\Services\Upstream\DataOrigin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['raksa.demo' => false]);
    }

    #[TestWith(['/'])]
    #[TestWith(['/laporan'])]
    #[TestWith(['/gunung-api'])]
    #[TestWith(['/simulasi'])]
    #[TestWith(['/cek-fakta'])]
    #[TestWith(['/edukasi'])]
    #[TestWith(['/paspor-siaga'])]
    #[TestWith(['/tentang'])]
    #[TestWith(['/privasi'])]
    public function test_page_offers_the_emergency_number_and_cannot_be_framed(string $path): void
    {
        $this->get($path)
            ->assertOk()
            ->assertSee('href="tel:112"', false)
            ->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_simulation_page_has_no_personal_location_search(): void
    {
        $this->get('/simulasi')->assertOk()->assertDontSee('data-place', false)->assertSee('data-sim-pick', false);
        $this->get('/')->assertOk()->assertSee('data-place', false);
    }

    public function test_summary_without_any_synced_data_says_it_was_never_synced(): void
    {
        $this->getJson('/api/v1/raksa/summary')
            ->assertOk()
            ->assertJsonPath('freshness.never_synced', true)
            ->assertHeader('X-Data-Stale', '1');
    }

    public function test_empty_archive_is_not_presented_as_no_events(): void
    {
        $this->get('/laporan')->assertSee('Ini bukan berarti tidak ada kejadian');
    }

    public function test_reports_can_be_filtered_by_type(): void
    {
        $this->event(['domain' => 'volcano_ven', 'volcano_code' => $this->volcano()->code]);
        $this->event(['domain' => 'earthquake_bmkg', 'title' => 'Gempa', 'metric_primary' => 5.4]);

        $this->get('/laporan?jenis=gempa')->assertSee('Gempa M 5,4')->assertDontSee('Gunung Semeru meletus');
    }

    public function test_report_switch_lists_every_type_and_keeps_shared_filters(): void
    {
        $page = $this->get('/laporan?jenis=gempa&q=palu')->assertOk();

        foreach (['letusan', 'abu-penerbangan', 'gempa', 'gerakan-tanah', 'siaran-pers'] as $type) {
            $page->assertSee('/laporan?q=palu&amp;jenis=' . $type, false);
        }
        $page->assertSee('Kekuatan gempa')->assertDontSee('Semua gunung');
        $this->get('/gunung-api')->assertSee('/laporan?jenis=gerakan-tanah', false);
    }

    public function test_quakes_can_be_filtered_by_least_magnitude(): void
    {
        $this->event(['domain' => 'earthquake_bmkg', 'title' => 'Gempa', 'metric_primary' => 5.4]);
        $this->event(['domain' => 'earthquake_bmkg', 'title' => 'Gempa', 'metric_primary' => 3.2]);

        // Saringan gunung tidak berlaku untuk gempa, jadi tidak boleh mengosongkan daftar.
        $this->get('/laporan?jenis=gempa&magnitudo=5&gunung=SMR')->assertSee('Gempa M 5,4')->assertDontSee('Gempa M 3,2')->assertSee('1 laporan cocok');
    }

    public function test_invalid_report_filter_is_ignored_instead_of_failing(): void
    {
        $this->event(['domain' => 'earthquake_bmkg', 'title' => 'Gempa', 'metric_primary' => 5.4]);

        $this->get('/laporan?jenis=apa&dari=kemarin&gunung=' . urlencode("' OR 1=1"))->assertOk()->assertSee('Gempa M 5,4');
    }

    public function test_report_from_the_mock_server_is_hidden_from_the_public(): void
    {
        $event = $this->event(['origin' => 'mock.test']);

        $this->get("/laporan/{$event->id}")->assertNotFound();
        $this->getJson('/api/v1/raksa/events')->assertJsonCount(0, 'items');
    }

    public function test_source_text_is_escaped_on_the_report_page(): void
    {
        $event = $this->event(['recommendation_text' => '1. Jauhi kawah <script>alert(1)</script>', 'summary_text' => '"><img src=x onerror=alert(1)>']);

        $this->get("/laporan/{$event->id}")->assertOk()->assertSee('Jauhi kawah')->assertDontSee('<script>alert(1)', false)->assertDontSee('<img src=x', false);
    }

    public function test_volcano_without_an_official_level_is_unknown_not_normal(): void
    {
        $this->volcano(['activity_level' => null, 'status_label' => 'Tingkat belum diketahui']);

        $this->get('/gunung-api/smr')->assertOk()->assertSee('Belum diketahui')->assertDontSee('>Normal<', false);
        $this->getJson('/api/v1/raksa/volcanoes')->assertJsonPath('items.0.activity_level', null);
    }

    /** @param array<string, mixed> $attributes */
    private function event(array $attributes = []): HazardEvent
    {
        return HazardEvent::create([
            'domain' => 'volcano_ven', 'external_id' => (string) Str::uuid(), 'title' => 'Erupsi Teramati', 'raw_payload' => [],
            'source_label' => 'MAGMA Indonesia, PVMBG', 'official_published_at' => now()->subHour(), 'synced_at' => now(), 'origin' => DataOrigin::official(),
            ...$attributes,
        ]);
    }

    /** @param array<string, mixed> $attributes */
    private function volcano(array $attributes = []): Volcano
    {
        return Volcano::create(['code' => 'SMR', 'name' => 'Semeru', 'province' => 'Jawa Timur', 'regency' => 'Lumajang', 'lat' => -8.108, 'lon' => 112.922, 'elevation_m' => 3676, 'activity_level' => 3, 'status_label' => 'Siaga', 'synced_at' => now(), ...$attributes]);
    }
}
