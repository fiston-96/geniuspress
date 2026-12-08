<?php

namespace App\Commerce;

use App\Commerce\Models\RegisterSession;
use App\Commerce\Models\Sale;
use App\Models\User;

/**
 * Ventes faites sans connexion (option « caisse hors ligne »), envoyées par la caisse au retour du
 * réseau. La marchandise est partie et l'argent est dans le tiroir : la vente est enregistrée telle
 * qu'elle a eu lieu (prix encaissé, heure, vendeur) et chaque écart est noté dans le journal. Restent
 * refusés, pour qu'un gérant tranche : la remise ou le crédit au-delà du plafond, un numéro de série
 * déjà vendu, une caisse clôturée sans caisse ouverte dans le même magasin.
 */
final class OfflineSales
{
    /**
     * Session et données de la vente, prêtes pour Sales::pos.
     *
     * @param  array<string, mixed>  $data
     * @return array{0: RegisterSession, 1: array<string, mixed>}
     */
    public static function prepare(array $data, User $user): array
    {
        $offline = $data['offline'];
        $original = RegisterSession::query()->with('register.location')->find($offline['session_id']);
        if (! $original || ! self::allowed($original, $user)) {
            throw new SaleException(__('Cette vente vient d’une caisse à laquelle vous n’avez pas accès.'));
        }
        // Déjà enregistrée (réponse perdue en route) : Sales::pos la renvoie, même si tout a changé depuis.
        if (Sale::query()->where('uuid', $data['uuid'])->exists()) {
            return [$original, $data];
        }
        if (! Commerce::feature('offline')) {
            throw new SaleException(__('La caisse hors ligne est désactivée : un gérant peut la réactiver dans les réglages de la boutique.'));
        }
        $session = $original->isOpen() ? $original : Registers::current($user);
        if (! $session || $session->register->location_id !== $original->register->location_id) {
            throw new SaleException(__('La caisse de cette vente est clôturée : ouvrez une caisse de « :location », puis renvoyez la vente.', ['location' => $original->register->location->name]));
        }
        // L'appareil envoie une durée écoulée, pas une heure : son horloge peut être fausse.
        $soldAt = now()->subSeconds((int) $offline['age']);
        $soldAt = $soldAt->lt($original->opened_at) ? $original->opened_at->copy() : $soldAt;

        return [$session, ['offline' => [
            'sold_at' => $soldAt,
            'ref' => $offline['ref'],
            'seller_id' => self::seller($original, $user, (int) ($offline['seller_id'] ?? 0)),
            'rate' => self::rate((float) ($offline['rate'] ?? 0)),
            'total' => isset($offline['total']) ? Money::round((float) $offline['total']) : null,
        ]] + $data];
    }

    /** Même règle que Registers::current : sa session, celles de son magasin, ou toutes pour un gérant sans magasin. */
    private static function allowed(RegisterSession $session, User $user): bool
    {
        $location = Commerce::locationOf($user);

        return $session->user_id === $user->id || ($location ? $session->register->location_id === $location : $user->can('shop.manage'));
    }

    /** Vendeur annoncé, s'il a ouvert la caisse ou si un gérant envoie la vente à sa place ; sinon celui qui l'envoie. */
    private static function seller(RegisterSession $session, User $user, int $id): int
    {
        if ($id === $user->id || $id === 0) {
            return $user->id;
        }
        $seller = $id === $session->user_id || $user->can('shop.manage') ? User::query()->find($id) : null;

        return $seller && $seller->can('shop.pos') ? $seller->id : $user->id;
    }

    /** Taux appliqué pendant la coupure ; un taux sans rapport avec celui du jour est ignoré. */
    private static function rate(float $rate): float
    {
        $current = Commerce::exchangeRate();

        return $rate > 0 && $current > 0 && $rate / $current > 0.5 && $rate / $current < 2 ? $rate : $current;
    }
}
