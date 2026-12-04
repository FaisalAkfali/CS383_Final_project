<?php

namespace App\Http\Controllers;

use App\Models\Deck;
use App\Models\GameSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function admin(): View
    {
        return view('admin.dashboard', [
            ...$this->statistics(GameSession::query()),
            'userCount' => User::count(),
            'activeDeckCount' => Deck::where('is_active', true)->count(),
        ]);
    }

    public function player(Request $request): View
    {
        return view('player.dashboard', $this->statistics(
            GameSession::where('user_id', $request->user()->id)
        ));
    }

    private function statistics(Builder $query): array
    {
        $query->whereNotNull('completed_at');
        $summary = (clone $query)
            ->selectRaw('COUNT(*) as games, COALESCE(AVG(score), 0) as average_score, COALESCE(MAX(score), 0) as best_score')
            ->first();

        $today = now();
        $start = $today->copy()->startOfDay()->subDays(6);
        $end = $today->copy()->endOfDay();
        $counts = (clone $query)
            ->whereBetween('completed_at', [$start, $end])
            ->selectRaw('DATE(completed_at) as day, COUNT(*) as total')
            ->groupByRaw('DATE(completed_at)')
            ->pluck('total', 'day');

        $labels = [];
        $values = [];
        for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
            $date = $day->toDateString();
            $labels[] = $date;
            $values[] = (int) ($counts[$date] ?? 0);
        }

        return [
            'gamesPlayed' => (int) $summary->games,
            'averageScore' => round((float) $summary->average_score, 1),
            'bestScore' => (int) $summary->best_score,
            'dailyLabels' => $labels,
            'dailyValues' => $values,
        ];
    }
}
