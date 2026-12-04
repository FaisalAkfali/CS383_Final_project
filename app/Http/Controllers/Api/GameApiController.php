<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Deck;
use App\Models\GameSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GameApiController extends Controller
{
    public function getCards($deckId)
    {
        $deck = Deck::with('cards')->find($deckId);

        if (! $deck) {
            return response()->json(['error' => 'Deck not found'], 404);
        }

        return response()->json($deck->cards);
    }

    public function saveSession(Request $request)
    {
        $validated = $request->validate([
            'deck_id' => 'required|exists:decks,id',
            'score' => 'required|integer|min:0|max:2147483647',
            'moves' => 'required|integer|min:0|max:2147483647',
            'duration_seconds' => 'required|integer|min:0|max:2147483647',
        ]);

        $session = DB::transaction(function () use ($request, $validated) {
            $deck = Deck::whereKey($validated['deck_id'])->lockForUpdate()->firstOrFail();

            return GameSession::create([
                'user_id' => $request->user()->id,
                'deck_id' => $deck->id,
                'score' => $validated['score'],
                'moves' => $validated['moves'],
                'duration_seconds' => $validated['duration_seconds'],
                'completed_at' => now(),
            ]);
        });

        return response()->json(['message' => 'Score saved!', 'session' => $session], 201);
    }
}
