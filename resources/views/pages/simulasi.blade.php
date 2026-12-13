@extends('layouts.app')
@section('title', 'Simulasi')
@section('description', 'Ke mana abu terbang, sungai mana yang dilewati lahar, berapa menit tsunami tiba, dan sekuat apa gempa terasa di setiap kota.')
@section('shell', 'map-shell')

@php
    $sims = [
        'abu' => ['Sebaran abu', 'wind', 'Ke mana abu terbang dan kota mana yang kejatuhan abu.'],
        'lahar' => ['Aliran lahar', 'mountain', 'Lembah mana yang dilewati lahar dari puncak gunung.'],
        'tsunami' => ['Waktu tsunami', 'waves', 'Berapa menit sampai gelombang pertama tiba di pantai.'],
        'gempa' => ['Guncangan gempa', 'activity', 'Sekuat apa gempa terasa di setiap kota.'],
    ];
    $limits = [
        'abu' => ['Ribuan butir abu dilepas dari kolom letusan, jatuh menurut ukurannya, dan hanyut mengikuti prakiraan angin di 10 ketinggian (Open-Meteo). Untuk letusan yang dilaporkan, tinggi abu, lama letusan, dan arah awal diambil dari laporan PVMBG, anginnya dari jam letusan itu. Arah laporan berangsur diganti arah prakiraan angin dalam 6 jam.', 'Angin diambil di atas gunung dan dianggap sama di sekitarnya. Hujan, bentuk gunung, dan jumlah abu tidak dihitung, jadi pekatnya warna bukan takaran tebalnya abu. Makin jauh dari gunung, makin tidak pasti.'],
        'lahar' => ['Jalur mengikuti lereng tercuram pada peta ketinggian (Mapterhorn dari data Copernicus, petak sekitar 75 m) sampai 36 km dari puncak. Kecepatan dianggap 36 km/jam di lereng curam dan 18 km/jam di tempat landai.', 'Ujung jalur yang memudar berarti hitungan berhenti, bukan laharnya. Tanggul, sabo dam, dan jumlah lahar tidak dihitung. Jalur yang tidak tergambar bukan berarti aman. Peta resmi adalah KRB dari PVMBG.'],
        'tsunami' => ['Kecepatan gelombang dihitung dari kedalaman laut. Sumber dianggap lingkaran selebar patahan (Wells dan Coppersmith, 1994). Kedalaman dari AWS Terrain Tiles, petak sekitar 2,4 km. Hitungan berhenti di menit ke-120.', 'Tinggi gelombang dan jauhnya ke darat tidak dihitung. Gelombang nyata bisa tiba lebih cepat, terutama bila ada longsor bawah laut. Yang menyatakan tsunami hanya BMKG.'],
        'gempa' => ['Guncangan dihitung dari magnitudo, jarak, dan kedalaman (Allen, Wald, dan Worden, 2012). Getaran dianggap merambat 3,5 km per detik.', 'Tanah lunak dapat membuat guncangan lebih kuat satu tingkat atau lebih. Hasil resmi adalah peta guncangan BMKG.'],
    ];
    // Pusat gempa dan magnitudo menurut katalog USGS.
    $past = ['Aceh 2004' => [3.295, 95.982, 9.1, 30], 'Pangandaran 2006' => [-9.284, 107.419, 7.7, 20], 'Mentawai 2010' => [-3.487, 100.082, 7.8, 20], 'Flores 1992' => [-8.48, 121.896, 7.8, 28]];
    $pastLand = ['Yogyakarta 2006' => [-7.961, 110.446, 6.3, 12], 'Palu 2018' => [-0.256, 119.846, 7.5, 20], 'Cianjur 2022' => [-6.853, 107.095, 5.6, 10]];
@endphp

