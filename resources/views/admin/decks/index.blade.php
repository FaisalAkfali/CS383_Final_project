<x-app-layout>
    <x-slot name="header"><h1 class="pixel-dashboard-title">{{ __('Manage decks') }}</h1></x-slot>
    <div class="max-w-7xl mx-auto py-8 px-4">
        <div class="pixel-dashboard-panel">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <a class="pixel-dashboard-button" href="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</a>
                <a class="pixel-dashboard-button pixel-dashboard-button-primary" href="{{ route('admin.decks.create') }}">{{ __('Create deck') }}</a>
            </div>
            @if (session('status')) <p role="status" class="text-green-700">{{ session('status') }}</p> @endif
            @foreach ($errors->all() as $error) <p role="alert" class="text-red-700">{{ $error }}</p> @endforeach
            <div class="overflow-x-auto">
                <table class="pixel-data-table">
                    <thead><tr><th scope="col">{{ __('Name') }}</th><th scope="col">{{ __('Category') }}</th><th scope="col">{{ __('Difficulty') }}</th><th scope="col">{{ __('Pairs') }}</th><th scope="col">{{ __('Games') }}</th><th scope="col">{{ __('Status') }}</th><th scope="col">{{ __('Actions') }}</th></tr></thead>
                    <tbody>
                    @forelse ($decks as $deck)
                        <tr class="border-t">
                            <td class="py-3">{{ $deck->name }}</td><td>{{ $deck->category }}</td><td>{{ __(ucfirst($deck->difficulty)) }}</td>
                            <td>{{ $deck->cards_count }}</td><td>{{ $deck->sessions_count }}</td><td>{{ $deck->is_active ? __('Active') : __('Inactive') }}</td>
                            <td>
                                <div class="flex flex-wrap items-center gap-3">
                                    <a class="pixel-form-button" href="{{ route('admin.decks.cards.index', $deck) }}">{{ __('Cards') }}</a>
                                    <a class="pixel-form-button" href="{{ route('admin.decks.edit', $deck) }}">{{ __('Edit') }}</a>
                                    <form method="POST" action="{{ route('admin.decks.destroy', $deck) }}" onsubmit="return confirm({{ Js::from(__('Delete this deck?')) }})">
                                        @csrf @method('DELETE')
                                        <button class="pixel-form-button pixel-form-button-danger" type="submit">{{ __('Delete') }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-3">{{ __('No decks yet.') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $decks->links() }}
        </div>
    </div>
</x-app-layout>
