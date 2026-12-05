<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Pixel Memory</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Pixelify+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
        <link href="{{ asset('fonts/arabic-pixel.css') }}" rel="stylesheet">
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @else
            <style>
                * { scrollbar-width: none; }
                *::-webkit-scrollbar { display: none; }
                body { margin: 0; background: #0a0c12; color: #e8f7e9; font-family: 'Arabic Pixel', 'Pixelify Sans', sans-serif; }
                a, button { color: #b8ffd0; }
                .pixel-guest-header, .pixel-landing { padding: 2rem; }
            </style>
        @endif
    </head>
    <body class="font-sans antialiased">
        <div class="pixel-dashboard pixel-guest min-h-screen">
            <div class="pixel-home">
                <header class="pixel-home-header">
                    <a href="{{ url('/') }}" class="pixel-brand">PIXEL MEMORY</a>
                    <div class="pixel-dashboard-actions">
                        <x-language-switcher />
                        @auth
                            <a class="pixel-form-button" href="{{ route('player.play') }}">{{ __('Play game') }}</a>
                            <a class="pixel-form-button" href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
                        @else
                            <a class="pixel-form-button" href="{{ route('login') }}">{{ __('Log in') }}</a>
                            @if (Route::has('register'))
                                <a class="pixel-form-button" href="{{ route('register') }}">{{ __('Register') }}</a>
                            @endif
                        @endauth
                    </div>
                </header>
                <main class="pixel-home-sections">
                    <section class="pixel-home-panel">
                        <div class="pixel-home-hero">
                            <h1 class="pixel-dashboard-title">{{ __('Arcade memory match') }}</h1>
                            <p class="pixel-home-subtitle">{{ __('Match cards and beat your best score.') }}</p>
                        </div>
                        <p>{{ __('Pixel Memory is a retro-styled matching game. Turn over two cards at a time: matching cards stay face-up, while different cards flip back. Remember what you saw and clear the board in as few moves as you can.') }}</p>
                    </section>

                    <section class="pixel-home-panel">
                        <h2>{{ __('How to play') }}</h2>
                        <ol class="pixel-home-steps">
                            <li>{{ __('Play as a guest or sign in to save your score after a win.') }}</li>
                            <li>{{ __('Choose Classic, Challenge, Helper, or Sabotage on the play screen.') }}</li>
                            <li>{{ __('Memorize the cards while they are briefly revealed at the start.') }}</li>
                            <li>{{ __('Choose two cards per turn. Matches stay face-up; misses flip back.') }}</li>
                            <li>{{ __('Find every pair, then save your score if you are signed in.') }}</li>
                        </ol>
                    </section>

                    <section class="pixel-home-panel">
                        <h2>{{ __('Game modes') }}</h2>
                        <ul class="pixel-home-modes">
                            <li><strong>{{ __('Classic') }}</strong> — {{ __('Solo practice without AI.') }}</li>
                            <li><strong>{{ __('Challenge') }}</strong> — {{ __('After a missed pair, the AI takes a turn. A match earns another turn.') }}</li>
                            <li><strong>{{ __('Helper') }}</strong> — {{ __('The AI hints when it remembers a matching card.') }}</li>
                            <li><strong>{{ __('Sabotage') }}</strong> — {{ __('Unmatched cards shuffle every few moves.') }}</li>
                        </ul>
                    </section>

                    <section class="pixel-home-panel pixel-home-ready">
                        <h2>{{ __('Ready?') }}</h2>
                        <p>{{ __('Choose a mode and start playing.') }}</p>
                        <div class="pixel-dashboard-actions">
                            <a class="pixel-dashboard-button pixel-dashboard-button-primary" href="{{ route('player.play') }}">@auth {{ __('Play game') }} @else {{ __('Play as guest') }} @endauth</a>
                            @auth
                            <a class="pixel-dashboard-button" href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
                            @else
                                <a class="pixel-dashboard-button" href="{{ route('login') }}">{{ __('Log in') }}</a>
                                @if (Route::has('register'))
                                    <a class="pixel-dashboard-button" href="{{ route('register') }}">{{ __('Register') }}</a>
                                @endif
                            @endauth
                        </div>
                    </section>
                </main>
            </div>
        </div>
    </body>
</html>
