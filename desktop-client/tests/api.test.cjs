'use strict';

const assert = require('node:assert/strict');
const test = require('node:test');
const { ApiClient, normalizeServer } = require('../api.cjs');

test('only secure servers or loopback HTTP are accepted', () => {
    assert.equal(normalizeServer('http://127.0.0.1:8000/subdir/'), 'http://127.0.0.1:8000/subdir');
    assert.equal(normalizeServer('https://example.test/'), 'https://example.test');
    for (const url of ['http://example.test', 'https://user:password@example.test', 'https://example.test/?x=1', 'file:///local']) {
        assert.throws(() => normalizeServer(url));
    }
});

test('login and logout use the API and keep the token out of the returned user', async () => {
    const calls = [];
    const client = new ApiClient(async (url, options) => {
        calls.push({ url, options });
        return { ok: true, json: async () => url.endsWith('/login') ? { token: 'secret', user: { name: 'Player' } } : { message: 'Signed out' } };
    });
    const user = await client.login('http://localhost:8000/base', 'player@example.test', 'password');
    assert.deepEqual(user, { name: 'Player' });
    await client.logout();
    assert.equal(calls[0].url, 'http://localhost:8000/base/api/login');
    assert.equal(calls[1].options.headers.Authorization, 'Bearer secret');
    assert.equal(client.token, null);
});

test('client surfaces server errors and rejects external card images', async () => {
    const client = new ApiClient(async () => ({ ok: false, status: 422, json: async () => ({ errors: { email: ['Invalid credentials'] } }) }));
    await assert.rejects(client.login('https://example.test', 'a', 'b'), /Invalid credentials/);
    client.server = 'https://example.test/base';
    client.token = 'token';
    client.fetch = async () => ({ ok: true, json: async () => [{ pair_id: 1, image_path: 'https://other.test/card.png' }] });
    await assert.rejects(client.cards(1), /invalid card image/);
});
