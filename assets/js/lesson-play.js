'use strict';

const byId = id => document.getElementById(id);
const {lessons, game, mode, offline, images} = JSON.parse(byId('play-data').textContent);
const dialog = byId('play-dialog');
const form = byId('play-question');
const setup = byId('play-setup');
const arena = byId('play-arena');
const finish = byId('play-finish');
const board = byId('play-board');
const lanes = byId('play-lanes');
const choices = byId('play-choices');
const prompt = byId('play-prompt');
const feedback = byId('play-feedback');
const check = form.querySelector('[type="submit"]');
const all = byId('play-all');
const lessonChecks = [...document.querySelectorAll('#play-lessons input')];
const teamNames = [...document.querySelectorAll('#play-team-names input')];
const soundButtons = [...document.querySelectorAll('[data-sound]')];
const teamCount = byId('play-team-count');
const limit = byId('play-limit');
const time = byId('play-time');
const fullscreen = byId('play-fullscreen');
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const AudioEngine = window.AudioContext || window.webkitAudioContext;
const teamColors = ['#efb649', '#f16fa3', '#5adadd', '#b28df8'];
const melodies = {
    doors: [57, 60, 64, 69, 64, 62, 60, 64],
    race: [48, 55, 60, 55, 50, 57, 62, 57],
    treasure: [55, 62, 67, 66, 62, 59, 57, 62],
    peak: [60, 64, 67, 72, 67, 65, 69, 74],
};
let round;
let audio;
let sound = false;
let musicTimer;
let clockTimer;
let noteIndex = 0;

function element(tag, text = '', className = '') {
    const node = document.createElement(tag);
    node.textContent = text;
    node.className = className;
    return node;
}

function button(text, className, handler) {
    const node = element('button', text, className);
    node.type = 'button';
    node.addEventListener('click', handler);
    return node;
}

function playNotes(notes, volume, pace = .12, shape = 'sine') {
    if (!sound || audio?.state !== 'running') return;
    notes.forEach((note, i) => {
        const start = audio.currentTime + i * pace;
        const oscillator = audio.createOscillator();
        const gain = audio.createGain();
        oscillator.type = shape;
        oscillator.frequency.value = 440 * 2 ** ((note - 69) / 12);
        gain.gain.setValueAtTime(.001, start);
        gain.gain.linearRampToValueAtTime(volume, start + .025);
        gain.gain.exponentialRampToValueAtTime(.001, start + .25);
        oscillator.connect(gain).connect(audio.destination);
        oscillator.start(start);
        oscillator.stop(start + .27);
    });
}

function applause() {
    if (!sound || audio?.state !== 'running') return;
    const samples = audio.createBuffer(1, Math.round(audio.sampleRate * .65), audio.sampleRate);
    const wave = samples.getChannelData(0);
    for (let i = 0; i < wave.length; i++) {
        const seconds = i / audio.sampleRate;
        wave[i] = (Math.random() * 2 - 1) * Math.exp(-20 * (seconds % .085)) * (1 - i / wave.length) * .09;
    }
    const source = audio.createBufferSource();
    source.buffer = samples;
    source.connect(audio.destination);
    source.start();
}

function syncMusic() {
    clearInterval(musicTimer);
    if (!sound || !round || round.finished) return;
    const tune = melodies[mode];
    musicTimer = setInterval(() => {
        if (!document.hidden) playNotes([tune[noteIndex++ % tune.length]], .028);
    }, mode === 'race' ? 315 : 435);
}

soundButtons.forEach(control => {
    control.disabled = !AudioEngine;
    control.addEventListener('click', async () => {
        sound = !sound;
        for (const toggle of soundButtons) {
            toggle.setAttribute('aria-pressed', String(sound));
            toggle.textContent = sound ? 'Tắt âm thanh' : 'Bật âm thanh';
        }
        audio ??= new AudioEngine();
        try {
            if (sound) await audio.resume();
            else await audio.suspend();
        } catch {}
        syncMusic();
    });
});

