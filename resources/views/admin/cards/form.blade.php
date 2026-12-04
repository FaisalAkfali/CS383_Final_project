<x-app-layout>
    <x-slot name="header"><h1 class="pixel-dashboard-title">{{ $card->exists ? __('Edit card pair') : __('Add card pair') }}: {{ $deck->name }}</h1></x-slot>
    <div class="max-w-3xl mx-auto py-8 px-4">
        <form class="pixel-dashboard-panel pixel-form" method="POST" enctype="multipart/form-data" action="{{ $card->exists ? route('admin.decks.cards.update', [$deck, $card]) : route('admin.decks.cards.store', $deck) }}">
            @csrf
            @if ($card->exists) @method('PUT') @endif
            @foreach ($errors->all() as $error) <p role="alert" class="text-red-700">{{ $error }}</p> @endforeach
            <div><x-input-label for="label" :value="__('Label')" /><x-text-input id="label" name="label" class="block w-full" :value="old('label', $card->label)" required /></div>
            <div><x-input-label for="pair_id" :value="__('Pair ID (unique within this deck)')" /><x-text-input id="pair_id" name="pair_id" type="number" min="1" class="block w-full" :value="old('pair_id', $card->pair_id)" required /></div>
            <div>
                <x-input-label for="image_path" :value="__('Choose an existing image')" />
                <select id="image_path" name="image_path" class="pixel-form-input block w-full">
                    <option value="">{{ __('Select an image or upload one below') }}</option>
                    @foreach ($images as $image)
                        <option value="{{ $image }}" @selected(old('image_path', $card->image_path) === $image)>{{ basename($image) }}</option>
                    @endforeach
                </select>
            </div>
            <div><x-input-label for="image" :value="__('Or upload an image (PNG, JPEG or WebP; maximum 2 MB)')" /><input id="image" name="image" type="file" accept=".png,.jpg,.jpeg,.webp" class="pixel-form-input block w-full"></div>
            <div class="flex flex-wrap items-center gap-4"><x-primary-button>{{ __('Save') }}</x-primary-button><a class="pixel-form-button" href="{{ route('admin.decks.cards.index', $deck) }}">{{ __('Cancel') }}</a></div>
        </form>
    </div>
</x-app-layout>
