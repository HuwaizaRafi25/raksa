@extends('layouts.app')
@section('title', 'Edukasi')
@section('content')
@php
    $topics = [
        [
            'id' => 'gempa',
            'title' => 'Gempa Bumi',
            'image' => 'edu-gempa-lindung.webp',
            'alt' => 'Ilustrasi berlindung di bawah meja kokoh sambil melindungi kepala saat gempa bumi',
            'summary' => 'Saat guncangan kuat terjadi di dalam ruangan, segera merunduk, lindungi kepala dan leher di bawah meja kokoh, serta bertahan hingga guncangan berhenti.',
            'source' => 'Panduan Kesiapsiagaan BMKG & BNPB',
        ],
        [
            'id' => 'erupsi',
            'title' => 'Erupsi & Hujan Abu',
            'image' => 'edu-erupsi-masker.webp',
            'alt' => 'Ilustrasi mengenakan masker dan kacamata pelindung serta menutup ventilasi rumah saat hujan abu vulkanik',
            'summary' => 'Kenakan masker N95 atau kain lembap serta kacamata pelindung, tutup jendela dan tandon air, serta ikuti radius bahaya resmi PVMBG.',
            'source' => 'Panduan Mitigasi PVMBG',
        ],
        [
            'id' => 'lahar',
            'title' => 'Lahar Hujan',
            'image' => 'edu-lahar-sungai.webp',
            'alt' => 'Ilustrasi warga menjauhi jembatan dan bantaran sungai yang berhulu di puncak gunung saat hujan deras',
            'summary' => 'Jauhi bantaran sungai dan jembatan yang berhulu di puncak gunung api saat hujan deras mengguyur lereng atas, walau area hilir terlihat cerah.',
            'source' => 'Panduan Mitigasi PVMBG & BNPB',
        ],
        [
            'id' => 'longsor',
            'title' => 'Gerakan Tanah / Longsor',
            'image' => 'edu-longsor-lereng.webp',
            'alt' => 'Ilustrasi mengenali retakan lereng dan menjauh dari tebing curam saat hujan berkepanjangan',
            'summary' => 'Waspadai retakan tanah baru, air sumur mendadak keruh, atau pohon dan tiang mulai miring di lereng curam saat hujan lebat; segera pindah ke tempat datar aman.',
            'source' => 'Panduan Gerakan Tanah PVMBG',
        ],
        [
            'id' => 'tsunami',
            'title' => 'Tsunami',
            'image' => 'edu-tsunami-tinggi.webp',
            'alt' => 'Ilustrasi segera mengungsi ke dataran tinggi setelah gempa kuat di pesisir tanpa menunggu laut surut',
            'summary' => 'Bila gempa kuat dan lama dirasakan di pesisir, segera mengungsi ke dataran tinggi atau jalur evakuasi resmi begitu guncangan mereda tanpa menunggu air laut surut.',
            'source' => 'Panduan Tsunami BMKG & BNPB',
        ],
        [
            'id' => 'tas-siaga',
            'title' => 'Tas Siaga 72 Jam',
            'image' => 'edu-tas-siaga.webp',
            'alt' => 'Ilustrasi perlengkapan tas siaga 72 jam berisi air minum, obat rutin, senter, peluit, masker, dan dokumen kedap air',
            'summary' => 'Siapkan air minum, makanan tahan lama, obat rutin keluarga, senter dan baterai cadangan, peluit, masker, serta salinan dokumen penting dalam wadah kedap air.',
            'source' => 'Panduan Kesiapsiagaan Keluarga BNPB',
        ],
    ];
@endphp

