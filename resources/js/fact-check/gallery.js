import { el, metaText } from '../dashboard/api.js';
import { fetchVolcanoChoices, fetchVolcanoVisuals, stateLabel } from './api.js';

function createMediaCard({ title, subtitle, imageUrl, linkUrl, staleBadge, timeText, altText, onPreview }) {
    const card = el('article', undefined, 'raksa-fc-media-card');

    const frame = el('div', undefined, 'raksa-fc-media-frame');
    if (imageUrl) {
        const img = document.createElement('img');
        img.src = imageUrl;
        img.alt = altText;
        img.loading = 'lazy';
        img.decoding = 'async';
        img.className = 'raksa-fc-media-img';
        img.addEventListener('error', () => {
            frame.replaceChildren(
                el('p', 'Gambar tidak dapat dimuat dari sumber resmi saat ini.', 'raksa-fc-media-fallback')
            );
        }, { once: true });
        frame.append(img);
    } else {
        frame.append(el('p', 'URL media resmi tidak tersedia atau tidak lolos validasi host.', 'raksa-fc-media-fallback'));
    }

    const heading = el('h4', title, 'text-sm font-bold');
    const sub = el('p', subtitle, 'text-xs text-text-secondary');
    const timeEl = el('p', timeText, 'raksa-mono text-xs');

    card.append(frame, heading, sub, timeEl);

    if (staleBadge) {
        card.append(el('span', staleBadge, 'raksa-fc-badge raksa-fc-badge-stale text-xs'));
    }

    if (imageUrl && typeof onPreview === 'function') {
        const btn = el('button', 'Perbesar Visual', 'raksa-btn raksa-btn-secondary text-xs w-full mt-auto');
        btn.type = 'button';
        btn.addEventListener('click', (event) => {
            onPreview({
                trigger: event.currentTarget,
                title,
                caption: `${subtitle} | ${timeText}${staleBadge ? ` | ${staleBadge}` : ''}`,
                imageUrl,
                linkUrl: linkUrl || imageUrl,
                altText,
            });
        });
        card.append(btn);
    }

    return card;
}

