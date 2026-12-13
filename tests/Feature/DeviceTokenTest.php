<?php

namespace Tests\Feature;

use App\Services\Magma\MagmaTokenManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DeviceTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_device_with_a_token_rejects_callers_without_it(): void
    {
        $uuid = (string) Str::uuid();
        $payload = ['device_uuid' => $uuid, 'watch_points' => [['slot' => 1, 'lat' => -7.5, 'lon' => 110.4]], 'wants_token' => true];
        $token = $this->postJson('/api/v1/raksa/devices/subscribe', $payload)->assertOk()->json('access_token');

        $this->getJson("/api/v1/raksa/devices/{$uuid}/recent-alerts")->assertForbidden();
        $this->deleteJson("/api/v1/raksa/devices/{$uuid}")->assertForbidden();
        $this->postJson('/api/v1/raksa/devices/subscribe', $payload)->assertForbidden();

        $this->withToken($token)->getJson("/api/v1/raksa/devices/{$uuid}/recent-alerts")->assertOk();
        $this->assertDatabaseCount('device_subscriptions', 1);
    }

    public function test_an_older_client_without_a_token_keeps_working(): void
    {
        $uuid = (string) Str::uuid();

        $this->postJson('/api/v1/raksa/devices/subscribe', ['device_uuid' => $uuid, 'watch_points' => [['slot' => 1, 'lat' => -7.5, 'lon' => 110.4]]])
            ->assertOk()
            ->assertJsonMissingPath('access_token');

        $this->getJson("/api/v1/raksa/devices/{$uuid}/recent-alerts")->assertOk();
    }

    public function test_a_token_from_the_environment_is_used_when_the_database_has_none(): void
    {
        config(['raksa.magma.token' => 'token-dari-env']);

        $this->assertSame('token-dari-env', app(MagmaTokenManager::class)->getValidToken());
    }
}
