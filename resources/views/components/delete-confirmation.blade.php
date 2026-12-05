@props(['message'])

<div x-data="{ action: '' }"
     x-on:confirm-delete.window="action = $event.detail.action; $dispatch('open-modal', 'confirm-delete')">
    <x-modal name="confirm-delete" maxWidth="md" focusable>
        <form method="POST" x-bind:action="action" class="p-6" role="dialog" aria-modal="true" aria-labelledby="delete-confirmation-title">
            @csrf
            @method('DELETE')

            <h2 id="delete-confirmation-title" class="pixel-dashboard-title">{{ $message }}</h2>
            <p class="mt-4 text-gray-600">{{ __('This action cannot be undone.') }}</p>

            <div class="mt-6 flex flex-wrap justify-end gap-3">
                <button type="button" class="pixel-form-button" x-on:click="$dispatch('close')">{{ __('Cancel') }}</button>
                <button type="submit" class="pixel-form-button pixel-form-button-danger">{{ __('Delete') }}</button>
            </div>
        </form>
    </x-modal>
</div>
