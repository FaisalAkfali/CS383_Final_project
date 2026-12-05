@props(['gamesPlayed', 'averageScore', 'bestScore', 'dailyLabels', 'dailyValues'])

<div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    <div class="pixel-dashboard-stat"><p class="pixel-dashboard-stat-label">{{ __('Saved games') }}</p><p class="pixel-dashboard-stat-value">{{ $gamesPlayed }}</p></div>
    <div class="pixel-dashboard-stat"><p class="pixel-dashboard-stat-label">{{ __('Average score') }}</p><p class="pixel-dashboard-stat-value">{{ $averageScore }}</p></div>
    <div class="pixel-dashboard-stat"><p class="pixel-dashboard-stat-label">{{ __('Best score') }}</p><p class="pixel-dashboard-stat-value">{{ $bestScore }}</p></div>
</div>
<section class="pixel-dashboard-report">
    <h2 class="pixel-dashboard-report-title">{{ __('Saved games over the last seven days') }}</h2>
    <canvas data-game-chart data-pixel-theme data-labels="{{ json_encode($dailyLabels) }}" data-values="{{ json_encode($dailyValues) }}" data-dataset-label="{{ __('Saved games') }}" role="img" aria-label="{{ __('Bar chart showing saved games over the last seven days') }}"></canvas>
    <div class="overflow-x-auto" role="region" aria-label="{{ __('Daily game counts') }}" tabindex="0">
        <table class="pixel-dashboard-table">
            <caption>{{ __('Daily game counts') }}</caption>
            <thead><tr><th scope="col">{{ __('Date') }}</th><th scope="col">{{ __('Saved games') }}</th></tr></thead>
            <tbody>
                @foreach ($dailyLabels as $index => $date)
                    <tr><th scope="row">{{ $date }}</th><td>{{ $dailyValues[$index] }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
