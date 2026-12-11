@extends('layouts.app')
@section('title', 'Edukasi')
@section('content')
<div class="raksa-container">
    <x-raksa.page-intro eyebrow="Literasi inklusif" title="Pusat Edukasi" description="Kenali bahaya geologi dan persiapan keluarga bersama Agra." icon="book-open" />
    @php
        $topics = [
            ['Gempa bumi','edu-gempa-lindung.webp'], ['Erupsi gunung api','edu-erupsi-masker.webp'],
            ['Lahar','edu-lahar-sungai.webp'], ['Gerakan tanah','edu-longsor-lereng.webp'],
            ['Tsunami','edu-tsunami-tinggi.webp'], ['Tas siaga 72 jam','edu-tas-siaga.webp'],
        ];
    @endphp
    <p class="mb-4 text-sm">Pratinjau topik edukasi. Kamus geologi, materi terverifikasi, pembacaan suara dan kuis keputusan belum diaktifkan.</p>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($topics as [$title, $image])
            <article class="raksa-card"><div class="raksa-card-body"><img src="{{ asset('images/education/'.$image) }}" alt="Ilustrasi topik {{ $title }}" loading="lazy" decoding="async" class="raksa-education-image"/><h2 class="text-lg">{{ $title }}</h2></div></article>
        @endforeach
    </div>
</div>
@endsection
