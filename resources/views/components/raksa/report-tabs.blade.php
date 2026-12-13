{{-- Saklar semua jenis laporan. "Status gunung" adalah halaman tersendiri, jadi dipisah garis. --}}
@props(['active' => null, 'keep' => [], 'counts' => []])
@php
    $tab = fn (?string $type): string => route('laporan', array_filter([...$keep, 'jenis' => $type]));
    $here = request()->routeIs('laporan');
@endphp
<nav class="subnav subnav-wide" aria-label="Jenis laporan" data-onboarding="report-types">
    <a href="{{ $tab(null) }}" @if ($here && ! $active) aria-current="page" @endif>Semua @if ($counts)<span class="raksa-mono">{{ array_sum($counts) }}</span>@endif</a>
    @foreach (\App\Services\Raksa\EventPresenter::TYPES as $key => $type)
    <a href="{{ $tab($key) }}" title="{{ $type['label'] }}" @if ($here && $active === $key) aria-current="page" @endif><i class="raksa-mark" data-type="{{ $key }}" aria-hidden="true"></i>{{ $type['short'] }} @if ($counts)<span class="raksa-mono">{{ $counts[$key] }}</span>@endif</a>
    @endforeach
    <a class="subnav-apart" href="{{ route('gunung-api') }}" @if (request()->routeIs('gunung-api')) aria-current="page" @endif>Status gunung</a>
</nav>
