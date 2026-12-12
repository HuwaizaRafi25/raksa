import { el, metaText, renderMeta } from '../dashboard/api.js';
import { officialLabel } from './api.js';

function createStatusBadge(item) {
    if (item.is_hoax === true) {
        return el('span', 'Klarifikasi Hoaks Resmi PVMBG', 'raksa-fc-badge raksa-fc-badge-hoax');
    }
    if (item.is_hoax === false) {
        return el('span', 'Siaran Pers / Laporan Khusus PVMBG', 'raksa-fc-badge raksa-fc-badge-release');
    }
    return el('span', 'Status Klarifikasi Tidak Tercantum', 'raksa-fc-badge raksa-fc-badge-unknown');
}

function createSkeletonList(count = 3) {
    const wrap = el('div', undefined, 'raksa-fc-feed-list');
    wrap.setAttribute('aria-busy', 'true');
    for (let i = 0; i < count; i += 1) {
        const card = el('div', undefined, 'raksa-loading-state');
        const line1 = el('span', undefined, 'raksa-skeleton w-40');
        const line2 = el('span', undefined, 'raksa-skeleton w-full');
        const line3 = el('span', undefined, 'raksa-skeleton w-3/4');
        card.append(line1, line2, line3);
        wrap.append(card);
    }
    return wrap;
}

function createFeedCard(item, onSelectVolcano) {
    const article = el(
        'article',
        undefined,
        `raksa-fc-item${item.is_hoax === true ? ' raksa-fc-item-hoax' : ''}`
    );

    const topMeta = el('div', undefined, 'raksa-fc-item-meta');
    topMeta.append(createStatusBadge(item));

    if (item.letter_number) {
        topMeta.append(el('span', `No. ${item.letter_number}`, 'raksa-mono text-xs'));
    }
    topMeta.append(el('span', `Publikasi resmi: ${item.official_published_at}`, 'raksa-mono text-xs'));

    const heading = el('h3', item.title, 'text-base font-bold');

    const bodyGrid = el(
        'div',
        undefined,
        `raksa-fc-item-grid${item.thumbnail_url ? ' has-thumb' : ''}`
    );

    if (item.thumbnail_url) {
        const img = document.createElement('img');
        img.src = item.thumbnail_url;
        img.alt = `Ilustrasi rilis resmi: ${item.title}`;
        img.loading = 'lazy';
        img.decoding = 'async';
        img.className = 'raksa-fc-thumb';
        img.addEventListener('error', () => {
            img.remove();
            bodyGrid.classList.remove('has-thumb');
        }, { once: true });
        bodyGrid.append(img);
    }

    const textCol = el('div', undefined, 'flex flex-col gap-2 min-w-0');
    textCol.append(
        el(
            'p',
            item.summary_plain || 'Ringkasan teks tidak tersedia dalam respons. Rujuk dokumen resmi PVMBG.',
            'text-sm'
        )
    );

    if (item.tags.length) {
        const tagsWrap = el('div', undefined, 'raksa-fc-tags');
        for (const tag of item.tags) {
            tagsWrap.append(el('span', tag, 'raksa-fc-tag'));
        }
        textCol.append(tagsWrap);
    }

    bodyGrid.append(textCol);

    const actions = el('div', undefined, 'raksa-fc-actions');

    if (item.detail_url) {
        const link = el('a', 'Buka Rilis Resmi PVMBG', 'raksa-btn raksa-btn-secondary text-sm');
        link.href = item.detail_url;
        link.target = '_blank';
        link.rel = 'noopener noreferrer';
        actions.append(link);
    }

    if (item.volcano_code && typeof onSelectVolcano === 'function') {
        const camBtn = el(
            'button',
            `Periksa Visual Gunung (${item.volcano_code})`,
            'raksa-btn raksa-btn-ghost text-sm'
        );
        camBtn.type = 'button';
        camBtn.addEventListener('click', () => onSelectVolcano(item.volcano_code));
        actions.append(camBtn);
    }

    const source = el('p', officialLabel, 'raksa-source-label');

    article.append(topMeta, heading, bodyGrid, actions, source);
    return article;
}

