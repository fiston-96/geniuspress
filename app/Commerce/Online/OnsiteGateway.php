<?php

namespace App\Commerce\Online;

use App\Commerce\Models\Order;

/**
 * Passerelle sans page de paiement hébergée : le client donne son numéro et son opérateur sur la page
 * de sa commande, puis valide sur son téléphone (ou saisit un code). La tentative en cours est gardée
 * dans `payment_data` : { state: pending|failed, step: approval|otp, amount, currency, country,
 * operator, phone, ussd, url, id, started_at }.
 */
interface OnsiteGateway extends Gateway
{
    /**
     * Opérateurs proposés pour cette commande, par pays.
     *
     * @return array<string, array{name: string, operators: array<string, string>}>
     */
    public function operators(Order $order, array $config): array;

    /**
     * Envoie la demande de paiement au téléphone du client.
     *
     * @return ?string adresse où envoyer le client, si l'opérateur en demande une
     *
     * @throws GatewayException
     */
    public function collect(Order $order, array $config, string $country, string $operator, string $phone): ?string;

    /**
     * Transmet le code reçu ou obtenu par le client.
     *
     * @throws GatewayException
     */
    public function authorize(Order $order, array $config, string $otp): void;
}
