<?php

namespace App\Console\Commands;

use App\Services\Magma\MagmaTokenManager;
use Illuminate\Console\Command;
use Throwable;

class MagmaLoginCommand extends Command
{
    protected $signature = 'magma:login';

    protected $description = 'Autentikasi ke API MAGMA dan simpan Bearer Token terenkripsi (batas 1x/jam)';

    public function handle(MagmaTokenManager $tokenManager): int
    {
        $this->info('Menghubungi endpoint login MAGMA: ' . config('raksa.magma.base_url'));

        try {
            // Memicu login via query string dengan penguncian 65 menit di database
            $record = $tokenManager->login();
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Autentikasi berhasil. Token tersimpan terenkripsi di database.');

        $this->table(
            ['Provider', 'Berlaku Hingga (WIB)', 'Sisa Hari', 'Kunci Login Hingga (WIB)'],
            [[
                $record->provider,
                $record->expired_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') ?? '-',
                $record->days_remaining ?? '-',
                $record->locked_until?->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') ?? '-',
            ]]
        );

        return self::SUCCESS;
    }
}