{{-- Pencarian di semua halaman. Lihat resources/js/ui/finder.js. --}}
@php
    $menus = [
        ['title' => 'Cek tempat tinggalku', 'note' => 'Seberapa rawan dan apa yang harus disiapkan', 'words' => 'peta rawan lokasi desa rumah krb', 'href' => route('home')],
        ['title' => 'Lihat laporan terbaru', 'note' => 'Letusan, gempa, gerakan tanah, siaran pers', 'words' => 'kejadian berita vona ven arsip', 'href' => route('laporan')],
        ['title' => 'Lihat semua gunung api', 'note' => 'Tingkat aktivitas dan jarak aman', 'words' => 'status awas siaga waspada normal level', 'href' => route('gunung-api')],
        ['title' => 'Coba simulasi', 'note' => 'Abu, lahar, tsunami, dan guncangan gempa', 'words' => 'hitung perkiraan angin', 'href' => route('simulasi')],
        ['title' => 'Cek kabar dari grup', 'note' => 'Cocokkan pesan berantai dengan laporan resmi', 'words' => 'hoaks fakta tanya rumor whatsapp', 'href' => route('cek-fakta')],
        ['title' => 'Panduan saat bencana', 'note' => 'Sebelum, saat, dan sesudah kejadian', 'words' => 'edukasi tas siaga latihan istilah kuis', 'href' => route('edukasi')],
        ['title' => 'Rencana keluarga', 'note' => 'Titik kumpul, kontak, dan tempat yang dipantau', 'words' => 'paspor siaga qr cetak peringatan alarm', 'href' => route('paspor-siaga')],
        ['title' => 'Sumber data dan cara hitung', 'note' => 'Dari mana angka di RAKSA berasal', 'words' => 'tentang metodologi lisensi', 'href' => route('tentang')],
    ];
@endphp
<dialog class="finder" data-finder aria-label="Cari di RAKSA">
    <div class="finder-box">
        <x-raksa.icon name="search" class="size-5" />
        <input type="search" placeholder="Cari gunung, desa, atau tanya sesuatu" autocomplete="off" role="combobox" aria-expanded="true" aria-controls="finder-list" aria-autocomplete="list" aria-label="Cari gunung, desa, menu, atau tanya sesuatu" maxlength="200">
        <form method="dialog"><button class="finder-close">Tutup</button></form>
    </div>
    <ul id="finder-list" role="listbox" aria-label="Hasil"></ul>
    <p class="raksa-sr-only" role="status"></p>
    <script type="application/json">@json($menus)</script>
</dialog>
