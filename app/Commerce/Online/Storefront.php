<?php

namespace App\Commerce\Online;

use App\Commerce\Commerce;
use App\Commerce\Models\Location;
use App\Models\Setting;
use App\Templates\DemoShop;
use Illuminate\Support\Collection;

/**
 * Réglages de la vente en ligne (réglage `shop_online`) : ouverture, magasin d'expédition,
 * retrait en magasin, méthodes de livraison, moyens de paiement, montant minimal.
 * Les clés des passerelles sont à part, chiffrées (Gateways, réglage privé `shop_gateways`).
 */
final class Storefront
{
    public const MAX_METHODS = 10;

    /** Présentation des produits sur les pages de la boutique (mêmes choix que la grille de produits). */
    public const STYLES = ['shadow', 'border', 'flat'];

    public const RATIOS = ['1:1', '4:3', '3:4'];

    /** Réglages complets, avec leurs valeurs par défaut. */
    public static function config(): array
    {
        $stored = (array) Setting::read('shop_online', []);

        return [
            'enabled' => (bool) ($stored['enabled'] ?? false),
            'location_id' => isset($stored['location_id']) ? (int) $stored['location_id'] : null,
            'pickup' => (bool) ($stored['pickup'] ?? false),
            'pickup_locations' => array_values(array_map('intval', (array) ($stored['pickup_locations'] ?? []))),
            'delivery' => (bool) ($stored['delivery'] ?? true),
            'delivery_methods' => array_values((array) ($stored['delivery_methods'] ?? [])),
            'min_order' => max(0, (float) ($stored['min_order'] ?? 0)),
            // Commande à payer en ligne, toujours impayée après ce délai : annulée, son stock est libéré.
            'unpaid_hours' => max(1, min(720, (int) ($stored['unpaid_hours'] ?? 48))),
            'cod' => (bool) ($stored['cod'] ?? true),
            'manual' => (bool) ($stored['manual'] ?? false),
            'manual_instructions' => (string) ($stored['manual_instructions'] ?? ''),
            'per_page' => max(4, min(48, (int) ($stored['per_page'] ?? 12))),
            'show_out_of_stock' => (bool) ($stored['show_out_of_stock'] ?? true),
            'style' => in_array($stored['style'] ?? null, self::STYLES, true) ? $stored['style'] : 'shadow',
            'ratio' => in_array($stored['ratio'] ?? null, self::RATIOS, true) ? $stored['ratio'] : '1:1',
            'radius' => max(0, min(40, (int) ($stored['radius'] ?? 14))),
            // Une boutique déjà réglée garde son apparence : c'est au marchand de les ajouter.
            'favorites' => (bool) ($stored['favorites'] ?? $stored === []),
            'compare' => (bool) ($stored['compare'] ?? false),
        ];
    }

    /** La boutique en ligne est-elle ouverte aux visiteurs ? */
    public static function open(): bool
    {
        return Commerce::enabled() && self::config()['enabled'];
    }

    /** Variables CSS des pages de la boutique (forme des images, arrondi). */
    public static function css(): string
    {
        $config = self::config();

        return '--gp-shop-ratio:'.str_replace(':', ' / ', $config['ratio']).';--gp-shop-radius:'.$config['radius'].'px';
    }

    /** Adresse des formulaires du panier (celle de la démonstration d'un modèle du catalogue, le cas échéant). */
    public static function cartAction(): string
    {
        return DemoShop::active() ? route('catalog.cart', DemoShop::template()) : route('shop.cart');
    }

    /** Adresse des formulaires des favoris et de la comparaison (même règle). */
    public static function listAction(): string
    {
        return DemoShop::active() ? route('catalog.lists', DemoShop::template()) : route('shop.lists');
    }

    /** Magasin d'où partent les livraisons (et dont le stock est affiché). */
    public static function locationId(): ?int
    {
        $wanted = self::config()['location_id'];

        return Location::query()->active()->when($wanted, fn ($q) => $q->orderByRaw('id = ? desc', [$wanted]))
            ->orderByRaw("type = 'store' desc")->orderBy('id')->value('id');
    }

