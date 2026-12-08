<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Commerce\Commerce;
use App\Commerce\Loyalty;
use App\Commerce\Models\Location;
use App\Commerce\Models\Register;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Activation de la boutique, réglages (devise, taxes, mentions), magasins et dépôts. */
class SettingsController extends Controller
{
    public function activation()
    {
        if (Commerce::enabled()) {
            return redirect()->route('admin.shop.dashboard');
        }

        return view('admin.shop.activation', ['available' => Commerce::available()]);
    }

    public function activate(Request $request)
    {
        abort_unless(Commerce::available(), 403, __('La boutique n’est pas comprise dans l’offre de ce site.'));
        $data = $request->validate(['shop_currency' => ['required', Rule::in(array_keys(Commerce::CURRENCIES))]]);
        Setting::write(['shop_currency' => $data['shop_currency'], 'shop_name' => Setting::read('shop_name') ?: Setting::read('site_name')]);
        Commerce::enable();

        return redirect()->route('admin.shop.settings')->with('status', __('Boutique activée. Complétez ses réglages, puis ajoutez vos produits.'));
    }

    public function edit()
    {
        return view('admin.shop.settings', [
            'settings' => Setting::allValues(),
            'currencies' => array_keys(Commerce::CURRENCIES),
            'taxes' => Commerce::taxes(),
            'locations' => Location::query()->orderByDesc('is_active')->orderBy('name')->get(),
            'registers' => Register::query()->with(['location', 'openSession'])->orderBy('location_id')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'shop_name' => ['required', 'string', 'max:120'],
            'shop_currency' => ['required', Rule::in(array_keys(Commerce::CURRENCIES))],
            'shop_tax_id' => ['nullable', 'string', 'max:60'],
            'shop_address' => ['nullable', 'string', 'max:255'],
            'shop_phone' => ['nullable', 'string', 'max:40'],
            'shop_footer' => ['nullable', 'string', 'max:500'],
            'taxes' => ['nullable', 'array', 'max:10'],
            'taxes.*.name' => ['nullable', 'string', 'max:40'],
            'taxes.*.rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'commerce_enabled' => ['nullable', 'boolean'],
            'shop_prices_include_tax' => ['nullable', 'boolean'],
            'shop_negative_stock' => ['nullable', 'boolean'],
            'shop_max_discount' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'shop_due_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'shop_features' => ['nullable', 'array'],
            'shop_features.*' => [Rule::in(Commerce::FEATURES)],
            'shop_second_currency' => ['nullable', Rule::in(array_keys(Commerce::CURRENCIES))],
            'shop_exchange_rate' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'shop_expiry_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'shop_loyalty_amount' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'shop_loyalty_value' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'shop_loyalty_min' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
        ]);
        $features = array_values(array_unique($data['shop_features'] ?? []));
        if (in_array('dual_currency', $features, true) && (empty($data['shop_second_currency']) || $data['shop_second_currency'] === $data['shop_currency'] || (float) ($data['shop_exchange_rate'] ?? 0) <= 0)) {
            return back()->withInput()->withErrors(['shop_exchange_rate' => __('Double devise : choisissez une seconde devise différente de celle de la boutique et un taux supérieur à zéro.')]);
        }
        // Fidélité : valeurs gardées si l'écran ne les envoie pas ; un point ne vaut jamais plus que ce qu'il a fallu acheter.
        $loyalty = [
            'amount' => round((float) ($data['shop_loyalty_amount'] ?? Loyalty::amount()), 4),
            'value' => round((float) ($data['shop_loyalty_value'] ?? Loyalty::value()), 4),
        ];
        if (in_array('loyalty', $features, true) && ($loyalty['amount'] <= 0 || $loyalty['value'] <= 0 || $loyalty['value'] > $loyalty['amount'])) {
            return back()->withInput()->withErrors(['shop_loyalty_value' => __('Fidélité : indiquez un montant par point et une valeur du point supérieurs à zéro ; un point ne peut pas valoir plus que le montant acheté pour le gagner.')]);
        }
        $taxes = collect($data['taxes'] ?? [])
            ->filter(fn ($t) => trim((string) ($t['name'] ?? '')) !== '' && is_numeric($t['rate'] ?? null))
            ->map(fn ($t) => ['name' => trim($t['name']), 'rate' => round((float) $t['rate'], 2)])->values()->all();
        Setting::write([
            'shop_name' => trim($data['shop_name']),
            'shop_currency' => $data['shop_currency'],
            'shop_tax_id' => trim((string) ($data['shop_tax_id'] ?? '')) ?: null,
            'shop_address' => trim((string) ($data['shop_address'] ?? '')) ?: null,
            'shop_phone' => trim((string) ($data['shop_phone'] ?? '')) ?: null,
            'shop_footer' => trim((string) ($data['shop_footer'] ?? '')) ?: null,
            'shop_taxes' => $taxes,
            'shop_prices_include_tax' => $request->boolean('shop_prices_include_tax'),
            'shop_negative_stock' => $request->boolean('shop_negative_stock'),
            'shop_max_discount' => round((float) ($data['shop_max_discount'] ?? 0), 2),
            'shop_due_days' => (int) ($data['shop_due_days'] ?? 0),
            'shop_features' => $features,
            'shop_second_currency' => $data['shop_second_currency'] ?? null,
            'shop_exchange_rate' => isset($data['shop_exchange_rate']) ? round((float) $data['shop_exchange_rate'], 6) : null,
            'shop_expiry_days' => (int) ($data['shop_expiry_days'] ?? 30),
        ] + (in_array('loyalty', $features, true) ? [
            'shop_loyalty_amount' => $loyalty['amount'],
            'shop_loyalty_value' => $loyalty['value'],
            'shop_loyalty_min' => (int) ($data['shop_loyalty_min'] ?? Loyalty::minimum()),
        ] : []));
        // Lots (ré)activés : le stock bougé entre-temps rejoint le lot « sans numéro ».
        if (in_array('lots', $features, true)) {
            \App\Commerce\Models\Product::query()->where('track_lots', true)->each(fn ($p) => \App\Commerce\Lots::reconcileProduct($p));
        }
        // Désactiver la boutique : réservé aux administrateurs du site ; les données sont gardées.
        if ($request->user()->isAdmin() && $request->has('commerce_enabled') && ! $request->boolean('commerce_enabled')) {
            Setting::write(['commerce_enabled' => false]);

            return redirect()->route('admin.dashboard')->with('status', __('Boutique désactivée. Ses données sont conservées ; réactivez-la quand vous voulez.'));
        }

        return back()->with('status', __('Réglages de la boutique enregistrés.'));
    }
}
