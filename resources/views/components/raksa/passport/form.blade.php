<section class="raksa-card" aria-labelledby="rp-plan-title">
    <div class="raksa-card-header"><h2 id="rp-plan-title">Rencana kesiapsiagaan keluarga</h2></div>
    <div class="raksa-card-body space-y-3">
        <form data-plan-form autocomplete="off"><fieldset data-plan-fields disabled class="space-y-3">
            <div><label class="raksa-field-label" for="rp-assembly">Titik kumpul keluarga</label><textarea id="rp-assembly" class="raksa-input w-full" maxlength="200" rows="2"></textarea></div>
            <div><label class="raksa-field-label" for="rp-contact">Nama kontak luar kota</label><input id="rp-contact" class="raksa-input w-full" maxlength="100"></div>
            <div><label class="raksa-field-label" for="rp-phone">Nomor kontak luar kota</label><input id="rp-phone" class="raksa-input w-full" type="tel" maxlength="50"></div>
            <div><label class="raksa-field-label" for="rp-needs">Kebutuhan khusus</label><textarea id="rp-needs" class="raksa-input w-full" rows="4" maxlength="4000" aria-describedby="rp-needs-hint"></textarea><p id="rp-needs-hint" class="text-sm">Satu kebutuhan per baris, maksimal 20 baris dan 200 karakter per baris.</p></div>
            <div class="flex flex-wrap gap-2"><button type="submit" class="raksa-btn raksa-btn-primary">Simpan paspor</button><button type="button" class="raksa-btn raksa-btn-secondary" data-plan-print><x-raksa.icon name="printer"/> Cetak / PDF</button></div>
        </fieldset></form>
        <p data-plan-updated class="text-sm"></p>
        <p data-plan-help role="status" aria-live="polite" class="text-sm"></p>
        <p class="raksa-disclaimer text-sm">Cetak dan QR dapat berisi data pribadi. Simpan hanya di tempat aman dan bagikan kepada keluarga yang dipercaya.</p>
    </div>
</section>
