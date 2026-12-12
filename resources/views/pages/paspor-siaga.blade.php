@extends('layouts.app')
@section('title', 'Paspor Siaga')
@section('content')
<div class="raksa-container raksa-passport" data-raksa-passport>
    <x-raksa.page-intro eyebrow="Kesiapsiagaan keluarga" title="Paspor Siaga Saku" description="Kelola titik pantau dan rencana keluarga di perangkat ini. Data pribadi tidak dikirim ke server." icon="shield-check" />
    <div class="raksa-no-print raksa-alert raksa-alert-info" role="status" data-passport-status aria-live="polite">Memuat penyimpanan lokal…</div>
    <div class="grid gap-4 lg:grid-cols-2 raksa-no-print mt-4">
        @include('components.raksa.passport.watchlist')
        @includeIf('components.raksa.passport.form')
    </div>
    @includeIf('components.raksa.passport.qr')
    @includeIf('components.raksa.passport.offline')
    @includeIf('components.raksa.passport.print')
    <div class="raksa-no-print mt-4"><button type="button" class="raksa-btn raksa-btn-secondary" data-passport-reset disabled>Hapus seluruh data keluarga di perangkat ini</button></div>
</div>
@endsection
