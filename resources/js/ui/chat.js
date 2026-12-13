import { el, request, stateOf, timestamp } from '../dashboard/api.js';

const STORE = 'raksa.chat.v1', KEEP = 12;
const STARTERS = ['Desa saya rawan apa?', 'Info hari ini', 'Ada gempa barusan?', 'Harus apa saat gempa?', 'Nomor darurat'];
/** Pertanyaan lanjutan yang masuk akal untuk hal yang baru dibahas. */
export function nextQuestions(context) {
    if (context?.volcano) return ['Boleh didaki?', 'Meletus berapa kali bulan ini?', 'Letaknya di mana?'];
    if (context?.topic === 'gempa') return ['Yang terkuat bulan ini?', 'Kalau di Palu?', 'Harus ngapain?'];
    return context?.topic ? ['Harus ngapain?'] : [];
}

function answerNode(answer) {
    const node = el('article', undefined, 'chat-answer'); node.dataset.tone = answer.tone;
    node.append(el('h3', answer.title), el('p', answer.text));
    if (answer.points.length) { const list = el('ul'); list.append(...answer.points.map(point => el('li', point))); node.append(list); }
    answer.reports.slice(0, 3).forEach(report => {
        const link = el('a', undefined, 'chat-report'), mark = el('i', undefined, 'raksa-mark'); link.href = report.url; mark.dataset.type = report.type; mark.setAttribute('aria-hidden', 'true');
        const text = el('span'); text.append(el('strong', report.headline), el('small', [report.place, report.time].filter(Boolean).join('. '))); link.append(mark, text); node.append(link);
    });
    const links = el('p', undefined, 'chat-links'); links.append(...answer.links.slice(0, 5).map(({ label, url }) => { const link = el('a', label); link.href = url; return link; })); node.append(links);
    return node;
}

/** Jendela percakapan. Riwayat hanya disimpan di tab ini, agar tidak hilang saat pindah halaman. */
export function mountChat(dialog) {
    const log = dialog.querySelector('.chat-log'), form = dialog.querySelector('form'), input = form.elements.question, clear = dialog.querySelector('[data-chat-clear]');
    let turns = [], busy = false, opener = null;
    try { turns = JSON.parse(sessionStorage.getItem(STORE) ?? '[]'); } catch { /* Mulai kosong. */ }
    const save = () => { try { sessionStorage.setItem(STORE, JSON.stringify(turns.slice(-KEEP))); } catch { /* Penyimpanan diblokir. */ } };
    const chips = questions => { const row = el('div', undefined, 'chat-chips'); row.append(...questions.map(question => { const chip = el('button', question, 'raksa-chip'); chip.type = 'button'; chip.addEventListener('click', () => send(question)); return chip; })); return row; };

    function replyNodes({ reply, meta, failed }) {
        if (failed) return [el('p', 'Jawaban gagal diambil. Darurat? Telepon 112. Coba lagi sebentar, atau buka MAGMA Indonesia dan BMKG.', 'chat-note')];
        const nodes = [];
        if (reply.urgent) nodes.push(el('p', reply.urgent, 'raksa-alert raksa-alert-error'));
        nodes.push(...reply.answers.map(answerNode));
        if (reply.from_reports) nodes.push(el('p', meta.never_synced ? 'Arsip RAKSA masih kosong.' : `Arsip laporan per ${timestamp(meta.server_synced_at)}${stateOf(meta) === 'LIVE' ? '' : '. Data tertunda, cek MAGMA Indonesia dan BMKG untuk keadaan terkini'}.`, 'chat-note'));
        if (reply.read_by_model) nodes.push(el('p', 'Pertanyaanmu dibaca model bahasa. Isi jawabannya dari laporan resmi.', 'chat-note'));
        return nodes;
    }
    function paint() {
        clear.hidden = !turns.length;
        log.replaceChildren(...turns.flatMap(turn => [el('p', turn.question, 'chat-me'), ...(turn.reply || turn.failed ? replyNodes(turn) : [el('p', 'Mencari di laporan resmi…', 'chat-note chat-wait')])]));
        if (!turns.length) log.append(el('p', 'Tanya dengan bahasa sehari-hari, atau tempel pesan dari grup untuk dicocokkan.', 'chat-hello'));
        const follow = turns.length ? nextQuestions(turns.at(-1).reply?.context) : [];
        const next = follow.length ? follow : STARTERS;
        if (!busy && next.length) log.append(chips(next));
        // Jawaban panjang dibaca dari atas, bukan dari ujungnya.
        [...log.querySelectorAll('.chat-me')].at(-1)?.scrollIntoView({ block: 'start' });
    }
    async function send(question) {
        if (busy || question.trim().length < 3) return;
        const context = turns.findLast(turn => turn.reply)?.reply.context, turn = { question: question.trim() };
        turns.push(turn); busy = true; input.value = ''; paint();
        try { const { data, meta } = await request('ask', { method: 'POST', body: { question: turn.question, context } }); Object.assign(turn, { reply: data, meta }); } catch { turn.failed = true; }
        busy = false; save(); if (turns.includes(turn)) paint();
    }
    function open(question = '') {
        opener = document.activeElement;
        if (!dialog.open) dialog.show();
        document.documentElement.dataset.chat = 'open';
        paint(); input.focus(); if (question) send(question);
    }
    function close() { dialog.close(); delete document.documentElement.dataset.chat; if (opener?.isConnected) opener.focus(); }

    form.addEventListener('submit', event => { event.preventDefault(); send(input.value); });
    clear.addEventListener('click', () => { turns = []; save(); paint(); input.focus(); });
    dialog.querySelector('[data-chat-close]').addEventListener('click', close);
    dialog.addEventListener('keydown', event => { if (event.key === 'Escape') { event.stopPropagation(); close(); } });
    document.querySelector('[data-chat-open]')?.addEventListener('click', () => open());
    return open;
}
