'use strict';

const { app, BrowserWindow, ipcMain } = require('electron');
const path = require('node:path');
const { ApiClient } = require('./api.cjs');

const api = new ApiClient();
let window;

function registerHandler(name, handler) {
    ipcMain.handle(name, async (event, ...args) => {
        if (!window || event.sender !== window.webContents || event.senderFrame !== window.webContents.mainFrame) {
            throw new Error('Unauthorized request.');
        }
        return handler(...args);
    });
}

registerHandler('login', (server, email, password) => api.login(server, email, password));
registerHandler('logout', () => api.logout());
registerHandler('decks', () => api.decks());
registerHandler('cards', deckId => api.cards(deckId));
registerHandler('sessions', () => api.sessions());
registerHandler('save-score', data => api.saveScore(data));

app.whenReady().then(() => {
    window = new BrowserWindow({
        width: 1100, height: 800, minWidth: 650, minHeight: 600,
        webPreferences: {
            preload: path.join(__dirname, 'preload.cjs'),
            contextIsolation: true,
            nodeIntegration: false,
            sandbox: true,
        },
    });
    window.webContents.setWindowOpenHandler(() => ({ action: 'deny' }));
    window.webContents.on('will-navigate', event => event.preventDefault());
    window.loadFile(path.join(__dirname, 'index.html'));
});

app.on('window-all-closed', () => app.quit());
