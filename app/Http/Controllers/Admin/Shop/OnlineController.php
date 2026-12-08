<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Commerce\Commerce;
use App\Commerce\Models\Location;
use App\Commerce\Online\Gateways;
use App\Commerce\Online\ManagedGateway;
use App\Commerce\Online\Storefront;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Site\Permalinks;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Réglages de la vente en ligne : ouverture, magasin d'expédition, livraison, retrait,
 * moyens de paiement et passerelles (clés chiffrées, jamais réaffichées : seul un indice l'est).
 */
class OnlineController extends Controller
{
    public function edit()
    {
        return view('admin.shop.online', [
            'config' => Storefront::config(),
            'locations' => Location::query()->active()->orderBy('name')->get(),
            'gateways' => collect(Gateways::all())->map(fn ($g, $key) => [
                'gateway' => $g,
                'progress' => $g instanceof ManagedGateway ? $g->progress() : null,
                'values' => Gateways::display($key),
                'ready' => Gateways::ready($key),
                'testing' => Gateways::testing($key),
                'charged' => Gateways::chargeCurrency($g, Commerce::currency()),
            ]),
            'currency' => Commerce::currency(),
            'shopUrl' => Permalinks::shop(),
            'webhook' => fn (string $key) => route('shop.webhook', $key),
        ]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'enabled' => ['nullable', 'boolean'],
            'location_id' => ['nullable', 'integer'],
            'pickup' => ['nullable', 'boolean'],
            'pickup_locations' => ['nullable', 'array'],
            'pickup_locations.*' => ['integer'],
            'delivery' => ['nullable', 'boolean'],
            'delivery_methods' => ['nullable', 'array', 'max:'.Storefront::MAX_METHODS],
            'delivery_methods.*.name' => ['nullable', 'string', 'max:80'],
            'delivery_methods.*.fee' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'delivery_methods.*.free_over' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'delivery_methods.*.note' => ['nullable', 'string', 'max:160'],
            'min_order' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'cod' => ['nullable', 'boolean'],
            'manual' => ['nullable', 'boolean'],
            'manual_instructions' => ['nullable', 'string', 'max:1000'],
            'per_page' => ['nullable', 'integer', 'min:4', 'max:48'],
            'show_out_of_stock' => ['nullable', 'boolean'],
            'style' => ['nullable', Rule::in(Storefront::STYLES)],
            'ratio' => ['nullable', Rule::in(Storefront::RATIOS)],
            'radius' => ['nullable', 'integer', 'min:0', 'max:40'],
            'favorites' => ['nullable', 'boolean'],
            'compare' => ['nullable', 'boolean'],
            'gateways' => ['nullable', 'array'],
            'gateways.*' => ['nullable', 'array'],
            'gateways.*.*' => ['nullable', 'string', 'max:500'],
        ]);
        $config = Storefront::sanitize($request->all());
        if ($config['enabled'] && ! $config['delivery_methods'] && ! ($config['pickup'] && $config['pickup_locations'])) {
            return back()->withInput()->with('error', __('Ajoutez au moins un mode de livraison ou un magasin de retrait avant d’ouvrir la vente en ligne.'));
        }
        if ($config['manual'] && $config['manual_instructions'] === '') {
            return back()->withInput()->with('error', __('Virement ou Mobile Money : indiquez les instructions de paiement (numéro, titulaire…).'));
        }
        Setting::write(['shop_online' => $config]);
        foreach (array_keys(Gateways::CLASSES) as $key) {
            Gateways::save($key, (array) $request->input('gateways.'.$key, []));
        }

        return redirect()->route('admin.shop.online')->with('status', __('Réglages de la vente en ligne enregistrés.'));
    }
}
