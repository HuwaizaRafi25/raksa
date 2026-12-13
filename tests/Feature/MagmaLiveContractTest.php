<?php

namespace Tests\Feature;

use App\Models\HazardEvent;
use App\Models\UpstreamToken;
use App\Services\Magma\MagmaSyncService;
use App\Services\Magma\MagmaTokenManager;
use App\Services\Raksa\EventPresenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

/** Perilaku API MAGMA menurut dokumentasi resmi PVMBG. */
class MagmaLiveContractTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Cache::flush();
        config(['raksa.demo' => false, 'raksa.magma.base_url' => 'https://pvmbg.test/data', 'raksa.magma.public_base_url' => 'https://pvmbg.test/data', 'raksa.magma.app_id' => 'uji', 'raksa.magma.secret_key' => 'uji', 'raksa.magma.token' => 'token-uji']);
    }

    public function test_token_stays_valid_until_the_end_of_its_expiry_date(): void
    {
        $this->freezeTime();
        $this->travelTo('2026-12-13 23:00:00 UTC');
        Http::fake(['*' => Http::response(['token' => 'abc', 'expired_at' => '2026-12-13 00:00:00', 'days_remaining' => 0])]);

        app(MagmaTokenManager::class)->login();

        $this->assertSame('abc', app(MagmaTokenManager::class)->getValidToken());
        $this->travelTo('2026-12-14 00:00:01 UTC');
        $this->assertNull(app(MagmaTokenManager::class)->getValidToken());
    }

    #[TestWith([401, 6])]
    #[TestWith([500, 65])]
    public function test_only_rejected_credentials_can_be_retried_soon(int $status, int $minutes): void
    {
        $this->freezeSecond();
        Http::fake(['*' => Http::response([], $status)]);

        try {
            app(MagmaTokenManager::class)->login();
            $this->fail('Login yang ditolak harus gagal.');
        } catch (RuntimeException) {
        }

        $this->assertTrue(UpstreamToken::sole()->locked_until->equalTo(now()->addMinutes($minutes)));
    }

    public function test_cached_answer_from_another_server_is_not_reused(): void
    {
        Http::fake(['mock.test/*' => Http::response(['data' => [$this->quake()]]), 'pvmbg.test/*' => Http::response([], 500)]);
        config(['raksa.magma.base_url' => 'https://mock.test/data']);
        app(MagmaSyncService::class)->syncEarthquakeMagma();
        config(['raksa.magma.base_url' => 'https://pvmbg.test/data']);

        $this->assertFalse(app(MagmaSyncService::class)->syncEarthquakeMagma()['ok']);
        $this->assertSame(0, HazardEvent::count());
    }

    public function test_pvmbg_quake_study_shows_its_place_and_links_to_the_public_page(): void
    {
        Http::fake(['*' => Http::response(['data' => [$this->quake()]])]);

        app(MagmaSyncService::class)->syncEarthquakeMagma();

        $report = app(EventPresenter::class)->present(HazardEvent::sole());
        $this->assertSame('169 km barat laut Tanimbar', $report['place']);
        $this->assertSame('https://magma.esdm.go.id/gempa/1', $report['source_url']);
    }

    /** @return array<string, mixed> */
    private function quake(): array
    {
        return ['id' => 'gempa-1', 'judul' => 'Analisis', 'local_datetime' => '2026-11-02 07:53:11', 'time_zone' => 'WIB', 'magnitude' => 5.5, 'kedalaman' => 130, 'latitude' => -7.08, 'longitude' => 130.07, 'kota_terdekat' => '169 km BaratLaut TANIMBAR', 'url' => 'https://pvmbg.test/data/api/v2/earthquake-tsunami/gempa-1', 'share' => ['url' => 'https://magma.esdm.go.id/gempa/1']];
    }
}
