{{-- Nomor mengacu pada portal Layanan 112 (Komdigi). Layanan 112 belum aktif di semua daerah. --}}
<section aria-labelledby="emergency-title" class="raksa-emergency-box space-y-2">
    <h2 id="emergency-title">Nomor darurat</h2>
    <ul class="raksa-emergency">
        @foreach (['112' => 'Panggilan darurat', '117' => 'BNPB', '115' => 'SAR (Basarnas)', '119' => 'Ambulans'] as $number => $name)
        <li><a href="tel:{{ $number }}"><strong class="raksa-mono">{{ $number }}</strong><span>{{ $name }}</span></a></li>
        @endforeach
    </ul>
    <p class="raksa-source-label">112 belum tersedia di semua daerah. Simpan juga nomor BPBD daerahmu.</p>
</section>
