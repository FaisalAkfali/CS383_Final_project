import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import vm from 'node:vm';

const script = readFileSync(new URL('../../public/game/script.js', import.meta.url), 'utf8');

function createElement(tagName) {
    const listeners = {};
    const classes = new Set();
    return {
        children: [],
        tagName,
        style: { setProperty(name, value) { this[name] = value; } },
        classList: {
            add: (...names) => names.forEach(name => classes.add(name)),
            remove: (...names) => names.forEach(name => classes.delete(name)),
            contains: name => classes.has(name),
        },
        set innerHTML(value) { if (value === '') this.children = []; },
        appendChild(child) { this.children.push(child); },
        remove() { this.removed = true; },
        setAttribute(name, value) { this[name] = value; },
        getAttribute(name) { return this[name]; },
        addEventListener(name, callback) { listeners[name] = callback; },
        click() { if (!this.disabled) return listeners.click?.call(this, { preventDefault() {} }); },
    };
}

function setupGame(response, dataUrl = 'http://example.test/subdir/play-data/7', width = 1200, saveResponse = { ok: true }) {
    const elements = Object.fromEntries([
        'memoryGameGrid', 'matchCounter', 'moveCounter', 'totalPairs', 'statusMessage',
        'startScreen', 'menuStatus', 'resetGameBtn', 'menuBtn', 'saveScoreBtn', 'gameToolbar',
    ].map(id => [id, createElement()]));
    const mode = createElement();
    mode['data-mode'] = 'off';
    const timers = [];
    let ready;
    let requestedUrl;
    let savedRequest;
    let time = 0;
    let nextId = 0;
    const document = {
        body: createElement(),
        createElement,
        getElementById: id => elements[id],
        querySelector: selector => selector === 'meta[name="csrf-token"]' ? { getAttribute: () => 'csrf' } : null,
        querySelectorAll: selector => selector === '.mode-btn' ? [mode] : [],
        addEventListener: (name, callback) => { if (name === 'DOMContentLoaded') ready = callback; },
    };
    const window = {
        GAME_CONFIG: {
            deckId: 7, dataUrl, saveUrl: 'http://example.test/subdir/play-save', canSave: true, imageBaseUrl: 'http://example.test/subdir/',
            modes: { off: 'Classic' },
            messages: {
                hidden: 'Hidden card :position', revealed: 'Revealed card :position: :label', matched: 'Matched card :position: :label', card: 'Card',
                pickAnother: 'Pick another card', memorize: 'Memorize for :seconds seconds', mode: 'Mode: :mode',
                winSave: 'YOU WIN', winGuest: 'YOU WIN', match: 'Matched', yourTurn: 'Your turn', helper: 'Helper',
                aiTurn: 'AI turn', sabotage: 'Shuffling', loading: 'Loading deck',
                noDeck: 'No playable deck', loadError: 'Could not load (HTTP :status)', emptyDeck: 'Empty deck',
                invalidDeck: 'Invalid cards', loadFallback: 'Could not load', saved: 'Score saved',
                saveError: 'Error saving (HTTP :status)', networkError: 'Network Error', completeFirst: 'Match :pairs pairs',
            },
        },
        addEventListener() {},
        innerWidth: width,
    };
    const context = {
        document, window, URL, Math, console: { error() {} },
        performance: { now: () => time },
        crypto: { randomUUID: () => String(++nextId) },
        fetch: async (url, options) => {
            if (options?.method === 'POST') {
                savedRequest = JSON.parse(options.body);
                return saveResponse;
            }
            requestedUrl = url;
            return response;
        },
        setTimeout: callback => { timers.push(callback); return timers.length; },
        clearTimeout() {},
    };
    vm.runInNewContext(script, context);
    ready();
    return { document, elements, mode, timers, getRequestedUrl: () => requestedUrl, getSavedRequest: () => savedRequest, setTime: value => { time = value; } };
}

