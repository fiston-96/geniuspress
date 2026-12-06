<?php

namespace App\Commerce\Online;

use App\Commerce\Models\Order;
use Illuminate\Http\Request;

/**
 * Passerelle de paiement en ligne du marchand (Stripe, Flutterwave, CinetPay…). Le retour du client
 * et les notifications ne sont jamais crus sur parole : verify() interroge la passerelle.
 */
interface Gateway
{
    public const PAID = 'paid';

    public const PENDING = 'pending';

    public const FAILED = 'failed';

    /** Clé courte : « stripe », « flutterwave »… */
    public function key(): string;

    /** Nom montré au marchand (réglages). */
    public function name(): string;

    /** Libellé montré au client, texte source en français (traduit à l'affichage dans la langue de la page). */
    public function label(): string;

    /** Champs de réglage : [nom => [libellé, secret?]]. */
    public function fields(): array;

    /** Devises acceptées, ou null si toutes. */
    public function currencies(): ?array;

    /**
     * Crée le paiement chez la passerelle et renvoie l'adresse où envoyer le client.
     * Enregistre la référence de la passerelle sur la commande (payment_reference).
     *
     * @throws GatewayException
     */
    public function start(Order $order, array $config, string $returnUrl, string $notifyUrl): string;

    /** État du paiement de la commande chez la passerelle : PAID, PENDING ou FAILED. */
    public function verify(Order $order, array $config): string;

    /** Référence (payment_reference) contenue dans une notification de la passerelle. */
    public function reference(Request $request): ?string;
}
