import assert from 'node:assert/strict';
import test from 'node:test';
import { nextQuestions } from '../../resources/js/ui/chat.js';
import { isQuestion } from '../../resources/js/ui/finder.js';

test('kalimat tanya dibedakan dari nama tempat', () => {
    for (const text of ['Merapi aman gak', 'gimana cara evakuasi', 'Palu?']) assert.equal(isQuestion(text), true, text);
    for (const text of ['Kepuharjo', 'Gunung Semeru', 'Amanuban']) assert.equal(isQuestion(text), false, text);
});

test('usulan pertanyaan mengikuti yang baru dibahas', () => {
    assert.ok(nextQuestions({ volcano: 'SMR' }).includes('Boleh didaki?'));
    assert.ok(nextQuestions({ topic: 'gempa' }).includes('Yang terkuat bulan ini?'));
    assert.deepEqual(nextQuestions(undefined), []);
});
