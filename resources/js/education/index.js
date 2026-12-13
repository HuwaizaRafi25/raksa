import { speakButton } from '../dashboard/speech.js';
import { prepareOffline } from '../dashboard/offline.js';
import { mountQuiz } from './quiz.js';

export function startEducation(root) {
    root.querySelectorAll('[data-edu-speak]').forEach(button => speakButton(button, () => button.dataset.eduText));
    mountQuiz(root.querySelector('[data-edu-quiz-root]'), root.dataset.eduImageBase);
    prepareOffline(root.querySelector('[data-offline-status]'), 'Panduan ini');
}
