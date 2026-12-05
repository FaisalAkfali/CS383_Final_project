// [LARAVEL UPDATE] Replaced hardcoded array with an empty array that will be populated by the API
let PAIR_DEFINITIONS = [];

let currentCards = [];
let lockBoard = false;
let firstCard = null;
let secondCard = null;
let moves = 0;
let matchedPairs = 0;
let aiMode = 'off';
let aiMemory = [];
let challengeAIRound = false;
let openingPeekTimer = null;
let totalPairs = 0;
let gameStartedAt = 0;
let completedDurationSeconds = null;
let scoreSaved = false;
let gameGeneration = 0;

let gameContainer;
let matchCounterSpan;
let moveCounterSpan;
let totalPairsSpan;
let resetBtn;
let statusMsgDiv;

window.moves = moves;
window.matchedPairs = matchedPairs;
window.aiMode = aiMode;
window.totalPairs = totalPairs;

function gameText(key, variables = {}) {
    let message = window.GAME_CONFIG.messages[key];
    for (const [name, value] of Object.entries(variables)) {
        message = message.replaceAll(':' + name, String(value));
    }
    return message;
}

function updateCardAccessibility(element, card) {
    const key = card.matched ? 'matched' : card.flipped ? 'revealed' : 'hidden';
    element.setAttribute('aria-label', gameText(key, { position: card.position, label: card.display || gameText('card') }));
    element.disabled = card.matched;
}

function shuffleArray(arr) {
    for (let i = arr.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [arr[i], arr[j]] = [arr[j], arr[i]];
    }
    return arr;
}

function createDeck() {
    let deck = [];
    PAIR_DEFINITIONS.forEach(pair => {
        const sharedData = { framework: pair.framework, display: pair.display, img: pair.img, matched: false, flipped: false };
        deck.push({ ...sharedData, id: crypto.randomUUID ? crypto.randomUUID() : Math.random() + '-a' });
        deck.push({ ...sharedData, id: crypto.randomUUID ? crypto.randomUUID() : Math.random() + '-b' });
    });
    return shuffleArray(deck); 
}

function updateUIStats() {
    if (matchCounterSpan) matchCounterSpan.textContent = matchedPairs;
    if (moveCounterSpan) moveCounterSpan.textContent = moves;
    
    window.moves = moves;
    window.matchedPairs = matchedPairs;
}

function setStatusMessage(msg, isError = false) {
    if (statusMsgDiv) {
        statusMsgDiv.textContent = msg;
        statusMsgDiv.style.borderLeftColor = isError ? "#e74c3c" : "#f0b27a";
    }
}

