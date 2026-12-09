<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiRequest;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class SettingController extends Controller
{
    public const AVAILABLE_LOCALES = ['fr' => 'Français', 'en' => 'English', 'sw' => 'Kiswahili', 'ln' => 'Lingála', 'pt' => 'Português', 'es' => 'Español', 'ar' => 'العربية', 'rw' => 'Kinyarwanda'];

    public const FONTS = ['Inter', 'Poppins', 'Montserrat', 'Roboto', 'Open Sans', 'Lato', 'Nunito', 'DM Sans', 'Plus Jakarta Sans',
        'Playfair Display', 'Merriweather', 'DM Serif Display', 'Fraunces', 'Instrument Serif'];

    /** Polices à empattement : leur police de secours est Georgia, pas une police système sans empattement. */
    public const SERIF_FONTS = ['Playfair Display', 'Merriweather', 'DM Serif Display', 'Fraunces', 'Instrument Serif'];

    public function edit()
    {
        return view('admin.settings', [
            'settings' => Setting::allValues(),
            'availableLocales' => self::AVAILABLE_LOCALES,
            'fonts' => self::FONTS,
            'aiConfigured' => app(\App\Ai\LlmGateway::class)->isConfigured(),
            // Serveur d'envoi des e-mails (jamais le mot de passe) ; la plateforme règle le sien dans la console.
            'mail' => config('geniuspress.platform.enabled') ? null : \App\Support\SiteMail::form(),
            'maintenancePages' => \App\Models\Page::query()->withoutContent()->published()->whereNull('password')->orderBy('title')->get(['id', 'title', 'locale']),
            // Compte GeniusPress relié (nom, solde) ; jamais sur la plateforme elle-même.
            'platformConnect' => ! config('geniuspress.platform.enabled'),
            // Site hébergé par GeniusPress : licence posée à sa création (GP_LICENSE_KEY), IA incluse sur les crédits du client.
            'platformIncluded' => ! config('geniuspress.platform.enabled') && filled(config('geniuspress.license.key')),
            'platformAccount' => config('geniuspress.platform.enabled') ? null : PlatformConnectController::account(),
            'aiUsage' => AiRequest::query()->where('created_at', '>=', now()->startOfMonth())
                ->selectRaw('count(*) as requests, coalesce(sum(input_tokens),0) as input_tokens, coalesce(sum(output_tokens),0) as output_tokens')->first(),
        ]);
    }

    public function update(Request $request)
    {
        $color = ['required', 'regex:/^#[0-9a-fA-F]{6}$/'];
        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:120'],
            'site_tagline' => ['nullable', 'string', 'max:255'],
            'logo_url' => ['nullable', 'string', 'max:2000', 'regex:#^(https?://|/(?!/))#'],
            'primary_color' => $color,
            'secondary_color' => $color,
            'accent_color' => $color,
            'font_family' => ['required', 'in:'.implode(',', self::FONTS)],
            'heading_font' => ['nullable', 'in:'.implode(',', self::FONTS)],
            'custom_colors' => ['nullable', 'array', 'max:'.\App\Builder\DesignTokens::MAX_CUSTOM_COLORS],
            'page_transition' => ['nullable', 'in:'.implode(',', \App\Builder\DesignTokens::PAGE_TRANSITIONS)],
            'page_transition_duration' => ['nullable', 'integer', 'between:150,1500'],
            'search_engines' => ['nullable', 'boolean'],
            'og_image' => ['nullable', 'string', 'max:2000', 'regex:#^(https?://|/(?!/))#'],
            'google_site_verification' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9_\-]+$/'],
            'bing_site_verification' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9_\-]+$/'],
            'locales' => ['required', 'array', 'min:1'],
            'locales.*' => ['in:'.implode(',', array_keys(self::AVAILABLE_LOCALES))],
            'default_locale' => ['required', 'in:'.implode(',', array_keys(self::AVAILABLE_LOCALES))],
            'timezone' => ['nullable', 'string', 'timezone:all'],
            'organization_description' => ['nullable', 'string', 'max:3000'],
            'forms_email' => ['nullable', 'email', 'max:190'],
            'anthropic_api_key' => ['nullable', 'string', 'max:300', 'regex:/^sk-ant-[A-Za-z0-9_\-]+$/'],
            'remove_api_key' => ['nullable', 'boolean'],
            'gp_license_key' => ['nullable', 'string', 'max:100', 'regex:'.\App\Platform\LicenseKeys::PATTERN],
            'remove_license_key' => ['nullable', 'boolean'],
            'typography' => ['nullable', 'array'],
            'maintenance_enabled' => ['nullable', 'boolean'],
            'maintenance_page' => ['nullable', 'integer', 'exists:pages,id'],
            'maintenance_title' => ['nullable', 'string', 'max:120'],
            'maintenance_message' => ['nullable', 'string', 'max:1000'],
        ], [
            'anthropic_api_key.regex' => __('La clé API doit commencer par « sk-ant- ».'),
            'gp_license_key.regex' => __('La clé de licence doit commencer par « gpl_ » : copiez-la telle qu’elle est affichée dans votre espace client.'),
        ]);

        // La clé API est chiffrée en base et n'est jamais renvoyée au navigateur.
        $key = $data['anthropic_api_key'] ?? null;
        unset($data['anthropic_api_key'], $data['remove_api_key']);
        if ($request->boolean('remove_api_key')) {
            $data['anthropic_api_key'] = null;
        } elseif ($key) {
            $data['anthropic_api_key'] = Crypt::encryptString($key);
            $data['anthropic_api_key_hint'] = '…'.substr($key, -4);
        }

        // Clé de licence GeniusPress : chiffrée elle aussi, jamais renvoyée au navigateur.
        $license = $data['gp_license_key'] ?? null;
        unset($data['gp_license_key'], $data['remove_license_key']);
        if ($request->boolean('remove_license_key')) {
            $data['gp_license_key'] = null;
            $data['gp_license_key_hint'] = null;
        } elseif ($license) {
            $data['gp_license_key'] = Crypt::encryptString($license);
            $data['gp_license_key_hint'] = '…'.substr($license, -4);
        }
        if ($request->boolean('remove_license_key') || $license) {
            // Clé collée à la main : le compte relié est relu sur la plateforme.
            $data['gp_account_email'] = null;
            $data['gp_account_name'] = null;
            \Illuminate\Support\Facades\Cache::forget(PlatformConnectController::ACCOUNT_CACHE);
        }

        // La nouvelle langue par défaut doit avoir sa page d'accueil, sinon l'adresse du site répond « introuvable ».
        $homes = \App\Models\Page::query()->where('is_home', true)->pluck('locale');
        if ($homes->isNotEmpty() && ! $homes->contains($data['default_locale'])) {
            return back()->withInput()->withErrors(['default_locale' => __('Aucune page d’accueil n’existe en :locale : créez-la (ou traduisez l’accueil) avant d’en faire la langue par défaut.', ['locale' => self::AVAILABLE_LOCALES[$data['default_locale']] ?? $data['default_locale']])]);
        }

        // La langue par défaut est toujours la première de la liste.
        $locales = array_values(array_unique(array_merge([$data['default_locale']], $data['locales'])));
        unset($data['default_locale']);
        $data['locales'] = $locales;
        $data['heading_font'] ??= null;
        $data['page_transition'] ??= null;
        $data['page_transition_duration'] ??= 400;
        // Champ absent (autre formulaire, script) : on garde le choix actuel plutôt que de couper l'indexation.
        $data['search_engines'] = $request->has('search_engines') ? $request->boolean('search_engines') : (bool) Setting::read('search_engines', true);
        foreach (['og_image', 'google_site_verification', 'bing_site_verification'] as $key) {
            $data[$key] ??= null;
        }
        // Mode maintenance : champ absent (autre formulaire) = on garde l'état actuel.
        if ($request->has('maintenance_enabled')) {
            $data['maintenance_enabled'] = $request->boolean('maintenance_enabled');
            foreach (['maintenance_page', 'maintenance_title', 'maintenance_message'] as $key) {
                $data[$key] ??= null;
            }
        }
        $data['custom_colors'] = \App\Builder\DesignTokens::customColors($request->input('custom_colors', []));
        // Styles globaux : champ absent (autre formulaire) = réglages actuels conservés.
        $data['typography'] = $request->has('typography') ? \App\Builder\GlobalStyles::sanitize($request->input('typography')) : Setting::read('typography', []);

        Setting::write($data);

        return back()->with('status', __('Réglages enregistrés.'));
    }
}
