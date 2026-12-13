<?php

namespace Tests\Feature;

use App\Models\HazardEvent;
use App\Models\Volcano;
use App\Services\Magma\MagmaSyncService;
use App\Services\Security\HtmlSanitizerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/** Isi laporan resmi harus sampai utuh: teks, jarak bahaya, dan fotonya. */
class MagmaReportDetailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Http::preventStrayRequests();
        Cache::flush();
        config(['raksa.demo' => false, 'raksa.magma.base_url' => 'https://pvmbg.test/data', 'raksa.magma.public_base_url' => 'https://pvmbg.test/data', 'raksa.magma.token' => 'uji']);
    }

    public function test_text_wrapped_in_word_markup_is_kept_while_scripts_are_removed(): void
    {
        $clean = app(HtmlSanitizerService::class)->sanitizeHtml('<p class="MsoNormal"><span style="color: black;">Jauhi tebing.</span><script>alert(1)</script></p>');

        $this->assertSame('<p>Jauhi tebing.</p>', $clean);
    }

    #[TestWith(['di dalam radius 4 kilometer dari kawah', 4.0])]
    #[TestWith(['wilayah radius 1500 meter dari pusat kawah', 1.5])]
    #[TestWith(['radius 1,5 km, serta radius 4 km sektoral', 4.0])]
    #[TestWith(['sejauh 500 meter dari tepi sungai', null])]
    public function test_radius_is_read_in_every_unit_pvmbg_uses(string $recommendation, ?float $km): void
    {
        $this->assertSame($km, Volcano::radiusIn($recommendation));
    }

    public function test_longer_sector_distance_is_reported_next_to_the_radius(): void
    {
        $volcano = new Volcano(['parsed_radius_km' => 5, 'latest_var_json' => ['recommendation_verbatim' => 'Sejauh 13 km di Besuk Kobokan, awan panas hingga 17 km. Radius 5 km dari puncak.']]);

        $this->assertSame(17.0, $volcano->sectoralKm());
    }

    public function test_landslide_report_keeps_the_full_text_and_photos_and_is_fetched_once(): void
    {
        $row = ['id' => 'uji-1', 'judul' => 'Longsor Uji', 'iso_datetime' => now()->toIso8601String(), 'deskripsi' => 'Potongan…', 'rekomendasi' => 'Potongan…', 'updated_at' => 'a', 'latitude' => null, 'longitude' => null];
        Http::fake([
            '*/ground-movement/uji-1*' => Http::response(['data' => ['laporan' => ['deskripsi' => '<p><span>Isi lengkap laporan.</span></p>', 'foto_kejadian' => ['https://pvmbg.test/foto-1.jpg']], 'rekomendasi' => ['<p>Segera pindah dari lereng.</p>']]]),
            '*/ground-movement*' => Http::response(['data' => [$row]]),
        ]);

        app(MagmaSyncService::class)->syncGroundMovements();
        Cache::flush();
        app(MagmaSyncService::class)->syncGroundMovements();

        $this->get('/laporan/' . HazardEvent::sole()->id)->assertSee('Isi lengkap laporan.')->assertSee('Segera pindah dari lereng.')->assertSee('https://pvmbg.test/foto-1.jpg')->assertDontSee('Potongan');
        $this->assertCount(1, Http::recorded(fn ($request): bool => str_contains($request->url(), 'uji-1')));
    }
}
