import './bootstrap';
import Alpine from 'alpinejs';
import { startSummary } from './dashboard/summary.js';
import { startLocation } from './dashboard/location.js';
import { startExpert } from './dashboard/expert.js';

// STEP 02.4 — Preferensi UI saja; data keluarga tetap untuk IndexedDB pada Phase 05.
const STORAGE_KEY = 'raksa.ui.preferences.v1';
const DEFAULTS = Object.freeze({ theme: 'light', mode: 'warga', contrast: 'normal' });
const ALLOWED = Object.freeze({
    theme: ['light', 'dark'],
    mode: ['warga', 'pakar'],
    contrast: ['normal', 'high'],
});

function normalizePreferences(value) {
    if (!value || typeof value !== 'object' || Array.isArray(value)) return { ...DEFAULTS };
    return {
        theme: ALLOWED.theme.includes(value.theme) ? value.theme : DEFAULTS.theme,
        mode: ALLOWED.mode.includes(value.mode) ? value.mode : DEFAULTS.mode,
        contrast: ALLOWED.contrast.includes(value.contrast) ? value.contrast : DEFAULTS.contrast,
    };
}

function readPreferences() {
    try {
        return normalizePreferences(JSON.parse(localStorage.getItem(STORAGE_KEY) ?? 'null'));
    } catch {
        return { ...DEFAULTS };
    }
}

function applyPreferences(value) {
    const { theme, mode, contrast } = normalizePreferences(value);
    Object.assign(document.documentElement.dataset, { theme, mode, contrast });
}

function savePreferences(value) {
    try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(normalizePreferences(value)));
    } catch {
        // Penyimpanan dapat diblokir browser. Preferensi sesi tetap berfungsi.
    }
}

function updatePreference(store, key, value) {
    if (!ALLOWED[key].includes(value)) return;
    store[key] = value;
    applyPreferences(store);
    savePreferences(store);
}

Alpine.store('raksa', {
    ...readPreferences(),
    setTheme(theme) { updatePreference(this, 'theme', theme); },
    toggleTheme() { this.setTheme(this.theme === 'dark' ? 'light' : 'dark'); },
    setMode(mode) { updatePreference(this, 'mode', mode); },
    setContrast(contrast) { updatePreference(this, 'contrast', contrast); },
    toggleContrast() { this.setContrast(this.contrast === 'high' ? 'normal' : 'high'); },
    resetPreferences() {
        Object.assign(this, DEFAULTS);
        applyPreferences(this);
        savePreferences(this);
    },
});

// Terapkan tema sebelum Alpine membuka elemen x-cloak.
applyPreferences(Alpine.store('raksa'));
window.Alpine = Alpine;
Alpine.start();

// Ukur konten header, bukan tinggi header yang telah dipengaruhi oleh min-height.
// Ini mencegah ukuran header terkunci ketika layar kembali melebar.
function initializeHeaderMeasurement() {
    const root = document.documentElement;
    const header = document.querySelector('.raksa-header');
    const content = header?.querySelector('[data-raksa-header-content]');
    if (!header || !content) return;

    const measure = () => {
        const style = getComputedStyle(header);
        const extra = ['borderTopWidth', 'borderBottomWidth', 'paddingTop', 'paddingBottom']
            .reduce((sum, name) => sum + (parseFloat(style[name]) || 0), 0);
        const minimum = 4.5 * (parseFloat(getComputedStyle(root).fontSize) || 16);
        const height = Math.ceil(Math.max(minimum, content.getBoundingClientRect().height + extra));
        const value = `${height}px`;
        if (root.style.getPropertyValue('--raksa-header-height') !== value) {
            root.style.setProperty('--raksa-header-height', value);
        }
    };

    measure();
    if ('ResizeObserver' in window) {
        const observer = new ResizeObserver(measure);
        observer.observe(content);
    } else {
        window.addEventListener('resize', measure, { passive: true });
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeHeaderMeasurement, { once: true });
} else {
    initializeHeaderMeasurement();
}

startSummary();
startLocation();
startExpert();

// Muat MapLibre hanya pada halaman yang memiliki peta.
if (document.getElementById('raksa-map')) {
    import('./maps/index.js').then(({ startMap }) => startMap()).catch(() => {
        const status = document.getElementById('raksa-map-status');
        if (status) status.textContent = 'Peta gagal dimuat. Muat ulang halaman atau buka sumber resmi.';
    });
}

// Phase 05 — lazy-load Paspor Siaga hanya pada halaman yang bersangkutan.
if (document.querySelector('[data-raksa-passport]')) {
    import('./passport/index.js')
        .then(({ startPassport }) => startPassport())
        .catch(() => {
            const status = document.querySelector('[data-passport-status]');
            if (status) status.textContent = 'Modul Paspor Siaga gagal dimuat. Muat ulang saat online.';
        });
}

// Phase 06 — lazy-load Pusat Edukasi.
if (document.querySelector('[data-raksa-education]')) {
    import('./education/index.js')
        .then(({ startEducation }) => startEducation())
        .catch((error) => {
            console.error('[RAKSA] Edukasi gagal dimuat:', error);

            const status = document.querySelector('[data-edu-speech-status]');
            if (status) {
                status.textContent =
                    'Modul Edukasi gagal dimuat. Muat ulang halaman saat online.';
            }
        });
}

// Phase 07 — contextual onboarding.
if (document.querySelector('[data-raksa-tour-trigger]')) {
    import('./onboarding/index.js')
        .then(({ startOnboarding }) => startOnboarding())
        .catch((error) => {
            console.error('[RAKSA] Onboarding gagal dimuat:', error);
        });
}


// Phase 06 — lazy-load Ruang Cek Fakta.
if (document.querySelector('[data-raksa-fact-check]')) {
    import('./fact-check/index.js')
        .then(({ startFactCheck }) => startFactCheck())
        .catch((error) => {
            console.error('[RAKSA] Cek Fakta gagal dimuat:', error);

            const status = document.querySelector('[data-fc-freshness]');
            if (status) {
                status.textContent =
                    'Modul Cek Fakta gagal dimuat. Muat ulang halaman saat online.';
            }
        });
}
