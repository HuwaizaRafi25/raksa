@extends('layouts.app')
@section('title', 'Gunung api')
@section('description', 'Tingkat aktivitas gunung api Indonesia menurut PVMBG, dari Awas sampai Normal.')

@php
    $synced = $syncedAt ? \Carbon\Carbon::parse($syncedAt)->timezone('Asia/Jakarta')->locale('id') : null;
    $raised = $levels->filter(fn ($group, int $level): bool => $level >= 2);
    $searchText = fn ($v): string => mb_strtolower("{$v->name} {$v->province} {$v->regency}");
@endphp

@section('content')
<div class="raksa-container raksa-page">
    <x-raksa.subnav label="Laporan" :items="['laporan' => 'Kejadian', 'gunung-api' => 'Gunung api']" />
    <x-raksa.page-intro title="Gunung api" description="Tingkat aktivitas menurut PVMBG. Pilih satu gunung untuk melihat jarak aman, letusan, dan simulasinya." />

    <div class="mb-8 max-w-md" data-onboarding="volcano-search">
        <label class="raksa-field-label" for="cari-gunung">Cari gunung atau daerah</label>
        <input class="raksa-input" id="cari-gunung" type="search" placeholder="Contoh: Merapi" autocomplete="off" data-filter-list="[data-search]">
        <p class="raksa-source-label mt-2" data-filter-empty hidden>Tidak ada gunung dengan nama itu.</p>
    </div>

    @if ($levels->isNotEmpty())
    <div class="raksa-chips mb-8" role="group" aria-label="Saring menurut tingkat" data-level-filter>
        <button type="button" class="raksa-chip" data-level="" aria-pressed="true">Semua <span class="raksa-mono">{{ $levels->flatten(1)->count() }}</span></button>
        @foreach ($levels as $level => $group)<button type="button" class="raksa-chip" data-level="{{ $level }}" aria-pressed="false">{{ [0 => 'Belum diketahui', 1 => 'Normal', 2 => 'Waspada', 3 => 'Siaga', 4 => 'Awas'][$level] }} <span class="raksa-mono">{{ $group->count() }}</span></button>@endforeach
    </div>
    @endif

    @foreach ($raised as $level => $volcanoes)
    <section class="level-section" data-level="{{ $level }}" aria-labelledby="tingkat-{{ $level }}">
        <h2 id="tingkat-{{ $level }}"><x-raksa.level :level="$level" /> <span class="level-count">{{ $volcanoes->count() }} gunung</span></h2>
        <ul class="volcano-rows">
            @foreach ($volcanoes as $volcano)
            <li data-search="{{ $searchText($volcano) }}">
                <a href="{{ route('gunung-api.show', $volcano->code) }}">
                    <strong>{{ $volcano->name }}</strong>
                    <span>{{ \App\Services\Raksa\EventPresenter::area($volcano->regency, $volcano->province) }}</span>
                    <span>@if ($volcano->parsed_radius_km)Jauhi radius {{ str_replace('.', ',', (string) $volcano->parsed_radius_km) }} km{{ $volcano->sectoralKm() ? ', di arah tertentu sampai ' . str_replace('.', ',', (string) $volcano->sectoralKm()) . ' km' : '' }} @else Baca rekomendasi @endif</span>
                    <span>@if ($eruptions->get($volcano->code)){{ $eruptions->get($volcano->code) }} letusan dalam 24 jam @else Tidak ada laporan letusan 24 jam @endif</span>
                </a>
            </li>
            @endforeach
        </ul>
    </section>
    @endforeach

    @foreach ([1, 0] as $level)
    @continue (! $levels->has($level))
    <section class="level-section" data-level="{{ $level }}" aria-labelledby="tingkat-{{ $level }}">
        <h2 id="tingkat-{{ $level }}"><x-raksa.level :level="$level ?: null" /> <span class="level-count">{{ $levels->get($level)->count() }} gunung</span></h2>
        @if ($level === 0)
        <p class="max-w-prose text-text-secondary">RAKSA belum menerima laporan tingkat aktivitas untuk gunung ini. Bukan berarti Normal. Cek di <a href="https://magma.esdm.go.id/v1/gunung-api/tingkat-aktivitas">MAGMA Indonesia</a>.</p>
        @endif
        <ul class="volcano-grid">@foreach ($levels->get($level) as $volcano)<li data-search="{{ $searchText($volcano) }}"><a href="{{ route('gunung-api.show', $volcano->code) }}">{{ $volcano->name }}</a><span>{{ $volcano->province }}</span></li>@endforeach</ul>
    </section>
    @endforeach

    @if ($levels->isEmpty())
    <div class="raksa-empty-state"><p>Daftar gunung api belum terisi karena data resmi belum diambil.</p><a class="raksa-btn raksa-btn-secondary" href="https://magma.esdm.go.id/">Buka MAGMA Indonesia</a></div>
    @endif

    <p class="raksa-source-label mt-8">Sumber: MAGMA Indonesia, PVMBG.@if ($synced) Tingkat aktivitas terakhir diambil {{ $synced->isoFormat('D MMM YYYY, HH.mm') }} WIB.@endif</p>
</div>
@endsection
