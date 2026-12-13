<?php

declare(strict_types=1);

namespace App\Services\Raksa;

use App\Models\HazardEvent;
use App\Models\VillageKemendagri;
use App\Models\Volcano;
use App\Services\External\BmkgWarnings;
use Carbon\Carbon;

/**
 * Kebutuhan warga yang bukan sekadar mencari laporan: sedang darurat, cek desa sendiri, cuaca, nomor penting, mengungsi.
 * Isinya hanya dari panduan yang sudah ada di RAKSA, data BMKG, dan laporan tersimpan. Tanpa model bahasa.
 *
 * @phpstan-import-type Answer from QuestionAnswerer
 * @phpstan-import-type Reading from QuestionReader
 */
class EverydayAnswers
{
    private const EMERGENCY_CALL = 'Telepon 112 (darurat), 115 (Basarnas), atau 119 (ambulans). 112 belum aktif di semua daerah.';

    /** Kata yang bukan nama desa. */
    private const NOT_PLACES = ['aman', 'rawan', 'bahaya', 'risiko', 'apa', 'apakah', 'tidak', 'gimana', 'bagaimana', 'desa', 'kelurahan', 'kampung', 'dusun', 'rumah', 'saya', 'aku', 'kami', 'di', 'ke', 'yang', 'ini', 'itu', 'dan', 'atau', 'cek', 'info', 'daerah', 'tempat', 'tinggal', 'sekarang', 'dong', 'ya', 'kah', 'gempa', 'longsor', 'tsunami', 'banjir', 'gunung', 'halo', 'makasih'];

    public function __construct(
        private readonly BmkgWarnings $warnings,
        private readonly EventPresenter $presenter
    ) {}

    /** Nyawa dulu: dijawab sebelum apa pun.
     *
     * @param  Reading  $q
     * @return Answer|null
     */
    public function emergency(array $q): ?array
    {
        $t = $q['text'];
        $topic = $this->hazard($t);
        $now = preg_match('/\bair laut\b.*\bsurut\b|\bterjebak\b|\btertimbun\b|\blari (ke ?)?mana\b|\b(lahar|awan panas|tsunami|longsor|banjir)\b.*\b(datang|turun|menuju|mendekat)\b/u', $t) === 1
            || (preg_match('/\b(tolong|darurat)\b/u', $t) === 1 && $q['intent'] !== 'arti' && ($topic !== null || str_word_count($t) <= 3));
        // "nomor darurat berapa" menanyakan nomor, bukan melapor keadaan.
        if (! $now || preg_match('/\b(nomor|hotline|kontak)\b/u', $t) === 1) {
            return null;
        }
        if (str_contains($t, 'air laut')) {
            $topic = 'tsunami';
        }
        if ($topic === null) {
            return ['title' => 'Selamatkan diri dulu', 'tone' => 'alert', 'text' => self::EMERGENCY_CALL, 'points' => ['Menjauh dari sumber bahaya.', 'Ajak orang di sekitarmu.', 'Ikuti arahan petugas.'], 'links' => ['Panduan bencana' => route('edukasi')]];
        }
        [$name, , , $motto, , , $during] = config('panduan')[$topic];

        return ['title' => "{$name}: {$motto}", 'tone' => 'alert', 'text' => 'Lakukan sekarang, baca yang lain nanti. ' . self::EMERGENCY_CALL, 'points' => $during, 'links' => ['Panduan lengkap' => route('edukasi') . "#{$topic}"]];
    }

