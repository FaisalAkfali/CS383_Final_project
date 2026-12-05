<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Pixelify+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
        <link href="{{ asset('fonts/arabic-pixel.css') }}" rel="stylesheet">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div class="pixel-dashboard pixel-guest min-h-screen">
            <div class="pixel-guest-header">
                <a href="{{ url('/') }}" class="pixel-brand">PIXEL MEMORY</a>
                <x-language-switcher />
            </div>
            <main class="pixel-guest-main pixel-auth-main">
                <div class="pixel-dashboard-panel pixel-guest-panel">
                    {{ $slot }}
                </div>
            </main>
        </div>
    </body>
</html>
