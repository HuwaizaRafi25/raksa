<?php

namespace Tests\Feature;

use App\Models\HazardEvent;
use App\Models\Volcano;
use App\Services\Upstream\DataOrigin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class RumorCheckTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['raksa.demo' => false]);
        Volcano::create(['code' => 'SMR', 'name' => 'Semeru', 'province' => 'Jawa Timur', 'regency' => 'Lumajang', 'lat' => -8.108, 'lon' => 112.922, 'elevation_m' => 3676, 'activity_level' => 3, 'status_label' => 'Siaga', 'synced_at' => now()]);
    }

    public function test_rumor_matching_a_recent_official_report_lists_that_report(): void
    {
        $this->eruption();

        $this->check('Semeru meletus lagi!!')->assertSee('Ada 1 laporan resmi yang mirip')->assertSee('Gunung Semeru meletus');
    }

    public function test_exaggerated_level_is_contrasted_with_the_official_level(): void
    {
        $this->check('Status Semeru naik jadi Awas')->assertSee('Kabar menyebut Awas')->assertSee('menyebut Siaga');
    }

    public function test_unmatched_rumor_is_never_declared_a_hoax(): void
    {
        $this->quake('Wilayah Tanggamus');

        $html = $this->check('gempa besar di Cianjur')->assertSee('Belum ada laporan resmi yang cocok')->getContent();
        $this->assertStringNotContainsString('hoaks', Str::between($html, 'id="hasil"', '</section>'));
    }

    public function test_stale_archive_cannot_claim_that_no_report_exists(): void
    {
        $this->quake('Tanggamus', ['synced_at' => now()->subHours(3)]);

        $this->check('gempa besar di Cianjur')->assertSee('Belum bisa dipastikan')->assertDontSee('Belum ada laporan resmi yang cocok');
    }

    public function test_old_report_is_offered_when_the_rumor_recycles_old_news(): void
    {
        $this->eruption(['official_published_at' => now()->subDays(20)]);

        $this->check('Semeru meletus')->assertSee('Mungkin ini kabar lama');
    }

    #[TestWith(['Besok akan ada gempa besar', true])]
    #[TestWith(['Barusan gempa di Cianjur', false])]
    public function test_only_predictions_get_the_prediction_warning(string $rumor, bool $warns): void
    {
        $response = $this->check($rumor);

        $warns ? $response->assertSee('ramalan gempa') : $response->assertDontSee('ramalan gempa');
    }

    public function test_tsunami_rumor_tells_people_on_the_coast_not_to_wait(): void
    {
        $this->check('katanya ada tsunami')->assertSee('Naik ke tempat tinggi sekarang');
    }

    public function test_rumor_text_is_escaped(): void
    {
        $this->check('</textarea><script>alert(1)</script> Semeru')->assertOk()->assertDontSee('<script>alert(1)', false);
    }

    private function check(string $rumor): \Illuminate\Testing\TestResponse
    {
        return $this->get('/cek-fakta?' . http_build_query(['kabar' => $rumor]));
    }

    /** @param array<string, mixed> $attributes */
    private function eruption(array $attributes = []): void
    {
        $this->event(['domain' => 'volcano_ven', 'volcano_code' => 'SMR', 'title' => 'Erupsi Semeru', ...$attributes]);
    }

    /** @param array<string, mixed> $attributes */
    private function quake(string $place, array $attributes = []): void
    {
        $this->event(['domain' => 'earthquake_bmkg', 'title' => 'Gempa', 'metric_primary' => 5.1, 'raw_payload' => ['Wilayah' => $place], ...$attributes]);
    }

    /** @param array<string, mixed> $attributes */
    private function event(array $attributes): void
    {
        HazardEvent::create(['external_id' => (string) Str::uuid(), 'raw_payload' => [], 'source_label' => 'uji', 'official_published_at' => now()->subHour(), 'synced_at' => now(), 'origin' => DataOrigin::official(), ...$attributes]);
    }
}
