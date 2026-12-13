@extends('layouts.app')
@section('title', 'Privasi')
@section('description', 'Data apa yang diproses RAKSA, disimpan di mana, dan cara menghapusnya.')
@section('content')
<div class="raksa-container raksa-page">
    <x-raksa.page-intro title="Privasi" description="RAKSA tidak meminta akun, nama, atau nomor telepon. Ini yang tetap perlu kamu tahu." />
    <div class="raksa-prose">
        <h2>Yang tersimpan di perangkatmu</h2>
        <p>Tempat keluarga, rencana darurat, isi tas siaga, dan pilihan tampilan. Tidak dikirim ke server. Hapus lewat tombol “Hapus semua data keluarga” di halaman <a href="{{ route('paspor-siaga') }}">Siaga keluarga</a>.</p>
        <h2>Saat kamu memeriksa satu tempat</h2>
        <p>Koordinatnya dikirim ke server RAKSA, lalu diteruskan ke MAGMA Indonesia dan Open-Meteo untuk menyusun rapor. Nama tempat yang kamu tulis tidak ikut. Server dapat mencatat alamat permintaan dalam log.</p>
        <h2>Saat kamu mengecek kabar</h2>
        <p>Teksnya dikirim ke server RAKSA dan dapat tercatat di log. Hapus dulu nama dan nomor telepon orang.</p>
        <h2>Saat kamu memakai Tanya RAKSA</h2>
        <p>Pertanyaanmu dikirim ke server RAKSA untuk dijawab, tetapi tidak disimpan. Riwayat percakapan hanya ada di tab yang sedang terbuka dan hilang saat tab ditutup.@if (config('raksa.llm.api_url')) Pertanyaan yang sulit dibaca ikut dikirim ke model bahasa, setelah nomor telepon dan alamat surel dibuang.@endif</p>
        <h2>Saat kamu membuka peta</h2>
        <p>Gambar peta diunduh langsung dari OpenFreeMap, Mapterhorn, Terrain Tiles di AWS, Esri, OpenStreetMap, dan OpenTopoMap. Mereka dapat melihat alamat internetmu dan daerah peta yang kamu buka.</p>
        <h2>Pemberitahuan dan aplikasi Android</h2>
        <p>Bila dinyalakan, server menyimpan kode acak perangkat, koordinat tempat keluarga tanpa nama, pilihan ikut simulasi, dan waktu terakhir aktif. Data dihapus saat pemberitahuan dimatikan. Perangkat yang lama tidak aktif belum dihapus otomatis.</p>
        <h2>Tautan dan kode QR</h2>
        <p>Tautan rapor berisi koordinat. Kode QR rencana keluarga tidak dikunci. Bagikan hanya kepada orang yang kamu percaya.</p>
    </div>
</div>
@endsection
