<?php

declare(strict_types=1);

namespace App\Services\Raksa;

/**
 * Otak "Tanya RAKSA": dipakai oleh jendela tanya di semua halaman dan oleh Ctrl K.
 * Model bahasa (bila ada) hanya membaca maksud pertanyaan; semua kalimat jawaban disusun dari laporan resmi.
 *
 * @phpstan-import-type Answer from QuestionAnswerer
 */
class ChatResponder
{
    public function __construct(
        private readonly QuestionReader $reader,
        private readonly QuestionAnswerer $answerer,
        private readonly RumorChecker $rumors,
        private readonly EverydayAnswers $everyday
    ) {}

    /**
     * @param  array{volcano?: ?string, topic?: ?string}  $context  Yang dibahas pada pertanyaan sebelumnya.
     * @return array<string, mixed>
     */
    public function reply(string $question, array $context = []): array
    {
        $reading = $this->reader->read($question, $context);
        // "INFO status Semeru naik jadi Awas" adalah kabar yang harus dibandingkan, bukan pertanyaan.
        $claims = $reading['level'] !== null && $reading['volcanoes']->isNotEmpty() && ! str_contains($question, '?') && preg_match('/\b(apakah|berapa|apa)\b/u', $reading['text']) !== 1;
        // "tsunami di pangandaran" adalah pertanyaan singkat, bukan pesan berantai.
        $short = $reading['topic'] !== null && $reading['place'] !== null && str_word_count($reading['text']) <= 5 && ! str_contains($question, '!');
        $emergency = $this->everyday->emergency($reading);
        $answers = match (true) {
            $emergency !== null => [$emergency],
            $claims => [],
            $reading['intent'] === 'ramalan' => [$this->noPrediction()],
            default => $this->everyday->answer($reading) ?: ($reading['asks'] || $short ? $this->answerer->answer($reading) : []),
        };
        $rumor = $answers === [] ? $this->rumors->check($question) : null;
        $tsunami = str_contains($reading['text'], 'tsunami');

        return [
            'answers' => array_map($this->shape(...), $answers !== [] ? $answers : [$this->compare($rumor)]),
            'urgent' => $tsunami ? 'Sedang di pantai dan baru merasakan gempa kuat? Jangan menunggu jawaban. Naik ke tempat tinggi sekarang.' : null,
            'from_reports' => $emergency === null && ! in_array($reading['intent'], ['arti', 'panduan', 'ramalan'], true),
            'read_by_model' => $reading['engine'] === 'model',
            'context' => ['volcano' => $reading['volcanoes']->first()?->code, 'topic' => $reading['topic']],
        ];
    }

    /**
     * Bentuk yang aman dikirim: hanya bagian laporan yang ditampilkan.
     *
     * @param  Answer  $answer
     * @return array<string, mixed>
     */
    private function shape(array $answer): array
    {
        return [
            'title' => $answer['title'],
            'text' => $answer['text'],
            'tone' => $answer['tone'],
            'points' => $answer['points'] ?? [],
            'reports' => collect($answer['reports'] ?? [])->map(static fn (array $r): array => ['type' => $r['type'], 'headline' => $r['headline'], 'place' => $r['volcano_code'] === null ? $r['place'] : null, 'time' => $r['published_wib'], 'url' => $r['url']])->values()->all(),
            'links' => collect($answer['links'])->map(static fn (string $url, string $label): array => ['label' => $label, 'url' => $url])->values()->all(),
        ];
    }

    /** @return Answer */
    private function noPrediction(): array
    {
        return [
            'title' => 'Gempa dan tsunami belum bisa diramal', 'tone' => 'info',
            'text' => 'Belum ada ilmuwan yang bisa menentukan tanggal dan jam gempa akan terjadi. Bila ada kabar yang menyebut jamnya, jangan diteruskan. Yang bisa dilakukan: bersiap dari sekarang.',
            'links' => ['Penjelasan USGS' => 'https://www.usgs.gov/faqs/can-you-predict-earthquakes', 'Panduan gempa' => route('edukasi') . '#gempa'],
        ];
    }

    /**
     * Pernyataan atau pesan berantai dicocokkan dengan laporan resmi.
     *
     * @param  array<string, mixed>  $rumor
     * @return Answer
     */
    private function compare(array $rumor): array
    {
        $official = ['MAGMA Indonesia' => 'https://magma.esdm.go.id/', 'BMKG' => 'https://www.bmkg.go.id/'];
        if (! $rumor['understood']) {
            return $this->everyday->intro('Aku belum menangkap maksudnya');
        }

        // Tingkat yang disebut kabar dibandingkan dengan tingkat resmi, gunung demi gunung.
        $levels = $rumor['volcanoes']->map(static function ($v) use ($rumor): string {
            $name = QuestionAnswerer::LEVELS[$v->activity_level] ?? 'belum diketahui';

            return "Tingkat resmi Gunung {$v->name}: {$name}." . ($rumor['claimed_level'] && $v->activity_level && $rumor['claimed_level'] !== $v->activity_level ? ' Berbeda dari kabar, yang menyebut ' . QuestionAnswerer::LEVELS[$rumor['claimed_level']] . '.' : '');
        })->values()->all();
        $days = RumorChecker::WINDOW_DAYS;

        return match (true) {
            $rumor['recent']->isNotEmpty() => ['title' => "Ada {$rumor['recent_total']} laporan resmi yang mirip", 'text' => "Terbit dalam {$days} hari terakhir. Cocokkan tempat, waktu, dan angkanya. Bila berbeda, pegang laporan resminya.", 'tone' => 'info', 'points' => $levels, 'reports' => $rumor['recent']->take(3), 'links' => $official],
            ! RumorChecker::isFresh($rumor['synced_at']) => ['title' => 'Belum bisa dipastikan', 'text' => 'Arsip RAKSA belum diperbarui. Periksa langsung di sumber resminya.', 'tone' => 'alert', 'points' => $levels, 'links' => $official],
            default => ['title' => 'Belum ada laporan resmi yang cocok', 'text' => "Tidak ditemukan dalam {$days} hari terakhir. Kabarnya bisa keliru, bisa kabar lama, bisa juga belum dilaporkan. Jangan diteruskan dulu.", 'tone' => 'alert', 'points' => $levels, 'reports' => $rumor['older'], 'links' => $official],
        };
    }
}