function celebrate(layer, final = false) {
    if (reduceMotion.matches) return;
    layer.replaceChildren();
    for (let i = 0; i < (final ? 48 : 22); i++) {
        const piece = element('span', i % 5 === 0 ? (mode === 'treasure' ? '💎' : '✦') : '');
        piece.style.setProperty('--x', Math.random() * 100 + '%');
        piece.style.setProperty('--angle', Math.round(Math.random() * 540 - 270) + 'deg');
        piece.style.setProperty('--delay', Math.random() * .45 + 's');
        piece.style.setProperty('--color', teamColors[i % teamColors.length]);
        piece.addEventListener('animationend', () => piece.remove(), {once: true});
        layer.append(piece);
    }
}

function selectedLessons() {
    if (all.checked) return lessons;
    const selected = new Set(lessonChecks.filter(box => box.checked).map(box => box.value));
    return lessons.filter(lesson => selected.has(lesson.key));
}

function updateSelection() {
    const selected = selectedLessons();
    const total = selected.reduce((sum, lesson) => sum + lesson.questions.length, 0);
    byId('play-scope').textContent = `${all.checked ? 'Tất cả bài đã nạp' : selected.length + ' bài đã chọn'} · ${total} câu`;
    byId('play-selection-note').hidden = total > 0;
}

function updateTeams() {
    teamNames.forEach((input, index) => {
        input.parentElement.hidden = Number(teamCount.value) === 1 || index >= Number(teamCount.value);
    });
}

all.addEventListener('change', () => {
    if (all.checked) lessonChecks.forEach(box => { box.checked = false; });
    updateSelection();
});
lessonChecks.forEach(box => box.addEventListener('change', () => {
    all.checked = lessonChecks.every(item => item.checked);
    updateSelection();
}));
teamCount.addEventListener('change', updateTeams);
updateTeams();
updateSelection();

byId('play-download')?.addEventListener('click', () => {
    const selection = selectedLessons();
    if (!selection.length) return;
    const link = new URL(location.href);
    link.searchParams.set('offline', '1');
    link.searchParams.set('giay', time.value);
    link.searchParams.set('cau', limit.value);
    link.searchParams.set('doi', teamCount.value);
    if (!all.checked) selection.forEach(lesson => link.searchParams.append('bai[]', lesson.key));
    if (Number(teamCount.value) > 1) teamNames.slice(0, Number(teamCount.value)).forEach(input => {
        link.searchParams.append('ten[]', input.value.trim());
    });
    location.assign(link);
});

fullscreen.hidden = !document.fullscreenEnabled;
fullscreen.addEventListener('click', async () => {
    try {
        if (document.fullscreenElement === arena) await document.exitFullscreen();
        else await arena.requestFullscreen();
    } catch {
        fullscreen.hidden = true;
    }
});
document.addEventListener('fullscreenchange', () => {
    fullscreen.textContent = document.fullscreenElement === arena ? 'Thu nhỏ' : '⛶ Toàn màn hình';
});

function shuffle(list) {
    const copy = [...list];
    for (let i = copy.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [copy[i], copy[j]] = [copy[j], copy[i]];
    }
    return copy;
}

function makeDeck(selection) {
    let remaining = Number(limit.value) || Infinity;
    const pools = shuffle(selection).map(lesson => shuffle(lesson.questions).map(question => ({
        ...question,
        lesson: lesson.title,
        link: question.reviewUrl || lesson.url,
        image: question.image || images[question.offlineImage],
    })));
    const deck = [];
    while (remaining && pools.some(pool => pool.length)) {
        for (const pool of pools) {
            if (!pool.length) continue;
            deck.push(pool.pop());
            if (!--remaining) break;
        }
    }
    if (mode === 'race') {
        const complexity = {single: 0, image: 0, tf: 1, multiple: 1, match: 2, order: 2};
        deck.sort((a, b) => (complexity[a.type] ?? 0) - (complexity[b.type] ?? 0));
    }
    return deck;
}

