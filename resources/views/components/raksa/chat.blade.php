{{-- Tanya RAKSA. Tombolnya tidak tampil di halaman peta (menutup alat peta) dan Cek kabar (isinya sudah sama); tetap bisa dibuka lewat Ctrl K. Lihat resources/js/ui/chat.js. --}}
@unless (View::hasSection('shell') || request()->routeIs('cek-fakta'))
<button type="button" class="chat-fab" data-chat-open aria-haspopup="dialog"><x-raksa.icon name="message" class="size-6" /><span>Tanya RAKSA</span></button>
@endunless
<dialog class="chat" data-chat aria-labelledby="chat-judul">
    <header>
        <img src="{{ asset('images/mascot/mascot-elang-cekfakta.webp') }}" alt="" width="44" height="44" loading="lazy">
        <div><h2 id="chat-judul">Tanya RAKSA</h2><p>Dijawab dari laporan PVMBG dan BMKG</p></div>
        <button type="button" class="chat-clear" data-chat-clear hidden>Mulai baru</button>
        <button type="button" class="finder-close" data-chat-close>Tutup</button>
    </header>
    <div class="chat-log" role="log" aria-live="polite" tabindex="0" aria-label="Percakapan"></div>
    <form>
        <input type="text" name="question" maxlength="500" minlength="3" required autocomplete="off" enterkeyhint="send" placeholder="Contoh: Merapi boleh didaki?" aria-label="Tulis pertanyaan atau tempel kabar">
        <button class="raksa-btn raksa-btn-primary">Kirim</button>
    </form>
    <p class="chat-foot">Bukan kanal peringatan resmi. Darurat? <a href="tel:112">Telepon 112</a>. Jangan tulis nama atau nomor telepon.</p>
</dialog>
