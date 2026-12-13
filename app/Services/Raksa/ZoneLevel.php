<?php

declare(strict_types=1);

namespace App\Services\Raksa;

/**
 * Menyamakan istilah kerawanan resmi PVMBG menjadi 0..4 hanya untuk memilih warna.
 * Teks resminya selalu ikut ditampilkan. null = istilah tidak dikenali.
 */
class ZoneLevel
{
    /**
     * @param  array<string, mixed>  $zones  Isi `data` dari my-location.
     * @return array<string, array{level: int|null, label: string|null}>
     */
    public static function all(array $zones): array
    {
        $volcano = is_array($zones['volcano'] ?? null) ? $zones['volcano'] : null;
        $krb = (int) ($volcano['indga'] ?? 0);

        return [
            'gunung_api' => $volcano === null
                ? ['level' => 0, 'label' => null]
                : ['level' => [1 => 2, 2 => 3, 3 => 4][$krb] ?? null, 'label' => 'KRB ' . ([1 => 'I', 2 => 'II', 3 => 'III'][$krb] ?? '') . ' ' . ucwords(mb_strtolower((string) ($volcano['namobj'] ?? '')))],
            'gempa' => self::fromText($zones['earthquake'] ?? null, 'kelas'),
            'tsunami' => self::fromText($zones['tsunami'] ?? null, 'unsur'),
            'gerakan_tanah' => self::fromText($zones['ground_movement'] ?? null, 'unsur'),
        ];
    }

    /** @return array{level: int|null, label: string|null} */
    private static function fromText(mixed $zone, string $key): array
    {
        if (! is_array($zone)) {
            return ['level' => 0, 'label' => null];
        }

        $label = trim((string) ($zone[$key] ?? ''));
        $text = mb_strtolower($label);
        $level = match (true) {
            str_contains($text, 'sangat rendah') => 1,
            str_contains($text, 'rendah') => 2,
            str_contains($text, 'menengah'), str_contains($text, 'sedang') => 3,
            str_contains($text, 'tinggi') => 4,
            default => null,
        };

        return ['level' => $level, 'label' => $label !== '' ? $label : null];
    }
}
