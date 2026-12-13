<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * RAKSA tidak memakai akun pengguna; hanya data wilayah yang perlu diisi.
     */
    public function run(): void
    {
        $this->call(VillageKemendagriSeeder::class);
    }
}
