import '../../css/onboarding.css';
import { tourSteps } from './steps.js';

const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/** Tur hanya berjalan bila diminta dari menu. */
export function startOnboarding() {
    // Halaman teks seperti Privasi tidak punya yang perlu dijelaskan.
    if (!document.querySelector('main [data-onboarding]')) { document.querySelectorAll('[data-raksa-tour-trigger]').forEach(trigger => { trigger.hidden = true; }); return; }
    for (const trigger of document.querySelectorAll('[data-raksa-tour-trigger]')) trigger.addEventListener('click', async () => {
        const menu = trigger.closest('details');
        if (menu) menu.open = false;
        const [{ driver }] = await Promise.all([import('driver.js'), import('driver.js/dist/driver.css')]);
        driver({
            steps: tourSteps(), animate: !reducedMotion(), smoothScroll: !reducedMotion(), popoverClass: 'raksa-driver-popover',
            showProgress: true, progressText: '{{current}} dari {{total}}', nextBtnText: 'Lanjut', prevBtnText: 'Kembali', doneBtnText: 'Selesai',
            onDestroyed: () => menu?.querySelector('summary').focus(),
        }).drive();
    });
}
