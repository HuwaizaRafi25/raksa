<?php

namespace App\Services\Magma;

use App\Models\UpstreamToken;
use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class MagmaTokenManager
{
    private const PROVIDER = 'magma';

    /**
     * Mengambil Bearer Token aktif dari database (tanpa memicu login otomatis).
     * Mengembalikan null jika belum pernah login atau token sudah kedaluwarsa.
     */
    public function getValidToken(): ?string
    {
        $record = UpstreamToken::where('provider', self::PROVIDER)->first();

        if (! $record || empty($record->access_token_encrypted)) {
            return null;
        }

        if ($record->expired_at && $record->expired_at->isPast()) {
            return null;
        }

        return $record->access_token_encrypted;
    }

    /**
     * Melakukan login ke API MAGMA via query string (khusus dipanggil CLI `magma:login`).
     * Dilindungi kunci keras 65 menit untuk mematuhi batas panitia 1x login/jam.
     */
    public function login(): UpstreamToken
    {
        $appId = (string) config('raksa.magma.app_id');
        $secretKey = (string) config('raksa.magma.secret_key');
        $baseUrl = (string) config('raksa.magma.base_url');
        $lockMinutes = (int) config('raksa.magma.login_lock_minutes', 65);

        if ($appId === '' || $secretKey === '') {
            throw new RuntimeException(
                'MAGMA_APP_ID atau MAGMA_SECRET_KEY belum diisi di file .env.'
            );
        }

        // 1. Cek gembok jeda 65 menit agar tidak melanggar Pasal 3.2 (maks. 1 login/jam)
        $existing = UpstreamToken::where('provider', self::PROVIDER)->first();
        if ($existing && $existing->locked_until && $existing->locked_until->isFuture()) {
            $remainingMinutes = (int) ceil(now()->diffInSeconds($existing->locked_until) / 60);
            throw new RuntimeException(
                "Login MAGMA sedang dikunci demi mematuhi batas 1x/jam. Coba lagi dalam {$remainingMinutes} menit "
                . "(terbuka pukul {$existing->locked_until->timezone('Asia/Jakarta')->format('H:i:s')} WIB)."
            );
        }

        // 2. Pasang kunci keras 65 menit SEBELUM menembak API (mencegah spam jika error berulang)
        $lockedUntil = now()->addMinutes(max(65, $lockMinutes));
        if ($existing) {
            $existing->update(['locked_until' => $lockedUntil]);
        }

        $endpoint = "{$baseUrl}/api/login/stakeholder";

        // 3. Panggil login via Query String (BUKAN JSON body) tanpa pernah melog URL-nya!
        try {
            $response = Http::acceptJson()
                ->timeout((int) config('raksa.magma.timeout_seconds', 15))
                ->withQueryParameters([
                    'app_id' => $appId,
                    'secret_key' => $secretKey,
                ])
                ->post($endpoint);
        } catch (ConnectionException) {
            // Sengaja tidak mencatat pesan exception mentah karena bisa berisi URL dengan secret_key
            Log::warning('MAGMA login gagal terhubung ke server hulu (network/timeout).');
            throw new RuntimeException('Gagal terhubung ke server autentikasi MAGMA (timeout/jaringan).');
        }

        if (! $response->successful()) {
            Log::warning('MAGMA login ditolak oleh server hulu.', [
                'http_status' => $response->status(),
            ]);
            throw new RuntimeException(
                "Autentikasi MAGMA gagal dengan HTTP status {$response->status()}. Periksa kredensial atau batas rate-limit."
            );
        }

        $payload = $response->json();
        $token = $payload['token'] ?? null;

        if (! is_string($token) || $token === '') {
            throw new RuntimeException('Respons login MAGMA tidak mengandung field token yang valid.');
        }

        $expiredAt = ! empty($payload['expired_at'])
            ? Carbon::parse($payload['expired_at'])
            : now()->addDay();

        $daysRemaining = isset($payload['days_remaining'])
            ? (int) $payload['days_remaining']
            : null;

        // 4. Simpan token dalam keadaan terenkripsi ke tabel upstream_tokens
        return UpstreamToken::updateOrCreate(
            ['provider' => self::PROVIDER],
            [
                'access_token_encrypted' => $token,
                'expired_at' => $expiredAt,
                'days_remaining' => $daysRemaining,
                'last_login_at' => now(),
                'locked_until' => $lockedUntil,
            ]
        );
    }
}