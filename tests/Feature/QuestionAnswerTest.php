<?php

namespace Tests\Feature;

use App\Models\HazardEvent;
use App\Models\Volcano;
use App\Services\Raksa\QuestionReader;
use App\Services\Upstream\DataOrigin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/** Pertanyaan warga dengan bahasa sehari-hari di halaman Cek kabar. */
class QuestionAnswerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Http::preventStrayRequests();
        Cache::flush();
        config(['raksa.demo' => false]);
        $this->volcano('SMR', 'Semeru', 3, '1. Tidak beraktivitas sejauh 13 km di sepanjang Besuk Kobokan. 2. Tidak beraktivitas dalam radius 5 Km dari puncak.');
        $this->volcano('IBU', 'Ibu', 2, 'Tidak beraktivitas dalam radius 2 km.');
        $this->volcano('AGU', 'Agung', 1, null);
    }

    #[TestWith(['semeru aman gak buat nanjak?', 'SMR'])]
    #[TestWith(['smeru njeblug brp kali hari ini', 'SMR'])]
    #[TestWith(['gunung ibu statusnya apa', 'IBU'])]
    #[TestWith(['agung erupsi ga?', 'AGU'])]
    public function test_everyday_spelling_still_finds_the_volcano(string $question, string $code): void
    {
        $this->assertSame([$code], $this->read($question)['volcanoes']->pluck('code')->all());
    }

    #[TestWith(['ibu saya aman gak ya di bandung'])]
    #[TestWith(['pak agung bilang ada gempa?'])]
    #[TestWith(['kelinci saya hilang'])]
    public function test_ordinary_words_are_not_read_as_volcano_names(string $question): void
    {
        $this->assertCount(0, $this->read($question)['volcanoes']);
    }

    public function test_climbing_question_names_the_radius_and_never_says_safe(): void
    {
        $this->ask('semeru aman gak buat nanjak?')
            ->assertSee('Gunung Semeru: tingkat III Siaga')
            ->assertSee('menjauhi radius 5 km dari kawah, dan lebih jauh di arah tertentu: rekomendasinya menyebut jarak sampai 13 km')
            ->assertSee('RAKSA tidak bisa menyatakan aman');
    }

    public function test_volcano_without_a_level_is_not_described_as_normal(): void
    {
        $this->volcano('RAU', 'Raung', null, null);

        $this->ask('gunung raung gimana?')->assertSee('belum punya tingkat resminya')->assertDontSee('tingkat I Normal');
    }

    public function test_strongest_quake_is_chosen_by_magnitude_not_by_time(): void
    {
        $this->quake(6.1, ['official_published_at' => now()->subDays(3)]);
        $this->quake(4.2);

        $this->ask('gempa paling gede minggu ini')->assertSee('Terkuat: Gempa M 6,1');
    }

    public function test_quake_question_about_a_city_ignores_quakes_far_away(): void
    {
        $this->quake(6.1, ['lat' => 3.1, 'lon' => 126.6]);

        $this->ask('ada gempa di jakarta?')->assertSee('Tidak ada gempa yang tercatat dalam 250 km dari Jakarta')->assertSee('jadi gempa kecil bisa tidak tercatat');
    }

    public function test_list_of_raised_volcanoes_comes_from_the_stored_levels(): void
    {
        $this->ask('gunung apa aja yg siaga')->assertSee('1 gunung berstatus Siaga')->assertSee('Siaga (1): Semeru');
    }

    public function test_level_meaning_quotes_the_regulation(): void
    {
        $this->ask('apa arti waspada')->assertSee('mulai teramati atau terekam gejala peningkatan aktivitas gunungapi')->assertSee('Permen ESDM 15/2011');
    }

    public function test_what_to_do_is_answered_with_the_steps_themselves(): void
    {
        $this->ask('harus ngapain kalo gempa')->assertSee('Merunduk, berlindung di bawah meja kokoh, berpegangan.');
    }

    public function test_prediction_question_is_refused(): void
    {
        $this->ask('besok ada gempa gak?')->assertSee('ramalan gempa')->assertDontSee('class="answer"', false);
    }

    public function test_answer_from_an_old_archive_says_so(): void
    {
        Volcano::query()->update(['synced_at' => now()->subHours(5)]);
        $this->quake(4.2, ['synced_at' => now()->subHours(5)]);

        $this->ask('gempa terkini')->assertSee('Arsip RAKSA terakhir diperbarui');
    }

    public function test_language_model_only_reads_the_question_and_never_receives_phone_numbers(): void
    {
        $this->useModel('{"intent": "keadaan", "topic": null, "volcano": "Semeru", "place": null, "level": 9, "hours": -4}');

        $reading = $this->read('mahameru yang di lumajang lagi rewel apa? hubungi 0812-3456-7890');

        $this->assertSame(['SMR'], $reading['volcanoes']->pluck('code')->all());
        $this->assertNull($reading['level']);
        $this->assertNull($reading['hours']);
        Http::assertSent(fn ($request): bool => ! str_contains($request->body(), '0812'));
    }

    public function test_broken_model_answer_falls_back_to_the_rules(): void
    {
        $this->useModel('maaf, saya tidak tahu');

        $this->assertSame('aturan', $this->read('mahameru yang itu lagi rewel apa?')['engine']);
    }

    public function test_clear_question_is_not_sent_to_the_model(): void
    {
        $this->useModel('{}');

        $this->read('status semeru apa');

        Http::assertNothingSent();
    }

    /** @return array<string, mixed> */
    private function read(string $question): array
    {
        return app(QuestionReader::class)->read($question);
    }

    private function ask(string $question): TestResponse
    {
        return $this->get('/cek-fakta?' . http_build_query(['kabar' => $question]))->assertOk();
    }

    private function useModel(string $answer): void
    {
        config(['raksa.llm' => ['api_url' => 'https://llm.test/v1/chat/completions', 'api_key' => 'uji', 'model' => 'uji', 'timeout_seconds' => 5]]);
        Http::fake(['llm.test/*' => Http::response(['choices' => [['message' => ['content' => $answer]]]])]);
    }

    private function volcano(string $code, string $name, ?int $level, ?string $recommendation): void
    {
        Volcano::create([
            'code' => $code, 'name' => $name, 'province' => 'Jawa Timur', 'regency' => 'Uji', 'lat' => -8.108, 'lon' => 112.922, 'elevation_m' => 3000, 'activity_level' => $level,
            'status_label' => 'uji', 'latest_var_json' => ['recommendation_verbatim' => $recommendation], 'parsed_radius_km' => Volcano::radiusIn($recommendation), 'synced_at' => now(),
        ]);
    }

    /** @param array<string, mixed> $attributes */
    private function quake(float $magnitude, array $attributes = []): void
    {
        HazardEvent::create([
            'domain' => 'earthquake_bmkg', 'external_id' => (string) Str::uuid(), 'title' => 'Gempa', 'metric_primary' => $magnitude, 'metric_secondary' => 10, 'lat' => -7, 'lon' => 107, 'raw_payload' => [],
            'source_label' => 'BMKG', 'official_published_at' => now()->subHour(), 'synced_at' => now(), 'origin' => DataOrigin::official(), ...$attributes,
        ]);
    }
}
