<section x-data x-cloak x-show="$store.raksa.mode === 'pakar'" class="border-t border-border-default p-3 space-y-2" aria-labelledby="wms-title">
    <h3 id="wms-title">Peta tematik resmi PVMBG (WMS)</h3>
    <p class="text-xs">Daftar layer diperoleh dari layanan resmi. WMS tidak memiliki metadata kesegaran RAKSA; periksa legenda dan waktu pada sumber resmi. Lapisan ini terpisah dari CAP VEN dan estimasi abu.</p>
    <button id="raksa-wms-load" type="button" class="raksa-btn raksa-btn-secondary" disabled>Muat daftar layer PVMBG</button>
    <label for="raksa-wms-select" class="raksa-field-label">Layer WMS</label>
    <select id="raksa-wms-select" class="raksa-select" disabled><option value="">Tidak ditampilkan</option></select>
    <p id="raksa-wms-status" role="status" class="text-sm">Belum dimuat.</p>
    <a class="text-sm underline" href="https://magma.esdm.go.id/">Buka MAGMA Indonesia untuk legenda dan informasi resmi</a>
</section>
