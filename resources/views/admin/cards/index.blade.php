<x-app-layout>
    <x-slot name="header"><h1 class="pixel-dashboard-title">{{ __('Cards') }}: {{ $deck->name }}</h1></x-slot>
    <div class="max-w-7xl mx-auto py-8 px-4">
        <div class="pixel-dashboard-panel">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <a class="pixel-dashboard-button" href="{{ route('admin.decks.index') }}">{{ __('Back to decks') }}</a>
                <a class="pixel-dashboard-button pixel-dashboard-button-primary" href="{{ route('admin.decks.cards.create', $deck) }}">{{ __('Add card pair') }}</a>
            </div>
            <p>{{ __('Each card below creates one matching pair in the game.') }}</p>
            @if (session('status')) <p role="status" class="text-green-700">{{ session('status') }}</p> @endif
            @foreach ($errors->all() as $error) <p role="alert" class="text-red-700">{{ $error }}</p> @endforeach
            <div class="overflow-x-auto">
                <table class="pixel-data-table">
                    <thead><tr><th scope="col">{{ __('Image') }}</th><th scope="col">{{ __('Label') }}</th><th scope="col">{{ __('Pair ID') }}</th><th scope="col">{{ __('Actions') }}</th></tr></thead>
                    <tbody>
                    @forelse ($cards as $card)
                        <tr class="border-t">
                            <td class="py-3"><img src="{{ asset($card->image_path) }}" alt="{{ $card->label }}" class="w-16 h-20 object-contain"></td>
                            <td>{{ $card->label }}</td><td>{{ $card->pair_id }}</td>
                            <td><div class="flex flex-wrap items-center gap-3">
                                <a class="pixel-form-button" href="{{ route('admin.decks.cards.edit', [$deck, $card]) }}">{{ __('Edit') }}</a>
                                <form method="POST" action="{{ route('admin.decks.cards.destroy', [$deck, $card]) }}" onsubmit="return confirm({{ Js::from(__('Delete this card pair?')) }})">
                                    @csrf @method('DELETE') <button type="submit" class="pixel-form-button pixel-form-button-danger">{{ __('Delete') }}</button>
                                </form>
                            </div></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-3">{{ __('No card pairs yet.') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $cards->links() }}
        </div>
    </div>
</x-app-layout>
