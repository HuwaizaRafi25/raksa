import '../../css/onboarding.css';
import { getContextualTourSteps } from './steps.js';

const TOUR_PREF_KEY = 'raksa.ui.onboarding.v1';
let mounted = false;
let activeDriver = null;
let lifecycleController = null;
let driverModulePromise = null;

function prefersReducedMotion() {
    return typeof window !== 'undefined'
        && typeof window.matchMedia === 'function'
        && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function recordTourInteraction() {
    try {
        localStorage.setItem(TOUR_PREF_KEY, JSON.stringify({ seen: true }));
    } catch {
        // Penyimpanan browser dapat diblokir; abaikan dengan aman.
    }
}

async function loadDriverLibrary() {
    if (!driverModulePromise) {
        driverModulePromise = Promise.all([
            import('driver.js'),
            import('driver.js/dist/driver.css'),
        ]).then(([mod]) => mod.driver);
    }
    return driverModulePromise;
}

async function launchTour(triggerEl) {
    const returnFocusTo = triggerEl instanceof HTMLElement ? triggerEl : document.activeElement;

    if (activeDriver) {
        try {
            activeDriver.destroy();
        } catch {
            // Abaikan error pembersihan instance lama.
        }
        activeDriver = null;
    }

    const steps = getContextualTourSteps();
    if (!steps.length) return;

    let createDriver;
    try {
        createDriver = await loadDriverLibrary();
    } catch {
        // Fallback aman jika paket driver.js belum terpasang saat pengujian lokal.
        if (returnFocusTo && typeof returnFocusTo.focus === 'function') {
            returnFocusTo.focus();
        }
        return;
    }

    const instance = createDriver({
        animate: !prefersReducedMotion(),
        smoothScroll: !prefersReducedMotion(),
        allowClose: true,
        allowKeyboardControl: true,
        showProgress: true,
        progressText: 'Langkah {{current}} dari {{total}}',
        nextBtnText: 'Lanjut',
        prevBtnText: 'Kembali',
        doneBtnText: 'Selesai',
        popoverClass: 'raksa-driver-popover',
        steps,
        onDestroyed: () => {
            recordTourInteraction();
            if (activeDriver === instance) {
                activeDriver = null;
            }
            if (returnFocusTo && typeof returnFocusTo.focus === 'function') {
                returnFocusTo.focus();
            }
        },
    });

    activeDriver = instance;
    instance.drive();
}

export function startOnboarding() {
    const triggers = Array.from(document.querySelectorAll('[data-raksa-tour-trigger]'));
    if (!triggers.length) return null;

    // Idempotent: cegah pemasangan listener ganda
    if (mounted) return null;
    mounted = true;

    lifecycleController = new AbortController();
    const { signal } = lifecycleController;

    for (const btn of triggers) {
        btn.addEventListener('click', (event) => {
            event.preventDefault();
            launchTour(event.currentTarget);
        }, { signal });
    }

    return {
        open: (triggerEl = triggers[0]) => launchTour(triggerEl),
        destroy() {
            if (activeDriver) {
                try {
                    activeDriver.destroy();
                } catch {
                    // Abaikan error pembersihan.
                }
                activeDriver = null;
            }
            lifecycleController?.abort();
            lifecycleController = null;
            mounted = false;
        },
    };
}