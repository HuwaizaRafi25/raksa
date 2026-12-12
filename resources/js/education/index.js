import '../../css/education.css';
import { createSpeechController } from './speech.js';
import { createGlossaryController } from './glossary.js';
import { createQuizController } from './quiz.js';

export function startEducation() {
    const root = document.querySelector('[data-raksa-education]');
    if (!root) return null;

    // Idempotent: cegah pemasangan listener ganda
    if (root.dataset.raksaEducationMounted === '1') return null;
    root.dataset.raksaEducationMounted = '1';

    const lifecycle = new AbortController();
    const speechStatusEl = root.querySelector('[data-edu-speech-status]');
    const speechStopBtn = root.querySelector('[data-edu-speech-stop]');
    const guideSpeakButtons = Array.from(root.querySelectorAll('[data-edu-speak-guide]'));
    const imageBase = root.dataset.eduImageBase || '/images/education';

    const speech = createSpeechController(speechStatusEl);
    const glossary = createGlossaryController(root, speech);
    const quiz = createQuizController(root, speech, imageBase);

    glossary.bindEvents(lifecycle.signal);

    speechStopBtn?.addEventListener('click', () => {
        speech.stop();
    }, { signal: lifecycle.signal });

    for (const btn of guideSpeakButtons) {
        const guideId = `guide:${btn.dataset.eduSpeakGuide || ''}`;
        btn.disabled = !speech.supported;
        btn.addEventListener('click', () => {
            if (speech.isSpeaking() && speech.getActiveId() === guideId) {
                speech.stop();
            } else {
                speech.speak(btn.dataset.eduSpeakText || '', guideId);
            }
        }, { signal: lifecycle.signal });
    }

    const unsubscribeSpeech = speech.subscribe(({ supported, speaking, activeId }) => {
        if (speechStopBtn) speechStopBtn.disabled = !supported || !speaking;
        for (const btn of guideSpeakButtons) {
            const guideId = `guide:${btn.dataset.eduSpeakGuide || ''}`;
            const labelSpan = btn.querySelector('span');
            if (labelSpan) {
                labelSpan.textContent = speaking && activeId === guideId
                    ? 'Hentikan Suara'
                    : 'Bacakan Panduan';
            }
        }
    });

    window.addEventListener('pagehide', () => speech.stop(''), { signal: lifecycle.signal });

    return {
        destroy() {
            unsubscribeSpeech();
            glossary.destroy();
            quiz.destroy();
            speech.destroy();
            lifecycle.abort();
            delete root.dataset.raksaEducationMounted;
        },
    };
}