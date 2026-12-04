<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Pixel Memory</title>
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @else
            <style>
                body { margin: 0; background: #0a0c12; color: #e8f7e9; font-family: sans-serif; }
                a, button { color: #b8ffd0; }
                .pixel-guest-header, .pixel-landing { padding: 2rem; }
            </style>
        @endif
    </head>
    <body class="font-sans antialiased">
        <div class="pixel-dashboard pixel-guest min-h-screen">
            <header class="pixel-guest-header">
                <a href="{{ url('/') }}" class="pixel-brand">PIXEL MEMORY</a>
                <x-language-switcher />
            </header>
            <main class="pixel-guest-main">
                <div class="pixel-dashboard-panel pixel-landing">
                    <h1 class="pixel-dashboard-title">PIXEL MEMORY</h1>
                    <p class="pixel-landing-copy">{{ __('Match cards and beat your best score.') }}</p>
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
                </div>
            </main>
        </div>
    </body>
</html>
