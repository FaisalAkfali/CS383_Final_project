<x-app-layout>
    <x-slot name="header"><h1 class="pixel-dashboard-title">{{ $deck->exists ? __('Edit deck') : __('Create deck') }}</h1></x-slot>
    <div class="max-w-3xl mx-auto py-8 px-4">
        <form class="pixel-dashboard-panel pixel-form" method="POST" action="{{ $deck->exists ? route('admin.decks.update', $deck) : route('admin.decks.store') }}">
            @csrf
            @if ($deck->exists) @method('PUT') @endif
            @foreach ($errors->all() as $error) <p role="alert" class="text-red-700">{{ $error }}</p> @endforeach
            <div><x-input-label for="name" :value="__('Name')" /><x-text-input id="name" name="name" class="block w-full" :value="old('name', $deck->name)" required /></div>
            <div><x-input-label for="category" :value="__('Category')" /><x-text-input id="category" name="category" class="block w-full" :value="old('category', $deck->category)" required /></div>
            <div>
                <x-input-label for="difficulty" :value="__('Difficulty')" />
                <select id="difficulty" name="difficulty" class="pixel-form-input block w-full">
                    @foreach (['easy', 'normal', 'hard'] as $difficulty)
                        <option value="{{ $difficulty }}" @selected(old('difficulty', $deck->difficulty ?? 'normal') === $difficulty)>{{ __(ucfirst($difficulty)) }}</option>
                    @endforeach
                </select>
            </div>
            <label class="flex items-center gap-2"><input class="pixel-checkbox" type="checkbox" name="is_active" value="1" @checked(old('is_active', $deck->exists ? $deck->is_active : true))> {{ __('Active') }}</label>
            <div class="flex flex-wrap items-center gap-4"><x-primary-button>{{ __('Save') }}</x-primary-button><a class="pixel-form-button" href="{{ route('admin.decks.index') }}">{{ __('Cancel') }}</a></div>
        </form>
    </div>
</x-app-layout>
