{{-- Panel di atas peta: bisa dilipat di layar lebar, bisa ditarik di ponsel. Lihat maps/shell.js. --}}
@props(['label'])
<button type="button" class="sheet-handle" data-sheet-handle aria-label="Besarkan panel"></button>
<aside class="mapapp-panel" id="map-panel" aria-label="{{ $label }}">
    {{ $slot }}
</aside>
<button type="button" class="panel-toggle" data-panel-toggle aria-controls="map-panel" aria-expanded="true" aria-label="Lipat panel"><x-raksa.icon name="chevron-left" class="size-5" /></button>
