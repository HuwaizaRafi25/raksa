@extends('layouts.app')
@section('title', 'Cek Fakta')
@section('content')
<div class="raksa-container" data-raksa-fact-check>
    <x-raksa.page-intro
        eyebrow="Verifikasi informasi"
        title="Ruang Cek Fakta"
        description="Rujuk klarifikasi resmi PVMBG dan bukti visual kamera pos pemantauan sebelum membagikan kabar kebencanaan."
        icon="search"
    />

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="raksa-alert raksa-alert-info text-sm flex-1 min-w-[16rem]" role="status" aria-live="polite" data-fc-freshness>
            Menyiapkan koneksi ke feed klarifikasi resmi PVMBG...
        </div>
        <button type="button" class="raksa-btn raksa-btn-secondary" data-fc-refresh>
            <x-raksa.icon name="rotate-ccw" class="size-4" />
            <span>Muat Ulang</span>
        </button>
    </div>

    <div class="raksa-fc-layout">
        {{-- Kolom Kiri: Feed Klarifikasi & Siaran Pers Resmi PVMBG --}}
        <section class="raksa-card" aria-labelledby="release-title" data-tour-target="fact-check-feed">
            <div class="raksa-card-header">
                <div class="flex items-center gap-2">
                    <x-raksa.icon name="file-text" class="size-5" />
                    <h2 id="release-title">Klarifikasi &amp; Siaran Pers PVMBG</h2>
                </div>
                <span class="raksa-mono text-xs" data-fc-count>Menunggu data</span>
            </div>

            <div class="raksa-card-body">
                <div class="raksa-fc-toolbar">
                    <div>
                        <label for="raksa-fc-search" class="raksa-field-label">Cari judul, nomor surat, atau gunung api</label>
                        <input
                            id="raksa-fc-search"
                            type="search"
                            class="raksa-input"
                            placeholder="Contoh: Merapi, hoaks, klarifikasi, atau nomor surat"
                            autocomplete="off"
                            data-fc-search
                        />
                    </div>

                    <div class="raksa-fc-filter-group" role="group" aria-label="Filter kategori rilis resmi">
                        <button type="button" class="raksa-fc-filter-btn" data-fc-filter="all" aria-pressed="true">
                            Semua Rilis
                        </button>
                        <button type="button" class="raksa-fc-filter-btn" data-fc-filter="hoax" aria-pressed="false">
                            Klarifikasi Hoaks
                        </button>
                        <button type="button" class="raksa-fc-filter-btn" data-fc-filter="release" aria-pressed="false">
                            Siaran Pers Umum
                        </button>
                    </div>
                </div>

                <div data-fc-list>
                    <div class="raksa-empty-state">
                        <x-raksa.icon name="file-text" class="size-8" />
                        <p>Feed klarifikasi membutuhkan JavaScript aktif untuk mengambil data resmi dari server RAKSA.</p>
                        <a class="raksa-btn raksa-btn-secondary" href="https://magma.esdm.go.id/" target="_blank" rel="noopener noreferrer">
                            Buka MAGMA Indonesia
                        </a>
                    </div>
                </div>

                <p class="raksa-fc-meta-box" data-fc-meta>
                    Sumber data resmi: MAGMA Indonesia, PVMBG. Aplikasi RAKSA bukan merupakan kanal peringatan resmi PVMBG.
                </p>
            </div>
        </section>

        {{-- Kolom Kanan: Verifikasi Visual CCTV / IRCAM / Thermal & Helicorder --}}
        <section class="raksa-card" aria-labelledby="camera-title" data-tour-target="fact-check-visual">
            <div class="raksa-card-header">
                <div class="flex items-center gap-2">
                    <x-raksa.icon name="camera" class="size-5" />
                    <h2 id="camera-title">Verifikasi Visual Pos &amp; Seismograf</h2>
                </div>
            </div>

            <div class="raksa-card-body">
                <div class="flex items-start gap-3">
                    <img
                        src="{{ asset('images/mascot/mascot-elang-cekfakta.webp') }}"
                        alt="Agra mengajak memeriksa bukti visual resmi sebelum memercayai kabar"
                        loading="lazy"
                        decoding="async"
                        class="raksa-mascot max-h-24 w-auto"
                    />
                    <div class="text-sm flex flex-col gap-1">
                        <p class="font-semibold">Bandingkan kabar beredar dengan kamera pos resmi PVMBG.</p>
                        <p>Perhatikan stempel waktu tangkapan kamera. Foto yang tidak diperbarui ditandai secara jelas dan bukan siaran langsung waktu nyata.</p>
                    </div>
                </div>

                <div class="raksa-disclaimer text-xs">
                    <x-raksa.icon name="shield-check" class="size-4 shrink-0 mt-0.5" />
                    <span>Visual kamera dan rekaman helicorder bersumber dari MAGMA Indonesia, PVMBG. Jangan menilai kondisi aman hanya dari satu tangkapan gambar.</span>
                </div>

                {{-- Bagian A: Sampel Kamera dari /fact-check --}}
                <div class="flex flex-col gap-2">
                    <h3 class="text-base font-semibold">Sampel Kamera Pos Tersedia</h3>
                    <div data-fc-sample-cameras>
                        <div class="raksa-empty-state">
                            <x-raksa.icon name="camera" class="size-7" />
                            <p class="text-sm">Menunggu sampel kamera pos dari server.</p>
                        </div>
                    </div>
                </div>

                <hr class="border-border-default my-1" />

                {{-- Bagian B: Cek Kamera & Helicorder Gunung Tertentu (On-Demand) --}}
                <div class="flex flex-col gap-3" data-fc-volcano-section>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-base font-semibold">Periksa Kamera &amp; Helicorder per Gunung</h3>
                        <button type="button" class="raksa-btn raksa-btn-ghost text-xs" data-fc-load-volcanoes>
                            Muat Daftar Semua Gunung
                        </button>
                    </div>

                    <form class="raksa-fc-volcano-picker" data-fc-volcano-form>
                        <div class="raksa-fc-picker-field">
                            <label for="raksa-fc-volcano-select" class="raksa-field-label">Pilih gunung api</label>
                            <select id="raksa-fc-volcano-select" class="raksa-select" data-fc-volcano-select>
                                <option value="">-- Pilih gunung api --</option>
                            </select>
                        </div>
                        <button type="submit" class="raksa-btn raksa-btn-primary">
                            <x-raksa.icon name="activity" class="size-4" />
                            <span>Muat Visual</span>
                        </button>
                    </form>

                    <div class="text-sm" role="status" aria-live="polite" data-fc-volcano-status></div>
                    <div data-fc-volcano-results></div>
                </div>
            </div>
        </section>
    </div>

    {{-- Dialog Pratinjau Media Aksesibel --}}
    <dialog class="raksa-fc-dialog" aria-labelledby="raksa-fc-dialog-title" data-fc-dialog>
        <div class="raksa-card border-0 shadow-none">
            <div class="raksa-card-header">
                <h2 id="raksa-fc-dialog-title" class="text-base font-bold" data-fc-dialog-title>Pratinjau Media Resmi</h2>
                <button type="button" class="raksa-btn raksa-btn-secondary text-sm" data-fc-dialog-close>
                    Tutup
                </button>
            </div>
            <div class="raksa-card-body">
                <img src="" alt="" class="raksa-fc-dialog-img" data-fc-dialog-img />
                <p class="text-sm raksa-mono" data-fc-dialog-caption></p>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="raksa-source-label">Sumber data resmi: MAGMA Indonesia, PVMBG</span>
                    <a href="https://magma.esdm.go.id/" target="_blank" rel="noopener noreferrer" class="raksa-btn raksa-btn-secondary text-sm" data-fc-dialog-link>
                        Buka Media di Tab Baru
                    </a>
                </div>
            </div>
        </div>
    </dialog>
</div>
@endsection