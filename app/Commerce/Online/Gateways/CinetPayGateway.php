<?php

namespace App\Commerce\Online\Gateways;

use App\Commerce\Models\Order;
use App\Commerce\Online\GatewayException;
use App\Commerce\Online\Gateways;
use App\Commerce\Online\ManagedGateway;
use App\Platform\Client\PlatformClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * CinetPay (Mobile Money, Afrique francophone) sur le compte de GeniusPress : la boutique n'a aucune clé.
 * Le marchand envoie une demande depuis son espace client (informations, pièces, contrat) ; une fois
 * acceptée, le guichet s'ouvre par l'API de la plateforme, avec la licence du site, et les ventes
 * arrivent sur le solde du marchand (App\Platform\Merchants).
 */
class CinetPayGateway implements ManagedGateway
{
    public function __construct(private PlatformClient $platform) {}

    public function key(): string { return 'cinetpay'; }

    public function name(): string { return 'CinetPay'; }

    public function label(): string { return 'Mobile Money (CinetPay)'; }

    public function fields(): array { return []; }

    /** Devise du pays d'encaissement du marchand ; toutes celles de CinetPay tant qu'elle n'est pas connue. */
    public function currencies(): ?array
    {
        $currency = $this->merchant()['currency'] ?? null;

        return $currency ? [$currency] : ['XOF', 'XAF', 'CDF', 'GNF'];
    }

    public function available(): bool
    {
        return (bool) ($this->merchant()['ready'] ?? false);
    }

    public function testing(): bool
    {
        return (bool) ($this->merchant()['testing'] ?? false);
    }

    public function progress(): array
    {
        if (! $this->platform->isConfigured()) {
            return ['status' => 'disconnected', 'message' => __('Reliez d’abord ce site à votre compte GeniusPress, dans Réglages.'), 'url' => route('admin.settings.edit'), 'action' => __('Ouvrir les réglages')];
        }
        $merchant = $this->merchant(true);
        $status = $merchant['status'] ?? 'unknown';
        [$message, $action] = match ($status) {
            'none' => ($merchant['open'] ?? false)
                ? [__('Envoyez une demande : vos informations, vos pièces et le contrat à lire. CinetPay s’active ici dès qu’elle est acceptée.'), __('Envoyer ma demande')]
                : [__('Les demandes d’encaissement ne sont pas ouvertes pour le moment.'), null],
            'draft' => [__('Votre demande n’est pas encore envoyée.'), __('Compléter ma demande')],
            'changes' => [__('Un complément est demandé pour votre demande.'), __('Compléter ma demande')],
            'submitted' => [__('Votre demande est en examen.'), __('Voir ma demande')],
            'refused' => [__('Votre demande est refusée.'), __('Voir le motif')],
            'suspended' => [__('Votre encaissement est suspendu.'), __('Voir le motif')],
            'approved' => [($merchant['ready'] ?? false) ? __('Demande acceptée : cochez CinetPay pour le proposer à vos clients.') : __('Votre encaissement est momentanément indisponible.'), __('Voir mes ventes et mon solde')],
            'blocked' => [__('La liaison avec votre compte GeniusPress n’est plus valide : reliez de nouveau ce site dans Réglages.'), null],
            default => [__('GeniusPress est injoignable pour le moment. Réessayez dans quelques minutes.'), null],
        };

        return ['status' => $status, 'message' => $message, 'url' => $action ? $this->platform->url('compte/encaissements') : null, 'action' => $action];
    }

