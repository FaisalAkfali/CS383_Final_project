<button {{ $attributes->merge(['type' => 'submit', 'class' => 'pixel-form-button pixel-form-button-danger inline-flex items-center font-semibold']) }}>
    {{ $slot }}
</button>
