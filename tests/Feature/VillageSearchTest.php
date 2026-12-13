<?php

namespace Tests\Feature;

use App\Models\VillageKemendagri;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VillageSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_village_with_the_exact_name_comes_before_villages_in_a_district_of_that_name(): void
    {
        $this->village('35.08.02.2001', 'Sidomulyo');
        $this->village('35.08.02.2002', 'Pronojiwo');

        $this->getJson('/api/v1/raksa/villages?q=pronojiwo')->assertOk()->assertJsonPath('items.0.village_name', 'Pronojiwo')->assertJsonCount(2, 'items');
    }

    public function test_two_letters_are_too_short_to_search(): void
    {
        $this->village('35.08.02.2002', 'Pronojiwo');

        $this->getJson('/api/v1/raksa/villages?q=pr')->assertOk()->assertJsonCount(0, 'items');
    }

    private function village(string $code, string $name): void
    {
        VillageKemendagri::create(['adm4_code' => $code, 'village_name' => $name, 'district_name' => 'Pronojiwo', 'regency_name' => 'Kabupaten Lumajang', 'province_name' => 'Jawa Timur', 'search_text' => "{$name} Pronojiwo Lumajang Jawa Timur"]);
    }
}
