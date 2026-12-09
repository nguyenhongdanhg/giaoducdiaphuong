'use strict';

const bank = JSON.parse(document.querySelector('#play-bank').textContent);
const allLessons = document.querySelector('#play-all');
const lessonChecks = [...document.querySelectorAll('#play-lessons input')];
const scope = document.querySelector('#play-scope');
const selectionNote = document.querySelector('#play-selection-note');
const timeSelect = document.querySelector('#play-time');
const soundButton = document.querySelector('#play-sound');
const clock = document.querySelector('#play-clock');
const seconds = document.querySelector('#play-seconds');
const meter = document.querySelector('#play-time-meter');
const confetti = document.querySelector('#play-confetti');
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
let timer;
let melodyTimer;
let audio;
const AudioEngine = window.AudioContext || window.webkitAudioContext;
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const melody = [60, 64, 67, 72, 69, 67, 64, 67, 62, 65, 69, 74, 72, 69, 67, 65];
let noteIndex = 0;
soundButton.disabled = !AudioEngine;

function playNotes(notes, volume, pace = .12) {
    if (!audio || soundButton.getAttribute('aria-pressed') !== 'true' || audio.state !== 'running') return;
    notes.forEach((note, i) => {
        const start = audio.currentTime + i * pace;
        const oscillator = audio.createOscillator();
        const gain = audio.createGain();
        oscillator.type = 'sine';
        oscillator.frequency.value = 440 * 2 ** ((note - 69) / 12);
        gain.gain.setValueAtTime(0, start);
        gain.gain.linearRampToValueAtTime(volume, start + .025);
        gain.gain.exponentialRampToValueAtTime(.001, start + .26);
        oscillator.connect(gain).connect(audio.destination);
        oscillator.start(start);
        oscillator.stop(start + .28);
    });
}

function syncMusic() {
    clearInterval(melodyTimer);
    if (!round || round.finished || soundButton.getAttribute('aria-pressed') !== 'true') return;
    melodyTimer = setInterval(() => {
        if (!document.hidden) playNotes([melody[noteIndex++ % melody.length]], .025);
    }, 420);
}

soundButton.addEventListener('click', () => {
    const on = soundButton.getAttribute('aria-pressed') !== 'true';
    soundButton.setAttribute('aria-pressed', String(on));
    soundButton.textContent = on ? '🔊 Tắt nhạc' : '🔇 Bật nhạc';
    if (on) {
        audio ??= new AudioEngine();
        audio.resume().catch(() => {});
    } else if (audio) {
        audio.suspend().catch(() => {});
    }
    syncMusic();
});

function celebrate() {
    if (reducedMotion.matches) return;
    confetti.replaceChildren();
    for (let i = 0; i < 24; i++) {
        const particle = element('span');
        particle.style.setProperty('--x', (8 + Math.random() * 84) + '%');
        particle.style.setProperty('--spin', (180 + Math.random() * 540) + 'deg');
        particle.style.setProperty('--wait', Math.random() * .22 + 's');
        particle.style.setProperty('--color', ['#f88b76', '#ffe178', '#61dfc4', '#b4a2ff', '#69aaff'][i % 5]);
        particle.addEventListener('animationend', () => particle.remove(), {once: true});
        confetti.append(particle);
    }
}

function stopClock() {
    clearInterval(timer);
    clock.hidden = true;
}

function startClock() {
    stopClock();
    const limit = Number(timeSelect.value);
    if (!limit) return;
    const deadline = performance.now() + limit * 1000;
    const update = () => {
        const remaining = Math.max(0, Math.ceil((deadline - performance.now()) / 1000));
        seconds.textContent = `${remaining} giây`;
        meter.value = remaining;
        clock.classList.toggle('play-clock-urgent', remaining <= 8);
        if (!remaining) closeQuestion(false, 'Hết giờ! Cùng xem đáp án.');
    };
    meter.max = limit;
    clock.hidden = false;
    update();
    timer = setInterval(update, 150);
}

