<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Deck;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DeckController extends Controller
{
    public function index(): View
    {
        return view('admin.decks.index', [
            'decks' => Deck::withCount(['cards', 'sessions'])->orderBy('name')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('admin.decks.form', ['deck' => new Deck]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;
        $deck = Deck::create($data);

        return redirect()->route('admin.decks.cards.index', $deck)->with('status', __('Deck created. Add cards to make it playable.'));
    }

    public function edit(Deck $deck): View
    {
        return view('admin.decks.form', compact('deck'));
    }

    public function update(Request $request, Deck $deck): RedirectResponse
    {
        $deck->update($this->validated($request));

        return redirect()->route('admin.decks.index')->with('status', __('Deck updated.'));
    }

    public function destroy(Deck $deck): RedirectResponse
    {
        DB::transaction(function () use ($deck) {
            $lockedDeck = Deck::whereKey($deck->id)->lockForUpdate()->firstOrFail();
            if ($lockedDeck->sessions()->exists() || Assignment::where('deck_id', $lockedDeck->id)->exists()) {
                throw ValidationException::withMessages(['deck' => __('This deck has saved games or assignments and cannot be deleted. Deactivate it instead.')]);
            }
            $lockedDeck->delete();
        });

        return redirect()->route('admin.decks.index')->with('status', __('Deck deleted.'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:255'],
            'difficulty' => ['required', Rule::in(['easy', 'normal', 'hard'])],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