    /**
     * @param  Reading  $q
     * @return array<int, Answer>
     */
    public function answer(array $q): array
    {
        $t = $q['text'];
        $has = static fn (string $pattern): bool => preg_match("/\\b(?:{$pattern})\\b/u", $t) === 1;
        $topic = $this->hazard($t);

        $found = match (true) {
            $has('^(halo|hai|hi|hello|pagi|siang|sore|malam|assalamualaikum|permisi)') && str_word_count($t) <= 3, $has('kamu (siapa|boleh apa|apa)|(boleh|bisa) bantu apa|cara pakai') || $t === 'boleh apa' => $this->intro(),
            $has('makasih|terima kasih|thanks|thank you') => ['title' => 'Sama-sama', 'tone' => 'info', 'text' => 'Semoga selalu aman. Simpan rencana keluarga supaya siap sebelum kejadian.', 'links' => ['Buat rencana keluarga' => route('paspor-siaga')]],
            $has('nomor|telepon|hotline|kontak') && $has('darurat|penting|bpbd|sar|ambulans|bnpb|basarnas') => ['title' => 'Nomor darurat', 'tone' => 'alert', 'text' => '112 belum tersedia di semua daerah. Simpan juga nomor BPBD daerahmu.', 'points' => ['112: panggilan darurat', '117: BNPB', '115: Basarnas (SAR)', '119: ambulans'], 'links' => ['Simpan di rencana keluarga' => route('paspor-siaga')]],
            $has('tas siaga|tas darurat|perlengkapan|disiapkan|siapkan apa|bawa apa') => ['title' => 'Tas siaga 72 jam', 'tone' => 'info', 'text' => 'Siapkan sekarang dan taruh dekat pintu.', 'points' => config('tas'), 'links' => ['Centang di halaman Panduan' => route('edukasi') . '#tas-siaga']],
            $has('posko|pengungsian|mengungsi|ngungsi|evakuasi') => ['title' => 'Kalau perintah mengungsi keluar, pergi', 'tone' => 'info', 'text' => 'RAKSA tidak punya data posko dan tidak bisa memerintahkan mengungsi. Itu dari BPBD dan pemerintah daerah. Kalau kamu merasa terancam, jangan menunggu.', 'points' => [self::EMERGENCY_CALL, 'Bawa tas siaga, obat, dan dokumen.', 'Sepakati titik kumpul keluarga.'], 'links' => ['Buat rencana keluarga' => route('paspor-siaga'), 'Panduan bencana' => route('edukasi')]],
            $topic !== null && $has('takut|trauma|panik|cemas|anak|bayi|lansia|kena|mata|hidung|napas|sesak|batuk') => $this->care($topic),
            $has('cuaca|hujan|badai') && ! $has('abu|lahar|longsor') => $this->weather($q),
            $q['place'] !== null && $has('gunung (api )?(terdekat|paling dekat)|dekat gunung apa') => $this->nearest($q['place']),
            $has('(erupsi|meletus|letusan) (terakhir|terbaru)') && $q['volcanoes']->isEmpty() => $this->lastEruption(),
            $has('info|kabar|berita|update|situasi|kondisi') && $has('hari ini|terkini|terbaru|sekarang') && $q['volcanoes']->isEmpty() && $q['place'] === null => $this->today(),
            default => null,
        };
        $found ??= $this->village($q);

        return $found === null ? [] : [$found];
    }

    /** @return Answer */
    public function intro(string $title = 'Halo, aku Tanya RAKSA'): array
    {
        return ['title' => $title, 'tone' => 'info', 'text' => 'Aku menjawab dari laporan resmi. Coba tanya seperti ini:', 'points' => ['“Kepuharjo rawan apa?” (pakai nama desamu)', '“Merapi boleh didaki?”', '“Ada gempa barusan?”', '“Harus apa saat tsunami?”', 'Tempel pesan berantai untuk dicocokkan.'], 'links' => ['Cek tempatmu di peta' => route('home'), 'Panduan bencana' => route('edukasi')]];
    }

    private function hazard(string $text): ?string
    {
        foreach (['tsunami' => 'tsunami|air laut', 'lahar' => 'lahar', 'longsor' => 'longsor|tanah bergerak', 'erupsi' => 'meletus|erupsi|awan panas|abu|lava', 'gempa' => 'gempa'] as $topic => $words) {
            if (preg_match("/\\b(?:{$words})\\b/u", $text) === 1) {
                return $topic;
            }
        }

        return null;
    }

    /** @return Answer */
    private function care(string $topic): array
    {
        [$name, , , $motto, $source, $before, $during] = config('panduan')[$topic];

        return ['title' => "{$name}: {$motto}", 'tone' => 'info', 'text' => "Ringkasan dari {$source}. Jelaskan ke keluarga dengan tenang dan latih bersama. Bila sesak, terluka, atau keluhan tidak reda, ke puskesmas atau telepon 119.", 'points' => [...$during, ...array_slice($before, 0, 2)], 'links' => ['Panduan lengkap' => route('edukasi') . "#{$topic}"]];
    }

