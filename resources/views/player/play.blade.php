<!DOCTYPE html>
<html class="game-page" lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pixel Memory | {{ auth()->user()?->name ?? __('Guest') }}</title>
    <!-- Load your original CSS via Laravel asset helper -->
    <link rel="stylesheet" href="{{ asset('game/style.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/arabic-pixel.css') }}">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</head>
<body>
    <div class="animated-bg"></div>

    <!-- Game Header -->
    <div class="game-toolbar" id="gameToolbar" inert>
        <div class="game-header">
            <button type="button" class="reset-btn game-nav-toggle" id="gameNavToggle" aria-label="{{ __('Account and language') }}" aria-expanded="false" aria-controls="gameNav">☰</button>
            <div class="game-nav" id="gameNav">
                <span>{{ auth()->user()?->name ?? __('Guest') }}</span>
                <x-language-switcher button-class="reset-btn" />
                @auth
                <a href="{{ route('dashboard') }}" class="reset-btn">{{ __('Dashboard') }}</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="reset-btn">{{ __('Log Out') }}</button>
                </form>
                @else
                <a href="{{ route('login') }}" class="reset-btn">{{ __('Log in') }}</a>
                <a href="{{ route('register') }}" class="reset-btn">{{ __('Register') }}</a>
                @endauth
            </div>
            @if (auth()->user()?->hasAnyRole(['admin', 'player']))
            <button id="saveScoreBtn" class="reset-btn">{{ __('Save score') }}</button>
            @endif
        </div>
        <div class="game-panel">
            <div class="stat-box" aria-live="polite">{{ __('Matches') }} <span dir="ltr"><span id="matchCounter">0</span> / <span id="totalPairs">12</span></span></div>
            <div class="stat-box" aria-live="polite">{{ __('Moves') }} <span id="moveCounter">0</span></div>
            <button class="reset-btn" id="resetGameBtn">{{ __('Reset') }}</button>
            <button class="reset-btn" id="menuBtn">{{ __('Menu') }}</button>
        </div>
    </div>

    <div class="message-area" id="statusMessage" role="status" aria-live="polite">{{ __('Choose a mode below to start') }}</div>

    <section class="memory-game" id="memoryGameGrid"></section>

    <div id="startScreen" class="start-overlay">
        <div class="menu-box">
            <h1 class="pixel-title">PIXEL MEMORY</h1>
            <div style="display: flex; justify-content: center;"><x-language-switcher button-class="reset-btn" /></div>
            <div class="menu-box-nav flex" style="justify-content: center; flex-wrap: wrap; gap: 10px; margin-bottom: 22px;">
                @auth
                    <a href="{{ route('dashboard') }}" class="reset-btn">{{ __('Dashboard') }}</a>
                @else
                    <a href="{{ route('login') }}" class="reset-btn">{{ __('Log in') }}</a>
                @endauth
            </div>
            <div class="mode-options">
                <button class="mode-btn" data-mode="off">
                    <span class="mode-icon">🕹️</span> 
                    <div>{{ __('Classic') }} <small>{{ __('Solo practice') }}</small></div>
                </button>
                <button class="mode-btn challenge" data-mode="challenge">
                    <span class="mode-icon">🤖</span> 
                    <div>{{ __('Challenge') }} <small>{{ __('VS AI Opponent') }}</small></div>
                </button>
                <button class="mode-btn helper" data-mode="helper">
                    <span class="mode-icon">🧚</span> 
                    <div>{{ __('Helper') }} <small>{{ __('AI gives hints') }}</small></div>
                </button>
                <button class="mode-btn sabotage" data-mode="sabotage">
                    <span class="mode-icon">😈</span> 
                    <div>{{ __('Sabotage') }} <small>{{ __('AI shuffles cards') }}</small></div>
                </button>
            </div>
            <p id="menuStatus" role="alert"></p>
        </div>
    </div>

    <div class="pixel-corners"></div>

    <!-- Inject Laravel Config for the JS to read -->
    <script>
        window.GAME_CONFIG = {
            deckId: @js($deckId),
            dataUrl: @js($deckId ? route('play.data', $deckId) : null),
            saveUrl: @js(route('play.save')),
            canSave: @js(auth()->user()?->hasAnyRole(['admin', 'player']) ?? false),
            imageBaseUrl: @js(asset('')),
            messages: @js([
                'hidden' => __('Hidden card :position'),
                'revealed' => __('Revealed card :position: :label'),
                'matched' => __('Matched card :position: :label'),
                'card' => __('Card'),
                'pickAnother' => __('Pick another card — still your turn!'),
                'memorize' => __('Memorize the board — cards hide in :seconds seconds...'),
                'mode' => __('Mode: :mode — pick two cards!'),
                'winSave' => auth()->user()?->hasAnyRole(['admin', 'player']) ? __('YOU WIN! Click SAVE SCORE to record!') : '',
                'winGuest' => __('YOU WIN! Sign in to save future scores.'),
                'match' => __('You matched! Pick two more cards.'),
                'yourTurn' => __('YOUR TURN!'),
                'helper' => __('HELPER: I remember this one!'),
                'aiTurn' => __("AI'S TURN..."),
                'sabotage' => __('SABOTAGE: SHUFFLING BOARD!'),
                'loading' => __('Loading deck...'),
                'noDeck' => __('No playable deck is available. Ask an administrator to set up a deck.'),
                'loadError' => __('Could not load the deck (HTTP :status). Please try again.'),
                'emptyDeck' => __('This deck has no cards. Ask an administrator to set up a deck.'),
                'invalidDeck' => __('This deck contains invalid cards. Ask an administrator to check the deck.'),
                'loadFallback' => __('Could not load the deck. Please try again.'),
                'saved' => __('Score saved to Laravel database!'),
                'saveError' => __('Error saving score (HTTP :status)'),
                'networkError' => __('Network Error'),
                'completeFirst' => __('Complete the game first! Match all :pairs pairs.'),
            ]),
            modes: @js(['off' => __('Classic'), 'challenge' => __('Challenge'), 'helper' => __('Helper'), 'sabotage' => __('Sabotage')])
        };
    </script>

    <!-- Load the modified script.js -->
    <script src="{{ asset('game/script.js') }}"></script>
    
    <!-- Particles background script -->
    <script>
        const bgElement = document.querySelector('.animated-bg');
        if(bgElement) {
            for(let i = 0; i < 50; i++) {
                const particle = document.createElement('div');
                particle.className = 'pixel-particle';
                particle.style.width = Math.random() * 4 + 2 + 'px';
                particle.style.height = particle.style.width;
                particle.style.left = Math.random() * 100 + '%';
                particle.style.animationDelay = Math.random() * 8 + 's';
                particle.style.animationDuration = Math.random() * 6 + 4 + 's';
                particle.style.background = `hsl(${Math.random() * 60 + 100}, 70%, 55%)`;
                bgElement.appendChild(particle);
            }
        }
    </script>
</body>
</html>