{{--
    Bannière de consentement (App\Site\Consent) : affichée seulement si un code de suivi externe est réglé.
    Les scripts restent dans un <template> inerte jusqu'à l'acceptation (site.js, cookie « gp_consent »).
    Un lien « #cookies » rouvre la bannière.
--}}
@if (empty($preview) && \App\Site\Consent::needed())
    @php($privacy = \App\Models\Setting::read('privacy_url'))
    <template id="gp-consent-scripts">{!! \App\Site\Consent::scripts() !!}</template>
    <div class="gp-consent" data-gp-consent hidden role="dialog" aria-live="polite" aria-label="{{ __('Cookies', [], $site->locale) }}">
        <p class="gp-consent__text">{{ __('Nous utilisons des cookies de mesure d’audience pour améliorer ce site. Vous pouvez les accepter ou les refuser ; le site fonctionne de la même façon.', [], $site->locale) }}
            @if ($privacy)<a href="{{ $privacy }}" class="gp-consent__link">{{ __('En savoir plus', [], $site->locale) }}</a>@endif
        </p>
        <div class="gp-consent__actions">
            <button type="button" class="gp-consent__btn gp-consent__btn--ghost" data-gp-consent-choice="no">{{ __('Refuser', [], $site->locale) }}</button>
            <button type="button" class="gp-consent__btn" data-gp-consent-choice="yes">{{ __('Accepter', [], $site->locale) }}</button>
        </div>
    </div>
@endif
