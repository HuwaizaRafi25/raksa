<?php

declare(strict_types=1);

namespace App\Services\Security;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerAction;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class HtmlSanitizerService
{
    private readonly HtmlSanitizer $sanitizer;

    public function __construct()
    {
        // Addendum A.3: hanya izinkan tag aman & link http/https, buang semua style/script/event handler
        // Tag lain (span, div dari Word) dilepas tetapi isinya dipertahankan: tanpa ini laporan gempa PVMBG menjadi kosong.
        $config = (new HtmlSanitizerConfig())
            ->defaultAction(HtmlSanitizerAction::Block)
            ->withMaxInputLength(200_000)
            ->allowElement('p')
            ->allowElement('br')
            ->allowElement('strong')
            ->allowElement('em')
            ->allowElement('ol')
            ->allowElement('ul')
            ->allowElement('li')
            ->allowElement('a', ['href'])
            ->allowLinkSchemes(['https', 'http'])
            ->dropElement('script')
            ->dropElement('style')
            ->dropElement('iframe')
            ->dropElement('object')
            ->dropElement('embed');

        $this->sanitizer = new HtmlSanitizer($config);
    }

    /**
     * Membersihkan string HTML dari API MAGMA agar aman dari celah XSS.
     */
    public function sanitizeHtml(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        // Decode entitas seperti &deg;C -> °C terlebih dahulu sebelum disanitasi
        $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $clean = trim($this->sanitizer->sanitize($decoded));

        return $clean !== '' ? $clean : null;
    }

    /**
     * Membersihkan array berisi potongan HTML (seperti ground-movement.rekomendasi)
     * lalu menggabungkannya menjadi satu blok HTML aman.
     *
     * @param  array<int, mixed>|string|null  $input
     */
    public function sanitizeHtmlOrArray(array|string|null $input): ?string
    {
        if ($input === null) {
            return null;
        }

        if (is_string($input)) {
            return $this->sanitizeHtml($input);
        }

        $parts = [];
        foreach ($input as $item) {
            if (! is_string($item)) {
                continue;
            }
            $cleaned = $this->sanitizeHtml($item);
            if ($cleaned !== null) {
                $parts[] = $cleaned;
            }
        }

        return $parts !== [] ? implode("\n", $parts) : null;
    }

    /**
     * Mengubah teks/HTML menjadi teks polos bersih (tanpa tag HTML, entitas &deg;C sudah diubah ke °C).
     */
    public function toPlainText(?string $text): ?string
    {
        if ($text === null || trim($text) === '') {
            return null;
        }

        $decoded = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $stripped = strip_tags($decoded);
        $normalized = preg_replace('/\s+/u', ' ', $stripped);

        $trimmed = trim((string) $normalized);

        return $trimmed !== '' ? $trimmed : null;
    }
}