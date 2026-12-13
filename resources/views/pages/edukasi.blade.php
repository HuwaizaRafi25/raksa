@extends('layouts.app')
@section('title', 'Panduan')
@section('description', 'Yang harus dilakukan sebelum, saat, dan sesudah gempa, erupsi, lahar, longsor, dan tsunami. Bisa dibaca tanpa internet.')
@php
    $topics = config('panduan');
    $bag = ['Air minum', 'Makanan tahan lama', 'Obat rutin dan P3K', 'Senter dan baterai cadangan', 'Peluit', 'Masker', 'Salinan dokumen penting dalam wadah kedap air', 'Pakaian ganti', 'Power bank', 'Kebutuhan bayi dan lansia'];
    $menu = array_map(static fn (array $topic): string => $topic[0], $topics) + ['tingkat' => 'Tingkat dan KRB', 'tas-siaga' => 'Tas siaga', 'latihan' => 'Latihan', 'kamus' => 'Arti istilah'];
@endphp

@section('content')
<div class="raksa-container raksa-page" data-raksa-education data-edu-image-base="{{ asset('images/education') }}"
    x-data="{ open: @js(array_keys($menu)).includes(location.hash.slice(1)) ? location.hash.slice(1) : 'gempa' }" x-on:hashchange.window="open = location.hash.slice(1) || 'gempa'">
    <x-raksa.subnav label="Siap siaga" :items="['edukasi' => 'Panduan', 'paspor-siaga' => 'Rencana keluarga']" />
    <x-raksa.page-intro title="Yang harus dilakukan" description="Baca sekarang, selagi tenang. Saat kejadian, arahan petugas di lapangan selalu diutamakan." />

    <div class="guide">
        <nav class="guide-menu" aria-label="Isi panduan" data-onboarding="guide-menu">
            @foreach ($menu as $key => $name)
            <a href="#{{ $key }}" @class(['guide-menu-tool' => $loop->iteration > count($topics)]) x-bind:aria-current="open === '{{ $key }}' ? 'true' : null">{{ $name }}</a>
            @endforeach
        </nav>

        <div class="guide-body">
            @foreach ($topics as $key => [$name, $image, $alt, $motto, $source, $before, $during, $after, [$route, $params, $question]])
            <article x-show="open === '{{ $key }}'" @unless ($loop->first) x-cloak @endunless aria-labelledby="judul-{{ $key }}">
                <h2 id="judul-{{ $key }}" class="guide-name">{{ $name }}</h2>
                <p class="guide-motto">{{ $motto }}</p>
                <div class="guide-during">
                    <div>
                        <h3>Saat kejadian</h3>
                        <ol class="raksa-steps">@foreach ($during as $step)<li><span>{{ $step }}</span></li>@endforeach</ol>
                    </div>
                    <img src="{{ asset("images/education/$image") }}" alt="{{ $alt }}" width="640" height="427" @unless ($loop->first) loading="lazy" @endunless decoding="async">
                </div>
                <div class="guide-around">
                    <section><h3>Sebelum terjadi</h3><ul>@foreach ($before as $step)<li>{{ $step }}</li>@endforeach</ul></section>
                    <section><h3>Sesudahnya</h3><ul>@foreach ($after as $step)<li>{{ $step }}</li>@endforeach</ul></section>
                </div>
                <div class="guide-more">
                    <a class="raksa-btn raksa-btn-primary" href="{{ route($route, $params) }}">{{ $question }}</a>
                    <button type="button" class="raksa-btn raksa-btn-secondary" data-edu-speak="{{ $key }}" data-edu-text="{{ $name }}. {{ $motto }} Saat kejadian: {{ implode(' ', $during) }} Sebelum: {{ implode(' ', $before) }} Sesudah: {{ implode(' ', $after) }}" hidden>Dengarkan</button>
                </div>
                <p class="raksa-source-label mt-4">Ringkasan dari {{ $source }}.</p>
            </article>
            @endforeach

            <article x-show="open === 'tingkat'" x-cloak aria-labelledby="judul-tingkat">
                @php($rules = config('kewaspadaan'))
                <h2 id="judul-tingkat" class="guide-name">Tingkat gunung dan KRB</h2>
                <p class="guide-motto">Cek tingkat gunungnya, lalu kawasan rumahmu.</p>
                <div class="level-cards mt-6" x-data="{ level: 2 }">
                    <div class="raksa-chips" role="group" aria-label="Pilih tingkat">@foreach ($rules['levels'] as $level => [$name])<button type="button" class="raksa-chip" x-on:click="level = {{ $level }}" x-bind:aria-pressed="level === {{ $level }}">{{ $name }}</button>@endforeach</div>
                    @foreach ($rules['levels'] as $level => [$name, $meaning])
                    <div x-show="level === {{ $level }}" @if ($level !== 2) x-cloak @endif>
                        <h3 class="mt-6"><x-raksa.level :level="$level" /></h3>
                        <p class="mt-3 max-w-prose">{{ $meaning }}</p>
                        <dl class="krb-rules mt-5">@foreach ([3, 2, 1] as $zone)<div data-krb="{{ $zone }}"><dt>{{ $rules['zones'][$zone][0] }}</dt><dd>{{ $rules['actions'][$zone][$level] }}</dd></div>@endforeach</dl>
                    </div>
                    @endforeach
                </div>
                <h3 class="mt-9">Apa bedanya KRB I, II, dan III?</h3>
                <dl class="krb-rules mt-4">@foreach ($rules['zones'] as $zone => [$name, $meaning])<div data-krb="{{ $zone }}"><dt>{{ $name }}</dt><dd>{{ $meaning }}</dd></div>@endforeach</dl>
                <div class="guide-more">
                    <a class="raksa-btn raksa-btn-primary" href="{{ route('home') }}">Rumahku di KRB berapa?</a>
                    <a class="raksa-btn raksa-btn-secondary" href="{{ route('gunung-api') }}">Tingkat semua gunung</a>
                </div>
                <p class="raksa-source-label mt-4">Kutipan <a href="{{ $rules['url'] }}">{{ $rules['source'] }}</a>.</p>
            </article>

            <article x-show="open === 'tas-siaga'" x-cloak aria-labelledby="judul-tas">
                <h2 id="judul-tas" class="guide-name">Tas siaga 72 jam</h2>
                <p class="guide-motto">Siapkan untuk tiga hari, taruh dekat pintu.</p>
                <div class="guide-bag" x-data="{ packed: JSON.parse(localStorage.getItem('raksa.bag') || '[]') }" x-effect="localStorage.setItem('raksa.bag', JSON.stringify(packed))">
                    <fieldset>
                        <legend role="status"><span x-text="packed.length">0</span> dari {{ count($bag) }} sudah siap</legend>
                        @foreach ($bag as $item)
                        <label><input type="checkbox" value="{{ $item }}" x-model="packed"><span>{{ $item }}</span></label>
                        @endforeach
                    </fieldset>
                    <img src="{{ asset('images/education/edu-tas-siaga.webp') }}" alt="Perlengkapan tas siaga: air, obat, senter, peluit, masker, dokumen" width="640" height="427" loading="lazy" decoding="async">
                </div>
                <p class="raksa-source-label mt-4">Ringkasan dari Panduan Kesiapsiagaan Keluarga BNPB. Centangan hanya tersimpan di perangkat ini.</p>
            </article>

            <article x-show="open === 'latihan'" x-cloak aria-labelledby="judul-latihan">
                <h2 id="judul-latihan" class="guide-name">Latihan mengambil keputusan</h2>
                <p class="guide-motto">Lima keadaan. Apa yang kamu lakukan lebih dulu?</p>
                <div data-edu-quiz-root><p class="raksa-loading-state">Menyiapkan latihan…</p></div>
            </article>

            <article x-show="open === 'kamus'" x-cloak aria-labelledby="judul-kamus">
                <h2 id="judul-kamus" class="guide-name">Arti istilah</h2>
                <p class="guide-motto">Istilah yang sering muncul di laporan dan berita.</p>
                @include('components.raksa.glossary')
            </article>

            <p class="raksa-source-label mt-8" data-offline-status role="status"></p>
        </div>
    </div>
</div>
<noscript><style>[x-cloak] { display: block !important; }</style></noscript>
@endsection
