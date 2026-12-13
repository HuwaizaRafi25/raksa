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
            return ((string) config('raksa.magma.token')) ?: null;
        }

        if ($record->expired_at && $record->expired_at->isPast()) {
            return null;
        }

        return $record->access_token_encrypted;
    }

    /** Retry-After boleh berupa detik atau tanggal HTTP. Nilai rusak dianggap tidak ada. */
    private function retryAfterSeconds(?string $value): ?int
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (ctype_digit($value)) {
            return (int) $value;
        }
        try {
            return max(0, Carbon::parse($value)->getTimestamp() - now()->getTimestamp());
        } catch (\Throwable) {
            return null;
        }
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
        // Baris dibuat lebih dulu agar login pertama yang gagal pun ikut terkunci.
        UpstreamToken::updateOrCreate(
            ['provider' => self::PROVIDER],
            $existing
                ? ['locked_until' => $lockedUntil]
                : ['access_token_encrypted' => '', 'locked_until' => $lockedUntil]
        );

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
            // Kredensial yang ditolak belum memakai jatah login: server membolehkan 10 kali gagal per jam,
            // jadi salah ketik cukup ditunggu 6 menit. Saat 429, ikuti Retry-After dari server.
            // Ikuti Retry-After dari server. Tanpa header: 401 tunggu 6 menit, status lain 65 menit.
            // Selain 401, jeda tidak pernah lebih pendek dari 65 menit.
            $wait = $this->retryAfterSeconds($response->header('Retry-After'))
                ?? ($response->status() === 401 ? 6 * 60 : 65 * 60);
            if ($response->status() !== 401) {
                $wait = max($wait, 65 * 60);
            }
            UpstreamToken::where('provider', self::PROVIDER)->update(['locked_until' => now()->addSeconds($wait)]);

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

        // `expired_at` adalah tanggal terakhir: token mati di akhir hari itu (00.00 UTC, 07.00 WIB esoknya).
        $expiredAt = ! empty($payload['expired_at'])
            ? Carbon::parse($payload['expired_at'], 'UTC')->utc()->startOfDay()->addDay()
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