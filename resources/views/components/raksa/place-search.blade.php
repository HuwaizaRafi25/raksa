{{-- Cari desa, GPS, atau pilih di peta. Dipakai di peta utama dan simulasi. --}}
@props(['label', 'placeholder' => 'Cari desa atau kelurahan', 'mapLink' => null])
<div class="place" data-place>
    <label for="place-input" class="place-label">{{ $label }}</label>
    <div class="place-box">
        <x-raksa.icon name="search" class="size-5 place-icon" />
        <input id="place-input" class="raksa-input" type="search" role="combobox" autocomplete="off" aria-expanded="false" aria-controls="place-list" aria-autocomplete="list" placeholder="{{ $placeholder }}">
        <ul id="place-list" class="place-list" role="listbox" aria-label="Hasil pencarian" hidden></ul>
    </div>
    <div class="place-buttons">
        <button type="button" class="raksa-btn raksa-btn-primary" data-place-gps><x-raksa.icon name="locate-fixed" class="size-4" />Lokasi saya</button>
        @if ($mapLink)
        <a class="raksa-btn raksa-btn-secondary" href="{{ $mapLink }}"><x-raksa.icon name="map-pin" class="size-4" />Pilih di peta</a>
        @else
        <button type="button" class="raksa-btn raksa-btn-secondary" data-place-pick aria-pressed="false"><x-raksa.icon name="map-pin" class="size-4" />Pilih di peta</button>
        @endif
    </div>
    <p class="place-status" data-place-status role="status"></p>
</div>
