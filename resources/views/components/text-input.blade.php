@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'pixel-form-input']) }}>
