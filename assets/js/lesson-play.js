'use strict';

const bank = JSON.parse(document.querySelector('#play-bank').textContent);
const lessonSelect = document.querySelector('#play-lesson');
const arena = document.querySelector('#play-arena');
const title = document.querySelector('#play-title');
const progress = document.querySelector('#play-progress');
const board = document.querySelector('#play-board');
const form = document.querySelector('#play-question');
const prompt = document.querySelector('#play-prompt');
const choices = document.querySelector('#play-choices');
const feedback = document.querySelector('#play-feedback');
const finish = document.querySelector('#play-finish');
const checkButton = form.querySelector('[type="submit"]');
const games = document.querySelectorAll('[data-game]');
let round;

function element(tag, label = '', css = '') {
    const node = document.createElement(tag);
    node.textContent = label;
    if (css) node.className = css;
    return node;
}

function button(label, css, action) {
    const node = element('button', label, css);
    node.type = 'button';
    node.addEventListener('click', action);
    return node;
}

function shuffled(items) {
    const deck = [...items];
    for (let i = deck.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [deck[i], deck[j]] = [deck[j], deck[i]];
    }
    return deck;
}

function showProgress() {
    progress.textContent = `Đã trả lời ${round.results.size}/${round.deck.length} · ${round.correct * 10} điểm`;
}

function renderBoard() {
    board.replaceChildren();
    if (round.mode === 'doors') {
        round.deck.forEach((_, index) => {
            const complete = round.results.has(index);
            const door = button(complete ? (round.results.get(index) ? '★' : '✓') : String(index + 1),
                'play-door', () => openQuestion(index));
            door.setAttribute('aria-label', complete ? `Đã mở cửa ${index + 1}` : `Mở cửa ${index + 1}`);
            door.disabled = complete || round.index !== null;
            board.append(door);
        });
    } else if (round.mode === 'race') {
        const rail = element('div', '', 'play-track');
        const car = element('span', '🚗', 'play-car');
        rail.setAttribute('aria-label', `Đường đua: đã tiến ${round.correct} trong ${round.deck.length} chặng`);
        car.setAttribute('aria-hidden', 'true');
        car.style.setProperty('--distance', 100 * round.correct / round.deck.length + '%');
        rail.append(car, element('span', '🏁', 'play-flag'));
        rail.lastChild.setAttribute('aria-hidden', 'true');
        board.append(rail);
    } else {
        round.deck.forEach((_, index) => {
            const jewel = element('span', round.results.get(index) ? '💎' : '🔒', 'play-jewel');
            jewel.setAttribute('aria-label', round.results.get(index) ? 'Đã tìm được viên ngọc' : 'Rương chưa mở');
            board.append(jewel);
        });
    }
}

function start(mode) {
    const selected = bank.find(lesson => lesson.key === lessonSelect.value);
    const pool = (selected ? [selected] : bank).flatMap(lesson =>
        lesson.questions.map(q => ({...q, lessonTitle: lesson.title, lessonUrl: lesson.url})));
    round = {mode, deck: shuffled(pool).slice(0, mode === 'doors' ? 5 : 8),
        results: new Map(), correct: 0, index: null};
    games.forEach(game => game.setAttribute('aria-pressed', String(game.dataset.game === mode)));
    title.textContent = [...games].find(game => game.dataset.game === mode).querySelector('strong').textContent;
    arena.dataset.mode = mode;
    arena.hidden = false;
    finish.hidden = true;
    form.hidden = true;
    showProgress();
    renderBoard();
    if (mode === 'doors') title.focus();
    else openQuestion(0);
}

