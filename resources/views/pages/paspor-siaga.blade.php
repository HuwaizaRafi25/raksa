@extends('layouts.app')
@section('title', 'Siaga keluarga')
@section('description', 'Simpan tempat tinggal keluarga dan rencana bila terpisah. Tersimpan di perangkatmu, bisa dibuka tanpa internet.')
@section('content')
<div class="raksa-container raksa-page" data-raksa-passport>
    <x-raksa.subnav label="Siap siaga" :items="['edukasi' => 'Panduan', 'paspor-siaga' => 'Rencana keluarga']" />
    <div class="raksa-no-print">
        <x-raksa.page-intro title="Siaga keluarga" description="Di mana saja keluargamu, dan apa rencananya kalau kalian terpisah? Isi sekarang, buka saat dibutuhkan, dengan atau tanpa internet." />

        <div class="family">
            <section aria-labelledby="keluarga-di-mana" data-onboarding="family-places">
                <div class="family-head">
                    <h2 id="keluarga-di-mana">Tempat keluargamu</h2>
                    <button type="button" class="raksa-btn raksa-btn-secondary" data-check-all hidden>Periksa semua sekarang</button>
                </div>
                <ul class="family-list" data-watch-list></ul>
                <p class="raksa-source-label" data-check-note hidden>Saat diperiksa, hanya koordinat yang dikirim ke server RAKSA, tanpa nama.</p>

                <div class="family-add" data-add>
                    <x-raksa.place-search label="Tambah tempat" :map-link="route('home')" />
                    <form data-watch-form autocomplete="off" hidden>
                        <p data-chosen></p>
                        <label class="raksa-field-label mt-3" for="rp-label">Namai tempat ini</label>
                        <div class="family-name">
                            <input class="raksa-input" id="rp-label" maxlength="100" required placeholder="Contoh: Rumah Ibu">
                            <button class="raksa-btn raksa-btn-primary">Simpan</button>
                            <button type="button" class="raksa-btn raksa-btn-ghost" data-watch-cancel>Batal</button>
                        </div>
                    </form>
                </div>
                <p class="mt-3" data-watch-help role="status"></p>
            </section>

            <section aria-labelledby="rencana" data-onboarding="family-plan">
                <div class="family-head"><h2 id="rencana">Rencana kalau terpisah</h2></div>
                <form data-plan-form autocomplete="off" class="family-plan">
                    <div><label class="raksa-field-label" for="rp-assembly">Berkumpul di mana?</label><textarea id="rp-assembly" class="raksa-input" maxlength="200" rows="2" placeholder="Contoh: lapangan depan balai desa"></textarea></div>
                    <div class="family-contact">
                        <div><label class="raksa-field-label" for="rp-contact">Kontak di luar kota</label><input id="rp-contact" class="raksa-input" maxlength="100" placeholder="Nama"></div>
                        <div><label class="raksa-field-label" for="rp-phone">Nomor teleponnya</label><input id="rp-phone" class="raksa-input" type="tel" maxlength="50"></div>
                    </div>
                    <div><label class="raksa-field-label" for="rp-needs">Siapa yang perlu bantuan khusus?</label><textarea id="rp-needs" class="raksa-input" rows="3" maxlength="4000" placeholder="Contoh: Nenek, kursi roda, obat darah tinggi"></textarea><p class="raksa-source-label mt-1">Satu orang atau kebutuhan per baris.</p></div>
                    <div class="raksa-chips items-center"><button type="submit" class="raksa-btn raksa-btn-primary">Simpan rencana</button><p class="raksa-source-label" data-plan-status role="status"></p></div>
                </form>
            </section>
        </div>

        <section class="family-carry" aria-labelledby="bawa" data-onboarding="family-carry">
            <h2 id="bawa">Bawa rencananya</h2>
            <ul>
                <li><h3>Di kertas</h3><p>Cetak satu lembar, taruh di tas siaga dan dompet. Tetap terbaca saat baterai habis.</p><button type="button" class="raksa-btn raksa-btn-secondary" data-plan-print>Cetak kartu</button></li>
                <li><h3>Di aplikasi Android</h3><p>Pindahkan ke RAKSA Sentinel dengan memindai kode QR. Isinya tidak dikunci, jadi tunjukkan hanya ke keluarga.</p><button type="button" class="raksa-btn raksa-btn-secondary" data-qr-toggle>Tampilkan kode QR</button><p class="raksa-source-label" data-qr-help role="status"></p><canvas data-qr-canvas role="img" aria-label="Kode QR rencana keluarga" hidden></canvas></li>
                <li><h3>Tanpa internet</h3><p data-offline-status role="status">Menyiapkan halaman ini supaya bisa dibuka tanpa internet…</p><a class="raksa-btn raksa-btn-secondary" href="{{ route('edukasi') }}#tas-siaga">Cek isi tas siaga</a></li>
            </ul>
        </section>

        <div class="family-last">
            <x-raksa.emergency />
            <details>
                <summary>Pemberitahuan di browser ini</summary>
                <p>Hanya bekerja selama halaman ini terbuka, jadi tidak bisa membangunkanmu. Untuk peringatan saat tidur, pakai aplikasi Android RAKSA Sentinel.</p>
                <p role="status" data-alerts-status>Mati.</p>
                <button type="button" class="raksa-btn raksa-btn-secondary" data-alerts-toggle>Nyalakan pemberitahuan</button>
            </details>
            <details>
                <summary>Hapus semua data keluarga</summary>
                <p>Menghapus semua tempat dan rencana dari perangkat ini. Tidak bisa dikembalikan.</p>
                <button type="button" class="raksa-btn raksa-btn-secondary" data-passport-reset>Hapus semua</button>
            </details>
        </div>
        <p class="raksa-alert raksa-alert-error mt-6" data-passport-status role="alert" hidden></p>
    </div>

    <section class="family-card raksa-print-only" aria-hidden="true">
        <h1>Kartu siaga keluarga</h1>
        <dl data-print-plan></dl>
        <h2 data-print-watch-title>Tempat keluarga</h2>
        <ul data-print-watch></ul>
        <p>Darurat 112. BNPB 117. SAR 115. Ambulans 119.</p>
        <p>Gempa kuat di pantai: langsung ke tempat tinggi. Selalu ikuti arahan petugas.</p>
    </section>
</div>
@endsection