    /**
     * @param  Reading  $q
     * @return Answer
     */
    private function weather(array $q): array
    {
        $active = $this->warnings->active();
        $links = ['Peringatan dini BMKG' => 'https://www.bmkg.go.id/alerts/nowcast/id', 'Lihat di peta' => route('home')];
        if ($active === null) {
            return ['title' => 'Peringatan cuaca belum bisa diambil', 'tone' => 'alert', 'text' => 'Ini bukan berarti cuaca aman. Cek langsung ke BMKG.', 'links' => $links];
        }
        $place = $q['place'];
        $items = collect($active['items']);
        if ($place !== null) {
            $items = $items->filter(fn (array $w): bool => collect($w['polygons'])->contains(fn (array $ring): bool => $this->inside($place['lat'], $place['lon'], $ring)));
        }
        $where = $place !== null ? " di {$place['name']}" : '';
        $note = 'RAKSA hanya menampilkan peringatan hujan lebat yang sedang berlaku, bukan prakiraan besok.' . ($place !== null ? " Yang dicek titik pusat {$place['name']}." : '');

        return $items->isEmpty()
            ? ['title' => "Tidak ada peringatan hujan lebat{$where} saat ini", 'tone' => 'info', 'text' => $note, 'links' => $links]
            : ['title' => "Peringatan hujan lebat BMKG{$where}", 'tone' => 'alert', 'text' => "{$note} Saat hujan lama, jauhi lereng dan sungai berhulu gunung.",
                'points' => $items->take(6)->map(static fn (array $w): string => "{$w['province']}, sampai " . Carbon::parse($w['expires'])->timezone('Asia/Jakarta')->format('H.i') . ' WIB')->values()->all(), 'links' => $links];
    }

    /** Titik di dalam bidang (aturan ganjil-genap). Bidang ditulis [bujur, lintang].
     *
     * @param  array<int, array{0: float, 1: float}>  $ring
     */
    private function inside(float $lat, float $lon, array $ring): bool
    {
        $hit = false;
        for ($i = 0, $j = count($ring) - 1; $i < count($ring); $j = $i++) {
            [$x1, $y1] = $ring[$i];
            [$x2, $y2] = $ring[$j];
            if (($y1 > $lat) !== ($y2 > $lat) && $lon < ($x2 - $x1) * ($lat - $y1) / ($y2 - $y1) + $x1) {
                $hit = ! $hit;
            }
        }

        return $hit;
    }

    /**
     * @param  array{name: string, lat: float, lon: float}  $place
     * @return Answer
     */
    private function nearest(array $place): array
    {
        $km = static fn (Volcano $v): int => (int) round(12742 * asin(min(1, sqrt(sin(deg2rad($v->lat - $place['lat']) / 2) ** 2 + cos(deg2rad($place['lat'])) * cos(deg2rad($v->lat)) * sin(deg2rad($v->lon - $place['lon']) / 2) ** 2))));
        $near = Volcano::query()->whereNotNull('lat')->get()->sortBy($km)->take(3)->values();

        return ['title' => "Gunung api terdekat dari {$place['name']}", 'tone' => 'info', 'text' => 'Jarak garis lurus dari pusat kota ke kawah.',
            'points' => $near->map(static fn (Volcano $v): string => "{$v->name}, {$km($v)} km, " . (QuestionAnswerer::LEVELS[$v->activity_level] ?? 'tingkat belum diketahui'))->all(),
            'links' => $near->mapWithKeys(static fn (Volcano $v): array => ["Gunung {$v->name}" => route('gunung-api.show', $v->code)])->all()];
    }

    /** @return Answer|null */
    private function lastEruption(): ?array
    {
        $event = HazardEvent::query()->where('domain', 'volcano_ven')->orderByDesc('official_published_at')->first();
        if ($event === null) {
            return null;
        }
        $shown = $this->presenter->present($event);

        return ['title' => "Letusan terakhir: {$shown['headline']}", 'tone' => 'info', 'text' => implode('. ', array_filter([$shown['published_wib'], $shown['place']])) . '.', 'reports' => collect([$shown]), 'links' => ['Semua laporan letusan' => route('laporan', ['jenis' => 'letusan'])]];
    }