export function createFeedController(root, { onRetry, onSelectVolcano }) {
    const banner = root.querySelector('[data-fc-freshness]');
    const metaEl = root.querySelector('[data-fc-meta]');
    const listEl = root.querySelector('[data-fc-list]');
    const countEl = root.querySelector('[data-fc-count]');
    const searchInput = root.querySelector('[data-fc-search]');
    const filterButtons = Array.from(root.querySelectorAll('[data-fc-filter]'));

    let allItems = [];
    let currentFilter = 'all';
    let currentQuery = '';
    let currentState = 'UNAVAILABLE';

    function renderVisibleList() {
        if (!listEl) return;
        listEl.replaceChildren();

        if (currentState === 'EXPIRED_CACHE') {
            const box = el('div', undefined, 'raksa-alert raksa-alert-warning flex-col');
            box.append(
                el('p', 'Data cache klarifikasi telah kedaluwarsa (> 60 menit) sehingga disembunyikan agar tidak dianggap kabar terkini.', 'font-semibold'),
                el('p', 'Rujuk langsung portal resmi MAGMA Indonesia atau muat ulang saat sambungan tersedia.', 'text-sm')
            );
            const actions = el('div', undefined, 'flex flex-wrap gap-2 mt-2');
            const retryBtn = el('button', 'Muat Ulang Feed', 'raksa-btn raksa-btn-primary text-sm');
            retryBtn.type = 'button';
            retryBtn.addEventListener('click', onRetry);
            const magmaLink = el('a', 'Buka MAGMA Indonesia', 'raksa-btn raksa-btn-secondary text-sm');
            magmaLink.href = 'https://magma.esdm.go.id/';
            magmaLink.target = '_blank';
            magmaLink.rel = 'noopener noreferrer';
            actions.append(retryBtn, magmaLink);
            box.append(actions);
            listEl.append(box);
            if (countEl) countEl.textContent = 'Data kedaluwarsa disembunyikan';
            return;
        }

        const q = currentQuery.trim().toLowerCase();
        const filtered = allItems.filter((item) => {
            if (currentFilter === 'hoax' && item.is_hoax !== true) return false;
            if (currentFilter === 'release' && item.is_hoax !== false) return false;
            if (!q) return true;
            const haystack = [
                item.title,
                item.letter_number,
                item.volcano_code || '',
                item.summary_plain,
                item.tags.join(' '),
            ].join(' ').toLowerCase();
            return haystack.includes(q);
        });

        if (countEl) {
            countEl.textContent = `Menampilkan ${filtered.length} dari ${allItems.length} rilis resmi`;
        }

        if (!filtered.length) {
            const empty = el('div', undefined, 'raksa-empty-state');
            empty.append(
                el(
                    'p',
                    allItems.length
                        ? 'Tidak ada rilis resmi yang cocok dengan filter atau kata kunci pencarian.'
                        : 'Belum ada rilis klarifikasi yang dikembalikan dari server.',
                    'text-sm'
                )
            );
            if (allItems.length) {
                const resetBtn = el('button', 'Reset Filter', 'raksa-btn raksa-btn-secondary text-sm');
                resetBtn.type = 'button';
                resetBtn.addEventListener('click', () => {
                    currentFilter = 'all';
                    currentQuery = '';
                    if (searchInput) searchInput.value = '';
                    syncFilterButtons();
                    renderVisibleList();
                });
                empty.append(resetBtn);
            }
            listEl.append(empty);
            return;
        }

        const wrap = el('div', undefined, 'raksa-fc-feed-list');
        for (const item of filtered) {
            wrap.append(createFeedCard(item, onSelectVolcano));
        }
        listEl.append(wrap);
    }

    function syncFilterButtons() {
        for (const btn of filterButtons) {
            const val = btn.dataset.fcFilter || 'all';
            btn.setAttribute('aria-pressed', String(val === currentFilter));
        }
    }

    function bindEvents(signal) {
        for (const btn of filterButtons) {
            btn.addEventListener('click', () => {
                currentFilter = btn.dataset.fcFilter || 'all';
                syncFilterButtons();
                renderVisibleList();
            }, { signal });
        }

        if (searchInput) {
            searchInput.addEventListener('input', () => {
                currentQuery = searchInput.value;
                renderVisibleList();
            }, { signal });
        }
    }

    return {
        bindEvents,
        setLoading() {
            if (banner) {
                banner.dataset.state = 'UNAVAILABLE';
                banner.className = 'raksa-alert raksa-alert-info text-sm';
                banner.textContent = 'Memuat feed klarifikasi resmi PVMBG...';
            }
            if (listEl) {
                listEl.replaceChildren(createSkeletonList(3));
            }
            if (countEl) countEl.textContent = 'Memuat...';
        },
        setData({ items, meta, state }) {
            allItems = items;
            currentState = state;
            if (banner) renderMeta(banner, meta, state);
            if (metaEl) metaEl.textContent = metaText(meta);
            syncFilterButtons();
            renderVisibleList();
        },
        setError(message) {
            allItems = [];
            currentState = 'UNAVAILABLE';
            if (banner) {
                renderMeta(banner, null, 'UNAVAILABLE');
                banner.textContent = `Feed klarifikasi tidak dapat dimuat (${message || 'gangguan sambungan'}).`;
            }
            if (metaEl) metaEl.textContent = metaText(null);
            if (countEl) countEl.textContent = 'Data belum tersedia';
            if (listEl) {
                const err = el('div', undefined, 'raksa-empty-state');
                err.append(
                    el('p', 'Feed klarifikasi PVMBG belum dapat dihubungi dari server RAKSA.', 'font-semibold'),
                    el('p', 'Periksa langsung informasi resmi pada laman MAGMA Indonesia.', 'text-sm')
                );
                const actions = el('div', undefined, 'flex flex-wrap justify-center gap-2');
                const retryBtn = el('button', 'Coba Lagi', 'raksa-btn raksa-btn-primary text-sm');
                retryBtn.type = 'button';
                retryBtn.addEventListener('click', onRetry);
                const magmaLink = el('a', 'Buka MAGMA Indonesia', 'raksa-btn raksa-btn-secondary text-sm');
                magmaLink.href = 'https://magma.esdm.go.id/';
                magmaLink.target = '_blank';
                magmaLink.rel = 'noopener noreferrer';
                actions.append(retryBtn, magmaLink);
                err.append(actions);
                listEl.replaceChildren(err);
            }
        },
    };
}