function renderGameGrid() {
    if (!gameContainer) {
        console.error("Game container not found!");
        return;
    }
    
    gameContainer.innerHTML = "";
    
    if (!currentCards || currentCards.length === 0) {
        console.error("No cards to render!");
        return;
    }
    
    currentCards.forEach((card, index) => {
        card.position = index + 1;
        const cardDiv = document.createElement("button");
        cardDiv.type = 'button';
        cardDiv.className = `memory-card ${card.flipped ? 'flip' : ''} ${card.matched ? 'matched' : ''}`;
        cardDiv.setAttribute("data-id", card.id);
        updateCardAccessibility(cardDiv, card);

        const frontDiv = document.createElement("div");
        frontDiv.className = "front-face";
        
        // FORCE IMAGE TO FILL CARD
        const imgFront = document.createElement("img");
        imgFront.alt = '';
        imgFront.src = card.img;
        imgFront.style.width = "100%";
        imgFront.style.height = "100%";
        imgFront.style.objectFit = "cover";
        imgFront.style.position = "absolute";
        imgFront.style.top = "0";
        imgFront.style.left = "0";
        
        imgFront.onerror = function() {
            this.style.display = "none";
            const fallback = document.createElement("div");
            fallback.style.width = "100%";
            fallback.style.height = "100%";
            fallback.style.display = "flex";
            fallback.style.alignItems = "center";
            fallback.style.justifyContent = "center";
            fallback.style.fontSize = "2rem";
            fallback.style.background = "#fcf6e8";
            fallback.textContent = card.display || "🎴";
            frontDiv.appendChild(fallback);
        };
        
        frontDiv.appendChild(imgFront);

        const backDiv = document.createElement("div");
        backDiv.className = "back-face";
        const imgBack = document.createElement("img");
        imgBack.alt = '';
        
        // [LARAVEL UPDATE] Point to the asset folder properly via the global config
        imgBack.src = new URL('game/images/Cards/Back_Face_Card/Back Face Card.png', window.GAME_CONFIG.imageBaseUrl).href;
        
        imgBack.style.width = "100%";
        imgBack.style.height = "100%";
        imgBack.style.objectFit = "cover";
        imgBack.style.position = "absolute";
        imgBack.style.top = "0";
        imgBack.style.left = "0";
        
        imgBack.onerror = function() {
            this.style.display = "none";
            const fallback = document.createElement("div");
            fallback.style.width = "100%";
            fallback.style.height = "100%";
            fallback.style.display = "flex";
            fallback.style.alignItems = "center";
            fallback.style.justifyContent = "center";
            fallback.style.fontSize = "2rem";
            fallback.style.background = "#2d2b1f";
            fallback.style.color = "#8b6914";
            fallback.textContent = "★";
            backDiv.appendChild(fallback);
        };
        
        backDiv.appendChild(imgBack);
        cardDiv.appendChild(frontDiv);
        cardDiv.appendChild(backDiv);

        cardDiv.addEventListener("click", () => {
            if (lockBoard || card.matched) return;

            if (aiMode === 'challenge' && firstCard && !secondCard && card.id === firstCard.id && card.flipped) {
                const cardObj = currentCards.find(c => c.id === card.id);
                if (cardObj) {
                    cardObj.flipped = false;
                    aiMemory = aiMemory.filter(m => m.id !== card.id);
                }
                cardDiv.classList.remove("flip");
                updateCardAccessibility(cardDiv, card);
                firstCard = null;
                challengeAIRound = false;
                setStatusMessage(gameText('pickAnother'));
                return;
            }

            if (card.flipped) return;
            if (aiMode === 'challenge') challengeAIRound = false;
            flipCardLogic(card.id, cardDiv);
        });

        gameContainer.appendChild(cardDiv);
    });
    updateMemoryGridLayout();
}

function clearOpeningPeekTimer() {
    if (openingPeekTimer !== null) {
        clearTimeout(openingPeekTimer);
        openingPeekTimer = null;
    }
}

function runOpeningPeek(durationMs) {
    clearOpeningPeekTimer();
    if (!gameContainer || !currentCards.length) return;
    lockBoard = true;
    firstCard = null;
    secondCard = null;
    currentCards.forEach(c => {
        if (!c.matched) c.flipped = true;
    });
    renderGameGrid();
    setStatusMessage(gameText('memorize', { seconds: durationMs / 1000 }));

    openingPeekTimer = setTimeout(() => {
        openingPeekTimer = null;
        currentCards.forEach(c => {
            if (!c.matched) c.flipped = false;
        });
        lockBoard = false;
        renderGameGrid();
        setStatusMessage(gameText('mode', { mode: window.GAME_CONFIG.modes[aiMode] }));
    }, durationMs);
}

function updateMemoryGridLayout() {
    if (!gameContainer) return;
    if (!currentCards.length) return;
    const cols = 4;
    const rows = Math.ceil(currentCards.length / cols);
    gameContainer.style.setProperty('--grid-cols', String(cols));
    gameContainer.style.setProperty('--grid-rows', String(rows));
}

function flipCardLogic(cardId, cardElement) {
    const cardObj = currentCards.find(c => c.id === cardId);
    if (!cardObj) return;
    
    cardObj.flipped = true;
    cardElement.classList.add("flip");
    updateCardAccessibility(cardElement, cardObj);
    setStatusMessage(gameText('revealed', { position: cardObj.position, label: cardObj.display || gameText('card') }));

    if (!aiMemory.find(m => m.id === cardId)) {
        aiMemory.push({ id: cardId, framework: cardObj.framework });
    }

    if (!firstCard) {
        firstCard = { id: cardId, framework: cardObj.framework, element: cardElement };
        handleHelperAI();
    } else if (!secondCard && firstCard.id !== cardId) {
        secondCard = { id: cardId, framework: cardObj.framework, element: cardElement };
        moves++;
        updateUIStats();
        checkMatch();
    }
}