    /** @return Answer */
    private function today(): array
    {
        $recent = HazardEvent::query()->where('official_published_at', '>=', now()->subDay())->get();
        $raised = Volcano::query()->where('activity_level', '>=', 3)->orderByDesc('activity_level')->pluck('name');
        $quakes = $recent->whereIn('domain', EventPresenter::TYPES['gempa']['domains']);
        $warnings = $this->warnings->active();

        return ['title' => '24 jam terakhir', 'tone' => 'info', 'text' => 'Menurut arsip RAKSA. Lihat jam pembaruan di bawah.', 'points' => [
            $raised->isEmpty() ? 'Tidak ada gunung berstatus Siaga atau Awas.' : 'Siaga atau Awas: ' . $raised->join(', ') . '.',
            $recent->where('domain', 'volcano_ven')->count() . ' laporan letusan.',
            $quakes->count() . ' laporan gempa' . ($quakes->max('metric_primary') > 0 ? ', terkuat M ' . number_format((float) $quakes->max('metric_primary'), 1, ',', '.') : '') . '.',
            $recent->where('domain', 'landslide')->count() . ' laporan gerakan tanah.',
            $warnings === null ? 'Peringatan cuaca BMKG gagal diambil.' : count($warnings['items']) . ' peringatan hujan lebat BMKG sedang berlaku.',
        ], 'links' => ['Buka peta' => route('home'), 'Semua laporan' => route('laporan')]];
    }

    /**
     * "kepuharjo aman ga", "desa saya rawan apa": diarahkan ke rapor resmi desa itu.
     *
     * @param  Reading  $q
     * @return Answer|null
     */
    private function village(array $q): ?array
    {
        $t = $q['text'];
        $asksRisk = preg_match('/\b(aman|rawan|risiko)\b|\b(desa|rumah|kampung|kelurahan) (saya|aku|kami|ku)\b/u', $t) === 1;
        if ($q['volcanoes']->isNotEmpty() || $q['place'] !== null || (! $asksRisk && (str_word_count($t) > 2 || $q['topic'] !== null || $q['intent'] !== null))) {
            return null;
        }

        $words = array_values(array_diff(preg_split('/[^\p{L}]+/u', $t, -1, PREG_SPLIT_NO_EMPTY) ?: [], self::NOT_PLACES));
        $names = [];
        for ($size = min(3, count($words)); $size > 0; $size--) {
            for ($i = 0; $i + $size <= count($words); $i++) {
                $names[] = implode(' ', array_slice($words, $i, $size));
            }
        }
        $names = array_values(array_filter($names, static fn (string $n): bool => mb_strlen($n) >= 4));
        $variants = [...$names, ...array_map(static fn (string $n): string => mb_convert_case($n, MB_CASE_TITLE), $names), ...array_map(mb_strtoupper(...), $names)];
        $rows = $names === [] ? collect() : VillageKemendagri::query()->whereIn('village_name', $variants)->orderBy('province_name')->limit(40)->get();

        if ($rows->isEmpty()) {
            return $asksRisk && preg_match('/\b(saya|aku|kami|ku|desa|rumah|kampung|kelurahan)\b/u', $t) === 1
                ? ['title' => 'Desamu apa?', 'tone' => 'info', 'text' => 'Tulis nama desanya, contoh: “Kepuharjo rawan apa?”. Atau pakai tombol Lokasi saya di peta, lalu aku tampilkan peta rawan resminya.', 'links' => ['Buka peta, pakai lokasi saya' => route('home')]]
                : null;
        }
        // Nama yang paling panjang cocok yang dipakai, agar "Sumber Urip" tidak terbaca "Urip".
        $longest = $rows->sortByDesc(static fn (VillageKemendagri $v): int => mb_strlen($v->village_name))->first()->village_name;
        $same = $rows->filter(static fn (VillageKemendagri $v): bool => mb_strtolower($v->village_name) === mb_strtolower($longest))->values();
        $title = mb_convert_case($longest, MB_CASE_TITLE);

        return ['title' => $same->count() > 1 ? "Ada beberapa desa {$title}. Yang mana?" : "Desa {$title}", 'tone' => 'info',
            'text' => 'Buka rapornya: kerawanan menurut peta resmi PVMBG, yang harus dilakukan, dan peringatan hujan.',
            'links' => $same->take(5)->mapWithKeys(static fn (VillageKemendagri $v): array => [mb_convert_case("{$v->district_name}, {$v->regency_name}", MB_CASE_TITLE) => route('home', ['desa' => $v->adm4_code, 'nama' => "{$title}, " . mb_convert_case($v->district_name, MB_CASE_TITLE)])])->all()];
    }
}
