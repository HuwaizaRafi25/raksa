<?php

declare(strict_types=1);

namespace App\Services\Upstream;

/**
 * Menentukan asal data yang boleh tampil. Data dari server tiruan hanya tampil
 * bila RAKSA_DEMO=true, dan saat itu seluruh halaman diberi tanda data contoh.
 */
class DataOrigin
{
    public const BMKG = 'data.bmkg.go.id';

    /** Host yang dipakai endpoint berlogin. */
    public static function primary(): string
    {
        return self::host((string) config('raksa.magma.base_url'));
    }

    /** Host endpoint publik resmi PVMBG (tanpa login). */
    public static function official(): string
    {
        return self::host((string) config('raksa.magma.public_base_url'));
    }

    public static function isDemo(): bool
    {
        return (bool) config('raksa.demo') && self::primary() !== self::official();
    }

    /** @return array<int, string> */
    public static function visible(): array
    {
        return [self::isDemo() ? self::primary() : self::official(), self::BMKG];
    }

    /** Alamat dasar untuk endpoint publik; mode contoh memakai server tiruan seluruhnya. */
    public static function publicBaseUrl(): string
    {
        return rtrim((string) config(self::isDemo() ? 'raksa.magma.base_url' : 'raksa.magma.public_base_url'), '/');
    }

    private static function host(string $url): string
    {
        return strtolower((string) (parse_url($url, PHP_URL_HOST) ?: 'tidak-diketahui'));
    }
}
