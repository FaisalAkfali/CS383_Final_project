'use strict';

function normalizeServer(input) {
    const url = new URL(input);
    const loopback = ['localhost', '127.0.0.1', '[::1]'].includes(url.hostname);
    if ((url.protocol !== 'https:' && !(url.protocol === 'http:' && loopback))
        || url.username || url.password || url.search || url.hash) {
        throw new Error('Use HTTPS, or HTTP on localhost, without credentials, a query, or a fragment.');
    }
    return url.href.replace(/\/+$/, '');
}

class ApiClient {
    constructor(fetchImpl = fetch) {
        this.fetch = fetchImpl;
        this.server = null;
        this.token = null;
    }

    async request(path, { method = 'GET', body, token = this.token, server = this.server } = {}) {
        if (!server) throw new Error('Sign in before using the client.');
        const headers = { Accept: 'application/json' };
        if (body !== undefined) headers['Content-Type'] = 'application/json';
        if (token) headers.Authorization = `Bearer ${token}`;
        const response = await this.fetch(`${server}/api${path}`, {
            method, headers, body: body === undefined ? undefined : JSON.stringify(body),
            redirect: 'error', signal: AbortSignal.timeout(15000),
        });
        const payload = await response.json().catch(() => null);
        if (!response.ok) {
            throw new Error(payload?.errors ? Object.values(payload.errors).flat().join(' ') : payload?.message || `Server error (HTTP ${response.status}).`);
        }
        if (!payload || typeof payload !== 'object') throw new Error('The server returned an invalid response.');
        return payload;
    }

    async login(serverInput, email, password) {
        const server = normalizeServer(serverInput);
        const result = await this.request('/login', {
            server, token: null, method: 'POST', body: { email, password, device_name: 'Pixel Memory Desktop' },
        });
        if (typeof result.token !== 'string' || !result.token || !result.user?.name) {
            throw new Error('The server returned an invalid login response.');
        }
        this.server = server;
        this.token = result.token;
        return result.user;
    }

    async logout() {
        await this.request('/logout', { method: 'POST' });
        this.server = null;
        this.token = null;
    }

    async decks() {
        return (await this.request('/decks')).data;
    }

    async cards(deckId) {
        if (!Number.isSafeInteger(deckId) || deckId < 1) throw new Error('Invalid deck.');
        const cards = await this.request(`/decks/${deckId}/cards`);
        if (!Array.isArray(cards)) throw new Error('The server returned invalid cards.');
        return cards.map(card => {
            if (typeof card.image_path !== 'string' || !card.image_path) throw new Error('The server returned an invalid card image.');
            const image = new URL(card.image_path, `${this.server}/`);
            if (image.origin !== new URL(this.server).origin || !image.pathname.startsWith(new URL(`${this.server}/`).pathname)) {
                throw new Error('The server returned an invalid card image.');
            }
            return { pairId: card.pair_id, label: card.label, imageUrl: image.href };
        });
    }

    async sessions() {
        return (await this.request('/sessions')).data;
    }

    async saveScore(data) {
        return this.request('/sessions', { method: 'POST', body: data });
    }
}

module.exports = { ApiClient, normalizeServer };
