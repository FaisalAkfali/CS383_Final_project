<x-app-layout>
    <x-slot name="header"><h1 class="pixel-dashboard-title">{{ __('Player dashboard') }}</h1></x-slot>
    <div class="pixel-dashboard-content max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="pixel-dashboard-panel">
            <div class="pixel-dashboard-welcome">
                <p>{{ __('Welcome, :name!', ['name' => auth()->user()->name]) }}</p>
                <div class="pixel-dashboard-actions">
                    <a href="{{ route('player.play') }}" class="pixel-dashboard-button pixel-dashboard-button-primary">{{ __('Play game') }}</a>
                </div>
            </div>
            <x-game-statistics :games-played="$gamesPlayed" :average-score="$averageScore" :best-score="$bestScore" :daily-labels="$dailyLabels" :daily-values="$dailyValues" />
        </div>
    </div>
</x-app-layout>
