<?php

namespace Tests\Feature;

use App\Models\HazardEvent;
use App\Models\Volcano;
use App\Services\Upstream\DataOrigin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MapDetailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['raksa.magma.base_url' => 'https://vsi.esdm.go.id/data']);
        Http::preventStrayRequests();
        Http::fake(['*' => Http::response([], 503)]);
    }

    private function semeru(): Volcano
    {
        Volcano::query()->where('code', 'SMR')->delete();

        return Volcano::query()->create([
            'code' => 'SMR', 'smithsonian_id' => 263300, 'name' => 'Semeru', 'province' => 'Jawa Timur', 'regency' => 'Lumajang', 'lat' => -8.108, 'lon' => 112.922, 'elevation_m' => 3676,
            'timezone' => 'Asia/Jakarta', 'activity_level' => 3, 'status_label' => 'Level III (Siaga)', 'parsed_radius_km' => 5, 'synced_at' => now(), 'official_published_at' => now(), 'origin' => DataOrigin::official(),
            'latest_var_json' => ['recommendation_verbatim' => '1. Jauhi radius 5 km. 2. Waspadai lahar.', 'seismicity_raw' => ['2 kali Harmonik dengan amplitudo 13.0-15.0 mm']],
        ]);
    }

    private function eruption(string $id, int $hoursAgo, int $ash): void
    {
        HazardEvent::query()->create(['domain' => 'volcano_ven', 'external_id' => $id, 'volcano_code' => 'SMR', 'title' => 'Letusan: Semeru', 'metric_primary' => $ash, 'lat' => -8.108, 'lon' => 112.922, 'source_label' => 'MAGMA Indonesia, PVMBG', 'official_published_at' => now()->subHours($hoursAgo), 'synced_at' => now(), 'origin' => DataOrigin::official(), 'raw_payload' => []]);
    }

    public function test_volcano_card_counts_eruptions_and_shows_where_it_is(): void
    {
        $this->semeru();
        $this->eruption('a', 2, 700);
        $this->eruption('b', 50, 1000);

        $sections = collect($this->getJson('/api/v1/raksa/volcanoes/smr/summary')->assertOk()
            ->assertJsonPath('advice.0', 'Jauhi radius 5 km.')->assertJsonPath('tremors.0', '2 kali Harmonik')->json('sections'))->pluck('rows', 'title');

        $this->assertSame('1 dalam 24 jam, 2 dalam 7 hari, 2 dalam 30 hari', $sections['Aktivitas']['Letusan tercatat']);
        $this->assertSame('1.000 m di atas puncak', $sections['Aktivitas']['Abu tertinggi 7 hari']);
        $this->assertSame('8,108 LS, 112,922 BT', $sections['Tentang gunung']['Koordinat kawah']);
        $this->assertArrayNotHasKey('Cuaca di kawah', $sections, 'Cuaca yang gagal diambil tidak boleh tampil sebagai angka.');
    }

    public function test_volcano_page_shows_the_same_numbers_as_the_map_card(): void
    {
        $this->semeru();
        $this->eruption('a', 2, 700);

        $this->get('/gunung-api/SMR')->assertOk()->assertSee('8,108 LS, 112,922 BT')->assertSee('1 dalam 24 jam, 1 dalam 7 hari, 1 dalam 30 hari');
    }

    public function test_event_card_returns_the_report_values(): void
    {
        $quake = HazardEvent::query()->create(['domain' => 'earthquake_bmkg', 'external_id' => 'q', 'title' => 'Gempa', 'metric_primary' => 5.4, 'metric_secondary' => 10, 'lat' => 3.1, 'lon' => 126.9, 'source_label' => 'BMKG', 'official_published_at' => now(), 'synced_at' => now(), 'origin' => DataOrigin::official(), 'raw_payload' => []]);

        $this->getJson("/api/v1/raksa/events/{$quake->id}")->assertOk()->assertJsonPath('sections.0.rows.Koordinat', '3,100 LU, 126,900 BT')->assertJsonPath('sections.0.source', 'BMKG');
        $this->getJson('/api/v1/raksa/volcanoes/XXX/summary')->assertNotFound();
    }
}