test('classic mode loads unique pairs and matches by pair ID, not label', async () => {
    const cards = [
        { pair_id: 1, label: 'Card', image_path: 'one.png' },
        { pair_id: 1, label: 'Card', image_path: 'one.png' },
        { pair_id: 2, label: 'Card', image_path: 'two.png' },
        { pair_id: 2, label: 'Card', image_path: 'two.png' },
    ];
    const game = setupGame({ ok: true, json: async () => cards });

    game.mode.click();
    await new Promise(resolve => setImmediate(resolve));

    assert.equal(game.getRequestedUrl(), 'http://example.test/subdir/play-data/7');
    assert.equal(game.elements.startScreen.classList.contains('hidden'), true);
    assert.equal(game.elements.totalPairs.textContent, 2);
    assert.equal(game.elements.memoryGameGrid.children.length, 4);
    game.timers.shift()();

    const renderedCards = game.elements.memoryGameGrid.children;
    const first = renderedCards[0];
    const firstImage = first.children[0].children[0].src;
    const different = renderedCards.find(card => card.children[0].children[0].src !== firstImage);
    const matching = renderedCards.find(card => card !== first && card.children[0].children[0].src === firstImage);
    first.click();
    different.click();
    assert.equal(game.elements.matchCounter.textContent, 0);
    game.timers.shift()();
    first.click();
    matching.click();
    assert.equal(game.elements.matchCounter.textContent, 1);
    const remaining = renderedCards.filter(card => card !== first && card !== matching && card !== different);
    different.click();
    remaining[0].click();
    assert.equal(game.elements.matchCounter.textContent, 2);
    assert.match(game.elements.statusMessage.textContent, /YOU WIN/);
    game.timers.splice(0).forEach(callback => callback());
    assert.equal(game.document.body.children.length, 30);
    assert.ok(game.document.body.children.every(confetti => confetti.removed));
});

test('saving a completed game records its actual duration and prevents repeat saves', async () => {
    const game = setupGame({ ok: true, json: async () => [{ pair_id: 1, image_path: 'one.png' }] });
    game.setTime(1000);
    game.mode.click();
    await new Promise(resolve => setImmediate(resolve));
    game.timers.shift()();
    game.setTime(7600);
    game.elements.memoryGameGrid.children[0].click();
    game.elements.memoryGameGrid.children[1].click();

    await game.elements.saveScoreBtn.click();

    assert.equal(game.getSavedRequest().duration_seconds, 7);
    assert.equal(game.elements.saveScoreBtn.disabled, true);
    assert.match(game.elements.statusMessage.textContent, /Score saved/);
    game.elements.resetGameBtn.click();
    assert.equal(game.elements.saveScoreBtn.disabled, false);
});

test('a 12-pair deck uses four columns on desktop and two on mobile', async () => {
    const cards = Array.from({ length: 12 }, (_, index) => ({
        pair_id: index + 1,
        image_path: `${index}.png`,
    }));

    for (const [width, columns, rows] of [[1200, '4', '6'], [400, '2', '12']]) {
        const game = setupGame({ ok: true, json: async () => cards }, undefined, width);

        game.mode.click();
        await new Promise(resolve => setImmediate(resolve));

        assert.equal(game.elements.totalPairs.textContent, 12);
        assert.equal(game.elements.memoryGameGrid.children.length, 24);
        assert.equal(game.elements.memoryGameGrid.style['--grid-cols'], columns);
        assert.equal(game.elements.memoryGameGrid.style['--grid-rows'], rows);
    }
});

test('failed deck request leaves the menu usable and displays the error', async () => {
    const game = setupGame({ ok: false, status: 404 });

    game.mode.click();
    await new Promise(resolve => setImmediate(resolve));

    assert.equal(game.elements.startScreen.classList.contains('hidden'), false);
    assert.match(game.elements.menuStatus.textContent, /HTTP 404/);
    assert.equal(game.mode.disabled, false);
});

test('missing deck is reported without making a request', async () => {
    const game = setupGame(null, null);

    game.mode.click();
    await new Promise(resolve => setImmediate(resolve));

    assert.equal(game.getRequestedUrl(), undefined);
    assert.match(game.elements.menuStatus.textContent, /No playable deck/);
    assert.equal(game.mode.disabled, false);
});

test('cards are buttons whose accessible labels follow hidden, revealed and matched states', async () => {
    const game = setupGame({ ok: true, json: async () => [{ pair_id: 1, image_path: 'one.png', label: 'Star' }] });
    game.mode.click();
    await new Promise(resolve => setImmediate(resolve));
    game.timers.shift()();

    const [first, second] = game.elements.memoryGameGrid.children;
    assert.equal(first.tagName, 'button');
    assert.equal(first.type, 'button');
    assert.equal(first['aria-label'], 'Hidden card 1');
    first.click();
    assert.equal(first['aria-label'], 'Revealed card 1: Star');
    assert.equal(game.elements.statusMessage.textContent, 'Revealed card 1: Star');
    second.click();
    assert.equal(first['aria-label'], 'Matched card 1: Star');
    assert.equal(first.disabled, true);
    assert.equal(second.disabled, true);
});
