import '../../css/fact-check.css';
import { fetchFactCheck } from './api.js';
import { createFeedController } from './feed.js';
import { createGalleryController } from './gallery.js';

export function startFactCheck() {
    const root = document.querySelector('[data-raksa-fact-check]');
    if (!root) return null;

    // Idempotent: cegah pemasangan event listener ganda
    if (root.dataset.raksaFactCheckMounted === '1') return null;
    root.dataset.raksaFactCheckMounted = '1';

    const lifecycle = new AbortController();
    let requestController = null;

    const refreshBtn = root.querySelector('[data-fc-refresh]');
    const gallery = createGalleryController(root);
    const feed = createFeedController(root, {
        onRetry: () => loadFactCheck(),
        onSelectVolcano: (code) => gallery.selectVolcano(code),
    });

    async function loadFactCheck() {
        requestController?.abort();
        requestController = new AbortController();
        if (refreshBtn) refreshBtn.disabled = true;

        feed.setLoading();
        gallery.setLoading();

        try {
            const result = await fetchFactCheck(requestController.signal);
            feed.setData(result);
            gallery.registerVolcanoesFromFeed(result.items);
            gallery.renderSampleCameras(result.sampleCameras, result.state);
        } catch (error) {
            if (error?.name === 'AbortError') return;
            feed.setError(error?.message);
            gallery.setError();
        } finally {
            if (refreshBtn) refreshBtn.disabled = false;
        }
    }

    feed.bindEvents(lifecycle.signal);
    gallery.bindEvents(lifecycle.signal);
    refreshBtn?.addEventListener('click', () => loadFactCheck(), { signal: lifecycle.signal });

    loadFactCheck();

    return {
        refresh: loadFactCheck,
        destroy() {
            requestController?.abort();
            gallery.abort();
            lifecycle.abort();
            delete root.dataset.raksaFactCheckMounted;
        },
    };
}