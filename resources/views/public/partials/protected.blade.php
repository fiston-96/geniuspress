{{-- Page protégée par mot de passe (pages.password) : formulaire d'accès, sans rien du contenu. --}}
@php($locale = $site->locale)
<section class="gp-protected">
    <span class="gp-protected__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg></span>
    <h1 class="gp-protected__title">{{ $page->title }}</h1>
    <p>{{ __('Cette page est protégée. Saisissez le mot de passe pour la voir.', [], $locale) }}</p>
    <form method="POST" action="{{ route('page.unlock', $page) }}" class="gp-protected__form">
        @csrf
        <label for="gp-page-password" class="gp-sr-only">{{ __('Mot de passe', [], $locale) }}</label>
        <input id="gp-page-password" type="password" name="password" required maxlength="100" autocomplete="current-password" placeholder="{{ __('Mot de passe', [], $locale) }}" @error('password') aria-invalid="true" aria-describedby="gp-page-password-error" @enderror>
        <button type="submit" class="gp-btn">{{ __('Accéder à la page', [], $locale) }}</button>
    </form>
    @error('password')<p id="gp-page-password-error" class="gp-protected__error" role="alert">{{ $message }}</p>@enderror
</section>