function start() {
    const deck = makeDeck(selectedLessons());
    if (!deck.length) return;
    stopClock();
    if (dialog.open) dialog.close();
    const count = Number(teamCount.value);
    const teams = Array.from({length: count}, (_, i) => ({
        name: count === 1 ? 'Cả lớp' : teamNames[i].value.trim() || teamNames[i].dataset.default,
        score: 0, color: teamColors[i],
    }));
    const stageCount = Math.min(deck.length, game.stages.length);
    round = {
        total: deck.length, stages: Array.from({length: stageCount}, (_, i) => ({
            questions: deck.slice(Math.floor(i * deck.length / stageCount), Math.floor((i + 1) * deck.length / stageCount)),
            right: 0, unavailable: 0,
        })),
        teams, turn: 0, stage: 0, cursor: 0, answered: 0, finished: false,
        busy: false, locked: false, retry: false, question: null, seconds: Number(time.value),
    };
    finish.hidden = true;
    setup.hidden = true;
    document.body.classList.add('play-active');
    arena.hidden = false;
    renderBoard();
    syncMusic();
    byId('play-title').focus();
}

setup.addEventListener('submit', event => {
    event.preventDefault();
    start();
});

function showScore() {
    const scoreboard = byId('play-scoreboard');
    const ranked = round.finished ? [...round.teams].sort((a, b) => b.score - a.score) : round.teams;
    scoreboard.replaceChildren(...ranked.map(team => {
        const card = element('div', '', 'play-team');
        card.style.setProperty('--team-color', team.color);
        const active = !round.finished && round.teams[round.turn] === team;
        if (active) card.classList.add('play-team-active');
        const reward = mode === 'race' ? '🏁' : game.reward;
        card.append(element('small', active ? 'Đến lượt' : (round.finished ? 'Kết quả' : 'Đang chờ')),
            element('span', team.name), element('strong', `${team.score} điểm`), element('small', `${reward} ${team.score / 10} câu đúng`));
        return card;
    }));
}

function renderBoard() {
    showScore();
    const stage = round.stages[round.stage];
    const collected = round.stages.filter(entry => entry.right > 0).length;
    const unlocked = mode === 'doors' ? ` · 🗝️ ${collected}/${round.stages.length} chìa khóa` : '';
    const progress = round.finished
        ? `Hoàn thành ${round.answered}/${round.total} câu · ${game.reward} ${collected}/${round.stages.length} chặng có câu đúng`
        : `Chặng ${round.stage + 1}/${round.stages.length} · Câu ${round.cursor + 1}/${stage.questions.length} · ${round.teams[round.turn].name}${unlocked}`;
    byId('play-progress').textContent = progress;
    board.replaceChildren(...round.stages.map((entry, i) => {
        const tile = element('li', '', 'play-stage');
        tile.style.setProperty('--stage-index', i);
        tile.style.setProperty('--stage-count', round.stages.length);
        const active = !round.finished && i === round.stage;
        const done = round.finished || i < round.stage;
        const door = button('', 'play-stage-button', () => enterStage(i));
        door.disabled = !active || round.busy;
        if (active) {
            door.setAttribute('aria-current', 'step');
            tile.classList.add('is-current');
        }
        if (done) tile.classList.add('is-done');
        door.append(element('span', mode === 'doors' ? (done && entry.right ? '🗝️' : '🚪') : mode === 'treasure' ? (done && entry.right ? '💎' : '🧰') : game.icons[i], 'play-stage-icon'),
            element('span', game.stages[i], 'play-stage-name'),
            element('small', active
                ? (round.retry ? 'Thử lại để lấy chìa khóa' : round.cursor ? 'Tiếp tục chặng' : 'Bắt đầu chặng')
                : done ? (entry.right ? game.reward + ' Đã hoàn thành' : 'Đã đi qua') : '🔒 Chưa mở'));
        door.append(element('span', '', 'play-stage-glow'));
        tile.append(door);
        return tile;
    }));
    if (mode === 'race' || mode === 'peak') renderLanes();
}

function renderLanes() {
    while (lanes.children.length < round.teams.length) {
        const lane = element('div', '', 'play-lane');
        const rail = element('div', '', 'play-rail');
        rail.append(element('span', '', 'play-racer'));
        lane.append(element('span', '', 'play-lane-name'), rail);
        lanes.append(lane);
    }
    while (lanes.children.length > round.teams.length) lanes.lastChild.remove();
    round.teams.forEach((team, i) => {
        const lane = lanes.children[i];
        const rail = lane.lastChild;
        const maxTurns = Math.max(1, Math.ceil((round.total - i) / round.teams.length));
        lane.firstChild.textContent = team.name;
        lane.style.setProperty('--team-color', team.color);
        const winner = mode === 'race' && round.finished && team.score > 0
            && round.teams.every(other => team.score >= other.score);
        rail.style.setProperty('--distance', (winner ? 100 : Math.min(100, (team.score / 10) * 100 / maxTurns)) + '%');
        rail.firstChild.textContent = mode === 'race' ? '' : '🧗';
        if (mode === 'race') rail.firstChild.classList.add('wood-cart');
        rail.setAttribute('aria-label', `${team.name}: ${team.score} điểm`);
    });
}

