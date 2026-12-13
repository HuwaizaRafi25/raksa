@extends('layouts.app')
@section('title', 'Cek kabar')
@section('description', 'Tempel kabar letusan, gempa, atau longsor yang kamu terima. RAKSA mencocokkannya dengan laporan resmi PVMBG dan BMKG.')
@php
    use App\Services\Raksa\RumorChecker;
    $names = [1 => 'Normal', 2 => 'Waspada', 3 => 'Siaga', 4 => 'Awas'];
@endphp

@section('content')
<div class="raksa-container raksa-page">
    <div class="report-layout">
        <div>
            <x-raksa.page-intro title="Cek kabar atau tanya" description="Tempel pesan dari grup, atau tanya dengan bahasa sehari-hari. Jawabannya diambil dari laporan resmi PVMBG dan BMKG." />

            <form method="get" action="{{ route('cek-fakta') }}#hasil" class="rumor" data-onboarding="rumor">
                <label class="raksa-sr-only" for="kabar">Kabar yang ingin dicek</label>
                <textarea class="raksa-input" id="kabar" name="kabar" rows="3" maxlength="500" required minlength="4" placeholder="Contoh: Merapi lagi bahaya gak? Atau tempel pesan berantai di sini.">{{ $rumor }}</textarea>
                <div class="rumor-bar">
                    <p class="raksa-source-label">Hapus dulu nama dan nomor telepon orang.</p>
                    <button class="raksa-btn raksa-btn-primary">Periksa</button>
                </div>
            </form>

            @unless ($result)
            <nav class="ask-examples" aria-label="Contoh pertanyaan">
                @foreach (['Gunung apa saja yang Siaga?', 'Gempa terkuat minggu ini', 'Semeru meletus berapa kali hari ini?', 'Merapi boleh didaki gak?', 'Bandung aman gak?', 'Apa itu KRB?'] as $example)<a class="raksa-chip" href="{{ route('cek-fakta', ['kabar' => $example]) }}#hasil">{{ $example }}</a>@endforeach
            </nav>
            @endunless

            @if ($answers)
            <section id="hasil" class="rumor-result" aria-label="Jawaban">
                @if ($result['mentions_tsunami'])
                <p class="raksa-alert raksa-alert-error mb-5"><strong>Sedang di pantai dan baru merasakan gempa kuat?</strong> Jangan menunggu jawaban. Naik ke tempat tinggi sekarang. Peringatan tsunami resmi ada di <a href="https://inatews.bmkg.go.id/">InaTEWS BMKG</a>.</p>
                @endif
                @foreach ($answers as $answer)
                <article class="answer" data-tone="{{ $answer['tone'] }}">
                    <h2>{{ $answer['title'] }}</h2>
                    <p>{{ $answer['text'] }}</p>
                    @if ($answer['points'] ?? [])<ul class="answer-points">@foreach ($answer['points'] as $point)<li>{{ $point }}</li>@endforeach</ul>@endif
                    @if (($answer['reports'] ?? collect())->isNotEmpty())<ul class="report-list">@foreach ($answer['reports'] as $report)<x-raksa.report-row :report="$report" dated />@endforeach</ul>@endif
                    <p class="answer-links">@foreach ($answer['links'] as $name => $url)<a href="{{ $url }}" @class(['raksa-btn', 'raksa-btn-primary' => $loop->first, 'raksa-btn-ghost' => ! $loop->first])>{{ $name }}</a>@endforeach</p>
                </article>
                @endforeach
                @if ($fromReports && ! RumorChecker::isFresh($result['synced_at']))
                <p class="raksa-alert raksa-alert-warning mt-5">Arsip RAKSA {{ $result['synced_at'] ? 'terakhir diperbarui ' . $result['synced_at']->timezone('Asia/Jakarta')->locale('id')->isoFormat('D MMMM, HH.mm') . ' WIB' : 'masih kosong' }}. Untuk keadaan terkini, buka <a href="https://magma.esdm.go.id/">MAGMA Indonesia</a> dan <a href="https://www.bmkg.go.id/">BMKG</a>.</p>
                @endif
                <p class="raksa-source-label mt-4">@if ($fromReports)Sumber: laporan PVMBG dan BMKG yang tersimpan di RAKSA.@endif @if ($byModel) Pertanyaanmu dibaca dengan bantuan model bahasa; isi jawabannya tetap dari laporan resmi.@endif</p>
            </section>
            @elseif ($result)
            @php $fresh = RumorChecker::isFresh($result['synced_at']); @endphp
            <section id="hasil" class="rumor-result" aria-labelledby="judul-hasil">
                @if ($result['mentions_tsunami'])
                <p class="raksa-alert raksa-alert-error"><strong>Sedang di pantai dan baru merasakan gempa kuat?</strong> Jangan menunggu hasil cek. Naik ke tempat tinggi sekarang. Peringatan tsunami resmi ada di <a href="https://inatews.bmkg.go.id/">InaTEWS BMKG</a>.</p>
                @endif

                @if ($result['predicts_quake'])
                <p class="raksa-alert raksa-alert-warning mt-5"><strong>Kabar ini terdengar seperti ramalan gempa.</strong> Belum ada ilmuwan yang bisa menentukan tanggal dan jam gempa akan terjadi (<a href="https://www.usgs.gov/faqs/can-you-predict-earthquakes">penjelasan USGS</a>).</p>
                @endif

                @foreach ($result['volcanoes'] as $volcano)
                <div class="rumor-volcano">
                    <div>
                        <h3>Tingkat resmi Gunung {{ $volcano->name }}</h3>
                        <x-raksa.level :level="$volcano->activity_level" class="mt-2 text-lg" />
                    </div>
                    <div>
                        @if ($result['claimed_level'] && $volcano->activity_level && $result['claimed_level'] !== $volcano->activity_level)
                        <p><strong>Berbeda dari kabar.</strong> Kabar menyebut {{ $names[$result['claimed_level']] }}, laporan resmi yang RAKSA punya menyebut {{ $names[$volcano->activity_level] }}.</p>
                        @elseif (! $volcano->activity_level)
                        <p>RAKSA belum punya tingkat resminya. Lihat MAGMA Indonesia.</p>
                        @endif
                        <a href="{{ route('gunung-api.show', $volcano->code) }}">Lihat laporan dan kamera gunung ini</a>
                    </div>
                </div>
                @endforeach

                @if ($result['recent']->isNotEmpty())
                <div class="verdict" data-tone="clear">
                    <h2 id="judul-hasil">Ada {{ $result['recent_total'] }} laporan resmi yang mirip</h2>
                    <p>Terbit dalam {{ RumorChecker::WINDOW_DAYS }} hari terakhir. Cocokkan tempat, waktu, dan angkanya. Bila berbeda, pegang laporan resminya.</p>
                </div>
                <ul class="report-list">@foreach ($result['recent'] as $report)<x-raksa.report-row :report="$report" dated />@endforeach</ul>
                @elseif (! $result['understood'])
                <div class="verdict">
                    <h2 id="judul-hasil">Belum bisa dicocokkan</h2>
                    <p>Sebutkan kejadiannya (letusan, gempa, longsor) dan tempatnya, misalnya “gempa di Cianjur” atau “Merapi lagi gimana?”.</p>
                </div>
                @elseif (! $fresh)
                <div class="verdict">
                    <h2 id="judul-hasil">Belum bisa dipastikan</h2>
                    <p>Arsip RAKSA {{ $result['synced_at'] ? 'terakhir diperbarui ' . $result['synced_at']->timezone('Asia/Jakarta')->locale('id')->isoFormat('D MMMM, HH.mm') . ' WIB' : 'masih kosong' }}. Periksa langsung di <a href="https://magma.esdm.go.id/">MAGMA Indonesia</a> dan <a href="https://www.bmkg.go.id/">BMKG</a>.</p>
                </div>
                @else
                <div class="verdict" data-tone="alert">
                    <h2 id="judul-hasil">Belum ada laporan resmi yang cocok</h2>
                    <p>Tidak ditemukan dalam {{ RumorChecker::WINDOW_DAYS }} hari terakhir. Kabarnya bisa keliru, bisa kabar lama, bisa juga belum dilaporkan. Jangan diteruskan dulu. Pastikan di <a href="https://magma.esdm.go.id/">MAGMA Indonesia</a> atau <a href="https://www.bmkg.go.id/">BMKG</a>.</p>
                </div>
                @endif

                @if ($result['older']->isNotEmpty())
                <h3 class="mt-6">Mungkin ini kabar lama</h3>
                <ul class="report-list">@foreach ($result['older'] as $report)<x-raksa.report-row :report="$report" dated />@endforeach</ul>
                @endif
            </section>
            @endif

            <section class="mt-12" aria-labelledby="rilis" data-onboarding="releases">
                <h2 id="rilis">Siaran pers dan klarifikasi PVMBG</h2>
                @if ($releases->isEmpty())
                <p class="mt-2 text-text-secondary">Belum ada siaran pers yang masuk ke RAKSA. Baca langsung di <a href="https://magma.esdm.go.id/">MAGMA Indonesia</a>.</p>
                @else
                <ul class="release-list">
                    @foreach ($releases as $release)
                    <li>
                        <p class="raksa-source-label">{{ $release['published_wib'] }}@if ($release['is_clarification']). <strong>Klarifikasi kabar keliru</strong>@endif</p>
                        <a class="report-link" href="{{ $release['url'] }}">{{ $release['headline'] }}</a>
                        @if ($release['summary'])<p class="text-text-secondary">{{ \Illuminate\Support\Str::limit($release['summary'], 180) }}</p>@endif
                    </li>
                    @endforeach
                </ul>
                @endif
            </section>
        </div>

        <aside>
            <img src="{{ asset('images/mascot/mascot-elang-cekfakta.webp') }}" alt="" width="512" height="512" class="rumor-mascot">
            <h2 class="text-lg">Sebelum meneruskan</h2>
            <ol class="raksa-steps mt-4">
                <li><span><strong>Lihat tanggalnya.</strong> Video letusan lama sering beredar lagi seolah baru.</span></li>
                <li><span><strong>Cari siapa yang bicara.</strong> Tingkat gunung hanya dari PVMBG. Gempa dan tsunami dari BMKG. Perintah mengungsi dari BPBD dan pemerintah daerah.</span></li>
                <li><span><strong>Bandingkan gambarnya.</strong> Buka halaman gunungnya, lihat kamera pos dan jam pengambilannya.</span></li>
            </ol>
        </aside>
    </div>
</div>
@endsection
