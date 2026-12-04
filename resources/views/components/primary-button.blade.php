<button {{ $attributes->merge(['type' => 'submit', 'class' => 'pixel-form-button pixel-form-button-primary inline-flex items-center font-semibold']) }}>
    {{ $slot }}
</button>