function enterStage(index) {
    if (round.finished || round.busy || index !== round.stage) return;
    round.busy = true;
    const current = round;
    const tile = board.children[index];
    tile.classList.add('is-entering');
    tile.querySelector('button').disabled = true;
    if (mode === 'race') {
        lanes.children[round.turn].classList.add('play-lane-driving');
        playNotes([39, 42, 47, 51, 55], .055, .09, 'triangle');
    } else {
        playNotes([60, 64, 69], .05);
    }
    setTimeout(() => {
        if (round !== current) return;
        lanes.children[round.turn]?.classList.remove('play-lane-driving');
        openQuestion();
    }, reduceMotion.matches ? 0 : (mode === 'race' ? 720 : 430));
}

function choiceControls(question) {
    if (['tf', 'match', 'order'].includes(question.type)) {
        const indexed = question.options.map((label, index) => ({label, index}));
        const displayed = question.type === 'tf' ? indexed : shuffle(indexed);
        question.items.forEach((item, i) => {
            const label = element('label', question.type === 'order' ? `Vị trí ${i + 1}` : item, 'play-select-row');
            const select = element('select');
            select.name = 'option';
            select.append(new Option('Chọn đáp án…', ''));
            displayed.forEach(option => select.append(new Option(option.label, String(option.index))));
            label.append(select);
            choices.append(label);
        });
        return;
    }
    const group = element('fieldset', '', 'play-options');
    const multiple = question.type === 'multiple';
    group.append(element('legend', multiple ? 'Chọn các đáp án phù hợp' : 'Chọn một đáp án'));
    shuffle(question.options.map((_, i) => i)).forEach(i => {
        const label = element('label', '', 'play-answer');
        const input = element('input');
        input.type = multiple ? 'checkbox' : 'radio';
        input.name = 'option';
        input.value = String(i);
        label.append(input, element('span', question.options[i]));
        group.append(label);
    });
    choices.append(group);
}

function openQuestion() {
    const stage = round.stages[round.stage];
    const question = stage.questions[round.cursor];
    round.question = question;
    round.locked = false;
    byId('play-context').textContent = `${game.stages[round.stage]} · ${round.teams[round.turn].name} · Câu ${round.cursor + 1}/${stage.questions.length}`;
    prompt.textContent = question.prompt;
    choices.replaceChildren();
    feedback.replaceChildren();
    byId('play-next').replaceChildren();
    dialog.classList.remove('play-answered');
    choices.classList.toggle('has-photo', question.type === 'image');
    feedback.removeAttribute('data-result');
    check.hidden = false;
    let photo;
    if (question.type === 'image' && question.image) {
        photo = element('img', '', 'play-question-photo');
        photo.alt = question.alt || 'Tư liệu của câu hỏi';
        choices.append(photo);
    }
    choiceControls(question);
    dialog.showModal();
    prompt.focus();
    if (question.type === 'image' && !photo) {
        gradeAnswer(false, 'Ảnh tư liệu chưa có. Mời lớp sang câu tiếp theo.', false);
        return;
    }
    if (photo) {
        photo.addEventListener('error', () => {
            if (!round || round.question !== question || round.locked) return;
            photo.remove();
            gradeAnswer(false, 'Ảnh tư liệu chưa mở được. Mời lớp sang câu tiếp theo.', false);
        }, {once: true});
        photo.src = question.image;
    }
    startClock(round.seconds);
}

function stopClock() {
    clearInterval(clockTimer);
    byId('play-clock').hidden = true;
}

