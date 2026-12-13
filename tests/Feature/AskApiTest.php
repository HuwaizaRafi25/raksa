<?php

namespace Tests\Feature;

use App\Models\HazardEvent;
use App\Models\VillageKemendagri;
use App\Models\Volcano;
use App\Services\Upstream\DataOrigin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/** Percakapan "Tanya RAKSA": jawaban dari laporan resmi, dengan ingatan atas pertanyaan sebelumnya. */
class AskApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Cache::flush();
        config(['raksa.demo' => false, 'raksa.llm.api_url' => null]);
        Volcano::create([
            'code' => 'SMR', 'name' => 'Semeru', 'province' => 'Jawa Timur', 'regency' => 'Lumajang', 'lat' => -8.108, 'lon' => 112.922, 'elevation_m' => 3676, 'activity_level' => 3,
            'status_label' => 'Siaga', 'latest_var_json' => ['recommendation_verbatim' => 'Tidak beraktivitas dalam radius 5 km dari kawah.'], 'parsed_radius_km' => 5, 'synced_at' => now(),
        ]);
    }

    public function test_answer_carries_official_level_time_and_disclaimer(): void
    {
        $this->quake();

        $this->ask('status semeru apa')
            ->assertJsonPath('answers.0.title', 'Gunung Semeru: tingkat III Siaga')
            ->assertJsonPath('context.volcano', 'SMR')
            ->assertJsonPath('freshness.stale', false)
            ->assertJsonPath('read_by_model', false)
            ->assertHeader('X-Data-Stale', '0');
    }

    #[TestWith(['boleh didaki?', 'radius 5 km'])]
    #[TestWith(['letaknya di mana?', 'Koordinat kawah'])]
    public function test_follow_up_question_keeps_talking_about_the_same_volcano(string $question, string $expected): void
    {
        $this->assertStringContainsString($expected, $this->ask($question, ['volcano' => 'SMR', 'topic' => null])->assertJsonPath('context.volcano', 'SMR')->getContent());
    }

    public function test_follow_up_about_a_place_keeps_the_earlier_topic(): void
    {
        $this->ask('kalau di jakarta?', ['topic' => 'gempa'])->assertJsonPath('answers.0.title', 'Tidak ada gempa yang tercatat dalam 250 km dari Jakarta');
    }

    #[TestWith(['gunung apa saja yang siaga?', '1 gunung berstatus Siaga'])]
    #[TestWith(['kelinci saya hilang', 'Aku belum menangkap maksudnya'])]
    #[TestWith(['besok ada gempa gak?', 'Gempa dan tsunami belum bisa diramal'])]
    public function test_new_subject_is_not_mixed_with_the_earlier_volcano(string $question, string $title): void
    {
        $this->quake();

        $this->ask($question, ['volcano' => 'SMR'])->assertJsonPath('answers.0.title', $title);
    }

    public function test_chain_message_with_a_wrong_level_is_corrected(): void
    {
        $this->quake();

        $points = $this->ask('INFO status Semeru naik jadi Awas, sebarkan!!')->json('answers.0.points');

        $this->assertSame(['Tingkat resmi Gunung Semeru: Siaga. Berbeda dari kabar, yang menyebut Awas.'], $points);
    }

    #[TestWith(['halo', 'Halo, aku Tanya RAKSA'])]
    #[TestWith(['kamu bisa apa?', 'Halo, aku Tanya RAKSA'])]
    #[TestWith(['nomor darurat berapa', 'Nomor darurat'])]
    #[TestWith(['tolong gempa barusan', 'Gempa bumi: Merunduk, lindungi kepala, berpegangan.'])]
    #[TestWith(['air laut surut habis gempa', 'Tsunami: Gempa kuat di pantai: langsung ke tempat tinggi.'])]
    #[TestWith(['kalo ada awan panas lari kemana', 'Erupsi dan hujan abu: Pakai masker, tutup rumah, ikuti radius resmi.'])]
    #[TestWith(['apa isi tas siaga', 'Tas siaga 72 jam'])]
    #[TestWith(['dimana posko pengungsian', 'Kalau perintah mengungsi keluar, pergi'])]
    #[TestWith(['rumah saya aman gak?', 'Desamu apa?'])]
    #[TestWith(['gunung terdekat dari jogja', 'Gunung api terdekat dari Jogja'])]
    public function test_everyday_needs_are_answered_without_a_model(string $question, string $title): void
    {
        $this->ask($question)->assertJsonPath('answers.0.title', $title);
        Http::assertNothingSent();
    }

    public function test_village_question_links_to_its_official_report(): void
    {
        VillageKemendagri::create(['adm4_code' => '34.04.17.2004', 'village_name' => 'Kepuharjo', 'district_name' => 'Cangkringan', 'regency_name' => 'Sleman', 'province_name' => 'DI Yogyakarta', 'search_text' => 'kepuharjo cangkringan sleman']);

        $answer = $this->ask('kepuharjo aman ga')->assertJsonPath('answers.0.title', 'Desa Kepuharjo')->json('answers.0.links.0');

        $this->assertSame('Cangkringan, Sleman', $answer['label']);
        $this->assertStringContainsString('desa=34.04.17.2004', $answer['url']);
    }

    public function test_weather_answer_never_claims_calm_when_bmkg_fails(): void
    {
        Http::fake(['www.bmkg.go.id/*' => Http::response('', 500)]);

        $this->ask('cuaca bandung besok')->assertJsonPath('answers.0.title', 'Peringatan cuaca belum bisa diambil');
    }

    public function test_two_levels_are_explained_side_by_side(): void
    {
        $this->ask('bedanya siaga sama waspada apa')->assertJsonPath('answers.0.title', 'Tingkat III Siaga')->assertJsonPath('answers.1.title', 'Tingkat II Waspada');
    }

    public function test_old_archive_never_says_there_is_no_report(): void
    {
        $this->quake(['synced_at' => now()->subHours(5)]);

        $this->ask('longsor besar menimpa desa')->assertJsonPath('answers.0.title', 'Belum bisa dipastikan')->assertHeader('X-Data-Stale', '1');
    }

    public function test_tsunami_question_tells_people_on_the_beach_to_leave_first(): void
    {
        $this->assertStringContainsString('Naik ke tempat tinggi sekarang', $this->ask('ada tsunami gak?')->json('urgent'));
    }

    public function test_local_model_works_without_a_key(): void
    {
        config(['raksa.llm' => ['api_url' => 'http://llm.test/v1/chat/completions', 'api_key' => null, 'model' => 'uji', 'timeout_seconds' => 5]]);
        Http::fake(['llm.test/*' => Http::response(['choices' => [['message' => ['content' => '{"intent":"keadaan","volcano":"Semeru"}']]]])]);

        $this->ask('mahameru yang di lumajang lagi rewel apa?')->assertJsonPath('read_by_model', true)->assertJsonPath('context.volcano', 'SMR');
        Http::assertSent(fn ($request): bool => ! $request->hasHeader('Authorization'));
    }

    #[TestWith([['question' => 'a']])]
    #[TestWith([['question' => 'status semeru', 'context' => ['volcano' => "' OR 1=1"]]])]
    #[TestWith([['question' => 'status semeru', 'context' => ['topic' => 'lain']]])]
    public function test_invalid_input_is_rejected(array $body): void
    {
        $this->postJson('/api/v1/raksa/ask', $body)->assertUnprocessable();
    }

    /** @param array<string, ?string> $context */
    private function ask(string $question, array $context = []): TestResponse
    {
        return $this->postJson('/api/v1/raksa/ask', ['question' => $question, 'context' => $context])->assertOk();
    }

    /** @param array<string, mixed> $attributes */
    private function quake(array $attributes = []): void
    {
        HazardEvent::create([
            'domain' => 'earthquake_bmkg', 'external_id' => (string) Str::uuid(), 'title' => 'Gempa', 'metric_primary' => 4.2, 'metric_secondary' => 10, 'lat' => 3, 'lon' => 126, 'raw_payload' => [],
            'source_label' => 'BMKG', 'official_published_at' => now()->subHour(), 'synced_at' => now(), 'origin' => DataOrigin::official(), ...$attributes,
        ]);
    }
}
