@props(['buttonClass' => 'pixel-form-button'])

<form method="POST" action="{{ route('language.update') }}" style="display: flex; gap: 0.5rem; align-items: center;" aria-label="{{ __('Language') }}">
    @csrf
    <button type="submit" name="locale" value="en" class="{{ $buttonClass }}" lang="en" @if (app()->getLocale() === 'en') aria-current="true" @endif>English</button>
    <button type="submit" name="locale" value="ar" class="{{ $buttonClass }}" lang="ar" @if (app()->getLocale() === 'ar') aria-current="true" @endif>العربية</button>
</form>
