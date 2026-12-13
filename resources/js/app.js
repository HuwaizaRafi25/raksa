import './bootstrap';
import Alpine from 'alpinejs';
import { enhanceAll } from './ui/combobox.js';
import { mountFinder } from './ui/finder.js';
import { mountChat } from './ui/chat.js';

// Pilihan tampilan saja. Data keluarga disimpan terpisah di perangkat (IndexedDB).
const STORAGE_KEY = 'raksa.ui.preferences.v2';
const CHOICES = Object.freeze({ theme: ['light', 'dark'], contrast: ['normal', 'high'], text: ['normal', 'large'] });

function readPreferences() {
    let saved = {};
    try { saved = JSON.parse(localStorage.getItem(STORAGE_KEY) ?? '{}') ?? {}; } catch { /* Penyimpanan diblokir: pakai bawaan. */ }
    return Object.fromEntries(Object.entries(CHOICES).map(([key, values]) => [key, values.includes(saved[key]) ? saved[key] : values[0]]));
}

Alpine.store('raksa', {
    ...readPreferences(),
    toggle(key) {
        const [off, on] = CHOICES[key];
        this[key] = this[key] === on ? off : on;
        const chosen = Object.fromEntries(Object.keys(CHOICES).map(name => [name, this[name]]));
        Object.assign(document.documentElement.dataset, chosen);
        try { localStorage.setItem(STORAGE_KEY, JSON.stringify(chosen)); } catch { /* Tetap berlaku untuk halaman ini. */ }
    },
});
Object.assign(document.documentElement.dataset, readPreferences());
window.Alpine = Alpine;
Alpine.start();

// Tinggi kepala halaman dipakai oleh peta dan elemen lengket.
const header = document.querySelector('.raksa-header');
if (header) new ResizeObserver(() => document.documentElement.style.setProperty('--raksa-header-height', `${header.offsetHeight}px`)).observe(header);

// Saringan nama dan tingkat di daftar gunung api; kotak yang sama dipakai kamus istilah.
const filterInput = document.querySelector('[data-filter-list]'), levelFilter = document.querySelector('[data-level-filter]');
const applyFilter = () => {
    const query = filterInput.value.trim().toLowerCase(), items = [...document.querySelectorAll(filterInput.dataset.filterList)];
    const level = levelFilter?.querySelector('[aria-pressed="true"]').dataset.level ?? '';
    items.forEach(item => { item.hidden = !item.dataset.search.includes(query) || (level !== '' && item.closest('.level-section')?.dataset.level !== level); });
    document.querySelectorAll('.level-section').forEach(section => { section.hidden = !section.querySelector('[data-search]:not([hidden])'); });
    document.querySelector('[data-filter-empty]').hidden = items.some(item => !item.hidden);
};
filterInput?.addEventListener('input', applyFilter);
levelFilter?.addEventListener('click', ({ target }) => {
    const chosen = target.closest('[data-level]');
    if (!chosen) return;
    levelFilter.querySelectorAll('[data-level]').forEach(chip => chip.setAttribute('aria-pressed', String(chip === chosen)));
    applyFilter();
});

enhanceAll();
mountFinder(document.querySelector('[data-finder]'), mountChat(document.querySelector('[data-chat]')));
// Di ponsel, tab yang sedang dibuka digeser ke tengah.
document.querySelector('.subnav-wide [aria-current]')?.scrollIntoView({ block: 'nearest', inline: 'center' });

// Setiap halaman hanya mengunduh modulnya sendiri.
const MODULES = [
    ['[data-raksa-home]', () => import('./home/index.js'), (m, node) => m.startHome(node), '[data-now-title]', 'Peta gagal dimuat. Muat ulang halaman, atau buka menu Laporan.'],
    ['[data-raksa-simulation]', () => import('./simulation/index.js'), (m, node) => m.startSimulation(node), '[data-sim-status]', 'Simulasi gagal dimuat. Muat ulang halaman saat daring.'],
    ['[data-mini-map]', () => import('./maps/mini.js'), m => m.mountMiniMaps()],
    ['[data-volcano-cameras]', () => import('./volcano/cameras.js'), (m, node) => m.mountCameras(node)],
    ['[data-raksa-passport]', () => import('./passport/index.js'), (m, node) => m.startPassport(node), '[data-passport-status]', 'Siaga keluarga gagal dimuat. Muat ulang saat daring.'],
    ['[data-raksa-education]', () => import('./education/index.js'), (m, node) => m.startEducation(node), '[data-edu-quiz-root]', 'Latihan gagal dimuat. Muat ulang halaman saat ada internet.'],
    ['[data-raksa-tour-trigger]', () => import('./onboarding/index.js'), m => m.startOnboarding()],
];

for (const [selector, load, start, statusSelector, message] of MODULES) {
    const node = document.querySelector(selector);
    if (!node) continue;
    load().then(module => start(module, node)).catch(error => {
        console.error('[RAKSA] Modul gagal dimuat:', error);
        const status = statusSelector && document.querySelector(statusSelector);
        if (status) { status.textContent = message; status.hidden = false; }
    });
}
