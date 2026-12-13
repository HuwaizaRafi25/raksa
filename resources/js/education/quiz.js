import { el } from '../dashboard/api.js';
import { speakButton } from '../dashboard/speech.js';
import { QUIZ_SCENARIOS } from './scenarios.js';

const SECONDS = 60;

function action(text, style, onClick) {
    const node = el('button', text, `raksa-btn raksa-btn-${style}`);
    node.type = 'button';
    node.addEventListener('click', onClick);
    return node;
}

/** Latihan keputusan. Waktu hanya berjalan bila pengguna memilihnya. */
export function mountQuiz(root, imageBase) {
    let index = 0, score = 0, timed = false, timer = null;

    const show = (...nodes) => { root.replaceChildren(...nodes); };
    const buttons = (...nodes) => { const row = el('div', undefined, 'guide-more'); row.append(...nodes); return row; };
    const begin = withTimer => { index = 0; score = 0; timed = withTimer; question(); };

    function intro() {
        show(
            el('p', 'Semua keadaan di sini hanya latihan, bukan kejadian nyata.'),
            buttons(action('Mulai dengan waktu 60 detik', 'primary', () => begin(true)), action('Mulai tanpa batas waktu', 'secondary', () => begin(false))),
        );
    }

    function question() {
        const scenario = QUIZ_SCENARIOS[index], box = el('div', undefined, 'quiz'), side = el('div'), image = el('img');
        image.src = `${imageBase}/${scenario.imageFile}`; image.alt = scenario.imageAlt; image.width = 640; image.height = 427;
        const clock = el('p', timed ? `Sisa ${SECONDS} detik` : '', 'quiz-clock'), answer = el('div');
        const options = el('div', undefined, 'quiz-options');
        const title = el('h3', scenario.title); title.tabIndex = -1;

        const reveal = picked => {
            clearInterval(timer); clock.textContent = '';
            if (picked?.correct) score += 1;
            [...options.children].forEach((node, i) => {
                const option = scenario.options[i]; node.disabled = true;
                if (option.correct) node.dataset.result = 'right'; else if (option === picked) node.dataset.result = 'wrong';
            });
            const verdict = el('div', undefined, 'verdict'); verdict.dataset.tone = picked?.correct ? 'clear' : 'alert'; verdict.setAttribute('role', 'status');
            verdict.append(el('h3', !picked ? 'Waktu habis. Yang benar:' : picked.correct ? 'Tepat.' : 'Belum tepat. Yang lebih aman:'), el('p', scenario.explanation), el('p', scenario.source, 'raksa-source-label mt-2'));
            const last = index + 1 === QUIZ_SCENARIOS.length;
            answer.append(verdict, action(last ? 'Lihat hasil' : 'Lanjut', 'primary', () => { index += 1; last ? summary() : question(); }));
        };

        for (const option of scenario.options) {
            const node = el('button', option.text); node.type = 'button';
            node.addEventListener('click', () => reveal(option)); options.append(node);
        }
        const listen = el('button', 'Dengarkan', 'raksa-btn raksa-btn-secondary'); listen.type = 'button';
        speakButton(listen, () => [scenario.title, scenario.situation, scenario.question, ...scenario.options.map((option, i) => `Pilihan ${i + 1}: ${option.text}`)].join('. '));

        side.append(el('p', `Keadaan ${index + 1} dari ${QUIZ_SCENARIOS.length}`, 'raksa-source-label'), title, el('p', scenario.situation), el('p', scenario.question, 'quiz-ask'), clock, options, answer);
        const left = el('div'); left.append(image, buttons(listen)); box.append(left, side); show(box);
        if (index > 0) title.focus();

        if (timed) {
            let left = SECONDS;
            clearInterval(timer);
            timer = setInterval(() => { left -= 1; clock.textContent = `Sisa ${left} detik`; if (left <= 0) reveal(null); }, 1000);
        }
    }

    function summary() {
        const title = el('h3', `${score} dari ${QUIZ_SCENARIOS.length} tepat`); title.tabIndex = -1;
        const family = el('a', 'Isi rencana keluarga', 'raksa-btn raksa-btn-primary'); family.href = '/paspor-siaga';
        show(title, el('p', score === QUIZ_SCENARIOS.length ? 'Ajak keluargamu mencoba juga.' : 'Baca lagi panduannya, lalu coba ulang bersama keluarga.', 'mt-2'), buttons(family, action('Ulangi latihan', 'secondary', intro)));
        title.focus();
    }

    intro();
}
