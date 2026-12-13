<?php

declare(strict_types=1);

namespace App\Services\Raksa;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class GroundedExplainerService
{
    private const DISCLAIMER = 'Ringkasan literasi otomatis — tidak mengubah status resmi PVMBG.';

    /**
     * Kamus istilah geologi untuk anotasi literasi otomatis (Mode Warga & Edukasi).
     *
     * @var array<string, string>
     */
    private const GLOSSARY = [
        'VAR' => 'Volcano Activity Report: laporan berkala pemantauan aktivitas gunung api oleh PVMBG.',
        'VEN' => 'Volcano Eruption Notice: laporan cepat setiap kejadian letusan gunung api.',
        'VONA' => 'Volcano Observatory Notice for Aviation: peringatan abu vulkanik untuk keselamatan penerbangan.',
        'KRB' => 'Kawasan Rawan Bencana: zonasi resmi PVMBG dari KRB I (rendah) hingga KRB III (paling berbahaya).',
        'APG' => 'Awan Panas Guguran: luncuran campuran gas dan material vulkanik sangat panas menuruni lereng.',
        'Awan Panas' => 'Luncuran campuran gas, abu, dan batu pijar bersuhu ratusan derajat Celsius menuruni lereng gunung.',
        'Lahar' => 'Aliran banjir lumpur bercampur material vulkanik di sungai berhulu gunung, sering dipicu hujan lebat.',
        'Freatik' => 'Letusan uap air panas bawah tanah secara tiba-tiba tanpa diikuti keluarnya magma baru.',
        'ZKGT' => 'Zona Kerentanan Gerakan Tanah: pemetaan potensi tanah longsor dari Sangat Rendah hingga Tinggi.',
        'Hiposenter' => 'Titik pusat pecahnya gempa bumi di kedalaman bawah permukaan bumi (km).',
        'Episenter' => 'Titik di permukaan bumi yang berada tepat di atas hiposenter gempa.',
        'MMI' => 'Modified Mercalli Intensity: skala dampak guncangan gempa yang dirasakan manusia dan bangunan (I–XII).',
        'Tremor' => 'Getaran tanah menerus di sekitar gunung api akibat pergerakan magma, gas, atau aliran fluida.',
        'Guguran' => 'Luncuran batuan/lava pijar dari puncak atau kubah lava gunung api.',
        'Hybrid' => 'Gempa vulkanik gabungan retakan batuan dan pergerakan fluida magma di tubuh gunung.',
        'Helicorder' => 'Rekaman grafis getaran tanah dari alat seismograf gunung api.',
        'Tsunami' => 'Gelombang laut besar akibat pergeseran dasar laut (gempa bumi, longsor bawah laut, atau erupsi).',
    ];

    /**
     * Menghasilkan ringkasan literasi berbasis teks resmi PVMBG/BMKG.
     *
     * @return array{
     *     engine: string,
     *     plain_summary: string,
     *     bullet_actions: array<int, string>,
     *     glossary_terms_found: array<int, array{term: string, meaning: string}>,
     *     official_source: string,
     *     disclaimer: string
     * }
     */
    public function explain(
        string $title,
        ?string $officialStatus,
        string $sourceText,
        ?string $recommendationText,
        string $audience = 'citizen',
        string $officialSource = 'MAGMA Indonesia, PVMBG'
    ): array {
        $combined = trim($title . "\n" . $sourceText . "\n" . ($recommendationText ?? ''));
        $glossaryFound = $this->detectGlossaryTerms($combined);

        // Coba jalur LLM Open-Weight jika konfigurasi tersedia
        $llmResult = $this->tryOpenWeightLlm(
            title: $title,
            officialStatus: $officialStatus,
            sourceText: $sourceText,
            recommendationText: $recommendationText,
            audience: $audience
        );

        if ($llmResult !== null) {
            return [
                'engine' => 'llm_open_weight',
                'plain_summary' => $llmResult['plain_summary'],
                'bullet_actions' => $llmResult['bullet_actions'],
                'glossary_terms_found' => $glossaryFound,
                'official_source' => $officialSource,
                'disclaimer' => self::DISCLAIMER,
            ];
        }

        // Fallback otomatis: Rule-Based Deterministic Summarizer (selalu tersedia & cepat)
        return [
            'engine' => 'rule_based_deterministic',
            'plain_summary' => $this->buildRuleBasedSummary($title, $officialStatus, $sourceText, $audience),
            'bullet_actions' => $this->buildRuleBasedActions($recommendationText, $combined),
            'glossary_terms_found' => $glossaryFound,
            'official_source' => $officialSource,
            'disclaimer' => self::DISCLAIMER,
        ];
    }

