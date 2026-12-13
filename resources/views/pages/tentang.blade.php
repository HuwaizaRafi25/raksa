@extends('layouts.app')
@section('title', 'Tentang')
@section('description', 'Apa itu RAKSA, dari mana datanya, mana yang dihitung sendiri, dan apa batasnya.')
@section('content')
<div class="raksa-container raksa-page">
    <x-raksa.page-intro title="Tentang RAKSA" description="RAKSA menjawab dua pertanyaan warga: apa bahaya geologi di tempatku, dan apa yang harus kulakukan?" />
    <div class="raksa-prose">
        <p class="raksa-alert raksa-alert-warning">RAKSA bukan kanal peringatan resmi. Data bisa terlambat atau tidak tersedia. Dalam keadaan darurat ikuti PVMBG, BMKG, dan BPBD, atau telepon 112.</p>

        <h2>Data resmi</h2>
        <dl class="report-details">
            <div><dt>Gunung api, peta rawan bencana, gerakan tanah</dt><dd><a href="https://magma.esdm.go.id/">MAGMA Indonesia, PVMBG, Badan Geologi</a></dd></div>
            <div><dt>Gempa bumi</dt><dd><a href="https://data.bmkg.go.id/gempabumi/">BMKG</a> dan MAGMA Indonesia</dd></div>
            <div><dt>Peringatan hujan lebat</dt><dd><a href="https://www.bmkg.go.id/alerts/nowcast/id">Peringatan dini cuaca BMKG</a></dd></div>
            <div><dt>Arti tingkat gunung dan KRB</dt><dd><a href="{{ config('kewaspadaan.url') }}">Permen ESDM 15/2011</a></dd></div>
            <div><dt>Wilayah administrasi</dt><dd>Kode wilayah Kemendagri</dd></div>
        </dl>

        <h2>Data pendukung</h2>
        <dl class="report-details">
            <div><dt>Hujan dan angin</dt><dd><a href="https://open-meteo.com/">Open-Meteo</a> (CC BY 4.0)</dd></div>
            <div><dt>Peta dasar</dt><dd><a href="https://openfreemap.org/">OpenFreeMap</a>, <a href="https://openmaptiles.org/">OpenMapTiles</a>, data <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a></dd></div>
            <div><dt>Garis wilayah dan kota</dt><dd><a href="https://www.naturalearthdata.com/">Natural Earth</a></dd></div>
            <div><dt>Ketinggian tanah dan laut</dt><dd><a href="https://registry.opendata.aws/terrain-tiles/">Terrain Tiles di AWS</a></dd></div>
            <div><dt>Citra satelit</dt><dd>Esri, Maxar, Earthstar Geographics</dd></div>
            <div><dt>Bentuk gunung 3D</dt><dd><a href="https://mapterhorn.com/attribution">Mapterhorn</a></dd></div>
            <div><dt>Peta topografi</dt><dd><a href="https://opentopomap.org/about">OpenTopoMap</a> (CC BY-SA)</dd></div>
            <div><dt>Gempa yang pernah terjadi</dt><dd><a href="https://earthquake.usgs.gov/earthquakes/search/">Katalog USGS</a></dd></div>
        </dl>

        <h2>Yang dihitung RAKSA sendiri</h2>
        <ul>
            <li>Simulasi abu, lahar, waktu tsunami, dan guncangan gempa. Cara hitung dan batasnya tertulis di halaman <a href="{{ route('simulasi') }}">Simulasi</a>.</li>
            <li>Perkiraan arah abu di peta, serta kewaspadaan hujan dan lereng.</li>
            <li>Pencocokan kabar dan pembacaan pertanyaan di halaman <a href="{{ route('cek-fakta') }}">Cek kabar</a>. Isi jawabannya diambil dari laporan resmi.</li>
        </ul>
        <p>Warna peta rawan PVMBG diganti supaya terbaca mata buta warna. Batas dan tingkatnya tidak diubah.</p>
        <p>Semua hitungan itu belum diperiksa ahli dan tidak boleh dipakai sebagai status resmi.</p>

        <h2>Saat data tidak ada</h2>
        <p>RAKSA menulis “belum diketahui”, bukan “aman”. Titik yang tidak tercatat di peta rawan juga tidak dijamin aman.</p>
    </div>
</div>
@endsection