    /** Magasins où le client peut retirer sa commande. */
    public static function pickupLocations(): Collection
    {
        $config = self::config();
        if (! $config['pickup'] || ! $config['pickup_locations']) {
            return collect();
        }

        return Location::query()->active()->whereIn('id', $config['pickup_locations'])->orderBy('name')->get();
    }

    /** Méthodes de livraison [{name, fee, free_over, note}] (vide si la livraison est fermée). */
    public static function deliveryMethods(): array
    {
        $config = self::config();

        return $config['delivery'] ? array_values(array_filter($config['delivery_methods'], fn ($m) => trim((string) ($m['name'] ?? '')) !== '')) : [];
    }

    /** Frais d'une méthode de livraison pour ce panier (Cart::summary), code promo compris. */
    public static function cartFee(array $method, array $cart): float
    {
        return $cart['free_shipping'] ? 0.0 : self::fee($method, $cart['net']);
    }

    /** Frais d'une méthode de livraison pour ce montant de panier. */
    public static function fee(array $method, float $subtotal): float
    {
        $free = (float) ($method['free_over'] ?? 0);
        if ($free > 0 && $subtotal + 0.004 >= $free) {
            return 0.0;
        }

        return max(0, (float) ($method['fee'] ?? 0));
    }

    /**
     * Moyens de paiement proposés au client : [clé => libellé source en français], dans l'ordre
     * (passerelles en ligne, puis virement / Mobile Money, puis à la livraison).
     */
    public static function paymentMethods(): array
    {
        $config = self::config();
        $methods = [];
        foreach (Gateways::usable() as $key => $gateway) {
            $methods[$key] = $gateway->label();
        }
        if ($config['manual'] && trim($config['manual_instructions']) !== '') {
            $methods['manual'] = 'Virement ou Mobile Money';
        }
        if ($config['cod']) {
            $methods['cod'] = 'Paiement à la livraison ou au retrait';
        }

        return $methods;
    }

    /**
     * Nettoie le formulaire des réglages : renvoie la valeur à enregistrer dans `shop_online`.
     */
    public static function sanitize(array $input): array
    {
        $locations = Location::query()->active()->pluck('id')->all();
        $methods = [];
        foreach (array_slice((array) ($input['delivery_methods'] ?? []), 0, self::MAX_METHODS) as $row) {
            $name = trim(mb_substr((string) ($row['name'] ?? ''), 0, 80));
            if ($name === '') {
                continue;
            }
            $methods[] = [
                'name' => $name,
                'fee' => round(max(0, (float) ($row['fee'] ?? 0)), 2),
                'free_over' => round(max(0, (float) ($row['free_over'] ?? 0)), 2),
                'note' => trim(mb_substr((string) ($row['note'] ?? ''), 0, 160)),
            ];
        }
        $location = (int) ($input['location_id'] ?? 0);

        return [
            'enabled' => (bool) ($input['enabled'] ?? false),
            'location_id' => in_array($location, $locations, true) ? $location : null,
            'pickup' => (bool) ($input['pickup'] ?? false),
            'pickup_locations' => array_values(array_intersect(array_map('intval', (array) ($input['pickup_locations'] ?? [])), $locations)),
            'delivery' => (bool) ($input['delivery'] ?? false),
            'delivery_methods' => $methods,
            'min_order' => round(max(0, (float) ($input['min_order'] ?? 0)), 2),
            'unpaid_hours' => max(1, min(720, (int) ($input['unpaid_hours'] ?? 48))),
            'cod' => (bool) ($input['cod'] ?? false),
            'manual' => (bool) ($input['manual'] ?? false),
            'manual_instructions' => trim(mb_substr((string) ($input['manual_instructions'] ?? ''), 0, 1000)),
            'per_page' => max(4, min(48, (int) ($input['per_page'] ?? 12))),
            'show_out_of_stock' => (bool) ($input['show_out_of_stock'] ?? false),
            'style' => in_array($input['style'] ?? null, self::STYLES, true) ? $input['style'] : 'shadow',
            'ratio' => in_array($input['ratio'] ?? null, self::RATIOS, true) ? $input['ratio'] : '1:1',
            'radius' => max(0, min(40, (int) ($input['radius'] ?? 14))),
            'favorites' => (bool) ($input['favorites'] ?? false),
            'compare' => (bool) ($input['compare'] ?? false),
        ];
    }
}
