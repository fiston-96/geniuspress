<?php

namespace App\Platform\Merchants;

use App\Platform\Deploy\PublicAddress;
use App\Platform\Models\License;
use App\Platform\Models\Merchant;
use App\Platform\Models\MerchantPayment;
use App\Platform\Money;
use App\Platform\Payments\CinetPayClient;
use App\Platform\PlatformException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Ventes des boutiques payées sur le compte CinetPay de GeniusPress. La boutique demande l'ouverture
 * du guichet avec sa licence (API /shop-payments) et relit l'état ici ; les clés CinetPay ne quittent
 * jamais la plateforme, et un marchand qui n'est pas accepté ne peut rien ouvrir.
 */
final class MerchantPayments
{
    public function __construct(private MerchantLedger $ledger) {}

    /**
     * @param  array{order_key: string, order_number: string, amount: int, currency: string, description: string, name: string, email?: ?string, locale: string, return_url: string, notify_url?: ?string}  $data  montant en unités entières
     */
    public function start(License $license, array $data): MerchantPayment
    {
        $merchant = $license->customer->merchant;
        if (! $merchant?->isApproved()) {
            throw new PlatformException(__('L’encaissement CinetPay n’est pas ouvert pour cette boutique.'));
        }
        if ($data['currency'] !== $merchant->currency()) {
            throw new PlatformException(__('Le paiement CinetPay de cette boutique se fait en :currency.', ['currency' => $merchant->currency()]));
        }
        $lock = Cache::lock('merchant-pay:'.$merchant->id.':'.$data['order_key'], 60);
        if (! $lock->get()) {
            throw new PlatformException(__('Ce paiement est déjà en cours d’ouverture. Réessayez dans un instant.'));
        }
        try {
            return $this->reuse($merchant, $data) ?? $this->open($merchant, $license, $data);
        } finally {
            $lock->release();
        }
    }

    /** Commande déjà payée, ou guichet encore ouvert pour le même montant : jamais deux paiements. */
    private function reuse(Merchant $merchant, array $data): ?MerchantPayment
    {
        $amount = $data['amount'] * 10 ** Money::decimals($data['currency']);
        foreach (MerchantPayment::query()->where('merchant_id', $merchant->id)->where('order_key', $data['order_key'])->whereIn('status', ['pending', 'succeeded'])->latest('id')->get() as $previous) {
            $previous = $this->confirm($previous, false);
            if ($previous->status === 'succeeded') {
                return $previous;
            }
            if ($previous->status === 'pending' && $previous->amount === $amount && $previous->checkout_url && $previous->created_at->gt(now()->subMinutes(CinetPayClient::REUSE))) {
                return $previous;
            }
        }

        return null;
    }

    private function open(Merchant $merchant, License $license, array $data): MerchantPayment
    {
        $client = CinetPayClient::for((string) $merchant->collect_country);
        $amount = $data['amount'] * 10 ** Money::decimals($client->currency());
        $payment = MerchantPayment::create([
            'merchant_id' => $merchant->id, 'license_id' => $license->id, 'reference' => 'GPM-'.Str::upper(Str::random(16)),
            'order_key' => $data['order_key'], 'order_number' => $data['order_number'], 'country' => $client->country,
            'amount' => $amount, 'fee' => intdiv($amount * (int) $merchant->rate_bps + 5000, 10000), 'currency' => $client->currency(), 'status' => 'pending',
            'buyer_name' => $data['name'], 'buyer_email' => $data['email'] ?? null, 'notify_url' => $data['notify_url'] ?? null,
        ]);
        try {
            $payment->update(['checkout_url' => $client->checkout([
                'reference' => $payment->reference, 'amount' => $data['amount'], 'description' => $data['description'], 'name' => $data['name'], 'email' => $data['email'] ?? null,
                'locale' => $data['locale'], 'return_url' => $data['return_url'], 'notify_url' => route('platform.api.webhook', 'cinetpay'),
            ])]);
        } catch (PlatformException $e) {
            $payment->update(['status' => 'failed']);
            throw $e;
        }

        return $payment;
    }

    /**
     * Redemande l'état à CinetPay. Vente confirmée : montant et commission inscrits au grand livre, une
     * seule fois. Un paiement donné pour échoué peut encore aboutir si CinetPay le signale ($notified).
     */
    public function confirm(MerchantPayment $payment, bool $notifyShop = true, bool $notified = false): MerchantPayment
    {
        if ($payment->status === 'succeeded' || ($payment->status === 'failed' && ! $notified)) {
            return $payment;
        }
        $status = CinetPayClient::for($payment->country)->status($payment->reference);
        $payment->update(['checked_at' => now()]);
        if ($status === 'failed' && $payment->status === 'pending') {
            $payment->update(['status' => 'failed']);
        }
        if ($status !== 'succeeded') {
            return $payment;
        }
        $first = $this->ledger->locked($payment->merchant, function (Merchant $merchant) use ($payment) {
            $locked = MerchantPayment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'succeeded') {
                return false;
            }
            $locked->update(['status' => 'succeeded', 'paid_at' => now()]);
            $this->ledger->sale($locked, (int) $merchant->hold_days);

            return true;
        });
        $payment->refresh();
        if ($first && $notifyShop) {
            $this->notifyShop($payment);
        }

        return $payment;
    }

    /**
     * Prévient la boutique, qui relit l'état ici avant de valider la commande. Adresses publiques en
     * HTTPS seulement, sans redirection : une boutique ne peut pas viser le réseau du serveur.
     */
    private function notifyShop(MerchantPayment $payment): void
    {
        $url = parse_url((string) $payment->notify_url);
        if (($url['scheme'] ?? '') !== 'https' || empty($url['host']) || ! in_array($url['port'] ?? 443, [443], true)) {
            return;
        }
        try {
            $ip = PublicAddress::resolve($url['host']);
            Http::timeout(6)->connectTimeout(4)->acceptJson()
                ->withOptions(['allow_redirects' => false, 'curl' => [CURLOPT_RESOLVE => [$url['host'].':443:'.$ip]]])
                ->post($payment->notify_url, ['merchant_transaction_id' => $payment->reference]);
        } catch (Throwable $e) {
            // La boutique verra le paiement au retour de l'acheteur ou à sa prochaine vérification.
            Log::info('Marchand : boutique non prévenue', ['reference' => $payment->reference, 'error' => $e->getMessage()]);
        }
    }

    /** Paiements restés en attente (acheteur parti, notification perdue) : vérifiés pendant deux jours. */
    public function checkPending(): int
    {
        $confirmed = 0;
        MerchantPayment::query()->where('status', 'pending')->whereBetween('created_at', [now()->subDays(2), now()->subMinutes(3)])
            ->where(fn ($q) => $q->whereNull('checked_at')->orWhere('checked_at', '<', now()->subMinutes(10)))
            ->orderBy('id')->limit(100)->get()
            ->each(function (MerchantPayment $payment) use (&$confirmed) {
                try {
                    $confirmed += $this->confirm($payment)->status === 'succeeded' ? 1 : 0;
                } catch (PlatformException $e) {
                    Log::warning('Marchand : vérification impossible', ['reference' => $payment->reference, 'error' => $e->getMessage()]);
                }
            });

        return $confirmed;
    }
}