function checkMatch() {
    const isMatch = firstCard.framework === secondCard.framework;
    lockBoard = true;

    if (isMatch) {
        const c1 = currentCards.find(c => c.id === firstCard.id);
        const c2 = currentCards.find(c => c.id === secondCard.id);
        if (c1) c1.matched = true;
        if (c2) c2.matched = true;
        firstCard.element.classList.add("matched");
        secondCard.element.classList.add("matched");
        if (c1) updateCardAccessibility(firstCard.element, c1);
        if (c2) updateCardAccessibility(secondCard.element, c2);
        matchedPairs++;
        updateUIStats();
        
        firstCard = null;
        secondCard = null;
        lockBoard = false;

        if (matchedPairs === totalPairs) {
            completedDurationSeconds = Math.ceil((performance.now() - gameStartedAt) / 1000);
            setStatusMessage(window.GAME_CONFIG.canSave
                ? gameText('winSave')
                : gameText('winGuest'));
            showCelebration();
        } else {
            if (aiMode === 'challenge') {
                if (challengeAIRound) {
                    handlePostMoveAI();
                } else {
                    setStatusMessage(gameText('match'));
                }
            } else {
                handlePostMoveAI();
            }
        }
    } else {
        firstCard.element.classList.add("mismatch");
        secondCard.element.classList.add("mismatch");
        
        setTimeout(() => {
            const c1 = currentCards.find(c => c.id === firstCard.id);
            const c2 = currentCards.find(c => c.id === secondCard.id);
            if (c1) c1.flipped = false;
            if (c2) c2.flipped = false;
            firstCard.element.classList.remove("flip", "mismatch");
            secondCard.element.classList.remove("flip", "mismatch");
            if (c1) updateCardAccessibility(firstCard.element, c1);
            if (c2) updateCardAccessibility(secondCard.element, c2);
            firstCard = null;
            secondCard = null;
            lockBoard = false;
            if (aiMode === 'challenge' && challengeAIRound) {
                challengeAIRound = false;
                setStatusMessage(gameText('yourTurn'));
            } else {
                handlePostMoveAI();
            }
        }, 800);
    }
}

function showCelebration() {
    for(let i = 0; i < 30; i++) {
        const confetti = document.createElement('div');
        confetti.style.position = 'fixed';
        confetti.style.left = Math.random() * 100 + 'vw';
        confetti.style.top = '-10px';
        confetti.style.width = '8px';
        confetti.style.height = '8px';
        confetti.style.background = 'hsl(' + Math.random() * 360 + ', 100%, 50%)';
        confetti.style.animation = 'fall ' + (Math.random() * 3 + 2) + 's linear';
        confetti.style.zIndex = '9999';
        document.body.appendChild(confetti);
        setTimeout(() => confetti.remove(), 3000);
    }
}

function handleHelperAI() {
    if (aiMode !== 'helper' || !firstCard) return;
    
    const match = aiMemory.find(m => m.framework === firstCard.framework && m.id !== firstCard.id);
    if (match) {
        const el = document.querySelector(`[data-id="${match.id}"]`);
        if (el) {
            el.style.filter = "brightness(1.5) drop-shadow(0 0 10px yellow)";
            setTimeout(() => el.style.filter = "", 800);
        }
        setStatusMessage(gameText('helper'));
    }
}

function handlePostMoveAI() {
    if (aiMode === 'challenge' && !lockBoard && matchedPairs < totalPairs) {
        lockBoard = true;
        setStatusMessage(gameText('aiTurn'));
        setTimeout(runChallengeAI, 1000);
    } else if (aiMode === 'sabotage' && moves > 0 && moves % 3 === 0 && !lockBoard && matchedPairs < totalPairs) {
        triggerSabotage();
    }
}

