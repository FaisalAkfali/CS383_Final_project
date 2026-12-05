<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title') - Pixel Memory</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Pixelify+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
        <link href="{{ asset('fonts/arabic-pixel.css') }}" rel="stylesheet">
        <style>
            * { box-sizing: border-box; }
            * { scrollbar-width: none; }
            *::-webkit-scrollbar { display: none; }
            body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 1rem; color: #e8f7e9; font-family: 'Arabic Pixel', 'Pixelify Sans', sans-serif; background: #0a0c12; background-image: linear-gradient(#1a1f2e 1px, transparent 1px), linear-gradient(90deg, #1a1f2e 1px, transparent 1px); background-size: 40px 40px; }
            main { width: min(100%, 35rem); padding: 2rem; background: #0c0e16; border: 3px solid #6b4c2c; box-shadow: 7px 7px #1f1408, inset 0 0 0 1px #ad7a4a; }
            .brand, h1 { color: #ffcc77; text-shadow: 2px 2px #6b4c2c; }
            .brand { font-weight: bold; }
            h1 { font-size: 2rem; }
            p { color: #b8ffd0; }
            a { display: inline-block; margin-top: 1rem; padding: .7rem 1rem; border: 3px solid #2ecc71; background: #123a24; color: #d7ffe3; font-weight: bold; text-decoration: none; }
            a:hover { background: #1c5733; }
            a:focus-visible { outline: 3px solid #ffcc77; outline-offset: 3px; }
        </style>
    </head>
    <body>
        <main>
            <div class="brand">PIXEL MEMORY</div>
            <h1>@yield('code')</h1>
            <p>@yield('message')</p>
            <a href="{{ url('/') }}">{{ __('Home') }}</a>
        </main>
    </body>
</html>