function startClock(duration) {
    stopClock();
    if (!duration) return;
    const clock = byId('play-clock');
    const meter = byId('play-time-meter');
    const end = performance.now() + duration * 1000;
    meter.max = duration;
    clock.hidden = false;
    const update = () => {
        const remaining = Math.max(0, Math.ceil((end - performance.now()) / 1000));
        byId('play-seconds').textContent = `${remaining} giây`;
        meter.value = remaining;
        clock.classList.toggle('play-clock-urgent', remaining <= 8);
        if (!remaining) gradeAnswer(false, 'Hết giờ rồi. Cùng xem lại kiến thức và thử sức ở câu kế tiếp nhé!');
    };
    update();
    clockTimer = setInterval(update, 150);
}

function solution(question) {
    if (['tf', 'match'].includes(question.type)) {
        return question.answer.map((value, i) => `${question.items[i]} → ${question.options[value]}`).join(' · ');
    }
    return [question.answer].flat().map(i => question.options[i]).join(question.type === 'order' ? ' → ' : ' · ');
}

form.addEventListener('submit', event => {
    event.preventDefault();
    if (!round?.question || round.locked) return;
    const question = round.question;
    const raw = new FormData(form).getAll('option');
    if (!raw.length || raw.includes('')) {
        feedback.replaceChildren(element('p', 'Hãy hoàn thành lựa chọn trước khi chốt đáp án.'));
        return;
    }
    const values = raw.map(Number);
    if (question.type === 'order' && new Set(values).size !== values.length) {
        feedback.replaceChildren(element('p', 'Hãy sử dụng mỗi bước đúng một lần.'));
        return;
    }
    const expected = [question.answer].flat();
    if (question.type === 'multiple') {
        expected.sort((a, b) => a - b);
        values.sort((a, b) => a - b);
    }
    gradeAnswer(expected.length === values.length && expected.every((value, i) => value === values[i]));
});

function closeQuestion() {
    if (!dialog.open || !round) return;
    if (round.locked) { advance(); return; }
    stopClock();
    round.question = null;
    round.busy = false;
    dialog.close();
    renderBoard();
    board.querySelector('[aria-current="step"]')?.focus();
}
byId('play-close').addEventListener('click', closeQuestion);
dialog.addEventListener('cancel', event => { event.preventDefault(); closeQuestion(); });
function resetSetup() {
    stopClock(); clearInterval(musicTimer);
    if (dialog.open) dialog.close();
    round = null;
    arena.hidden = true; setup.hidden = false;
    document.body.classList.remove('play-active');
    if (document.fullscreenElement === arena) document.exitFullscreen().catch(()=>{});
    setup.querySelector('button').focus();
}
byId('play-reset').addEventListener('click', resetSetup);

function gradeAnswer(correct, notice = '', reveal = true) {
    if (!round?.question || round.locked) return;
    round.locked = true;
    dialog.classList.add('play-answered');
    stopClock();
    check.hidden = true;
    choices.querySelectorAll('input, select').forEach(control => { control.disabled = true; });
    choices.querySelectorAll('.play-answer').forEach(label => { const input = label.querySelector('input'); if (reveal && [round.question.answer].flat().includes(Number(input.value))) label.classList.add('answer-correct'); else if (input.checked) label.classList.add('answer-wrong'); });
    const team = round.teams[round.turn];
    const stage = round.stages[round.stage];
    if (!round.retry) round.answered++;
    if (!reveal) stage.unavailable++;
    const points = correct && !round.retry ? 10 : 0;
    if (correct) {
        team.score += points;
        stage.right++;
        playNotes([72, 76, 79, 84], .09);
        applause();
        celebrate(byId('play-dialog-confetti'));
    } else {
        playNotes([64, 62, 64], .045);
    }
    showScore();
    if (mode === 'race' || mode === 'peak') renderLanes();
    const heading = correct
        ? (round.retry ? 'Mở khóa thành công!' : `Chính xác! +${points} điểm`)
        : notice || 'Chưa đúng — cố lên nhé!';
    feedback.dataset.result = correct ? 'correct' : 'retry';
    feedback.replaceChildren(element('div', correct ? (mode === 'treasure' ? '💎' : mode === 'doors' ? '🗝️' : mode === 'peak' ? '⭐' : '🏁') : '🌟', 'play-feedback-medal'), element('strong', heading));

    const question = round.question;
    if (correct && mode === 'race') feedback.append(element('p', 'Xe của đội đã tăng tốc! Tiến thêm một bước về đích.'));
    if (correct && mode !== 'race') feedback.append(element('p', mode === 'doors' ? '🗝️ Đã tìm được chìa khóa vàng!' : mode === 'treasure' ? '💎 Rương mở rồi! Em nhận được một viên kim cương.' : '⭐ Em đã tiến thêm một bậc lên đỉnh núi!'));
    if (reveal) {
        feedback.append(element('p', 'Đáp án · ' + solution(question)));
        if (question.explain) feedback.append(element('p', question.explain));
    }
    if (question.source) feedback.append(element('small', question.source));
    if (offline) {
        feedback.append(element('small', 'Bài học · ' + question.lesson));
    } else {
        const source = element('a', 'Xem bài · ' + question.lesson);
        source.href = question.link;
        source.target = '_blank';
        source.rel = 'noopener';
        feedback.append(source);
    }
    const next = button(round.teams.length > 1 ? 'Tiếp tục · Chuyển lượt' : 'Tiếp tục', 'play-action', advance);
    byId('play-next').replaceChildren(next);
    next.focus();
}

