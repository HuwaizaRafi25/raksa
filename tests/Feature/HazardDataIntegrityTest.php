<?php

namespace Tests\Feature;

use App\Models\HazardEvent;
use App\Models\UpstreamToken;
use App\Services\Magma\MagmaSyncService;
use App\Services\Magma\MagmaTokenManager;
use App\Services\Raksa\GroundedExplainerService;
use App\Services\Raksa\WeatherSnapshotService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

class HazardDataIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Cache::flush();
        config([
            'raksa.magma.base_url' => 'https://magma.test/data',
            'raksa.magma.public_base_url' => 'https://magma.test/data',
            'raksa.magma.app_id' => 'id',
            'raksa.magma.secret_key' => 'key',
            'raksa.llm.api_url' => null,
        ]);
    }

    public function test_official_publication_time_is_stored_without_shifting_the_instant(): void
    {
        $this->fakeVona();

        app(MagmaSyncService::class)->syncVolcanoVona();

        $this->assertTrue(HazardEvent::sole()->official_published_at->equalTo(Carbon::parse('2026-12-12T12:15:00Z')));
    }

    public function test_report_with_unreadable_official_time_is_skipped(): void
    {
        $this->fakeVona(['issued' => null, 'issued_utc' => 'tidak diketahui']);

        app(MagmaSyncService::class)->syncVolcanoVona();

        $this->assertSame(0, HazardEvent::count());
    }

    public function test_sync_time_stays_old_when_upstream_fails_and_cache_is_served(): void
    {
        UpstreamToken::create(['provider' => 'magma', 'access_token_encrypted' => 'token']);
        Http::fake(['magma.test/*' => Http::sequence()
            ->push(['data' => [$this->vonaRow()]])
            ->push([], 500)]);

        Carbon::setTestNow('2026-12-12T13:00:00Z');
        app(MagmaSyncService::class)->syncVolcanoVona();

        Carbon::setTestNow('2026-12-12T15:00:00Z');
        Cache::forget('raksa:fresh:magma.test:magma:volcano:vona:p1');
        app(MagmaSyncService::class)->syncVolcanoVona();

        $this->assertSame('2026-12-12T13:00:00+00:00', HazardEvent::sole()->synced_at->toIso8601String());
    }

    public function test_failed_first_login_still_locks_further_attempts(): void
    {
        Http::fake(['magma.test/*' => Http::response([], 500)]);
        $tokens = app(MagmaTokenManager::class);

        try {
            $tokens->login();
        } catch (RuntimeException) {
        }

        try {
            $tokens->login();
            $this->fail('Login kedua seharusnya terkunci.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('dikunci', $e->getMessage());
        }

        Http::assertSentCount(1);
        $this->assertNull($tokens->getValidToken());
    }

    public function test_failed_weather_fetch_is_unavailable_rather_than_zero_rain(): void
    {
        Http::fake(['*' => Http::response([], 500)]);

        $this->assertNull(app(WeatherSnapshotService::class)->getOrRefresh('grid:test', -7.6, 110.4));
        $this->assertDatabaseCount('weather_snapshots', 0);
    }

    #[TestWith(['Gerakan tanah di Kabupaten Majalengka.', false])]
    #[TestWith(['Teramati abu vulkanik tebal.', true])]
    public function test_ash_advice_is_only_given_for_text_about_ash(string $text, bool $mentionsAsh): void
    {
        $result = app(GroundedExplainerService::class)->explain('Laporan', null, $text, null);

        $this->assertSame($mentionsAsh, str_contains(implode(' ', $result['bullet_actions']), 'hujan abu'));
    }

    /** @param array<string, mixed> $overrides */
    private function fakeVona(array $overrides = []): void
    {
        UpstreamToken::create(['provider' => 'magma', 'access_token_encrypted' => 'token']);
        Http::fake(['magma.test/*' => Http::response(['data' => [$this->vonaRow($overrides)]])]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function vonaRow(array $overrides = []): array
    {
        return array_merge([
            'uuid' => 'vona-1',
            'issued' => '2026-12-12 19:15:00',
            'issued_utc' => '2026-12-12T12:15:00Z',
            'code_id' => 'SMR',
            'volcano' => 'Semeru',
            'cu_code' => 'ORANGE',
        ], $overrides);
    }
}
