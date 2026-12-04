<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Deck;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClientDataController extends Controller
{
    public function decks(): JsonResponse
    {
        $decks = Deck::where('is_active', true)->has('cards')->orderBy('name')
            ->get(['id', 'name', 'category', 'difficulty']);

        return response()->json(['data' => $decks]);
    }

    public function sessions(Request $request): JsonResponse
    {
        $sessions = $request->user()->gameSessions()
            ->whereNotNull('completed_at')
            ->with('deck:id,name')
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->paginate(20, ['id', 'deck_id', 'score', 'moves', 'duration_seconds', 'completed_at']);

        return response()->json($sessions);
    }
}
