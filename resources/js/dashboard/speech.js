// Membacakan teks untuk warga yang tidak bisa atau tidak sempat membaca. Satu suara pada satu waktu.
export const canSpeak = 'speechSynthesis' in window && 'SpeechSynthesisUtterance' in window;

let stopCurrent = null;

/** Tombol yang membacakan `getText()`; tekan lagi untuk berhenti. Tombol disembunyikan bila perangkat tidak bisa. */
export function speakButton(button, getText) {
    button.hidden = !canSpeak;
    if (!canSpeak) return;
    const label = button.textContent;
    button.addEventListener('click', () => {
        const wasMine = button.dataset.speaking === '1';
        stopCurrent?.();
        if (wasMine) return;
        const speech = new SpeechSynthesisUtterance(getText());
        speech.lang = 'id-ID';
        speech.voice = speechSynthesis.getVoices().find(voice => /^id\b/i.test(voice.lang)) ?? null;
        const done = () => { button.textContent = label; delete button.dataset.speaking; if (stopCurrent === stop) stopCurrent = null; };
        const stop = () => { speechSynthesis.cancel(); done(); };
        speech.onend = speech.onerror = done;
        stopCurrent = stop;
        button.dataset.speaking = '1';
        button.textContent = 'Berhenti membaca';
        speechSynthesis.speak(speech);
    });
}

window.addEventListener('pagehide', () => stopCurrent?.());
