<?php

namespace App\Platform\Merchants;

use App\Platform\Models\Merchant;
use App\Platform\Models\MerchantPayment;
use App\Platform\Models\MerchantTransfer;
use App\Platform\Models\Operator;
use App\Platform\Money;
use App\Platform\Notifications\MerchantTransferProcessed;
use App\Platform\Notifications\MerchantTransferRequested;
use App\Platform\Payments\CinetPayClient;
use App\Platform\PlatformException;
use App\Platform\PlatformNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Reversements aux marchands et remboursements des acheteurs. Le montant quitte le solde dès la
 * demande ; un exploitant l'envoie par CinetPay (transfert Mobile Money) ou à la main, ou le refuse
 * (le montant revient). Un envoi dont la réponse est perdue reste « en cours » : jamais de double envoi.
 */
final class MerchantTransfers
{
    public function __construct(private MerchantLedger $ledger) {}

    /** Reversement vers le compte validé du marchand ; un seul à la fois. */
    public function payout(Merchant $merchant, int $amount): MerchantTransfer
    {
        $transfer = $this->ledger->locked($merchant, function (Merchant $merchant) use ($amount) {
            if (! $merchant->isApproved()) {
                throw new PlatformException(__('L’encaissement est suspendu : les reversements sont en attente de vérification.'));
            }
            if ($merchant->payout_pending) {
                throw new PlatformException(__('Votre nouveau compte de reversement est en cours de vérification.'));
            }
            if ($amount <= 0) {
                throw new PlatformException(__('Indiquez un montant à retirer.'));
            }
            if (MerchantTransfer::query()->where('merchant_id', $merchant->id)->where('type', MerchantTransfer::PAYOUT)->whereIn('status', ['requested', 'sending'])->exists()) {
                throw new PlatformException(__('Une demande de reversement est déjà en cours. Attendez qu’elle soit traitée.'));
            }
            $currency = (string) $merchant->currency();
            $balance = $this->ledger->balance($merchant, $currency);
            if ($amount > min($balance['available'], $balance['total'])) {
                throw new PlatformException(__('Ce montant dépasse votre solde disponible.'));
            }

            return $this->create($merchant, MerchantTransfer::PAYOUT, $amount, $currency, (array) $merchant->payout);
        });
        PlatformNotifier::admins(new MerchantTransferRequested($transfer));

        return $transfer;
    }

    /**
     * Remboursement d'un acheteur. La commission n'est pas rendue : le solde peut passer sous zéro de son
     * montant. $operator : décidé dans la console (litige), même si le solde ne suffit pas.
     *
     * @param  array{operator: string, phone: string, holder: string}  $destination
     */
    public function refund(MerchantPayment $payment, int $amount, array $destination, string $reason, ?Operator $operator = null): MerchantTransfer
    {
        $transfer = $this->ledger->locked($payment->merchant, function (Merchant $merchant) use ($payment, $amount, $destination, $reason, $operator) {
            $locked = MerchantPayment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($amount <= 0 || $amount > $locked->refundable()) {
                throw new PlatformException(__('Ce montant dépasse ce qui reste à rembourser sur cette vente.'));
            }
            if (! $operator && $this->ledger->balance($merchant, $locked->currency)['total'] - $amount < -$locked->fee) {
                throw new PlatformException(__('Votre solde ne suffit pas pour ce remboursement.'));
            }
            $locked->update(['refunded' => $locked->refunded + $amount]);

            return $this->create($merchant, MerchantTransfer::REFUND, $amount, $locked->currency, ['method' => 'mobile_money'] + $destination, $reason, $locked->id);
        });
        PlatformNotifier::admins(new MerchantTransferRequested($transfer));

        return $transfer;
    }

    private function create(Merchant $merchant, string $type, int $amount, string $currency, array $destination, ?string $reason = null, ?int $paymentId = null): MerchantTransfer
    {
        $transfer = MerchantTransfer::create([
            'merchant_id' => $merchant->id, 'merchant_payment_id' => $paymentId, 'type' => $type, 'amount' => $amount, 'currency' => $currency,
            'destination' => $destination, 'reason' => $reason ? mb_substr($reason, 0, 255) : null, 'status' => 'requested',
        ]);
        $this->ledger->debit($transfer);

        return $transfer;
    }

    // ─── Traitement dans la console ──────────────────────────────────────

    /** CinetPay peut envoyer cet argent : Mobile Money, opérateur connu, devise acceptée. */
    public function sendable(MerchantTransfer $transfer): bool
    {
        $country = (string) $transfer->merchant->collect_country;

        return $transfer->status === 'requested' && ($transfer->destination['method'] ?? '') === 'mobile_money'
            && isset(CinetPayClient::METHODS[$country][$transfer->destination['operator'] ?? ''])
            && CinetPayClient::canTransfer($country) && CinetPayClient::COUNTRIES[$country] === $transfer->currency && CinetPayClient::usable($country);
    }