<div class="raksa-container" data-raksa-education data-edu-image-base="{{ asset('images/education') }}">
    <x-raksa.page-intro
        eyebrow="Literasi inklusif"
        title="Pusat Edukasi"
        description="Kenali istilah geologi resmi dan latih keputusan penyelamatan diri bersama Agra. Materi di halaman ini bersifat edukatif dan terpisah dari data kejadian aktual."
        icon="book-open"
    />

    <div class="raksa-edu-stack">
        {{-- Bar Status & Kontrol Pembacaan Suara Web Speech API (id-ID) --}}
        <section class="raksa-edu-speech-bar" aria-label="Kontrol pembacaan suara edukasi">
            <div class="flex items-center gap-2 text-sm min-w-0">
                <x-raksa.icon name="radio" class="size-5 shrink-0" />
                <p role="status" aria-live="polite" data-edu-speech-status>
                    Memeriksa dukungan pembacaan suara bahasa Indonesia (id-ID)...
                </p>
            </div>
            <button type="button" class="raksa-btn raksa-btn-secondary text-sm" data-edu-speech-stop disabled>
                Hentikan Suara
            </button>
        </section>

        {{-- Bagian 1: Ringkasan 6 Panduan Visual Kesiapsiagaan (6 Ilustrasi Baseline) --}}
        <section class="raksa-card" aria-labelledby="edu-guides-title" data-tour-target="edu-guides">
            <div class="raksa-card-header">
                <div class="flex items-center gap-2">
                    <x-raksa.icon name="shield-check" class="size-5" />
                    <h2 id="edu-guides-title">Panduan Cepat 6 Topik Kesiapsiagaan</h2>
                </div>
                <span class="raksa-source-label">Materi Edukasi — Bukan Data Kejadian Aktual</span>
            </div>
            <div class="raksa-card-body">
                <div class="raksa-edu-guide-grid">
                    @foreach ($topics as $topic)
                        <article class="raksa-card">
                            <div class="raksa-card-body">
                                <img
                                    src="{{ asset('images/education/'.$topic['image']) }}"
                                    alt="{{ $topic['alt'] }}"
                                    loading="lazy"
                                    decoding="async"
                                    class="raksa-education-image"
                                />
                                <h3 class="text-lg font-bold">{{ $topic['title'] }}</h3>
                                <p class="text-sm">{{ $topic['summary'] }}</p>
                                <p class="text-xs text-text-secondary">{{ $topic['source'] }}</p>
                                <button
                                    type="button"
                                    class="raksa-btn raksa-btn-secondary text-sm mt-auto"
                                    data-edu-speak-guide="{{ $topic['id'] }}"
                                    data-edu-speak-text="{{ $topic['title'] }}. {{ $topic['summary'] }}"
                                >
                                    <x-raksa.icon name="radio" class="size-4" />
                                    <span>Bacakan Panduan</span>
                                </button>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Bagian 2: Kamus Geologi Klik-Langsung --}}
        <section class="raksa-card" aria-labelledby="edu-glossary-title" data-tour-target="edu-glossary">
            <div class="raksa-card-header">
                <div class="flex items-center gap-2">
                    <x-raksa.icon name="search" class="size-5" />
                    <h2 id="edu-glossary-title">Kamus Geologi Klik-Langsung</h2>
                </div>
                <span class="raksa-mono text-xs" data-edu-glossary-count>14 istilah resmi</span>
            </div>
            <div class="raksa-card-body">
                <div class="flex flex-col gap-3">
                    <div>
                        <label for="raksa-edu-glossary-search" class="raksa-field-label">Cari istilah geologi atau peringatan</label>
                        <input
                            id="raksa-edu-glossary-search"
                            type="search"
                            class="raksa-input"
                            placeholder="Contoh: KRB, APG, lahar, ZKGT, MMI, atau VONA"
                            autocomplete="off"
                            data-edu-glossary-search
                        />
                    </div>
                    <div class="raksa-edu-chip-group" role="group" aria-label="Filter kategori kamus geologi" data-edu-glossary-categories></div>
                </div>

                <div class="raksa-edu-glossary-layout">
                    <div>
                        <p class="raksa-field-label">Pilih istilah untuk melihat penjelasan:</p>
                        <div class="raksa-edu-term-list" data-edu-glossary-list>
                            <p class="text-sm text-text-secondary">Aktifkan JavaScript untuk memakai filter interaktif kamus geologi.</p>
                        </div>
                    </div>
                    <div data-edu-glossary-detail aria-live="polite"></div>
                </div>
            </div>
        </section>

        {{-- Bagian 3: Simulasi Kuis Keputusan 60 Detik (5 Skenario Edukatif) --}}
        <section class="raksa-card" aria-labelledby="edu-quiz-title" data-tour-target="edu-quiz">
            <div class="raksa-card-header">
                <div class="flex items-center gap-2">
                    <x-raksa.icon name="activity" class="size-5" />
                    <h2 id="edu-quiz-title">Latihan Keputusan 60 Detik (5 Skenario)</h2>
                </div>
                <span class="raksa-mono text-xs" data-edu-quiz-progress>5 skenario edukatif</span>
            </div>

            <div class="raksa-card-body">
                <div class="raksa-edu-sim-banner" role="note">
                    <span>Simulasi edukasi — bukan kejadian aktual. Latihan ini tidak memicu alarm, peta bahaya, atau laporan resmi.</span>
                </div>

                <div data-edu-quiz-root>
                    <div class="raksa-empty-state">
                        <x-raksa.icon name="activity" class="size-8" />
                        <p class="text-sm">Latihan keputusan interaktif membutuhkan JavaScript aktif.</p>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>
@endsection