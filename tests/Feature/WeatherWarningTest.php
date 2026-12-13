<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Peringatan dini hujan lebat BMKG (CAP). */
class WeatherWarningTest extends TestCase
{
    private const BASE = 'https://www.bmkg.go.id/alerts/nowcast/id';

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Http::preventStrayRequests();
    }

    public function test_active_warning_is_served_with_its_area_and_time(): void
    {
        $this->bmkg(['CBT1' => $this->cap(now()->addHour())]);

        $this->getJson('/api/v1/raksa/weather-warnings')->assertOk()
            ->assertJsonPath('items.0.province', 'Banten')
            ->assertJsonPath('items.0.districts', 'Sumur, Cigeulis')
            ->assertJsonPath('items.0.polygons.0', [[105.1, -6.1], [105.3, -6.1], [105.3, -6.3], [105.1, -6.1]])
            ->assertJsonPath('source_label', 'BMKG')
            ->assertHeader('X-Data-Stale', '0');
    }

    public function test_expired_warning_is_never_shown(): void
    {
        $this->bmkg(['CBT1' => $this->cap(now()->subMinute())]);

        $this->getJson('/api/v1/raksa/weather-warnings')->assertOk()->assertJsonCount(0, 'items');
    }

    public function test_unreadable_document_is_counted_instead_of_hidden(): void
    {
        $this->bmkg(['CBT1' => $this->cap(now()->addHour()), 'CJH1' => null]);

        $this->getJson('/api/v1/raksa/weather-warnings')->assertJsonCount(1, 'items')->assertJsonPath('unread', 1);
    }

    public function test_failure_at_bmkg_is_not_reported_as_no_warning(): void
    {
        Http::fake([self::BASE . '/rss.xml' => Http::response('gangguan', 500)]);

        $this->getJson('/api/v1/raksa/weather-warnings')->assertStatus(503)->assertJsonPath('message', 'Peringatan cuaca BMKG sedang tidak bisa diambil. Bukan berarti tidak ada peringatan.');
    }

    public function test_links_outside_bmkg_are_not_followed(): void
    {
        Http::fake([self::BASE . '/rss.xml' => Http::response('<rss><channel><item><link>http://169.254.169.254/latest_alert.xml</link></item></channel></rss>')]);

        $this->getJson('/api/v1/raksa/weather-warnings')->assertOk()->assertJsonCount(0, 'items');
        Http::assertSentCount(1);
    }

    /** @param array<string, ?string> $documents */
    private function bmkg(array $documents): void
    {
        $items = implode('', array_map(static fn (string $id): string => '<item><link>' . self::BASE . "/{$id}_alert.xml</link></item>", array_keys($documents)));
        $fakes = [self::BASE . '/rss.xml' => Http::response("<rss><channel>{$items}</channel></rss>")];
        foreach ($documents as $id => $body) {
            $fakes[self::BASE . "/{$id}_alert.xml"] = $body === null ? Http::response('', 404) : Http::response($body);
        }
        Http::fake($fakes);
    }

    private function cap(\DateTimeInterface $expires): string
    {
        return '<?xml version="1.0" ?><alert xmlns="urn:oasis:names:tc:emergency:cap:1.2"><info><event>Hujan Lebat dan Petir</event><effective>' . now()->subHour()->toIso8601String() . '</effective><expires>' . $expires->format(DATE_ATOM) . '</expires>'
            . '<headline>Hujan Lebat disertai Petir di Banten</headline><description>Hujan lebat di Banten, khususnya di SUMUR, CIGEULIS. Waspada.</description><area><areaDesc>Banten</areaDesc><polygon>-6.1,105.1 -6.1,105.3 -6.3,105.3</polygon></area></info></alert>';
    }
}
