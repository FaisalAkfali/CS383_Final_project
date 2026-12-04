'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

function element() {
    const listeners = {};
    return {
        children: [], hidden: false, disabled: false, textContent: '', value: '',
        addEventListener(name, callback) { listeners[name] = callback; },
        setAttribute(name, value) { this[name] = value; },
        append(...items) { this.children.push(...items); },
        appendChild(item) { this.children.push(item); },
        replaceChildren(...items) { this.children = items; },
        focus() {},
        querySelector() { return this.submitButton; },
        get selectedOptions() { return this.children.slice(0, 1); },
        async trigger(name) { return listeners[name]?.({ currentTarget: this, preventDefault() {} }); },
    };
}

test('desktop game can be completed and saved once before signing out', async () => {
    const ids = ['message', 'login-section', 'account-section', 'login-form', 'server', 'email', 'password',
        'welcome', 'logout', 'decks', 'play', 'refresh', 'history', 'game-section', 'game-title', 'game-stats', 'board', 'reset', 'save'];
    const elements = Object.fromEntries(ids.map(id => [id, element()]));
    elements['login-form'].submitButton = element();
    elements.decks.value = '7';
    const saved = [];
    const api = {
        login: async () => ({ name: 'Player' }),
        logout: async () => {},
        decks: async () => [{ id: 7, name: 'Test deck', difficulty: 'easy' }],
        sessions: async () => [],
        cards: async () => [{ pairId: 1, label: 'Star', imageUrl: 'http://localhost/star.png' }],
        saveScore: async data => { saved.push(data); },
    };
    const document = { getElementById: id => elements[id], createElement: element };
    const source = fs.readFileSync(path.join(__dirname, '..', 'renderer.js'), 'utf8');
    vm.runInNewContext(source, {
        document, window: { pixelApi: api }, performance: { now: () => 5000 },
        setTimeout, clearTimeout, Math,
    });

    await elements['login-form'].trigger('submit');
    assert.equal(elements['account-section'].hidden, false);
    await elements.play.trigger('click');
    assert.equal(elements.board.children.length, 2);
    await elements.board.children[0].trigger('click');
    await elements.board.children[1].trigger('click');
    assert.equal(elements.save.hidden, false);
    await elements.save.trigger('click');
    await elements.save.trigger('click');
    assert.equal(saved.length, 1);
    assert.equal(saved[0].deck_id, 7);
    assert.equal(saved[0].moves, 1);
    assert.equal(elements.save.hidden, true);
    await elements.logout.trigger('click');
    assert.equal(elements['login-section'].hidden, false);
    assert.equal(elements.message.textContent, 'Signed out.');
});
