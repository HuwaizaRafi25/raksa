{{-- Isi istilah ada di config/istilah.php. --}}
@php
    $terms = config('istilah');
@endphp
<label class="raksa-field-label" for="cari-istilah">Cari istilah</label>
<input class="raksa-input max-w-md" id="cari-istilah" type="search" autocomplete="off" placeholder="Contoh: KRB, lahar, MMI" data-filter-list=".term">
<p class="mt-4" data-filter-empty hidden>Istilah itu belum ada di sini.</p>
@foreach ($terms as $group => $items)
<section class="level-section">
    <h3>{{ $group }}</h3>
    <dl>
        @foreach ($items as [$term, $meaning, $use, $source])
        <div class="term" data-search="{{ mb_strtolower("$term $meaning $use") }}">
            <dt>{{ $term }}</dt>
            <dd>{{ $meaning }}</dd>
            <dd class="term-use">{{ $use }}</dd>
            <dd class="raksa-source-label">{{ $source }}</dd>
        </div>
        @endforeach
    </dl>
</section>
@endforeach
