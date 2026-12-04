<x-app-layout>
    <x-slot name="header"><h1 class="pixel-dashboard-title">{{ __('Manage users') }}</h1></x-slot>
    <div class="max-w-7xl mx-auto py-8 px-4">
        <div class="pixel-dashboard-panel">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <a class="pixel-dashboard-button" href="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</a>
                <a class="pixel-dashboard-button pixel-dashboard-button-primary" href="{{ route('admin.users.create') }}">{{ __('Create user') }}</a>
            </div>
            @if (session('status')) <p role="status" class="text-green-700">{{ session('status') }}</p> @endif
            @foreach ($errors->all() as $error) <p role="alert" class="text-red-700">{{ $error }}</p> @endforeach
            <div class="overflow-x-auto">
                <table class="pixel-data-table">
                    <thead><tr><th scope="col">{{ __('Name') }}</th><th scope="col">{{ __('Email') }}</th><th scope="col">{{ __('Roles') }}</th><th scope="col">{{ __('Actions') }}</th></tr></thead>
                    <tbody>
                    @forelse ($users as $account)
                        <tr class="border-t">
                            <td class="py-3">{{ $account->name }}</td><td>{{ $account->email }}</td><td>{{ $account->roles->map(fn ($role) => __(ucfirst($role->name)))->join(', ') }}</td>
                            <td><div class="flex flex-wrap items-center gap-3">
                                <a class="pixel-form-button" href="{{ route('admin.users.edit', $account) }}">{{ __('Edit') }}</a>
                                <form method="POST" action="{{ route('admin.users.destroy', $account) }}" onsubmit="return confirm({{ Js::from(__('Delete this user?')) }})">
                                    @csrf @method('DELETE') <button type="submit" class="pixel-form-button pixel-form-button-danger">{{ __('Delete') }}</button>
                                </form>
                            </div></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-3">{{ __('No users yet.') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $users->links() }}
        </div>
    </div>
</x-app-layout>