    public function start(Order $order, array $config, string $returnUrl, string $notifyUrl): string
    {
        [$amount, $currency] = Gateways::charge($this, (float) $order->total, $order->currency)
            ?? throw new GatewayException(__('Le paiement en ligne est indisponible pour le moment.', [], $order->locale));
        // La plateforme reprend le guichet encore ouvert de cette commande : jamais deux paiements.
        $response = $this->platform->request(40)->withHeaders(['Accept-Language' => $order->locale])->post('shop-payments', [
            'order_key' => hash('sha256', $order->token),
            'order_number' => $order->number,
            'amount' => $amount,
            'currency' => $currency,
            'description' => __('Commande :number', ['number' => $order->number], $order->locale),
            'name' => $order->name,
            'email' => $order->email,
            'locale' => $order->locale,
            'return_url' => $returnUrl,
            'notify_url' => $notifyUrl,
        ]);
        $payment = (array) $response->json();
        $url = $payment['url'] ?? null;
        $paid = ($payment['status'] ?? null) === 'succeeded';
        if (! $response->successful() || ! is_string($payment['reference'] ?? null) || (! $paid && (! is_string($url) || ! str_starts_with($url, 'https://')))) {
            Log::warning('Boutique : paiement CinetPay refusé par la plateforme', ['order' => $order->number, 'status' => $response->status(), 'error' => $response->json('message')]);
            Cache::forget($this->cacheKey()); // encaissement suspendu ? L'état est relu à la prochaine page.

            throw new GatewayException(__('Le paiement en ligne n’a pas pu démarrer. Réessayez ou choisissez un autre moyen de paiement.', [], $order->locale));
        }
        $order->forceFill([
            'payment_reference' => $payment['reference'],
            'payment_data' => ['amount' => $payment['amount'], 'currency' => $payment['currency'], 'started_at' => now()->toIso8601String()],
        ])->save();

        // Déjà payée (notification perdue) : le retour vérifie et confirme la commande.
        return $paid ? $returnUrl : $url;
    }

    public function verify(Order $order, array $config): string
    {
        $reference = (string) $order->payment_reference;
        if (! str_starts_with($reference, 'GPM-')) {
            return self::PENDING;
        }
        $payment = $this->platform->request(20)->get('shop-payments/'.rawurlencode($reference))->throw()->json();
        $expected = (array) $order->payment_data;
        if (($payment['reference'] ?? null) !== $reference || ($payment['amount'] ?? null) !== ($expected['amount'] ?? null) || ($payment['currency'] ?? null) !== ($expected['currency'] ?? null)) {
            return self::PENDING;
        }

        return match ($payment['status'] ?? null) {
            'succeeded' => self::PAID,
            'failed' => self::FAILED,
            default => self::PENDING,
        };
    }

    public function reference(Request $request): ?string
    {
        $reference = $request->input('merchant_transaction_id');

        return is_string($reference) && $reference !== '' ? $reference : null;
    }

    /**
     * État du marchand sur la plateforme, gardé 10 minutes. Plateforme injoignable : dernier état connu
     * (une journée), sans la solliciter de nouveau à chaque page vue.
     */
    private function merchant(bool $fresh = false): array
    {
        if (! $this->platform->isConfigured()) {
            return [];
        }
        $key = $this->cacheKey();
        if (! $fresh && is_array($cached = Cache::get($key))) {
            return $cached;
        }
        try {
            $response = $this->platform->request(6)->get('merchant');
            $data = $response->successful() ? $response->json() : (in_array($response->status(), [401, 403], true) ? ['status' => 'blocked'] : null);
        } catch (Throwable) {
            $data = null;
        }
        if (is_array($data)) {
            $data = array_intersect_key($data, array_flip(['open', 'status', 'ready', 'currency', 'testing']));
            Cache::put($key, $data, 600);
            Cache::put($key.':last', $data, 86400);

            return $data;
        }
        $last = (array) Cache::get($key.':last', []);
        Cache::put($key, $last, 60);

        return $last;
    }

    /** Une autre licence (site relié à un autre compte) ne reprend pas l'état de la précédente. */
    private function cacheKey(): string
    {
        return 'shop-cinetpay-merchant:'.substr(hash('sha256', (string) PlatformClient::licenseKey()), 0, 16);
    }
}