export function createGalleryController(root) {
    const sampleWrap = root.querySelector('[data-fc-sample-cameras]');
    const volcanoForm = root.querySelector('[data-fc-volcano-form]');
    const volcanoSelect = root.querySelector('[data-fc-volcano-select]');
    const loadChoicesBtn = root.querySelector('[data-fc-load-volcanoes]');
    const volcanoStatus = root.querySelector('[data-fc-volcano-status]');
    const volcanoResults = root.querySelector('[data-fc-volcano-results]');
    const dialog = root.querySelector('[data-fc-dialog]');
    const dialogTitle = root.querySelector('[data-fc-dialog-title]');
    const dialogImg = root.querySelector('[data-fc-dialog-img]');
    const dialogCaption = root.querySelector('[data-fc-dialog-caption]');
    const dialogLink = root.querySelector('[data-fc-dialog-link]');
    const dialogClose = root.querySelector('[data-fc-dialog-close]');

    const knownVolcanoes = new Map();
    let activeController = null;
    let lastDialogTrigger = null;

    function syncSelectOptions(selectedCode = '') {
        if (!volcanoSelect) return;
        const previous = selectedCode || volcanoSelect.value;
        volcanoSelect.replaceChildren(el('option', '-- Pilih gunung api --'));
        volcanoSelect.firstElementChild.value = '';

        const sorted = Array.from(knownVolcanoes.entries()).sort((a, b) => a[1].localeCompare(b[1], 'id'));
        for (const [code, name] of sorted) {
            const opt = el('option', `${name} (${code})`);
            opt.value = code;
            volcanoSelect.append(opt);
        }

        if (previous && knownVolcanoes.has(previous)) {
            volcanoSelect.value = previous;
        }
    }

    function openPreview({ trigger, title, caption, imageUrl, linkUrl, altText }) {
        if (!dialog || typeof dialog.showModal !== 'function') {
            if (linkUrl) window.open(linkUrl, '_blank', 'noopener,noreferrer');
            return;
        }
        lastDialogTrigger = trigger || document.activeElement;
        if (dialogTitle) dialogTitle.textContent = title;
        if (dialogImg) {
            dialogImg.src = imageUrl;
            dialogImg.alt = altText;
        }
        if (dialogCaption) dialogCaption.textContent = caption;
        if (dialogLink) dialogLink.href = linkUrl || 'https://magma.esdm.go.id/';
        dialog.showModal();
        dialogClose?.focus();
    }

    function closePreview() {
        if (dialog?.open) dialog.close();
        if (lastDialogTrigger && typeof lastDialogTrigger.focus === 'function') {
            lastDialogTrigger.focus();
        }
        lastDialogTrigger = null;
    }

    function renderSampleCameras(cameras, state) {
        if (!sampleWrap) return;
        sampleWrap.replaceChildren();

        if (state === 'EXPIRED_CACHE') {
            sampleWrap.append(
                el('div', 'Sampel kamera disembunyikan karena cache server telah kedaluwarsa (> 60 menit).', 'raksa-alert raksa-alert-warning text-sm')
            );
            return;
        }

        if (!cameras.length) {
            const empty = el('div', undefined, 'raksa-empty-state');
            empty.append(el('p', 'Belum ada sampel kamera pos pada respons server saat ini.', 'text-sm'));
            sampleWrap.append(empty);
            return;
        }

        const grid = el('div', undefined, 'raksa-fc-visual-grid');
        for (const cam of cameras) {
            if (cam.volcano_code && !knownVolcanoes.has(cam.volcano_code)) {
                knownVolcanoes.set(cam.volcano_code, cam.volcano_name || cam.volcano_code);
            }
            const staleBadge = cam.is_camera_stale
                ? `Kamera pos terakhir aktif: ${cam.captured_at} — bukan citra waktu nyata`
                : null;
            grid.append(createMediaCard({
                title: `${cam.volcano_name}${cam.volcano_code ? ` (${cam.volcano_code})` : ''}`,
                subtitle: `${cam.station} — Sensor: ${cam.sensor}`,
                imageUrl: cam.image_url,
                linkUrl: cam.image_url,
                staleBadge,
                timeText: `Tangkapan kamera: ${cam.captured_at}`,
                altText: `Tangkapan kamera pos ${cam.station} (${cam.sensor}) Gunung ${cam.volcano_name}`,
                onPreview: openPreview,
            }));
        }
        sampleWrap.append(grid);
        syncSelectOptions();
    }

    async function loadVolcanoVisuals(code) {
        if (!code || !volcanoResults || !volcanoStatus) return;
        if (!knownVolcanoes.has(code)) {
            knownVolcanoes.set(code, code);
        }
        syncSelectOptions(code);

        activeController?.abort();
        activeController = new AbortController();

        volcanoStatus.className = 'raksa-alert raksa-alert-info text-sm';
        volcanoStatus.textContent = `Memuat kamera pos dan helicorder untuk gunung (${code})...`;
        volcanoResults.replaceChildren();

        try {
            const result = await fetchVolcanoVisuals(code, activeController.signal);
            const { volcano, cameras, helicorders, meta, state } = result;
            knownVolcanoes.set(volcano.code, volcano.name);
            syncSelectOptions(volcano.code);

            volcanoStatus.className = `raksa-alert ${state === 'LIVE' ? 'raksa-alert-info' : 'raksa-alert-warning'} text-sm`;
            volcanoStatus.textContent = `${volcano.name} (${volcano.status_label}) — ${stateLabel(state)}`;

            if (state === 'EXPIRED_CACHE') {
                volcanoResults.append(
                    el('div', 'Visual gunung ini disembunyikan karena cache server telah kedaluwarsa. Muat ulang nanti atau cek MAGMA Indonesia.', 'raksa-alert raksa-alert-warning text-sm')
                );
                return;
            }

            const wrapper = el('div', undefined, 'flex flex-col gap-4');

            // Kamera Pos
            const camHeading = el('h4', `Kamera Pos (${cameras.length})`, 'text-sm font-bold');
            wrapper.append(camHeading);
            if (cameras.length) {
                const camGrid = el('div', undefined, 'raksa-fc-visual-grid');
                for (const cam of cameras) {
                    const staleBadge = cam.is_camera_stale
                        ? `Kamera pos terakhir aktif: ${cam.captured_at} — bukan citra waktu nyata`
                        : null;
                    camGrid.append(createMediaCard({
                        title: `${cam.station} — ${cam.sensor}`,
                        subtitle: `${volcano.name} (${volcano.code})`,
                        imageUrl: cam.image_url,
                        linkUrl: cam.image_url,
                        staleBadge,
                        timeText: `Tangkapan kamera: ${cam.captured_at}`,
                        altText: `Kamera ${cam.sensor} di ${cam.station} Gunung ${volcano.name}`,
                        onPreview: openPreview,
                    }));
                }
                wrapper.append(camGrid);
            } else {
                wrapper.append(el('p', 'Tidak ada kamera pos yang dilaporkan untuk gunung ini.', 'text-sm text-text-secondary'));
            }

            // Rekaman Helicorder (Seismograf)
            const heliHeading = el('h4', `Rekaman Helicorder Seismograf (${helicorders.length})`, 'text-sm font-bold');
            wrapper.append(heliHeading);
            if (helicorders.length) {
                const heliGrid = el('div', undefined, 'raksa-fc-visual-grid');
                for (const heli of helicorders) {
                    heliGrid.append(createMediaCard({
                        title: heli.station,
                        subtitle: `SCNL: ${heli.scnl}`,
                        imageUrl: heli.thumb_url,
                        linkUrl: heli.full_url,
                        staleBadge: null,
                        timeText: 'Rekaman drum seismograf PVMBG (bukan interpretasi status)',
                        altText: `Rekaman drum seismograf helicorder ${heli.station} SCNL ${heli.scnl} Gunung ${volcano.name}`,
                        onPreview: openPreview,
                    }));
                }
                wrapper.append(heliGrid);
            } else {
                wrapper.append(el('p', 'Tidak ada rekaman helicorder yang tersedia untuk gunung ini.', 'text-sm text-text-secondary'));
            }

            wrapper.append(el('p', metaText(meta), 'raksa-fc-meta-box'));
            volcanoResults.replaceChildren(wrapper);
        } catch (error) {
            if (error?.name === 'AbortError') return;
            volcanoStatus.className = 'raksa-alert raksa-alert-warning text-sm';
            volcanoStatus.textContent = `Visual gunung (${code}) tidak dapat dimuat: ${error?.message || 'gangguan server'}.`;
        }
    }

    async function loadAllVolcanoChoices(signal) {
        if (!loadChoicesBtn || !volcanoStatus) return;
        loadChoicesBtn.disabled = true;
        volcanoStatus.className = 'raksa-alert raksa-alert-info text-sm';
        volcanoStatus.textContent = 'Memuat daftar gunung api resmi...';
        try {
            const { list } = await fetchVolcanoChoices(signal);
            for (const item of list) {
                knownVolcanoes.set(item.code, item.label);
            }
            syncSelectOptions();
            volcanoStatus.textContent = list.length
                ? `Daftar gunung api dimuat (${list.length} gunung). Pilih salah satu lalu tekan Muat Visual.`
                : 'Daftar gunung api kosong dari server.';
        } catch (error) {
            if (error?.name === 'AbortError') return;
            volcanoStatus.className = 'raksa-alert raksa-alert-warning text-sm';
            volcanoStatus.textContent = 'Daftar semua gunung belum tersedia. Anda tetap dapat memilih dari gunung yang muncul di feed.';
        } finally {
            loadChoicesBtn.disabled = false;
        }
    }

    function registerVolcanoesFromFeed(items) {
        for (const item of items) {
            if (item.volcano_code && !knownVolcanoes.has(item.volcano_code)) {
                knownVolcanoes.set(item.volcano_code, `Gunung ${item.volcano_code}`);
            }
        }
        syncSelectOptions();
    }

    function bindEvents(signal) {
        volcanoForm?.addEventListener('submit', (event) => {
            event.preventDefault();
            const code = volcanoSelect?.value;
            if (!code) {
                if (volcanoStatus) {
                    volcanoStatus.className = 'raksa-alert raksa-alert-warning text-sm';
                    volcanoStatus.textContent = 'Pilih gunung api terlebih dahulu.';
                }
                volcanoSelect?.focus();
                return;
            }
            loadVolcanoVisuals(code);
        }, { signal });

        loadChoicesBtn?.addEventListener('click', () => {
            loadAllVolcanoChoices(signal);
        }, { signal });

        dialogClose?.addEventListener('click', closePreview, { signal });
        dialog?.addEventListener('cancel', (event) => {
            event.preventDefault();
            closePreview();
        }, { signal });
        dialog?.addEventListener('click', (event) => {
            if (event.target === dialog) closePreview();
        }, { signal });
    }

    return {
        bindEvents,
        renderSampleCameras,
        registerVolcanoesFromFeed,
        selectVolcano(code) {
            const section = root.querySelector('[data-fc-volcano-section]');
            section?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' });
            loadVolcanoVisuals(code);
        },
        setLoading() {
            if (!sampleWrap) return;
            const sk = el('div', undefined, 'raksa-loading-state');
            sk.append(el('span', undefined, 'raksa-skeleton w-1/2'), el('span', undefined, 'raksa-skeleton h-28 w-full'));
            sampleWrap.replaceChildren(sk);
        },
        setError() {
            if (!sampleWrap) return;
            const empty = el('div', undefined, 'raksa-empty-state');
            empty.append(el('p', 'Sampel kamera pos belum dapat dimuat dari server.', 'text-sm'));
            sampleWrap.replaceChildren(empty);
        },
        abort() {
            activeController?.abort();
            closePreview();
        },
    };
}