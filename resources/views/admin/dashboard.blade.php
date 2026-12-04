<x-app-layout>
    <x-slot name="header"><h1 class="pixel-dashboard-title">{{ __('Admin dashboard') }}</h1></x-slot>
    <div class="pixel-dashboard-content max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="pixel-dashboard-panel">
            <div class="pixel-dashboard-welcome">
                <p>{{ __('Welcome, :name!', ['name' => auth()->user()->name]) }}</p>
                <div class="pixel-dashboard-actions">
                    <a class="pixel-dashboard-button" href="{{ route('admin.users.index') }}">{{ __('Manage users') }}</a>
                    <a class="pixel-dashboard-button" href="{{ route('admin.decks.index') }}">{{ __('Manage decks and cards') }}</a>
                    <a class="pixel-dashboard-button pixel-dashboard-button-primary" href="{{ route('player.play') }}">{{ __('Play game') }}</a>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="pixel-dashboard-stat"><p class="pixel-dashboard-stat-label">{{ __('Registered users') }}</p><p class="pixel-dashboard-stat-value">{{ $userCount }}</p></div>
                <div class="pixel-dashboard-stat"><p class="pixel-dashboard-stat-label">{{ __('Active decks') }}</p><p class="pixel-dashboard-stat-value">{{ $activeDeckCount }}</p></div>
            </div>
            <x-game-statistics :games-played="$gamesPlayed" :average-score="$averageScore" :best-score="$bestScore" :daily-labels="$dailyLabels" :daily-values="$dailyValues" />
        </div>
    </div>
</x-app-layout>
