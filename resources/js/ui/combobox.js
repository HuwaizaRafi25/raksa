import { el } from '../dashboard/api.js';

const plain = text => text.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
let serial = 0;

/**
 * Daftar pilihan yang bisa diketik. <select> aslinya tetap ada dan tetap menyimpan nilai,
 * jadi formulir dan kode lain tidak perlu tahu, dan halaman tetap berfungsi tanpa JavaScript.
 */
export function enhance(select) {
    if (select.dataset.ready) return;
    select.dataset.ready = 'true';
    const id = `kotak-${++serial}`, root = el('div', undefined, 'combo'), button = el('button', undefined, 'raksa-select combo-button'), value = el('span'), panel = el('div', undefined, 'combo-panel'), input = el('input', undefined, 'raksa-input'), list = el('ul'), none = el('p', 'Tidak ada yang cocok.', 'combo-empty');
    const label = select.labels[0];
    button.type = 'button'; button.id = `${id}-tombol`; button.setAttribute('aria-haspopup', 'listbox'); button.setAttribute('aria-expanded', 'false'); button.append(value);
    if (label) { label.id ||= `${id}-label`; label.htmlFor = button.id; button.setAttribute('aria-labelledby', `${label.id} ${button.id}`); }
    input.type = 'search'; input.placeholder = select.dataset.combobox || 'Ketik untuk mencari'; input.autocomplete = 'off'; input.setAttribute('role', 'combobox'); input.setAttribute('aria-expanded', 'true'); input.setAttribute('aria-controls', id); input.setAttribute('aria-autocomplete', 'list'); input.setAttribute('aria-label', label?.textContent.trim() || 'Cari pilihan');
    list.id = id; list.setAttribute('role', 'listbox'); panel.hidden = true; none.hidden = true;
    panel.append(input, list, none); root.append(button, panel);
    select.after(root); root.prepend(select); select.classList.add('raksa-sr-only'); select.tabIndex = -1; select.setAttribute('aria-hidden', 'true');

    let rows = [], active = -1;
    const sync = () => { value.textContent = select.selectedOptions[0]?.textContent ?? 'Pilih'; };
    const mark = index => {
        rows[active]?.setAttribute('data-active', 'false'); active = index;
        const row = rows[index];
        if (!row) { input.removeAttribute('aria-activedescendant'); return; }
        row.setAttribute('data-active', 'true'); input.setAttribute('aria-activedescendant', row.id); row.scrollIntoView({ block: 'nearest' });
    };
    function fill() {
        const query = plain(input.value.trim()), nodes = []; rows = []; let group = null;
        for (const option of select.options) {
            if (option.hidden || option.disabled || (query && !plain(`${option.textContent} ${option.dataset.search ?? ''}`).includes(query))) continue;
            const heading = option.parentElement.label ?? null;
            if (heading !== group) { group = heading; if (heading) { const title = el('li', heading, 'combo-group'); title.setAttribute('role', 'presentation'); nodes.push(title); } }
            const row = el('li', option.textContent, 'combo-option'); row.id = `${id}-${option.index}`; row.setAttribute('role', 'option'); row.setAttribute('aria-selected', String(option.selected));
            row.addEventListener('pointerdown', event => event.preventDefault()); row.addEventListener('click', () => choose(option));
            rows.push(row); row.option = option; nodes.push(row);
        }
        list.replaceChildren(...nodes); none.hidden = rows.length > 0; active = -1;
        mark(query ? 0 : Math.max(0, rows.findIndex(row => row.option.selected)));
    }
    function open() { if (!panel.hidden) return; panel.hidden = false; button.setAttribute('aria-expanded', 'true'); input.value = ''; fill(); input.focus(); panel.scrollIntoView({ block: 'nearest' }); }
    function close(focus = false) { if (panel.hidden) return; panel.hidden = true; button.setAttribute('aria-expanded', 'false'); if (focus) button.focus(); }
    function choose(option) { const changed = select.selectedIndex !== option.index; select.selectedIndex = option.index; sync(); close(true); if (changed) select.dispatchEvent(new Event('change', { bubbles: true })); }

    button.addEventListener('click', () => (panel.hidden ? open() : close(true)));
    button.addEventListener('keydown', event => { if (event.key === 'ArrowDown' || event.key === 'ArrowUp') { event.preventDefault(); open(); } else if (event.key.length === 1 && /\S/.test(event.key) && !event.ctrlKey && !event.metaKey) { event.preventDefault(); open(); input.value = event.key; fill(); } });
    input.addEventListener('input', fill);
    input.addEventListener('keydown', event => {
        const step = { ArrowDown: 1, ArrowUp: -1 }[event.key];
        if (step && rows.length) { event.preventDefault(); mark((active + step + rows.length) % rows.length); }
        if (event.key === 'Enter') { event.preventDefault(); if (rows[active]) choose(rows[active].option); }
        if (event.key === 'Escape') { event.stopPropagation(); close(true); }
    });
    root.addEventListener('focusout', event => { if (!root.contains(event.relatedTarget)) close(); });
    select.addEventListener('change', sync); select.addEventListener('segarkan', sync);
    new MutationObserver(sync).observe(select, { childList: true, subtree: true });
    sync();
}
export const enhanceAll = (root = document) => root.querySelectorAll('select[data-combobox]').forEach(enhance);
