@extends('layouts.app')
@section('title', $report['headline'])
@section('description', trim($report['headline'] . '. ' . implode('. ', $report['facts'])) . '. ' . $report['published_local'])

@section('content')
<article class="raksa-container raksa-page">
    <a class="back-link" href="{{ route('laporan', ['jenis' => $report['type']]) }}"><x-raksa.icon name="arrow-left" class="size-4" />{{ $report['type_label'] }}</a>
    <header class="report-head">
        <h1>{{ $report['headline'] }}</h1>
        <p>{{ $report['place'] }}</p>
        <p><time datetime="{{ $report['published_at'] }}">{{ $report['published_local'] }}</time></p>
    </header>

    @if ($report['tsunami_potential'])
    <div class="raksa-alert raksa-alert-error mb-6" role="alert"><strong>Laporan ini menyebut potensi tsunami.</strong> Jauhi pantai dan ikuti arahan BMKG dan BPBD.</div>
    @endif

    <div class="report-layout">
        <div>
            @if ($advice)
            <section class="mb-9" aria-labelledby="rekomendasi">
                <h2 id="rekomendasi">Rekomendasi resmi</h2>
                @if (count($advice) <= 8)
                <ol class="raksa-steps mt-4">@foreach ($advice as $line)<li><span>{{ $line }}</span></li>@endforeach</ol>
                @else
                <details class="report-long mt-3"><summary>{{ \Illuminate\Support\Str::limit(collect($advice)->first(fn (string $line): bool => mb_strlen($line) > 60) ?? $advice[0], 320) }}</summary><div>@foreach ($advice as $line)<p>{{ $line }}</p>@endforeach</div></details>
                @endif
                <p class="raksa-source-label mt-3">Kutipan langsung dari {{ $report['source_label'] }}.</p>
            </section>
            @endif

            @if ($report['summary'] && $report['source_label'] !== 'BMKG' && ! str_contains($report['summary'], '| Tidak berpotensi'))
            <section class="mb-9" aria-labelledby="isi">
                <h2 id="isi">Isi laporan</h2>
                @if (mb_strlen($report['summary']) <= 1200)
                <p class="report-text mt-3" @if ($report['type'] === 'abu-penerbangan') lang="en" @endif>{{ $report['summary'] }}</p>
                @else
                <details class="report-long mt-3"><summary>{{ \Illuminate\Support\Str::limit(strtok($report['summary'], "\n"), 420) }}</summary><div><p class="report-text">{{ $report['summary'] }}</p></div></details>
                @endif
            </section>
            @endif

            @if ($report['photos'] || $report['photo_url'])
            <section class="mb-9" aria-labelledby="gambar">
                <h2 id="gambar">{{ $report['type'] === 'gempa' ? 'Peta dari laporan' : 'Foto dari laporan' }}</h2>
                <div class="report-photos mt-4">@foreach ($report['photos'] ?: [$report['photo_url']] as $photo)<a href="{{ $photo }}" target="_blank" rel="noopener"><img src="{{ $photo }}" alt="Gambar {{ $loop->iteration }} dari laporan resmi" loading="lazy" decoding="async"></a>@endforeach</div>
                <p class="raksa-source-label mt-2">{{ $report['source_label'] }}. Ketuk untuk memperbesar.</p>
            </section>
            @endif

            <section aria-labelledby="rincian">
                <h2 id="rincian">Rincian</h2>
                <dl class="report-details mt-3">@foreach ($details as $label => $value)<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach</dl>
            </section>
        </div>

        <aside>
            @if ($report['lat'] !== null && $report['lon'] !== null)
            <div class="mini-map" data-mini-map data-lat="{{ $report['lat'] }}" data-lon="{{ $report['lon'] }}" data-type="{{ $report['type'] }}" data-magnitude="{{ $report['magnitude'] }}" data-radius="{{ in_array($report['type'], ['letusan', 'abu-penerbangan'], true) ? $volcano?->parsed_radius_km : '' }}" data-polygon="{{ json_encode($report['polygon']) }}" role="img" aria-label="Peta lokasi: {{ $report['place'] }}"></div>
            <p class="raksa-source-label mt-2">@if ($report['polygon'])Bidang merah: zona bahaya resmi pada laporan ini. @endif @if ($volcano?->parsed_radius_km && $report['type'] === 'letusan')Garis putus-putus: radius rekomendasi {{ str_replace('.', ',', (string) $volcano->parsed_radius_km) }} km.@else Titik: lokasi dari laporan.@endif</p>
            @endif
            <div class="report-actions">
                @if ($volcano)
                <a class="raksa-btn raksa-btn-primary" href="{{ route('gunung-api.show', $volcano->code) }}">Kondisi Gunung {{ $volcano->name }}</a>
                <a class="raksa-btn raksa-btn-secondary" href="{{ route('simulasi', ['jenis' => 'abu', 'gunung' => $volcano->code] + (in_array($report['type'], ['letusan', 'abu-penerbangan'], true) ? ['laporan' => $report['id']] : [])) }}">Simulasi sebaran abu</a>
                @endif
                @if ($report['type'] === 'gempa' && $report['lat'] !== null)<a class="raksa-btn raksa-btn-primary" href="{{ route('simulasi', ['jenis' => 'gempa', 'lat' => $report['lat'], 'lon' => $report['lon'], 'm' => $report['magnitude'], 'd' => $report['depth_km']]) }}">Perkirakan guncangan</a>@endif
                @if ($report['source_url'])<a class="raksa-btn raksa-btn-ghost" href="{{ $report['source_url'] }}">Buka laporan asli</a>@endif
            </div>
        </aside>
    </div>

    @if ($related->isNotEmpty())
    <section class="report-day" aria-labelledby="lain">
        <h2 id="lain">{{ $volcano ? 'Laporan lain dari Gunung ' . $volcano->name : 'Laporan sejenis' }}</h2>
        <ul>@foreach ($related as $item)<x-raksa.report-row :report="$item" dated />@endforeach</ul>
    </section>
    @endif
</article>
@endsection