    /**
     * @return array{plain_summary: string, bullet_actions: array<int, string>}|null
     */
    private function tryOpenWeightLlm(
        string $title,
        ?string $officialStatus,
        string $sourceText,
        ?string $recommendationText,
        string $audience
    ): ?array {
        $apiUrl = trim((string) config('raksa.llm.api_url', ''));
        $apiKey = trim((string) config('raksa.llm.api_key', ''));
        $model = trim((string) config('raksa.llm.model', ''));
        $timeout = (int) config('raksa.llm.timeout_seconds', 5);

        if ($apiUrl === '' || $model === '') {
            return null;
        }

        $rolePrompt = $audience === 'expert'
            ? 'Ringkas untuk petugas BPBD/relawan secara padat, faktual, dan operasional.'
            : 'Jelaskan kepada warga awam dengan bahasa Indonesia yang sangat sederhana, tenang, dan mudah dipahami.';

        $systemPrompt = "Anda adalah asisten literasi kebencanaan RAKSA. {$rolePrompt} "
            . 'ATURAN MUTLAK: Hanya gunakan fakta dari teks resmi berikut. DILARANG mengubah atau memprakirakan status resmi PVMBG. '
            . 'Kembalikan HANYA objek JSON valid dengan format: {"plain_summary":"maksimal 3 kalimat","bullet_actions":["aksi 1","aksi 2","aksi 3"]}.';

        $userContent = "Judul: {$title}\n"
            . 'Status Resmi: ' . ($officialStatus ?? 'Sesuai sumber') . "\n"
            . 'Ringkasan Sumber: ' . mb_substr($sourceText, 0, 1500) . "\n"
            . 'Rekomendasi Resmi: ' . mb_substr((string) ($recommendationText ?? '-'), 0, 1000);

        try {
            $response = Http::timeout(max(2, min(10, $timeout)))
                ->acceptJson()
                ->when($apiKey !== '', fn ($http) => $http->withToken($apiKey))
                ->post($apiUrl, [
                    'model' => $model,
                    'temperature' => 0.1,
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $userContent],
                    ],
                ]);

            if (! $response->successful()) {
                return null;
            }

            $content = (string) ($response->json('choices.0.message.content') ?? '');
            if ($content === '') {
                return null;
            }

            // Ekstrak JSON meskipun dibungkus markdown code fence ```json ... ```
            if (preg_match('/\{[\s\S]*\}/', $content, $m) !== 1) {
                return null;
            }

            $parsed = json_decode($m[0], true);
            if (
                ! is_array($parsed)
                || empty($parsed['plain_summary'])
                || ! is_string($parsed['plain_summary'])
                || ! is_array($parsed['bullet_actions'] ?? null)
            ) {
                return null;
            }

            $actions = array_values(array_filter(
                array_map(static fn ($a): string => trim((string) $a), $parsed['bullet_actions']),
                static fn (string $a): bool => $a !== ''
            ));

            if ($actions === []) {
                return null;
            }

