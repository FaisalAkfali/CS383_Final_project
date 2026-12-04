'use strict';

const $ = id => document.getElementById(id);
let busy = false;
let deck = null;
let cards = [];
let first = null;
let locked = false;
let moves = 0;
let matches = 0;
let startedAt = 0;
let duration = null;
let mismatchTimer = null;

function message(text) {
    $('message').textContent = text;
}

function setBusy(value) {
    busy = value;
    for (const id of ['play', 'refresh', 'logout', 'reset', 'save']) $(id).disabled = value;
}

function shuffle(items) {
    for (let i = items.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [items[i], items[j]] = [items[j], items[i]];
    }
    return items;
}

function renderCard(card, index) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'card';
    button.disabled = card.matched;
    const visible = card.revealed || card.matched;
    button.setAttribute('aria-label', visible ? `Card ${index + 1}: ${card.label || 'card'}${card.matched ? ', matched' : ''}` : `Hidden card ${index + 1}`);
    if (visible) {
        const image = document.createElement('img');
        image.src = card.imageUrl;
        image.alt = '';
        const label = document.createElement('span');
        label.textContent = card.label || 'Card';
        button.append(image, label);
    } else {
        button.textContent = '?';
    }
    button.addEventListener('click', () => selectCard(index));
    return button;
}

function renderGame() {
    $('board').replaceChildren(...cards.map(renderCard));
    $('game-stats').textContent = `Matches: ${matches} / ${cards.length / 2} · Moves: ${moves}`;
}

function selectCard(index) {
    const card = cards[index];
    if (busy || locked || card.matched || card.revealed) return;
    card.revealed = true;
    message(`Card ${index + 1}: ${card.label || 'Card'}`);

    if (first === null) {
        first = index;
        renderGame();
        $('board').children[index].focus();
        return;
    }

    moves++;
    const firstCard = cards[first];
    if (firstCard.pairId === card.pairId) {
        firstCard.matched = card.matched = true;
        matches++;
        first = null;
        if (matches === cards.length / 2) {
            duration = Math.ceil((performance.now() - startedAt) / 1000);
            $('save').hidden = false;
            message('You won! Save your score.');
        } else {
            message('Match found.');
        }
        renderGame();
    } else {
        locked = true;
        renderGame();
        $('board').children[index].focus();
        mismatchTimer = setTimeout(() => {
            firstCard.revealed = card.revealed = false;
            first = null;
            locked = false;
            renderGame();
            $('board').children[index].focus();
            message('No match. Try again.');
        }, 800);
    }
}

function resetGame() {
    clearTimeout(mismatchTimer);
    first = null;
    locked = false;
    moves = matches = 0;
    duration = null;
    cards = shuffle(cards.map(card => ({ ...card, revealed: false, matched: false })));
    startedAt = performance.now();
    $('save').hidden = true;
    renderGame();
    message('Choose two cards.');
}

async function loadData() {
    const [decks, sessions] = await Promise.all([window.pixelApi.decks(), window.pixelApi.sessions()]);
    if (!Array.isArray(decks) || !Array.isArray(sessions)) throw new Error('The server returned invalid data.');
    $('decks').replaceChildren(...decks.map(item => {
        const option = document.createElement('option');
        option.value = item.id;
        option.textContent = `${item.name} (${item.difficulty})`;
        return option;
    }));
    $('play').disabled = decks.length === 0;
    const history = $('history');
    history.replaceChildren();
    if (!sessions.length) {
        history.textContent = 'No saved games yet.';
        return;
    }
    const table = document.createElement('table');
    const header = document.createElement('tr');
    for (const name of ['Deck', 'Score', 'Moves', 'Date']) {
        const th = document.createElement('th');
        th.scope = 'col';
        th.textContent = name;
        header.appendChild(th);
    }
    const head = document.createElement('thead');
    head.appendChild(header);
    table.appendChild(head);
    const body = document.createElement('tbody');
    for (const session of sessions) {
        const row = document.createElement('tr');
        for (const value of [session.deck?.name || 'Unknown', session.score, session.moves, session.completed_at]) {
            const cell = document.createElement('td');
            cell.textContent = value;
            row.appendChild(cell);
        }
        body.appendChild(row);
    }
    table.appendChild(body);
    history.appendChild(table);
}

$('login-form').addEventListener('submit', async event => {
    event.preventDefault();
    const submit = event.currentTarget.querySelector('button');
    submit.disabled = true;
    try {
        const user = await window.pixelApi.login($('server').value, $('email').value, $('password').value);
        $('password').value = '';
        $('welcome').textContent = `Welcome, ${user.name}`;
        $('login-section').hidden = true;
        $('account-section').hidden = false;
        setBusy(true);
        await loadData();
        message('Select a deck to play.');
    } catch (error) {
        message(error.message);
    } finally {
        submit.disabled = false;
        setBusy(false);
    }
});

$('play').addEventListener('click', async () => {
    const deckId = Number($('decks').value);
    if (!deckId) return message('No playable decks are available.');
    setBusy(true);
    try {
        const definitions = await window.pixelApi.cards(deckId);
        const pairs = new Map();
        for (const card of definitions) {
            if (!Number.isSafeInteger(card.pairId) || !card.imageUrl) throw new Error('The deck contains invalid cards.');
            if (!pairs.has(card.pairId)) pairs.set(card.pairId, card);
        }
        if (!pairs.size) throw new Error('This deck has no cards.');
        deck = deckId;
        cards = [...pairs.values()].flatMap(card => [{ ...card }, { ...card }]);
        $('game-title').textContent = $('decks').selectedOptions[0].textContent;
        $('game-section').hidden = false;
        resetGame();
    } catch (error) {
        message(error.message);
    } finally {
        setBusy(false);
    }
});

$('reset').addEventListener('click', resetGame);
$('save').addEventListener('click', async () => {
    if (duration === null || busy) return;
    setBusy(true);
    try {
        await window.pixelApi.saveScore({
            deck_id: deck, score: Math.max(100, 1000 - moves * 10), moves, duration_seconds: duration,
        });
        $('save').hidden = true;
        duration = null;
        message('Score saved.');
        await loadData();
    } catch (error) {
        message(error.message);
    } finally {
        setBusy(false);
    }
});

$('refresh').addEventListener('click', async () => {
    setBusy(true);
    try {
        await loadData();
        message('Data refreshed.');
    } catch (error) {
        message(error.message);
    } finally {
        setBusy(false);
    }
});

$('logout').addEventListener('click', async () => {
    setBusy(true);
    try {
        await window.pixelApi.logout();
        clearTimeout(mismatchTimer);
        $('account-section').hidden = true;
        $('game-section').hidden = true;
        $('login-section').hidden = false;
        message('Signed out.');
    } catch (error) {
        message(error.message);
    } finally {
        setBusy(false);
    }
});
