<x-guest-layout>
    <div class="pixel-auth-heading">
        <h1 class="pixel-dashboard-title">{{ __('Log in') }}</h1>
        <p class="pixel-auth-subtitle">{{ __('Enter your credentials') }}</p>
        <a class="pixel-form-button" href="{{ url('/') }}">{{ __('Home') }}</a>
    </div>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="pixel-checkbox" name="remember">
                <span class="ms-2 text-sm text-gray-600">{{ __('Remember me') }}</span>
            </label>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3 mt-4">
            @if (Route::has('password.request'))
                <a class="pixel-form-button" href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @endif

            <x-primary-button class="pixel-auth-submit">
                {{ __('Log in') }}
            </x-primary-button>
        </div>
    </form>
    @if (Route::has('register'))
        <p class="pixel-auth-footer">
            {{ __("Don't have an account?") }}
            <a class="pixel-form-button" href="{{ route('register') }}">{{ __('Register') }}</a>
        </p>
    @endif
</x-guest-layout>
