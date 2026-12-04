'use strict';

const assert = require('node:assert/strict');
const test = require('node:test');
const { ApiClient } = require('../api.cjs');

test('desktop API client signs in, loads a deck, saves a score, and signs out', {
    skip: !process.env.PIXEL_TEST_URL || !process.env.PIXEL_TEST_EMAIL || !process.env.PIXEL_TEST_PASSWORD,
}, async () => {
    const client = new ApiClient();
    await client.login(process.env.PIXEL_TEST_URL, process.env.PIXEL_TEST_EMAIL, process.env.PIXEL_TEST_PASSWORD);
    try {
        const decks = await client.decks();
        assert.ok(decks.length > 0);
        const cards = await client.cards(decks[0].id);
        assert.ok(cards.length > 0);
        const image = await fetch(cards[0].imageUrl);
        assert.equal(image.ok, true);
        await client.saveScore({ deck_id: decks[0].id, score: 850, moves: 15, duration_seconds: 30 });
        const sessions = await client.sessions();
        assert.equal(sessions[0].score, 850);
    } finally {
        await client.logout();
    }
});