function selectedLessons() {
    if (allLessons.checked) return bank;
    const keys = new Set(lessonChecks.filter(input => input.checked).map(input => input.value));
    return bank.filter(lesson => keys.has(lesson.key));
}

function selectDeck(selection, max) {
    const pools = shuffled(selection).map(lesson => shuffled(lesson.questions.map(q =>
        ({...q, lessonTitle: lesson.title, lessonUrl: q.reviewUrl || lesson.url}))));
    const deck = [];
    while (deck.length < max) {
        let added = false;
        for (const pool of pools) {
            if (!pool.length) continue;
            deck.push(pool.pop());
            added = true;
            if (deck.length === max) break;
        }
        if (!added) break;
    }
    return deck;
}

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
    const selection = selectedLessons();
    selectionNote.hidden = selection.length > 0;
    if (!selection.length) return;
    stopClock();
    confetti.replaceChildren();
    round = {mode, deck: selectDeck(selection, mode === 'doors' ? 5 : 8),
        results: new Map(), correct: 0, index: null, finished: false};
    syncMusic();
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
            closeQuestion(false, 'Ảnh chưa tải được. Có thể sang câu tiếp.', false);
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
    startClock();
}

function solution(q) {
    if (q.type === 'match' || q.type === 'tf') {
        return q.answer.map((value, i) => `${q.items[i]} → ${q.options[value]}`).join(' · ');
    }
    return (Array.isArray(q.answer) ? q.answer : [q.answer]).map(i => q.options[i]).join(q.type === 'order' ? ' → ' : ' · ');
}

function closeQuestion(correct, notice = '', reveal = true) {
    if (!round || round.index === null || round.results.has(round.index)) return;
    stopClock();
    const q = round.deck[round.index];
    round.results.set(round.index, correct);
    if (correct) {
        round.correct++;
        playNotes([72, 76, 79], .075);
        celebrate();
    }
    form.querySelectorAll('input, select').forEach(control => { control.disabled = true; });
    checkButton.hidden = true;
    showProgress();
    renderBoard();
    feedback.replaceChildren(element('strong', notice || (correct ? 'Chính xác! +10 điểm' : 'Cùng xem lại đáp án!')));
    if (reveal) {
        feedback.append(element('p', 'Đáp án: ' + solution(q)));
        if (q.explain) feedback.append(element('p', q.explain));
    }
    const link = element('a', 'Xem lại bài: ' + q.lessonTitle);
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
        round.finished = true;
        syncMusic();
        form.hidden = true;
        finish.hidden = false;
        renderBoard();
        const result = element('h3', `Kết quả: ${round.correct}/${round.deck.length} câu đúng`);
        result.tabIndex = -1;
        const message = round.correct === round.deck.length ? 'Xuất sắc! Em đã trả lời đúng tất cả.'
            : (round.correct > 0 ? 'Chúc mừng em đã hoàn thành lượt chơi!' : 'Hãy thử lại để ôn bài và cải thiện kết quả nhé!');
        finish.replaceChildren(result, element('p', message, 'play-celebration'), button('Chơi lại', 'play-action', () => start(round.mode)));
        if (round.correct > 0) {
            playNotes([67, 72, 76, 79, 84], .08);
            celebrate();
        }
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
function updateSelection() {
    const selected = selectedLessons().length;
    scope.textContent = allLessons.checked ? 'Tất cả bài học' : (selected ? `${selected} bài học đã chọn` : 'Chọn bài học');
    selectionNote.hidden = selected > 0;
    arena.hidden = true;
    choices.replaceChildren();
    games.forEach(game => game.setAttribute('aria-pressed', 'false'));
    round = null;
    stopClock();
    syncMusic();
}
allLessons.addEventListener('change', () => {
    if (allLessons.checked) lessonChecks.forEach(item => { item.checked = false; });
    updateSelection();
});
lessonChecks.forEach(item => item.addEventListener('change', () => {
    allLessons.checked = false;
    updateSelection();
}));
