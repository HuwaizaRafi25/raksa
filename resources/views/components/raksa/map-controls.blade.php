{{-- Kendali peta: peta rawan, lapisan, keterangan, dan alat. Dipakai halaman Peta dan Simulasi; `events=false` membuang saringan kejadian dan gunung yang tidak ada gunanya di simulasi. --}}
@props(['events' => true])
@php
    $krb = ['krb-gunung' => ['Gunung api', 'mountain'], 'krb-gempa' => ['Gempa', 'activity'], 'krb-tsunami' => ['Tsunami', 'waves'], 'krb-longsor' => ['Longsor', 'landslide'], 'krb-likuefaksi' => ['Likuefaksi', 'droplets']];
    $bases = ['raksa' => ['RAKSA', asset('data/relief/terang/5/26/16.webp')], 'satelit' => ['Satelit', 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/5/16/26'], 'osm' => ['OpenStreetMap', 'https://tile.openstreetmap.org/5/26/16.png'], 'kontur' => ['Kontur', 'https://a.tile.opentopomap.org/5/26/16.png']];
@endphp
<div class="krb-bar" role="group" aria-label="Peta daerah rawan resmi" data-onboarding="krb">
    <span class="krb-label">Daerah rawan</span>
    @foreach ($krb as $key => [$name, $icon])
    <button type="button" class="krb-chip" data-krb="{{ $key }}" aria-pressed="false"><x-raksa.icon :name="$icon" class="size-4" />{{ $name }}</button>
    @endforeach
</div>

<details class="map-layers" data-map-layers data-onboarding="layers">
    <summary class="map-btn" aria-label="Lapisan dan jenis peta"><x-raksa.icon name="layers" class="size-5" /><span>Lapisan</span></summary>
    <div class="map-layers-body">
        <fieldset>
            <legend>Jenis peta</legend>
            <div class="base-grid">
                @foreach ($bases as $key => [$name, $image])
                <label class="base-option"><input type="radio" name="peta-dasar" value="{{ $key }}" data-basemap @checked($key === 'raksa')><img src="{{ $image }}" alt="" loading="lazy" width="112" height="64"><span>{{ $name }}</span></label>
                @endforeach
            </div>
            <label class="switch-row"><span>Gunung dan lembah 3D<small>Klik kanan lalu geser, atau dua jari</small></span><input type="checkbox" role="switch" data-3d></label>
        </fieldset>
        <fieldset data-onboarding="wind">
            <legend>Angin sekarang</legend>
            <div class="raksa-seg raksa-seg-wrap" role="group" aria-label="Ketinggian angin">
                @foreach (['' => 'Mati', '10m' => 'Tanah', '1500m' => '1,5 km', '5800m' => '6 km', '10800m' => '11 km'] as $level => $name)<button type="button" data-wind="{{ $level }}" aria-pressed="{{ $level === '' ? 'true' : 'false' }}">{{ $name }}</button>@endforeach
            </div>
            <p class="layer-note" data-wind-note hidden></p>
        </fieldset>
        <fieldset>
            <legend>Sumber gempa dan tsunami</legend>
            <label class="layer-row"><input type="checkbox" data-line="patahan"><i class="swatch swatch-fault" aria-hidden="true"></i><span>Patahan aktif</span></label>
            <label class="layer-row"><input type="checkbox" data-line="megathrust"><i class="swatch swatch-mega" aria-hidden="true"></i><span>Zona megathrust</span></label>
            <label class="layer-row"><input type="checkbox" data-krb-check="tinggi-tsunami"><i class="swatch swatch-height" aria-hidden="true"></i><span>Kemungkinan tinggi tsunami</span></label>
        </fieldset>
        @if ($events)
        <fieldset>
            <legend>Gunung api menurut tingkat</legend>
            @foreach ([4 => 'Awas', 3 => 'Siaga', 2 => 'Waspada', 1 => 'Normal', 0 => 'Belum diketahui'] as $level => $name)
            <label class="layer-row"><input type="checkbox" checked value="{{ $level }}" data-volcano-level><i class="level-icon" data-level="{{ $level }}" aria-hidden="true">{{ ['', 'I', 'II', 'III', 'IV'][$level] }}</i><span>{{ $name }}</span><b data-level-count="{{ $level }}"></b></label>
            @endforeach
        </fieldset>
        <fieldset>
            <legend>Kejadian</legend>
            <label class="layer-row"><input type="checkbox" data-layer="hujan"><i class="swatch swatch-rain" aria-hidden="true"></i><span>Peringatan hujan lebat (BMKG)</span></label>
            <label class="layer-row"><input type="checkbox" checked data-layer="gempa"><i class="raksa-mark" data-type="gempa" aria-hidden="true"></i><span>Gempa</span></label>
            <label class="layer-row"><input type="checkbox" checked data-layer="longsor"><i class="raksa-mark" data-type="gerakan-tanah" aria-hidden="true"></i><span>Gerakan tanah</span></label>
            <label class="layer-row"><input type="checkbox" checked data-layer="zona"><i class="swatch swatch-zone" aria-hidden="true"></i><span>Zona bahaya letusan terbaru</span></label>
            <label class="layer-row"><input type="checkbox" checked data-layer="radius"><i class="swatch swatch-radius" aria-hidden="true"></i><span>Radius yang harus dijauhi</span></label>
            <label class="layer-row"><input type="checkbox" checked data-layer="abu"><i class="swatch swatch-ash" aria-hidden="true"></i><span>Perkiraan arah abu (analisis RAKSA)</span></label>
        </fieldset>
        @endif
    </div>
</details>

<div class="map-cards">
{{ $slot }}
<details class="map-card" data-map-legend hidden>
    <summary><span data-legend-title></span><i class="map-strip" data-legend-strip aria-hidden="true"></i></summary>
    <button type="button" class="map-card-close" data-legend-close aria-label="Matikan peta rawan"><x-raksa.icon name="x" class="size-4" /></button>
    <ul data-legend-list></ul>
    <p data-legend-note hidden></p>
    <label>Kepekatan<input type="range" min="20" max="100" value="72" data-legend-opacity></label>
    <p>Peta resmi PVMBG. Warna diganti agar mudah dibedakan; batas zona tetap.</p>
</details>
</div>

<div class="map-tools" role="group" aria-label="Alat peta">
    <button type="button" class="map-btn" data-map-solo aria-pressed="false" title="Peta penuh (F)"><x-raksa.icon name="maximize" class="size-5" /><span class="raksa-sr-only">Peta penuh</span></button>
    <button type="button" class="map-btn" data-map-home title="Seluruh Indonesia"><x-raksa.icon name="map" class="size-5" /><span class="raksa-sr-only">Seluruh Indonesia</span></button>
    <button type="button" class="map-btn map-btn-text" data-map-3d aria-pressed="false" title="Peta 3D">3D</button>
    <div class="map-zoom">
        <button type="button" class="map-btn" data-map-in><x-raksa.icon name="plus" class="size-5" /><span class="raksa-sr-only">Perbesar</span></button>
        <button type="button" class="map-btn" data-map-out><x-raksa.icon name="minus" class="size-5" /><span class="raksa-sr-only">Perkecil</span></button>
    </div>
</div>
{{-- Kamera 3D, lihat resources/js/maps/camera.js. --}}
<div class="map-cam" data-cam role="group" aria-label="Kamera 3D" hidden>
    <button type="button" class="cam-pad" data-cam-pad aria-label="Putar dan miringkan kamera. Geser, atau pakai tombol panah. Ketuk untuk menghadap utara."><i data-cam-needle aria-hidden="true"><b>U</b></i></button>
    <p data-cam-text>Menghadap utara</p>
    <div class="raksa-seg" role="group" aria-label="Kemiringan">
        @foreach ([0 => 'Atas', 55 => 'Miring', 80 => 'Datar'] as $pitch => $name)<button type="button" data-cam-tilt="{{ $pitch }}" aria-pressed="false">{{ $name }}</button>@endforeach
    </div>
    <button type="button" class="cam-spin" data-cam-spin aria-pressed="false"><x-raksa.icon name="rotate-ccw" class="size-4" />Kelilingi</button>
</div>
<button type="button" class="map-btn map-solo-exit" data-map-solo-exit hidden><x-raksa.icon name="minimize" class="size-5" />Tampilkan menu</button>
