<?php

namespace Tests\Feature;

use App\Models\UpstreamToken;
use App\Services\Magma\MagmaTokenManager;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class MagmaLoginLockTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'raksa.magma.app_id' => 'app-tes',
            'raksa.magma.secret_key' => 'rahasia-tes',
            'raksa.magma.base_url' => 'https://vsi.esdm.go.id/data',
        ]);
        Http::preventStrayRequests();
    }

    private function failWith(int $status, array $headers = []): ?UpstreamToken
    {
        Http::fake(['vsi.esdm.go.id/*' => Http::response('', $status, $headers)]);
        try {
            app(MagmaTokenManager::class)->login();
        } catch (RuntimeException) {
        }

        return UpstreamToken::where('provider', 'magma')->first();
    }

    public function test_403_waits_at_least_65_minutes_even_when_retry_after_is_shorter(): void
    {
        $row = $this->failWith(403, ['Retry-After' => '120']);

        $this->assertTrue($row->locked_until->gte(now()->addMinutes(64)));
    }

    public function test_401_without_header_waits_six_minutes(): void
    {
        $row = $this->failWith(401);

        $this->assertTrue($row->locked_until->between(now()->addMinutes(5), now()->addMinutes(7)));
    }

    public function test_401_follows_retry_after_seconds(): void
    {
        $row = $this->failWith(401, ['Retry-After' => '900']);

        $this->assertTrue($row->locked_until->between(now()->addMinutes(14), now()->addMinutes(16)));
    }

    public function test_retry_after_http_date_is_honoured_for_429(): void
    {
        $until = now()->addHours(3)->startOfSecond();
        $row = $this->failWith(429, ['Retry-After' => $until->toRfc7231String()]);

        $this->assertTrue($row->locked_until->gte($until->copy()->subSeconds(2)));
    }

    public function test_no_request_is_sent_while_locked(): void
    {
        $this->failWith(403);
        Http::fake();
        Http::preventStrayRequests();

        $this->expectException(RuntimeException::class);
        try {
            app(MagmaTokenManager::class)->login();
        } finally {
            Http::assertNothingSent();
        }
    }
}
