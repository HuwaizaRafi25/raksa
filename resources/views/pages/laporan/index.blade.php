@extends('layouts.app')
@section('title', 'Laporan')
@section('description', 'Arsip laporan resmi letusan, abu penerbangan, gempa, dan gerakan tanah di Indonesia. Saring menurut jenis, gunung, dan tanggal.')

@php
    $archive = $archiveStart ? \Carbon\Carbon::parse($archiveStart)->timezone('Asia/Jakarta')->locale('id') : null;
    $synced = $syncedAt ? \Carbon\Carbon::parse($syncedAt)->timezone('Asia/Jakarta')->locale('id') : null;
    $active = array_filter($filters);
@endphp

@section('content')
<div class="raksa-container raksa-page">
    <x-raksa.subnav label="Laporan" :items="['laporan' => 'Kejadian', 'gunung-api' => 'Gunung api']" />
    <x-raksa.page-intro title="Laporan kejadian" description="Laporan resmi PVMBG dan BMKG, disusun menurut waktu. Ketuk satu laporan untuk melihat peta dan rekomendasinya." />

    <nav class="raksa-chips" aria-label="Jenis laporan" data-onboarding="report-types">
        <a class="raksa-chip" href="{{ route('laporan', array_filter([...$filters, 'jenis' => null])) }}" @if (! $filters['jenis']) aria-current="true" @endif>Semua <span class="raksa-mono">{{ array_sum($counts) }}</span></a>
        @foreach ($types as $key => $type)
        <a class="raksa-chip" href="{{ route('laporan', array_filter([...$filters, 'jenis' => $key])) }}" @if ($filters['jenis'] === $key) aria-current="true" @endif>
            <i class="raksa-mark" data-type="{{ $key }}" aria-hidden="true"></i>{{ $type['label'] }} <span class="raksa-mono">{{ $counts[$key] }}</span>
        </a>
        @endforeach
    </nav>

    <form method="get" action="{{ route('laporan') }}" class="report-filter" data-onboarding="report-filter">
        @if ($filters['jenis'])<input type="hidden" name="jenis" value="{{ $filters['jenis'] }}">@endif
        <div>
            <label class="raksa-field-label" for="f-gunung">Gunung api</label>
            <select class="raksa-select" id="f-gunung" name="gunung" data-combobox="Ketik nama gunung">
                <option value="">Semua gunung</option>
                @foreach ($volcanoes as $code => $name)<option value="{{ $code }}" @selected($filters['gunung'] === $code)>{{ $name }}</option>@endforeach
            </select>
        </div>
        <div><label class="raksa-field-label" for="f-dari">Dari tanggal</label><input class="raksa-input" type="date" id="f-dari" name="dari" value="{{ $filters['dari'] }}"></div>
        <div><label class="raksa-field-label" for="f-sampai">Sampai tanggal</label><input class="raksa-input" type="date" id="f-sampai" name="sampai" value="{{ $filters['sampai'] }}"></div>
        <div><label class="raksa-field-label" for="f-q">Kata kunci</label><input class="raksa-input" type="search" id="f-q" name="q" maxlength="80" value="{{ $filters['q'] }}" placeholder="Contoh: Melonguane"></div>
        <button class="raksa-btn raksa-btn-primary">Saring</button>
        @if ($active)<a class="raksa-btn raksa-btn-ghost" href="{{ route('laporan') }}">Hapus saringan</a>@endif
    </form>

    @forelse ($days as $day => $reports)
    <section class="report-day" aria-labelledby="hari-{{ $day }}">
        <h2 id="hari-{{ $day }}">{{ \Carbon\Carbon::parse($day)->locale('id')->isoFormat('dddd, D MMMM YYYY') }}</h2>
        <ul>@foreach ($reports as $report)<x-raksa.report-row :report="$report" />@endforeach</ul>
    </section>
    @empty
    <div class="raksa-empty-state mt-8">
        @if ($active)
        <p>Tidak ada laporan yang cocok dengan saringan ini di arsip RAKSA.</p>
        <a class="raksa-btn raksa-btn-secondary" href="{{ route('laporan') }}">Tampilkan semua laporan</a>
        @else
        <p>Arsip masih kosong karena data resmi belum pernah diambil. Ini bukan berarti tidak ada kejadian.</p>
        <a class="raksa-btn raksa-btn-secondary" href="https://magma.esdm.go.id/">Buka MAGMA Indonesia</a>
        @endif
    </div>
    @endforelse

    @if ($page->hasPages())
    <nav class="report-pages" aria-label="Halaman laporan">
        @if ($page->previousPageUrl())<a class="raksa-btn raksa-btn-secondary" href="{{ $page->previousPageUrl() }}" rel="prev">Lebih baru</a>@endif
        <span>Halaman {{ $page->currentPage() }} dari {{ $page->lastPage() }}</span>
        @if ($page->nextPageUrl())<a class="raksa-btn raksa-btn-secondary" href="{{ $page->nextPageUrl() }}" rel="next">Lebih lama</a>@endif
    </nav>
    @endif

    @if ($archive)
    <p class="raksa-source-label mt-8">Arsip RAKSA dimulai {{ $archive->isoFormat('D MMMM YYYY') }}. Terakhir diperbarui {{ $synced?->isoFormat('D MMM, HH.mm') }} WIB. Arsip lengkap ada di <a href="https://magma.esdm.go.id/">MAGMA Indonesia</a> dan <a href="https://data.bmkg.go.id/gempabumi/">BMKG</a>.</p>
    @endif
</div>
@endsection
