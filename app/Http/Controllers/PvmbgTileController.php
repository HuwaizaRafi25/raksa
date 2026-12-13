<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Magma\OfficialTileStore;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Ubin peta kerawanan resmi PVMBG. WMS PVMBG menolak permintaan browser dari domain lain,
 * jadi server mengambilnya sekali lalu menyimpannya sebagai berkas biasa di public/peta.
 * Permintaan berikutnya dilayani web server langsung, tanpa melewati controller ini.
 */
class PvmbgTileController extends Controller
{
    private const DOWNLOADS_PER_MINUTE = 600;

    /** GET /peta/{layer}/{z}/{x}/{y}.png */
    public function show(OfficialTileStore $tiles, string $layer, int $z, int $x, int $y): Response
    {
        abort_unless($tiles->covers($layer, $z, $x, $y), 404);

        $png = $tiles->stored($layer, $z, $x, $y);
        if ($png === null) {
            $key = 'ubin:' . request()->ip();
            abort_if(RateLimiter::tooManyAttempts($key, self::DOWNLOADS_PER_MINUTE), 429);
            RateLimiter::hit($key);
            $png = $tiles->download($layer, $z, $x, $y);
        }
        abort_if($png === null, 503);

        return response($png, 200, ['Content-Type' => 'image/png', 'Cache-Control' => 'public, max-age=86400']);
    }
}