function runChallengeAI() {
    if (matchedPairs === totalPairs) {
        lockBoard = false;
        return;
    }
    
    let card1, card2;
    const pair = findMatchInAIMemory();
    const available = currentCards.filter(c => !c.matched && !c.flipped);
    
    if (available.length < 2) {
        lockBoard = false;
        return;
    }

    if (pair && pair[0] && pair[1]) {
        card1 = pair[0];
        card2 = pair[1];
    } else {
        const randomIndex1 = Math.floor(Math.random() * available.length);
        card1 = available[randomIndex1];
        let available2 = available.filter(c => c.id !== card1.id);
        const randomIndex2 = Math.floor(Math.random() * available2.length);
        card2 = available2[randomIndex2];
    }

    const el1 = document.querySelector(`[data-id="${card1.id}"]`);
    const el2 = document.querySelector(`[data-id="${card2.id}"]`);
    
    if (el1 && el2) {
        challengeAIRound = true;
        setTimeout(() => {
            flipCardLogic(card1.id, el1);
            setTimeout(() => {
                flipCardLogic(card2.id, el2);
                setTimeout(() => {
                    lockBoard = false;
                }, 500);
            }, 500);
        }, 300);
    } else {
        lockBoard = false;
    }
}

function triggerSabotage() {
    setStatusMessage(gameText('sabotage'));
    
    const unmatched = currentCards.filter(c => !c.matched);
    if (unmatched.length > 0) {
        const shuffled = shuffleArray([...unmatched]);
        let i = 0;
        currentCards = currentCards.map(c => c.matched ? c : shuffled[i++]);
        
        currentCards.forEach(c => { c.flipped = !!c.matched; });
        firstCard = null;
        secondCard = null;
        
        renderGameGrid();
    }
}

function findMatchInAIMemory() {
    for (let i = 0; i < aiMemory.length; i++) {
        for (let j = i + 1; j < aiMemory.length; j++) {
            if (aiMemory[i].framework === aiMemory[j].framework) {
                const c1 = currentCards.find(c => c.id === aiMemory[i].id);
                const c2 = currentCards.find(c => c.id === aiMemory[j].id);
                if (c1 && c2 && !c1.matched && !c2.matched) {
                    return [c1, c2];
                }
            }
        }
    }
    return null;
}

async function startGame(mode) {
    const menuStatus = document.getElementById("menuStatus");
    const buttons = document.querySelectorAll('.mode-btn');
    buttons.forEach(button => { button.disabled = true; });
    menuStatus.textContent = gameText('loading');

    try {
        if (!window.GAME_CONFIG.dataUrl) {
            throw new Error(gameText('noDeck'));
        }

        const response = await fetch(window.GAME_CONFIG.dataUrl, {
            headers: { 'Accept': 'application/json' }
        });
        if (!response.ok) {
            throw new Error(gameText('loadError', { status: response.status }));
        }

        const cards = await response.json();
        if (!Array.isArray(cards) || cards.length === 0) {
            throw new Error(gameText('emptyDeck'));
        }

        const pairs = new Map();
        cards.forEach(card => {
            if (card.pair_id == null || !card.image_path) {
                throw new Error(gameText('invalidDeck'));
            }
            if (!pairs.has(card.pair_id)) {
                pairs.set(card.pair_id, {
                    framework: card.pair_id,
                    display: card.label,
                    img: new URL(card.image_path, window.GAME_CONFIG.imageBaseUrl).href
                });
            }
        });
        PAIR_DEFINITIONS = Array.from(pairs.values());
        totalPairs = PAIR_DEFINITIONS.length;
        window.totalPairs = totalPairs;
        totalPairsSpan.textContent = totalPairs;
    } catch (error) {
        console.error("Failed to load cards", error);
        menuStatus.textContent = error.message || gameText('loadFallback');
        return;
    } finally {
        buttons.forEach(button => { button.disabled = false; });
    }

    menuStatus.textContent = "";
    aiMode = mode;
    window.aiMode = mode;
    aiMemory = [];
    
    const startScreen = document.getElementById("startScreen");
    if (startScreen) {
        startScreen.classList.add("hidden");
    }
    document.getElementById("gameToolbar").inert = false;
    
    resetGame();
}

