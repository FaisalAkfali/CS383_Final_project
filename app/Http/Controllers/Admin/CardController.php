<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Card;
use App\Models\Deck;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class CardController extends Controller
{
    public function index(Deck $deck): View
    {
        return view('admin.cards.index', [
            'deck' => $deck,
            'cards' => $deck->cards()->orderBy('pair_id')->paginate(20),
        ]);
    }

    public function create(Deck $deck): View
    {
        return view('admin.cards.form', [
            'deck' => $deck,
            'card' => new Card,
            'images' => $this->existingImages(),
        ]);
    }

    public function store(Request $request, Deck $deck): RedirectResponse
    {
        $deck->cards()->create($this->validated($request, $deck));

        return redirect()->route('admin.decks.cards.index', $deck)->with('status', __('Card added.'));
    }

    public function edit(Deck $deck, Card $card): View
    {
        return view('admin.cards.form', [
            'deck' => $deck,
            'card' => $card,
            'images' => $this->existingImages(),
        ]);
    }

    public function update(Request $request, Deck $deck, Card $card): RedirectResponse
    {
        $card->update($this->validated($request, $deck, $card));

        return redirect()->route('admin.decks.cards.index', $deck)->with('status', __('Card updated.'));
    }

    public function destroy(Deck $deck, Card $card): RedirectResponse
    {
        $card->delete();

        return redirect()->route('admin.decks.cards.index', $deck)->with('status', __('Card deleted.'));
    }

    private function existingImages(): array
    {
        $images = [];
        foreach (File::allFiles(public_path('game/images/Cards')) as $file) {
            $path = str_replace('\\', '/', $file->getRelativePathname());
            if (! str_starts_with($path, 'Back_Face_Card/') && in_array(strtolower($file->getExtension()), ['png', 'jpg', 'jpeg', 'webp'], true)) {
                $images[] = 'game/images/Cards/'.$path;
            }
        }
        foreach (Storage::disk('public')->allFiles('cards') as $path) {
            if (in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['png', 'jpg', 'jpeg', 'webp'], true)) {
                $images[] = 'storage/'.$path;
            }
        }
        sort($images);

        return $images;
    }

    private function validated(Request $request, Deck $deck, ?Card $card = null): array
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'pair_id' => ['required', 'integer', 'min:1', 'max:2147483647', Rule::unique('cards', 'pair_id')->where('deck_id', $deck->id)->ignore($card?->id)],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'image_path' => [Rule::requiredIf(! $request->hasFile('image')), 'nullable', Rule::in($this->existingImages())],
        ]);

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('cards', 'public');
            if ($path === false) {
                throw new RuntimeException('Unable to store the uploaded card image.');
            }
            $data['image_path'] = 'storage/'.$path;
        }
        unset($data['image']);

        return $data;
    }
}