function advance() {
    if (!round.locked || !dialog.open) return;
    dialog.close();
    byId('play-dialog-confetti').replaceChildren();
    const stage = round.stages[round.stage];
    round.turn = (round.turn + 1) % round.teams.length;
    round.busy = false;
    round.question = null;
    round.cursor++;
    const completed = round.cursor === stage.questions.length || (round.retry && stage.right > 0);
    if (completed) {
        round.cursor = 0;
        if (mode === 'doors' && stage.right === 0 && stage.unavailable < stage.questions.length) {
            stage.unavailable = 0;
            round.retry = true;
        } else {
            round.stage++;
            round.retry = false;
        }
    }
    if (round.stage === round.stages.length) {
        finishRound();
    } else {
        renderBoard();
        board.querySelector('[aria-current]').focus();
    }
}

function finishRound() {
    round.finished = true;
    syncMusic();
    renderBoard();
    const collected = round.stages.filter(stage => stage.right > 0).length;
    const top = Math.max(...round.teams.map(team => team.score));
    const leaders = round.teams.filter(team => team.score === top).map(team => team.name);
    const achieved = (mode === 'doors' || mode === 'treasure') ? collected === round.stages.length : top > 0;
    const heading = element('h3', achieved ? game.prize : 'Đã hoàn thành lượt chơi');
    heading.tabIndex = -1;
    const plaque = element('div', achieved ? (mode === 'doors' ? '👑' : mode === 'treasure' ? '🏅' : '🏆') : '✨', 'play-prize');
    plaque.setAttribute('aria-hidden', 'true');
    const message = round.teams.length > 1
        ? `${leaders.join(', ')} ${leaders.length > 1 ? 'đồng hạng' : 'dẫn đầu'} với ${top} điểm.`
        : `Cả lớp đạt ${top} điểm qua ${round.total} câu hỏi.`;
    const encouragement = achieved
        ? (mode === 'treasure' ? 'Rương kho báu đã mở! Chúc mừng các nhà thám hiểm.' : 'Chúc mừng các em đã vượt qua thử thách!')
        : 'Hãy ôn lại các câu chưa đúng và thử mở thêm phần thưởng ở lượt sau.';
    finish.replaceChildren(plaque, heading, element('p', message), element('p', encouragement),
        button('Chơi lại', 'play-action', start), button('Đổi thiết lập', 'play-print', resetSetup));
    if (achieved && mode === 'treasure') {
        plaque.classList.add('play-chest');
        plaque.replaceChildren(element('span', '💎', 'play-chest-gem'), element('span', '', 'play-chest-lid'));
        finish.classList.add('play-certificate');
        finish.append(button('In giấy chứng nhận', 'play-print', () => window.print()));
    } else {
        finish.classList.remove('play-certificate');
    }
    finish.hidden = false;
    if (achieved) {
        playNotes([67, 72, 76, 79, 84], .09, .17);
        applause();
        celebrate(byId('play-confetti'), true);
    }
    heading.focus();
}
