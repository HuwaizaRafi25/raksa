import { el } from '../dashboard/api.js';
import { QUIZ_SCENARIOS } from './scenarios.js';

const DEFAULT_SECONDS = 60;

export function createQuizController(root, speech, imageBase) {
    const mount = root.querySelector('[data-edu-quiz-root]');
    const progressEl = root.querySelector('[data-edu-quiz-progress]');

    let mode = 'intro'; // 'intro' | 'question' | 'summary'
    let index = 0;
    let score = 0;
    let secondsLeft = DEFAULT_SECONDS;
    let untimed = false;
    let paused = false;
    let answered = false;
    let chosenCode = null;
    let timedOut = false;
    let timerId = null;
    let activeSpeakBtn = null;

    function imageUrl(fileName) {
        const cleanBase = String(imageBase || '/images/education').replace(/\/+$/, '');
        return `${cleanBase}/${fileName}`;
    }

    function clearTimer() {
        if (timerId !== null) {
            clearInterval(timerId);
            timerId = null;
        }
    }

    function updateProgressText() {
        if (!progressEl) return;
        if (mode === 'intro') {
            progressEl.textContent = `${QUIZ_SCENARIOS.length} skenario edukatif`;
        } else if (mode === 'question') {
            progressEl.textContent = `Skenario ${index + 1} dari ${QUIZ_SCENARIOS.length} | Skor: ${score}`;
        } else {
            progressEl.textContent = `Selesai | Skor: ${score}/${QUIZ_SCENARIOS.length}`;
        }
    }

    function startQuestionTimer(timerTextEl) {
        clearTimer();
        if (untimed || paused || answered) return;
        timerId = setInterval(() => {
            secondsLeft -= 1;
            if (timerTextEl) {
                timerTextEl.textContent = `${Math.max(0, secondsLeft)} detik`;
            }
            if (secondsLeft <= 0) {
                clearTimer();
                answered = true;
                timedOut = true;
                chosenCode = null;
                render();
            }
        }, 1000);
    }

    function beginQuiz({ withoutTimer = false } = {}) {
        speech.stop('');
        clearTimer();
        mode = 'question';
        index = 0;
        score = 0;
        untimed = withoutTimer;
        paused = false;
        answered = false;
        chosenCode = null;
        timedOut = false;
        secondsLeft = DEFAULT_SECONDS;
        render();
    }

    function nextScenario() {
        speech.stop('');
        clearTimer();
        if (index + 1 >= QUIZ_SCENARIOS.length) {
            mode = 'summary';
            render();
            return;
        }
        index += 1;
        secondsLeft = DEFAULT_SECONDS;
        paused = false;
        answered = false;
        chosenCode = null;
        timedOut = false;
        render();
    }

    function renderIntro() {
        const wrap = el('div', undefined, 'flex flex-col gap-4');
        wrap.append(
            el('h3', 'Uji Kesiapsiagaan Keputusan dalam 60 Detik', 'text-lg font-bold'),
            el(
                'p',
                'Terdapat 5 skenario hipotetis (gempa bumi, hujan abu erupsi, lahar hujan, gerakan tanah, dan tsunami). Anda dapat berlatih memakai pengatur waktu 60 detik atau memilih Mode Tanpa Batas Waktu agar lebih nyaman dibaca.',
                'text-sm'
            )
        );

        const actions = el('div', undefined, 'flex flex-wrap gap-2');
        const startTimedBtn = el('button', 'Mulai Simulasi (60 Detik / Skenario)', 'raksa-btn raksa-btn-primary');
        startTimedBtn.type = 'button';
        startTimedBtn.addEventListener('click', () => beginQuiz({ withoutTimer: false }));

        const startUntimedBtn = el('button', 'Mulai Mode Tanpa Batas Waktu (Aksesibel)', 'raksa-btn raksa-btn-secondary');
        startUntimedBtn.type = 'button';
        startUntimedBtn.addEventListener('click', () => beginQuiz({ withoutTimer: true }));

        actions.append(startTimedBtn, startUntimedBtn);
        wrap.append(actions);
        mount.replaceChildren(wrap);
    }

    function renderQuestion() {
        const scenario = QUIZ_SCENARIOS[index];
        const wrap = el('div', undefined, 'flex flex-col gap-4');

        // Bar Waktu & Aksesibilitas
        const timerBar = el('div', undefined, 'raksa-edu-timer-bar');
        const timerLeft = el('div', undefined, 'flex items-center gap-2');
        timerLeft.append(el('span', untimed ? 'Waktu:' : 'Sisa waktu:', 'text-sm font-semibold'));
        const timerVal = el(
            'span',
            untimed ? 'Tanpa batas waktu' : `${secondsLeft} detik`,
            'raksa-edu-timer-value'
        );
        timerLeft.append(timerVal);

        const timerControls = el('div', undefined, 'flex flex-wrap gap-2');
        if (!untimed && !answered) {
            const pauseBtn = el('button', paused ? 'Lanjutkan Waktu' : 'Jeda Waktu', 'raksa-btn raksa-btn-secondary text-xs');
            pauseBtn.type = 'button';
            pauseBtn.addEventListener('click', () => {
                paused = !paused;
                if (paused) clearTimer();
                render();
            });
            timerControls.append(pauseBtn);
        }

        const toggleUntimedBtn = el(
            'button',
            untimed ? 'Aktifkan Timer 60 Detik' : 'Beralih ke Tanpa Batas Waktu',
            'raksa-btn raksa-btn-ghost text-xs'
        );
        toggleUntimedBtn.type = 'button';
        toggleUntimedBtn.addEventListener('click', () => {
            untimed = !untimed;
            paused = false;
            clearTimer();
            render();
        });
        timerControls.append(toggleUntimedBtn);

        const speakId = `quiz:${scenario.id}`;
        const speakBtn = el(
            'button',
            speech.isSpeaking() && speech.getActiveId() === speakId ? 'Hentikan Suara' : 'Bacakan Skenario',
            'raksa-btn raksa-btn-secondary text-xs'
        );
        speakBtn.type = 'button';
        speakBtn.disabled = !speech.supported;
        speakBtn.dataset.speechId = speakId;
        speakBtn.addEventListener('click', () => {
            if (speech.isSpeaking() && speech.getActiveId() === speakId) {
                speech.stop();
            } else {
                const optionsText = scenario.options.map((o) => `Pilihan ${o.code}: ${o.text}`).join(' ');
                const extra = answered ? ` Penjelasan: ${scenario.explanation}` : '';
                speech.speak(`${scenario.title}. ${scenario.situation} ${scenario.question} ${optionsText}${extra}`, speakId);
            }
        });
        activeSpeakBtn = speakBtn;
        timerControls.append(speakBtn);

        timerBar.append(timerLeft, timerControls);
        wrap.append(timerBar);

        // Konten Skenario
        const grid = el('div', undefined, 'raksa-edu-quiz-grid');

        const visualCol = el('div', undefined, 'flex flex-col gap-2');
        const img = document.createElement('img');
        img.src = imageUrl(scenario.imageFile);
        img.alt = scenario.imageAlt;
        img.loading = 'lazy';
        img.decoding = 'async';
        img.className = 'raksa-education-image';
        visualCol.append(
            img,
            el('p', 'Simulasi edukasi — bukan kejadian aktual', 'raksa-source-label')
        );

        const qaCol = el('div', undefined, 'flex flex-col gap-3');
        qaCol.append(
            el('h3', scenario.title, 'text-lg font-bold'),
            el('p', scenario.situation, 'text-sm'),
            el('p', scenario.question, 'text-sm font-semibold')
        );

        const optList = el('div', undefined, 'raksa-edu-option-list');
        for (const opt of scenario.options) {
            let extraCls = '';
            if (answered) {
                if (opt.correct) extraCls = ' is-correct';
                else if (chosenCode === opt.code) extraCls = ' is-wrong';
            }

            const btn = el('button', undefined, `raksa-edu-option-btn${extraCls}`);
            btn.type = 'button';
            btn.disabled = answered;
            btn.append(
                el('span', opt.code, 'raksa-edu-option-code'),
                el('span', opt.text)
            );
            btn.addEventListener('click', () => {
                if (answered) return;
                clearTimer();
                answered = true;
                chosenCode = opt.code;
                timedOut = false;
                if (opt.correct) score += 1;
                render();
            });
            optList.append(btn);
        }
        qaCol.append(optList);

        if (answered) {
            const picked = scenario.options.find((o) => o.code === chosenCode);
            const isCorrect = Boolean(picked?.correct);
            const feedback = el(
                'div',
                undefined,
                `raksa-alert ${isCorrect ? 'raksa-alert-info' : 'raksa-alert-warning'} flex-col`
            );
            feedback.setAttribute('role', 'status');
            feedback.setAttribute('aria-live', 'polite');

            const headline = timedOut
                ? 'Waktu 60 detik habis. Pelajari langkah penyelamatan yang benar di bawah ini.'
                : isCorrect
                    ? 'Tepat! Keputusan Anda sesuai panduan keselamatan resmi.'
                    : 'Kurang tepat. Pelajari alasan langkah yang lebih aman di bawah ini.';

            feedback.append(
                el('p', headline, 'font-bold'),
                el('p', scenario.explanation, 'text-sm'),
                el('p', `Sumber panduan: ${scenario.source}`, 'text-xs')
            );
            qaCol.append(feedback);

            const navWrap = el('div', undefined, 'flex flex-wrap gap-2');
            const nextBtn = el(
                'button',
                index + 1 >= QUIZ_SCENARIOS.length ? 'Lihat Ringkasan Hasil' : 'Lanjut ke Skenario Berikutnya',
                'raksa-btn raksa-btn-primary'
            );
            nextBtn.type = 'button';
            nextBtn.addEventListener('click', nextScenario);
            navWrap.append(nextBtn);
            qaCol.append(navWrap);
        }

        grid.append(visualCol, qaCol);
        wrap.append(grid);
        mount.replaceChildren(wrap);

        startQuestionTimer(timerVal);
    }

    function renderSummary() {
        const wrap = el('div', undefined, 'flex flex-col gap-4');
        const grid = el('div', undefined, 'raksa-edu-quiz-grid');

        const visualCol = el('div', undefined, 'flex flex-col gap-2');
        const img = document.createElement('img');
        img.src = imageUrl('edu-tas-siaga.webp');
        img.alt = 'Ilustrasi perlengkapan Tas Siaga 72 Jam untuk kesiapsiagaan keluarga';
        img.className = 'raksa-education-image';
        visualCol.append(img);

        const textCol = el('div', undefined, 'flex flex-col gap-3');
        textCol.append(
            el('h3', `Simulasi Edukasi Selesai — Skor Anda: ${score} dari ${QUIZ_SCENARIOS.length}`, 'text-lg font-bold'),
            el(
                'p',
                'Skor ini hanya untuk latihan mandiri keluarga. Langkah selanjutnya yang disarankan: lengkapi Tas Siaga 72 Jam di rumah serta catat titik kumpul dan kontak luar kota di halaman Paspor Siaga.',
                'text-sm'
            )
        );

        const actions = el('div', undefined, 'flex flex-wrap gap-2');
        const retryTimedBtn = el('button', 'Ulangi Simulasi 60 Detik', 'raksa-btn raksa-btn-primary');
        retryTimedBtn.type = 'button';
        retryTimedBtn.addEventListener('click', () => beginQuiz({ withoutTimer: false }));

        const retryUntimedBtn = el('button', 'Ulangi Tanpa Batas Waktu', 'raksa-btn raksa-btn-secondary');
        retryUntimedBtn.type = 'button';
        retryUntimedBtn.addEventListener('click', () => beginQuiz({ withoutTimer: true }));

        const passportLink = el('a', 'Buka Paspor Siaga Saku', 'raksa-btn raksa-btn-secondary');
        passportLink.href = '/paspor-siaga';

        actions.append(retryTimedBtn, retryUntimedBtn, passportLink);
        textCol.append(actions);

        grid.append(visualCol, textCol);
        wrap.append(grid);
        mount.replaceChildren(wrap);
    }

    function render() {
        if (!mount) return;
        activeSpeakBtn = null;
        updateProgressText();
        if (mode === 'intro') renderIntro();
        else if (mode === 'question') renderQuestion();
        else renderSummary();
    }

    const unsubscribe = speech.subscribe(({ speaking, activeId }) => {
        if (!activeSpeakBtn) return;
        const isThis = speaking && activeId === activeSpeakBtn.dataset.speechId;
        activeSpeakBtn.textContent = isThis ? 'Hentikan Suara' : 'Bacakan Skenario';
    });

    render();

    return {
        destroy() {
            clearTimer();
            unsubscribe();
        },
    };
}