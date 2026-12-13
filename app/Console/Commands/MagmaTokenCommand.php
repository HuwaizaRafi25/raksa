<?php

namespace App\Console\Commands;

use App\Services\Magma\MagmaTokenManager;
use Illuminate\Console\Command;

class MagmaTokenCommand extends Command
{
    protected $signature = 'magma:token';

    protected $description = 'Tampilkan token MAGMA aktif untuk ditempel sebagai MAGMA_TOKEN di perangkat tim lain (rahasia)';

    public function handle(MagmaTokenManager $tokenManager): int
    {
        $token = $tokenManager->getValidToken();

        if ($token === null) {
            $this->error('Belum ada token yang masih berlaku. Jalankan php artisan magma:login.');

            return self::FAILURE;
        }

        $this->warn('Rahasia: jangan kirim lewat chat umum, jangan di-commit.');
        $this->line($token);

        return self::SUCCESS;
    }
}