@section('content')
<div class="mapapp" data-raksa-simulation>
    <section class="mapapp-stage" aria-label="Peta simulasi">
        <div id="raksa-sim-map" class="mapapp-map"></div>
        <p class="map-notice" data-map-notice role="status" hidden></p>
        <x-raksa.map-controls :events="false"><details class="map-card" data-sim-card hidden><summary><span>Keterangan simulasi</span><i class="map-strip" data-sim-strip aria-hidden="true"></i></summary><ul data-sim-key></ul></details></x-raksa.map-controls>
        <div class="sim-player" data-sim-player hidden>
            {{-- Menempel di peta supaya ikut terbawa saat layar difoto. --}}
            <p class="sim-mode" data-sim-mode></p>
            <button type="button" class="sim-play" data-sim-play aria-label="Putar"><x-raksa.icon name="play" class="size-5" /><x-raksa.icon name="pause" class="size-5" /></button>
            <div><label for="sim-time" data-sim-time></label><input id="sim-time" type="range" min="0" value="0"></div>
        </div>
    </section>

    <x-raksa.map-panel label="Pengaturan simulasi">
        <h1 class="sim-title">Simulasi bahaya</h1>

        <div class="sim-tabs" role="tablist" aria-label="Jenis simulasi" data-onboarding="sim-tabs">
            @foreach ($sims as $key => [$name, $icon])
            <button type="button" role="tab" id="sim-tab-{{ $key }}" aria-controls="sim-form" aria-selected="false" tabindex="-1" data-sim="{{ $key }}"><x-raksa.icon :name="$icon" />{{ $name }}</button>
            @endforeach
        </div>

        <p class="mt-3 text-text-secondary">Untuk belajar dan bersiap sebelum terjadi. Ini hitungan RAKSA, bukan peringatan resmi.</p>

        <form id="sim-form" class="sim-form" role="tabpanel" aria-labelledby="sim-tab-abu" data-onboarding="sim-form">
            @foreach ($sims as $key => [, , $description])<p data-for="{{ $key }}" hidden>{{ $description }}</p>@endforeach
            <div data-for="abu lahar" hidden>
                <label class="raksa-field-label" for="sim-volcano">Gunung api</label>
                <select class="raksa-select" id="sim-volcano" data-combobox></select>
            </div>
            <div data-for="abu" data-report-only hidden>
                <label class="raksa-field-label" for="sim-eruption">Letusan yang dilaporkan PVMBG</label>
                <select class="raksa-select" id="sim-eruption"></select>
                <p class="layer-note" data-unseen hidden></p>
            </div>
            <div class="grid grid-cols-[4fr_3fr] gap-3" data-for="abu" data-free-only hidden>
                <div><label class="raksa-field-label" for="sim-height">Tinggi abu</label><select class="raksa-select" id="sim-height">@foreach ([500, 1000, 3000, 5000, 10000, 15000] as $height)<option value="{{ $height }}" @selected($height === 3000)>{{ number_format($height, 0, ',', '.') }} m</option>@endforeach</select></div>
                <div><label class="raksa-field-label" for="sim-duration">Lama letusan</label><select class="raksa-select" id="sim-duration"><option value="10">10 menit</option><option value="60">1 jam</option><option value="360">6 jam</option></select></div>
            </div>
            <div data-for="tsunami" hidden>
                <label class="raksa-field-label" for="sim-sea">Pusat gempa di laut</label>
                <select class="raksa-select" id="sim-sea" data-combobox>
                    <optgroup label="Laporan BMKG berpotensi tsunami" data-recent-tsunami hidden></optgroup>
                    <optgroup label="Seperti gempa yang pernah terjadi">@foreach ($past as $name => [$lat, $lon, $m, $d])<option value="{{ "$lat,$lon,$m,$d" }}" @selected($name === 'Pangandaran 2006')>{{ $name }}, M {{ number_format($m, 1, ',') }}</option>@endforeach</optgroup>
                    <option value="" data-custom hidden>Titik pilihanmu</option>
                </select>
            </div>
            <div data-for="gempa" hidden>
                <label class="raksa-field-label" for="sim-quake">Gempa</label>
                <select class="raksa-select" id="sim-quake" data-combobox>
                    <optgroup label="Laporan BMKG terbaru" data-recent-quakes hidden></optgroup>
                    <optgroup label="Seperti gempa yang pernah terjadi">@foreach ($pastLand as $name => [$lat, $lon, $m, $d])<option value="{{ "$lat,$lon,$m,$d" }}">{{ $name }}, M {{ number_format($m, 1, ',') }}</option>@endforeach</optgroup>
                    <option value="" data-custom hidden>Titik pilihanmu</option>
                </select>
            </div>
            <div data-for="tsunami gempa" data-free-only hidden>
                <label class="raksa-field-label" for="sim-magnitude">Magnitudo <output data-magnitude></output></label>
                <input class="w-full" id="sim-magnitude" type="range" min="4" max="9.2" step="0.1" value="7">
                <button type="button" class="raksa-btn raksa-btn-secondary mt-2 w-full" data-sim-pick aria-pressed="false"><x-raksa.icon name="map-pin" class="size-4" />Pindahkan pusat gempa di peta</button>
            </div>
            <div class="verdict sim-mode-note" data-mode-note hidden><p><strong data-mode-title></strong> <span data-mode-text></span></p><button type="button" class="raksa-btn raksa-btn-secondary mt-3 w-full" data-mode-toggle></button></div>
        </form>

        <section class="sim-result" data-onboarding="sim-result">
            <div aria-live="polite"><p data-sim-status role="status"></p><h2 data-sim-title></h2><p data-sim-text></p></div>
            <table class="sim-table" data-sim-table hidden><caption></caption><tbody></tbody></table>
        </section>

        @foreach ($limits as $key => [$how, $limit])
        <section class="sim-limits" data-for="{{ $key }}" hidden><h2>Cara hitung dan batasnya</h2><p>{{ $how }}</p><p><strong>Yang tidak dihitung.</strong> {{ $limit }}</p></section>
        @endforeach
        @foreach (['abu' => ['erupsi', 'hujan abu'], 'lahar' => ['lahar', 'ada lahar'], 'tsunami' => ['tsunami', 'ada tsunami'], 'gempa' => ['gempa', 'gempa']] as $key => [$topic, $event])
        <div data-for="{{ $key }}" hidden><a class="raksa-btn raksa-btn-secondary mt-5 w-full" href="{{ route('edukasi') }}#{{ $topic }}">Yang harus dilakukan saat {{ $event }}</a></div>
        @endforeach
    </x-raksa.map-panel>
</div>
@endsection
