@props(['value'])

<label {{ $attributes->merge(['class' => 'pixel-form-label block font-medium text-sm']) }}>
    {{ $value ?? $slot }}
</label>