            return [
                'plain_summary' => trim($parsed['plain_summary']),
                'bullet_actions' => array_slice($actions, 0, 3),
            ];
        } catch (Throwable $e) {
            Log::info('Fallback ke rule-based explainer karena LLM tidak merespons.', [
                'exception' => class_basename($e),
            ]);

            return null;
        }
    }

    private function buildRuleBasedSummary(
        string $title,
        ?string $officialStatus,
        string $sourceText,
        string $audience
    ): string {
        $clean = trim((string) preg_replace('/\s+/u', ' ', strip_tags($sourceText)));
        $sentences = preg_split('/(?<=[.!?])\s+/u', $clean, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $excerpt = implode(' ', array_slice($sentences, 0, 2));
        $excerpt = mb_strimwidth($excerpt !== '' ? $excerpt : $clean, 0, 320, '...');

        $statusPart = $officialStatus ? " Status resmi saat ini: {$officialStatus}." : '';

        if ($audience === 'expert') {
            return "{$title}.{$statusPart} Intisari lapangan: {$excerpt}";
        }

        return "Informasi resmi mengenai {$title}.{$statusPart} {$excerpt}";
    }

    /** @return array<int, string> */
    private function buildRuleBasedActions(?string $recommendationText, string $combinedText): array
    {
        $actions = [];

        if ($recommendationText !== null && trim($recommendationText) !== '') {
            $plain = trim(strip_tags($recommendationText));
            $lines = preg_split('/(?:\r?\n|\s*\d+\.\s+)/u', $plain, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            foreach ($lines as $line) {
                $t = trim((string) preg_replace('/\s+/u', ' ', $line));
                if (mb_strlen($t) >= 20) {
                    $actions[] = mb_strimwidth($t, 0, 220, '...');
                }
                if (count($actions) >= 3) {
                    break;
                }
            }
        }

        $lower = mb_strtolower($combinedText);
        if (count($actions) < 3 && (preg_match('/\babu\b/u', $lower) === 1 || str_contains($lower, 'erupsi') || str_contains($lower, 'vona'))) {
            $actions[] = 'Saat hujan abu, tetap di dalam rumah dan tutup penampung air. Bila harus keluar, pakai masker N95 atau masker yang rapat, dan kacamata pelindung.';
        }
        if (count($actions) < 3 && (str_contains($lower, 'lahar') || str_contains($lower, 'sungai') || str_contains($lower, 'longsor'))) {
            $actions[] = 'Jauhi lembah sungai berhulu gunung dan tebing curam terutama saat hujan deras mengguyur wilayah hulu.';
        }
        if (count($actions) < 3 && (str_contains($lower, 'gempa') || str_contains($lower, 'tsunami'))) {
            $actions[] = 'Saat guncangan: merunduk, lindungi kepala, berpegangan. Di pantai, bila guncangan kuat atau lama, segera ke tempat tinggi.';
        }

        $defaults = [
            'Tetap tenang dan ikuti arahan resmi dari PVMBG (MAGMA Indonesia), BMKG, serta BPBD setempat.',
            'Jangan menyebarkan informasi atau video yang belum diverifikasi di Ruang Cek Fakta resmi.',
            'Siapkan tas siaga dan simpan rencana di Siaga keluarga, supaya bisa dibuka tanpa sinyal.',
        ];

        foreach ($defaults as $d) {
            if (count($actions) >= 3) {
                break;
            }
            $actions[] = $d;
        }

        return array_slice($actions, 0, 3);
    }

    /** @return array<int, array{term: string, meaning: string}> */
    private function detectGlossaryTerms(string $text): array
    {
        $found = [];
        foreach (self::GLOSSARY as $term => $meaning) {
            if (preg_match('/\b' . preg_quote($term, '/') . '\b/iu', $text) === 1) {
                $found[] = [
                    'term' => $term,
                    'meaning' => $meaning,
                ];
            }
            if (count($found) >= 8) {
                break;
            }
        }

        return $found;
    }
}