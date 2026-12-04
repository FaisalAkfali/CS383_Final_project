<button {{ $attributes->merge(['type' => 'button', 'class' => 'pixel-form-button inline-flex items-center font-semibold disabled:opacity-25']) }}>
    {{ $slot }}
</button>