function resetGame() {
    gameGeneration++;
    gameStartedAt = performance.now();
    completedDurationSeconds = null;
    scoreSaved = false;
    const saveBtn = document.getElementById('saveScoreBtn');
    if (saveBtn) saveBtn.disabled = false;
    clearOpeningPeekTimer();
    lockBoard = false;
    firstCard = null;
    secondCard = null;
    moves = 0;
    matchedPairs = 0;
    aiMemory = [];
    challengeAIRound = false;
    
    updateUIStats();
    currentCards = createDeck();
    runOpeningPeek(1000);
}

document.addEventListener("DOMContentLoaded", function() {
    gameContainer = document.getElementById("memoryGameGrid");
    matchCounterSpan = document.getElementById("matchCounter");
    moveCounterSpan = document.getElementById("moveCounter");
    totalPairsSpan = document.getElementById("totalPairs");
    statusMsgDiv = document.getElementById("statusMessage");

    const gameNav = document.getElementById("gameNav");
    const gameNavToggle = document.getElementById("gameNavToggle");
    function closeGameNav() {
        gameNav.classList.remove("is-open");
        gameNavToggle.setAttribute("aria-expanded", "false");
    }
    gameNavToggle.addEventListener("click", function() {
        const isOpen = gameNav.classList.toggle("is-open");
        gameNavToggle.setAttribute("aria-expanded", String(isOpen));
    });
    document.addEventListener("click", function(event) {
        if (!gameNav.contains(event.target) && !gameNavToggle.contains(event.target)) {
            closeGameNav();
        }
    });
    document.addEventListener("keydown", function(event) {
        if (event.key === "Escape" && gameNav.classList.contains("is-open")) {
            closeGameNav();
            gameNavToggle.focus();
        }
    });
    
    if (totalPairsSpan) {
        totalPairsSpan.textContent = totalPairs;
    }

    let gridLayoutResizeTimer;
    window.addEventListener("resize", function() {
        if (window.innerWidth > 767) closeGameNav();
        clearTimeout(gridLayoutResizeTimer);
        gridLayoutResizeTimer = setTimeout(updateMemoryGridLayout, 120);
    });

    const startScreen = document.getElementById("startScreen");
    if (startScreen) {
        // Setup mode button clicks
        document.querySelectorAll('.mode-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const mode = this.getAttribute('data-mode');
                startGame(mode);
            });
        });
    }

    const resetBtn = document.getElementById("resetGameBtn");
    if (resetBtn) {
        resetBtn.addEventListener('click', function() {
            if (PAIR_DEFINITIONS.length) resetGame();
        });
    }

    const menuBtn = document.getElementById("menuBtn");
    if (menuBtn) {
        menuBtn.addEventListener('click', function() {
            location.reload();
        });
    }
    
    // 5. SAVE SCORE Button Logic (Fetch API)
    const saveBtn = document.getElementById('saveScoreBtn');
    if (saveBtn) {
        saveBtn.addEventListener('click', async function() {
            if (saveBtn.disabled || scoreSaved) return;
            if (window.matchedPairs === window.totalPairs && window.totalPairs > 0 && completedDurationSeconds !== null) {
                const generation = gameGeneration;
                saveBtn.disabled = true;
                try {
                    const finalScore = Math.max(100, 1000 - (window.moves * 10));
                    
                    // Get the CSRF token from the meta tag
                    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

                    const res = await fetch(window.GAME_CONFIG.saveUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({
                            deck_id: window.GAME_CONFIG.deckId,
                            score: finalScore, 
                            moves: window.moves,
                            duration_seconds: completedDurationSeconds
                        })
                    });
                    
                    if (generation === gameGeneration) {
                        if (res.ok) {
                            scoreSaved = true;
                            setStatusMessage(gameText('saved'));
                        } else {
                            setStatusMessage(gameText('saveError', { status: res.status }), true);
                        }
                    }
                } catch (e) {
                    console.error('Failed to save score', e);
                    if (generation === gameGeneration) setStatusMessage(gameText('networkError'), true);
                } finally {
                    if (generation === gameGeneration && !scoreSaved) saveBtn.disabled = false;
                }
            } else {
                setStatusMessage(gameText('completeFirst', { pairs: window.totalPairs }), true);
            }
        });
    }
});

window.startGame = startGame;
window.resetGame = resetGame;