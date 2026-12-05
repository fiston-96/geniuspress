<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Commerce\Commerce;
use App\Commerce\Models\Location;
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
        ]);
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
        ]);
        // Désactiver la boutique : réservé aux administrateurs du site ; les données sont gardées.
        if ($request->user()->isAdmin() && $request->has('commerce_enabled') && ! $request->boolean('commerce_enabled')) {
            Setting::write(['commerce_enabled' => false]);

            return redirect()->route('admin.dashboard')->with('status', __('Boutique désactivée. Ses données sont conservées ; réactivez-la quand vous voulez.'));
        }

        return back()->with('status', __('Réglages de la boutique enregistrés.'));
    }
}
