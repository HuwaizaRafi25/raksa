export function createSpeechController(statusEl) {
    const supported = typeof window !== 'undefined'
        && 'speechSynthesis' in window
        && typeof window.SpeechSynthesisUtterance === 'function';

    let speaking = false;
    let activeId = null;
    const listeners = new Set();

    function notify() {
        for (const fn of listeners) {
            try {
                fn({ supported, speaking, activeId });
            } catch {
                // Abaikan error listener tunggal agar tidak memblokir UI.
            }
        }
    }

    function setStatus(text) {
        if (statusEl) statusEl.textContent = text;
    }

    function pickIndonesianVoice() {
        if (!supported) return null;
        const voices = window.speechSynthesis.getVoices?.() || [];
        return voices.find((v) => /^id([-_]|$)/i.test(v.lang))
            || voices.find((v) => /indonesi/i.test(v.name))
            || null;
    }

    function stop(reasonText = 'Pembacaan suara dihentikan.') {
        if (supported) {
            try {
                window.speechSynthesis.cancel();
            } catch {
                // Abaikan error cancel browser tertentu.
            }
        }
        const wasSpeaking = speaking;
        speaking = false;
        activeId = null;
        if (wasSpeaking && reasonText) setStatus(reasonText);
        notify();
    }

    function speak(text, id = 'general') {
        if (!supported) {
            setStatus('Browser ini tidak mendukung pembacaan suara otomatis. Seluruh materi tetap tersedia dalam bentuk teks.');
            notify();
            return false;
        }

        const clean = typeof text === 'string' ? text.trim() : '';
        if (!clean) return false;

        // Batalkan pembacaan sebelumnya agar tidak bertumpuk.
        try {
            window.speechSynthesis.cancel();
        } catch {
            // Lanjut membuat utterance baru.
        }

        const utterance = new window.SpeechSynthesisUtterance(clean);
        utterance.lang = 'id-ID';
        utterance.rate = 0.96;
        utterance.pitch = 1.0;

        const voice = pickIndonesianVoice();
        if (voice) utterance.voice = voice;

        speaking = true;
        activeId = id;
        setStatus('Sedang membacakan materi dalam bahasa Indonesia...');
        notify();

        utterance.onend = () => {
            if (activeId !== id) return;
            speaking = false;
            activeId = null;
            setStatus('Pembacaan suara selesai.');
            notify();
        };

        utterance.onerror = () => {
            if (activeId !== id) return;
            speaking = false;
            activeId = null;
            setStatus('Pembacaan suara tidak dapat dijalankan di perangkat ini. Silakan baca panduan teks yang tersedia.');
            notify();
        };

        try {
            window.speechSynthesis.speak(utterance);
            return true;
        } catch {
            speaking = false;
            activeId = null;
            setStatus('Pembacaan suara tidak tersedia. Gunakan tampilan teks.');
            notify();
            return false;
        }
    }

    if (!supported) {
        setStatus('Pembacaan suara tidak didukung oleh browser ini. Seluruh materi tetap dapat dibaca lengkap.');
    } else {
        setStatus('Pembacaan suara bahasa Indonesia (id-ID) siap digunakan saat tombol ditekan.');
    }

    return {
        supported,
        isSpeaking: () => speaking,
        getActiveId: () => activeId,
        speak,
        stop,
        subscribe(fn) {
            listeners.add(fn);
            fn({ supported, speaking, activeId });
            return () => listeners.delete(fn);
        },
        destroy() {
            stop('');
            listeners.clear();
        },
    };
}