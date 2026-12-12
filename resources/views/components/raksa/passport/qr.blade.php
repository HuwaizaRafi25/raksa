<section class="raksa-card raksa-no-print mt-4" aria-labelledby="rp-qr-title">
    <div class="raksa-card-header"><h2 id="rp-qr-title">Bagikan Paspor Siaga ke RAKSA Sentinel</h2></div>
    <div class="raksa-card-body space-y-3">
        <p>QR membawa data tersimpan, bukan data form yang belum disimpan. QR tidak terenkripsi; siapa pun yang memindainya dapat membaca isinya.</p>
        <div class="flex flex-wrap gap-2"><button type="button" class="raksa-btn raksa-btn-primary" data-qr-generate disabled><x-raksa.icon name="qr-code"/> Buat QR</button><button type="button" class="raksa-btn raksa-btn-secondary" data-qr-close hidden>Tutup QR</button></div>
        <p data-qr-help role="status" aria-live="polite" class="text-sm"></p>
        <div data-qr-preview hidden><canvas data-qr-canvas role="img" aria-label="QR Paspor Siaga untuk dipindai RAKSA Sentinel" style="max-width:100%;height:auto"></canvas><p class="text-sm">Pindai dari Android tepercaya. Jangan unggah gambar QR ke layanan publik.</p></div>
    </div>
</section>