    /** Envoi par l'API de CinetPay, sur décision d'un exploitant. */
    public function send(MerchantTransfer $transfer, Operator $operator): MerchantTransfer
    {
        if (! $this->sendable($transfer)) {
            throw new PlatformException(__('CinetPay ne peut pas faire cet envoi : faites-le à la main, puis indiquez sa référence.'));
        }
        $reference = 'GPR-'.Str::upper(Str::random(16));
        // Passage « en cours » avant l'appel : un double clic ou une réponse perdue n'envoie pas deux fois.
        $taken = MerchantTransfer::query()->whereKey($transfer->id)->where('status', 'requested')
            ->update(['status' => 'sending', 'gateway_reference' => $reference, 'gateway_transaction' => null, 'operator_id' => $operator->id, 'note' => null]);
        if (! $taken) {
            throw new PlatformException(__('Cette demande a déjà changé d’état : rechargez la page.'));
        }
        $transfer->refresh();
        try {
            $result = CinetPayClient::for((string) $transfer->merchant->collect_country)->transfer([
                'reference' => $reference, 'amount' => intdiv($transfer->amount, 10 ** Money::decimals($transfer->currency)),
                'phone' => (string) $transfer->destination['phone'], 'operator' => (string) $transfer->destination['operator'],
                'reason' => $transfer->typeLabel().' '.$transfer->merchant->displayName(), 'notify_url' => route('platform.api.webhook', 'cinetpay'),
            ]);
        } catch (PlatformException $e) {
            // Refusé avant tout envoi (connexion, numéro, montant) : la demande redevient à traiter.
            $this->release($transfer, $e->getMessage());
            throw $e;
        }
        $transfer->update(['gateway_transaction' => $result['transaction_id']]);

        return $this->settle($transfer, $result['status']);
    }

    /** Redemande à CinetPay l'état d'un envoi en cours. */
    public function check(MerchantTransfer $transfer): MerchantTransfer
    {
        if ($transfer->status !== 'sending' || ! $transfer->gateway_reference) {
            return $transfer;
        }

        return $this->settle($transfer, CinetPayClient::for((string) $transfer->merchant->collect_country)->transferStatus($transfer->gateway_reference, $transfer->gateway_transaction));
    }

    private function settle(MerchantTransfer $transfer, string $status): MerchantTransfer
    {
        if ($status === 'succeeded') {
            $this->paid($transfer, $transfer->gateway_transaction ?: (string) $transfer->gateway_reference, null);
        } elseif ($status === 'failed') {
            $this->release($transfer, __('CinetPay n’a pas fait l’envoi. Vérifiez le numéro, l’opérateur et le solde du compte.'));
        }

        return $transfer->refresh();
    }

    private function release(MerchantTransfer $transfer, string $note): void
    {
        MerchantTransfer::query()->whereKey($transfer->id)->where('status', 'sending')->where('gateway_reference', $transfer->gateway_reference)
            ->update(['status' => 'requested', 'note' => mb_substr($note, 0, 255)]);
        $transfer->refresh();
    }

    /** Envoi « en cours » introuvable chez CinetPay : l'exploitant, après contrôle, le remet à traiter. */
    public function reopen(MerchantTransfer $transfer): void
    {
        $this->release($transfer, __('Remis à traiter après contrôle chez CinetPay.'));
    }

    /** Argent envoyé (par CinetPay, ou à la main avec sa référence). */
    public function paid(MerchantTransfer $transfer, string $reference, ?Operator $operator): void
    {
        $done = MerchantTransfer::query()->whereKey($transfer->id)->whereIn('status', ['requested', 'sending'])->update(
            ['status' => 'paid', 'transfer_reference' => mb_substr($reference, 0, 120), 'note' => null, 'processed_at' => now()] + ($operator ? ['operator_id' => $operator->id] : []));
        if ($done) {
            PlatformNotifier::send($transfer->merchant->customer, new MerchantTransferProcessed($transfer->refresh()));
        }
    }

    /** Refus motivé : le montant revient au solde. Impossible pendant un envoi en cours. */
    public function reject(MerchantTransfer $transfer, string $note, Operator $operator): void
    {
        $done = $this->ledger->locked($transfer->merchant, function () use ($transfer, $note, $operator) {
            $locked = MerchantTransfer::query()->whereKey($transfer->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'requested') {
                return false;
            }
            $locked->update(['status' => 'rejected', 'note' => mb_substr($note, 0, 255), 'operator_id' => $operator->id, 'processed_at' => now()]);
            $this->ledger->reverse($locked, $operator);
            if ($locked->merchant_payment_id) {
                MerchantPayment::query()->whereKey($locked->merchant_payment_id)->update(['refunded' => DB::raw('refunded - '.$locked->amount)]);
            }

            return true;
        });
        if (! $done) {
            throw new PlatformException(__('Cette demande a déjà changé d’état : rechargez la page.'));
        }
        PlatformNotifier::send($transfer->merchant->customer, new MerchantTransferProcessed($transfer->refresh()));
    }

    /** Envois en cours depuis quelques minutes : état redemandé (tâche planifiée). */
    public function checkSending(): void
    {
        MerchantTransfer::query()->where('status', 'sending')->where('updated_at', '<', now()->subMinutes(2))->with('merchant')->orderBy('id')->limit(50)->get()
            ->each(function (MerchantTransfer $transfer) {
                try {
                    $this->check($transfer);
                } catch (PlatformException $e) {
                    Log::warning('Marchand : état d’un envoi inconnu', ['transfer' => $transfer->id, 'error' => $e->getMessage()]);
                }
            });
    }
}