function openQuestion(index) {
    const q = round.deck[index];
    round.index = index;
    form.hidden = false;
    prompt.textContent = q.prompt;
    choices.replaceChildren();
    feedback.replaceChildren();
    checkButton.hidden = false;
    renderBoard();
    if (q.image) {
        const photo = element('img', '', 'play-question-photo');
        photo.alt = q.alt;
        photo.src = q.image;
        photo.addEventListener('error', () => {
            if (!form.contains(photo) || checkButton.hidden) return;
            photo.remove();
            checkButton.hidden = true;
            closeQuestion(false, 'Ảnh chưa tải được. Có thể sang câu tiếp.');
        }, {once:true});
        choices.append(photo);
    }
    if (['tf', 'match', 'order'].includes(q.type)) {
        q.items.forEach((item, i) => {
            const label = element('label', q.type === 'order' ? `Vị trí ${i + 1}` : item, 'play-select-row');
            const select = element('select');
            select.name = 'option';
            select.required = true;
            select.append(new Option('Chọn đáp án…', ''));
            q.options.forEach((option, j) => select.append(new Option(option, String(j))));
            label.append(select);
            choices.append(label);
        });
    } else {
        const group = element('fieldset', '', 'play-options');
        const many = q.type === 'multiple';
        group.append(element('legend', many ? 'Chọn các đáp án phù hợp' : 'Chọn một đáp án'));
        q.options.forEach((option, i) => {
            const label = element('label', '', 'play-answer');
            const input = element('input');
            input.type = many ? 'checkbox' : 'radio';
            input.name = 'option';
            input.value = String(i);
            label.append(input, element('span', option));
            group.append(label);
        });
        choices.append(group);
    }
    prompt.focus();
}

function solution(q) {
    if (q.type === 'match' || q.type === 'tf') {
        return q.answer.map((value, i) => `${q.items[i]} → ${q.options[value]}`).join(' · ');
    }
    return (Array.isArray(q.answer) ? q.answer : [q.answer]).map(i => q.options[i]).join(q.type === 'order' ? ' → ' : ' · ');
}

function closeQuestion(correct, skipped = '') {
    const q = round.deck[round.index];
    round.results.set(round.index, correct);
    if (correct) round.correct++;
    form.querySelectorAll('input, select').forEach(control => { control.disabled = true; });
    checkButton.hidden = true;
    showProgress();
    renderBoard();
    feedback.replaceChildren(element('strong', skipped || (correct ? 'Chính xác! +10 điểm' : 'Cùng xem lại đáp án!')));
    if (!skipped) {
        feedback.append(element('p', 'Đáp án: ' + solution(q)));
        if (q.explain) feedback.append(element('p', q.explain));
    }
    const link = element('a', 'Luyện tập: ' + q.lessonTitle);
    link.href = q.lessonUrl;
    feedback.append(link);
    if (q.source) feedback.append(element('small', q.source));
    const next = button(round.results.size === round.deck.length ? 'Xem kết quả' : (round.mode === 'doors' ? 'Chọn cửa tiếp' : 'Câu tiếp theo'),
        'play-action', advance);
    feedback.append(next);
    next.focus();
}

function advance() {
    if (round.results.size === round.deck.length) {
        round.index = null;
        form.hidden = true;
        finish.hidden = false;
        renderBoard();
        const result = element('h3', `Kết quả: ${round.correct}/${round.deck.length} câu đúng`);
        result.tabIndex = -1;
        finish.replaceChildren(result, button('Chơi lại', 'play-action', () => start(round.mode)));
        result.focus();
    } else if (round.mode === 'doors') {
        round.index = null;
        form.hidden = true;
        renderBoard();
        board.querySelector('button:not([disabled])').focus();
    } else {
        openQuestion(round.index + 1);
    }
}

form.addEventListener('submit', event => {
    event.preventDefault();
    if (!round || round.index === null || round.results.has(round.index)) return;
    const q = round.deck[round.index];
    const entries = new FormData(form).getAll('option');
    if (!entries.length || entries.includes('')) {
        feedback.replaceChildren(element('p', 'Em hãy chọn câu trả lời trước khi kiểm tra.'));
        return;
    }
    const values = entries.map(Number);
    if (q.type === 'order' && new Set(values).size !== values.length) {
        feedback.replaceChildren(element('p', 'Em hãy dùng mỗi bước đúng một lần.'));
        return;
    }
    const expected = Array.isArray(q.answer) ? [...q.answer] : [q.answer];
    if (q.type === 'multiple') {
        expected.sort((a, b) => a - b);
        values.sort((a, b) => a - b);
    }
    closeQuestion(JSON.stringify(values) === JSON.stringify(expected));
});

games.forEach(game => game.addEventListener('click', () => start(game.dataset.game)));
lessonSelect.addEventListener('change', () => {
    arena.hidden = true;
    choices.replaceChildren();
    games.forEach(game => game.setAttribute('aria-pressed', 'false'));
    round = null;
});
