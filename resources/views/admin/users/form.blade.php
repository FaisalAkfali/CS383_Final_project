<x-app-layout>
    <x-slot name="header"><h1 class="pixel-dashboard-title">{{ $account->exists ? __('Edit user') : __('Create user') }}</h1></x-slot>
    <div class="max-w-3xl mx-auto py-8 px-4">
        <form class="pixel-dashboard-panel pixel-form" method="POST" action="{{ $account->exists ? route('admin.users.update', $account) : route('admin.users.store') }}">
            @csrf
            @if ($account->exists) @method('PUT') @endif
            @foreach ($errors->all() as $error) <p role="alert" class="text-red-700">{{ $error }}</p> @endforeach
            <div><x-input-label for="name" :value="__('Name')" /><x-text-input id="name" name="name" class="block w-full" :value="old('name', $account->name)" required /></div>
            <div><x-input-label for="email" :value="__('Email')" /><x-text-input id="email" name="email" type="email" class="block w-full" :value="old('email', $account->email)" required /></div>
            <div>
                <x-input-label for="role" :value="__('Role')" />
                <select id="role" name="role" class="pixel-form-input block w-full">
                    @foreach (['player', 'admin'] as $role)
                        <option value="{{ $role }}" @selected(old('role', $account->exists && $account->hasRole('admin') ? 'admin' : 'player') === $role)>{{ __(ucfirst($role)) }}</option>
                    @endforeach
                </select>
            </div>
            <div><x-input-label for="password" :value="$account->exists ? __('New password (leave blank to keep current password)') : __('Password')" /><x-text-input id="password" name="password" type="password" class="block w-full" :required="! $account->exists" /></div>
            <div><x-input-label for="password_confirmation" :value="__('Confirm Password')" /><x-text-input id="password_confirmation" name="password_confirmation" type="password" class="block w-full" :required="! $account->exists" /></div>
            <div class="flex flex-wrap items-center gap-4"><x-primary-button>{{ __('Save') }}</x-primary-button><a class="pixel-form-button" href="{{ route('admin.users.index') }}">{{ __('Cancel') }}</a></div>
        </form>
    </div>
</x-app-layout>
