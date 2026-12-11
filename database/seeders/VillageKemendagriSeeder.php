<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class VillageKemendagriSeeder extends Seeder
{
    /**
     * Sumber resmi dataset open-source cahyadsn/wilayah (MIT License, Kepmendagri 2025).
     */
    private const UPSTREAM_SQL_URL = 'https://raw.githubusercontent.com/cahyadsn/wilayah/master/db/wilayah.sql';

    private const BATCH_SIZE = 1000;

    public function run(): void
    {
        $sqlPath = $this->resolveSqlFilePath();

        $handle = fopen($sqlPath, 'rb');
        if ($handle === false) {
            throw new RuntimeException("Tidak dapat membuka file wilayah SQL di: {$sqlPath}");
        }

        $provinces = [];
        $regencies = [];
        $districts = [];
        $batch = [];
        $inserted = 0;

        // Regex menangkap pasangan ('kode','nama') di file SQL termasuk kutip tunggal yang di-escape (\' atau '')
        $pattern = "/'(\d{2}(?:\.\d{2}){0,2}(?:\.\d{4})?)'\s*,\s*'((?:\\\\'|''|[^'])*)'/";

        $this->command?->info('Memproses data wilayah Kemendagri (Provinsi -> Kab/Kota -> Kecamatan -> Desa)...');

        try {
            while (($line = fgets($handle)) !== false) {
                if (! str_contains($line, "'")) {
                    continue;
                }

                if (preg_match_all($pattern, $line, $matches, PREG_SET_ORDER) === 0) {
                    continue;
                }

                foreach ($matches as $m) {
                    $code = $m[1];
                    $name = trim(str_replace(["\\'", "''"], "'", $m[2]));
                    $len = strlen($code);

                    if ($len === 2) {
                        $provinces[$code] = $name;
                    } elseif ($len === 5) {
                        $regencies[$code] = $name;
                    } elseif ($len === 8) {
                        $districts[$code] = $name;
                    } elseif ($len === 13) {
                        $provCode = substr($code, 0, 2);
                        $regCode = substr($code, 0, 5);
                        $distCode = substr($code, 0, 8);

                        $provinceName = $provinces[$provCode] ?? '';
                        $regencyName = $regencies[$regCode] ?? '';
                        $districtName = $districts[$distCode] ?? '';

                        $searchText = mb_substr(
                            trim("{$name} {$districtName} {$regencyName} {$provinceName}"),
                            0,
                            300
                        );

                        $batch[] = [
                            'adm4_code' => $code,
                            'village_name' => mb_substr($name, 0, 100),
                            'district_name' => mb_substr($districtName, 0, 100),
                            'regency_name' => mb_substr($regencyName, 0, 100),
                            'province_name' => mb_substr($provinceName, 0, 80),
                            'search_text' => $searchText,
                        ];

                        if (count($batch) >= self::BATCH_SIZE) {
                            $this->flushBatch($batch);
                            $inserted += count($batch);
                            $batch = [];
                        }
                    }
                }
            }

            if ($batch !== []) {
                $this->flushBatch($batch);
                $inserted += count($batch);
            }
        } finally {
            fclose($handle);
        }

        $this->command?->info("Selesai! {$inserted} desa/kelurahan Kemendagri berhasil diimpor ke tabel villages_kemendagri.");
    }

    /**
     * Cek file lokal terlebih dahulu; jika belum ada, unduh sekali ke storage/app/wilayah.sql.
     */
    private function resolveSqlFilePath(): string
    {
        $manualPath = database_path('seeders/data/wilayah.sql');
        if (is_file($manualPath) && filesize($manualPath) > 100_000) {
            return $manualPath;
        }

        $cachedPath = storage_path('app/wilayah.sql');
        if (is_file($cachedPath) && filesize($cachedPath) > 100_000) {
            $this->command?->info("Menggunakan cache lokal: {$cachedPath}");

            return $cachedPath;
        }

        $this->command?->info('Mengunduh dataset cahyadsn/wilayah (MIT License) dari GitHub...');

        $response = Http::timeout(90)
            ->withHeaders(['User-Agent' => (string) config('raksa.external.user_agent')])
            ->get(self::UPSTREAM_SQL_URL);

        if (! $response->successful() || strlen($response->body()) < 100_000) {
            throw new RuntimeException(
                'Gagal mengunduh wilayah.sql dari GitHub (HTTP ' . $response->status() . '). '
                . 'Alternatif offline: simpan manual wilayah.sql ke database/seeders/data/wilayah.sql.'
            );
        }

        if (! is_dir(dirname($cachedPath))) {
            mkdir(dirname($cachedPath), 0755, true);
        }

        file_put_contents($cachedPath, $response->body());

        return $cachedPath;
    }

    /**
     * @param  array<int, array<string, string>>  $rows
     */
    private function flushBatch(array $rows): void
    {
        DB::table('villages_kemendagri')->upsert(
            $rows,
            ['adm4_code'],
            ['village_name', 'district_name', 'regency_name', 'province_name', 'search_text']
        );
    }
}