'use strict';

const { contextBridge, ipcRenderer } = require('electron');

contextBridge.exposeInMainWorld('pixelApi', {
    login: (server, email, password) => ipcRenderer.invoke('login', server, email, password),
    logout: () => ipcRenderer.invoke('logout'),
    decks: () => ipcRenderer.invoke('decks'),
    cards: deckId => ipcRenderer.invoke('cards', deckId),
    sessions: () => ipcRenderer.invoke('sessions'),
    saveScore: data => ipcRenderer.invoke('save-score', data),
});
