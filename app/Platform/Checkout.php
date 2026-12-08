<?php

namespace App\Platform;

use App\Platform\Domains\DomainService;
use App\Platform\Models\Customer;
use App\Platform\Models\Domain;
use App\Platform\Models\Entitlement;
use App\Platform\Models\Order;
use App\Platform\Models\Payment;
use App\Platform\Models\Plan;
use App\Platform\Models\Service;
use App\Platform\Models\Subscription;
use App\Platform\Models\TemplatePrice;
use App\Platform\Payments\CinetPayClient;
use App\Platform\Payments\CinetPayGateway;
use App\Platform\Payments\MonerailsGateway;
use App\Platform\Payments\PaymentManager;
use App\Platform\Payments\PaymentStart;
use App\Platform\Payments\PaymentUncertain;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Commandes et paiements. Les prix sont toujours relus en base (jamais pris
 * dans le formulaire) ; un paiement n'est validé qu'après vérification auprès
 * du prestataire, puis la commande est livrée par OrderFulfiller.
 */
class Checkout
{
    /** Une demande Mobile Money déjà envoyée au même numéro laisse ce délai au client pour la valider. */
    public const RETRY_MINUTES = 3;

    /** Commande jamais payée : annulée après ce délai, son prix n'est plus garanti. */
    public const ORDER_DAYS = 14;

    /** Paiement jamais confirmé par le prestataire : abandonné après ce délai. */
    public const PENDING_DAYS = 3;

    public function __construct(private PaymentManager $payments, private DomainService $domains, private OrderFulfiller $fulfiller) {}

    /**
     * @param  array{domain?: ?string, request?: ?string, quantity?: ?int}  $options  offres partenaires : domaine, précisions, nombre de boîtes
     */
    public function forPlan(Customer $customer, Plan $plan, array $options = []): Order
    {
        if (! $plan->active) {
            throw new PlatformException(__('Cette offre n’est plus disponible.'));
        }
        $meta = ['plan_id' => $plan->id];
        $description = $plan->label();
        if ($plan->isSupplied()) {
            $domain = trim((string) ($options['domain'] ?? ''));
            if ($domain !== '') {
                [$label, $tld] = DomainService::parse($domain);
                if ($tld === null) {
                    throw new PlatformException(__('Indiquez le nom de domaine complet, avec son extension (ex. monassociation.org).'));
                }
                $meta['domain'] = $label.'.'.$tld;
                $description .= ' · '.$meta['domain'];
            } elseif ($plan->needs_domain) {
                throw new PlatformException(__('Indiquez le nom de domaine de ce service.'));
            }
            $request = trim((string) ($options['request'] ?? ''));
            if ($request !== '') {
                $meta['request'] = mb_substr($request, 0, 1000);
            }
        }
        app(Availability::class)->assertSellable($customer, $plan, $meta['domain'] ?? null);
        // Prix à l'unité (mail pro : par boîte) : quantité choisie par le client.
        $quantity = $plan->perUnit() ? max(1, min(100, (int) ($options['quantity'] ?? 1))) : 1;
        if ($quantity > 1) {
            $meta['quantity'] = $quantity;
            $description .= ' × '.$quantity;
        }

        return $this->create($customer, 'plan', $plan->slug, mb_substr($description, 0, 255), $plan->price * $quantity, $plan->currency, $meta, $quantity);
    }

    /**
     * Renouvellement d'un service partenaire : même offre, même domaine, même nombre de boîtes,
     * au prix du jour. Possible même si l'offre n'est plus en vente ou si le serveur est plein.
     */
    public function forService(Customer $customer, Service $service): Order
    {
        $plan = $service->plan;
        if ($service->customer_id !== $customer->id || ! $plan || ! $service->renewable()) {
            throw new PlatformException(__('Ce service ne peut pas être renouvelé. Écrivez-nous.'));
        }
        $quantity = $plan->perUnit() ? max(1, $service->quantity) : 1;
        $meta = ['plan_id' => $plan->id, 'service_id' => $service->id] + array_filter(['domain' => $service->domain, 'quantity' => $quantity > 1 ? $quantity : null]);
        $description = __('Renouvellement : :service', ['service' => $service->label().($quantity > 1 ? ' × '.$quantity : '')]);

        return $this->create($customer, 'plan', $plan->slug, mb_substr($description, 0, 255), $plan->price * $quantity, $plan->currency, $meta, $quantity);
    }

    /** Renouvellement d'un abonnement GeniusPress, même si l'offre n'est plus en vente. */
    public function forSubscription(Customer $customer, Subscription $subscription): Order
    {
        $plan = $subscription->plan;
        if ($subscription->customer_id !== $customer->id || ! $plan || ! $subscription->renewable()) {
            throw new PlatformException(__('Cet abonnement ne peut pas être renouvelé. Écrivez-nous.'));
        }

        return $this->create($customer, 'plan', $plan->slug, mb_substr(__('Renouvellement : :service', ['service' => $plan->label()]), 0, 255), $plan->price, $plan->currency, ['plan_id' => $plan->id]);
    }

    public function forTemplate(Customer $customer, string $templateId, string $name): Order
    {
        $price = TemplatePrice::query()->where('template_id', $templateId)->where('active', true)->first()
            ?? throw new PlatformException(__('Ce modèle n’est pas en vente.'));
        if (Entitlement::query()->where(['customer_id' => $customer->id, 'kind' => 'template', 'reference' => $templateId])->exists()) {
            throw new PlatformException(__('Vous avez déjà acheté ce modèle.'));
        }

        return $this->create($customer, 'template', $templateId, __('Modèle de site « :name »', ['name' => $name]), $price->price, $price->currency);
    }

    public function forDomain(Customer $customer, string $domain, int $years = 1): Order
    {
        [$label, $tld] = DomainService::parse($domain);
        $domain = $label.'.'.$tld;
        $price = $this->domains->price($domain);
        if ($this->domains->missingContact($customer)) {
            throw new PlatformException(__('Complétez les coordonnées du titulaire du domaine.'));
        }
        if (! (DomainService::forCustomer(fn () => $this->domains->registrar()->check([$domain]))[$domain] ?? false)) {
            throw new PlatformException(__('Le domaine :domain n’est pas disponible.', ['domain' => $domain]));
        }

        return $this->create($customer, 'domain_register', $domain, __('Nom de domaine :domain (:years an(s))', ['domain' => $domain, 'years' => $years]),
            $price->register_price * $years, $price->currency, ['years' => $years], $years);
    }

    public function forDomainRenewal(Customer $customer, Domain $domain, int $years = 1): Order
    {
        if ($domain->customer_id !== $customer->id) {
            throw new PlatformException(__('Ce domaine n’appartient pas à votre compte.'));
        }
        $price = $this->domains->price($domain->name);
        if ($years > $this->domains->registrar()->maxRenewYears()) {
            throw new PlatformException(trans_choice('{1} Ce domaine se renouvelle un an à la fois.|[2,*] Ce domaine se renouvelle :count ans au plus à la fois.', $this->domains->registrar()->maxRenewYears()));
        }

        return $this->create($customer, 'domain_renew', $domain->name, __('Renouvellement de :domain (:years an(s))', ['domain' => $domain->name, 'years' => $years]),
            $price->renew_price * $years, $price->currency, ['years' => $years, 'domain_id' => $domain->id], $years);
    }

    /**
     * Démarre le paiement d'une commande.
     *
     * @param  array{method: string, gateway?: ?string, country?: ?string, phone?: ?string, operator?: ?string}  $details
     * @return array{payment: Payment, start: \App\Platform\Payments\PaymentStart}
     */
    public function pay(Order $order, array $details): array
    {
        return $this->exclusively($order, fn () => $this->startPayment($order, $details));
    }

    /** Un seul démarrage de paiement à la fois par commande (double clic, deux onglets). */
    private function exclusively(Order $order, callable $action): mixed
    {
        $lock = Cache::lock('order-pay:'.$order->id, 90);
        if (! $lock->get()) {
            throw new PlatformException(__('Un paiement est déjà en cours pour cette commande. Patientez un instant.'));
        }
        try {
            $order->refresh();

            return $action();
        } finally {
            $lock->release();
        }
    }

    /**
     * Avant une nouvelle tentative : les précédentes ont peut-être abouti sans que le client soit
     * revenu. Renvoie le paiement réussi ; refuse tant qu'une demande récente attend au même numéro.
     */
    private function settlePrevious(Order $order, ?string $phone = null): ?Payment
    {
        foreach ($order->payments()->where('status', 'pending')->latest('id')->get() as $previous) {
            try {
                $previous = $this->confirm($previous);
            } catch (PlatformException) {
                // Prestataire muet : la tentative compte comme toujours en cours.
            }
            if ($previous->status === 'succeeded') {
                return $previous;
            }
            if ($previous->status === 'pending' && $previous->gateway === 'monerails' && $previous->created_at->gt(now()->subMinutes(self::RETRY_MINUTES))
                && ($phone === null || $phone === $previous->phone)) {
                throw new PlatformException(__('Une demande de paiement attend déjà sur le :phone : validez-la, ou réessayez dans :minutes minutes.', ['phone' => $previous->phone, 'minutes' => self::RETRY_MINUTES]));
            }
        }

        return null;
    }

    private function startPayment(Order $order, array $details): array
    {
        if ($order->status !== 'pending') {
            throw new PlatformException(__('Cette commande n’est plus en attente de paiement.'));
        }
        // La commande a pu attendre : pas d'argent pris pour une offre devenue impossible à livrer.
        app(Availability::class)->assertPayable($order);
        if (($details['gateway'] ?? null) === 'cinetpay') {
            return $this->payWithCinetPay($order, strtoupper((string) ($details['country'] ?? '')));
        }
        $gateway = $this->payments->gateway();
        $method = $details['method'] ?? '';
        if (! in_array($method, $gateway->methods(), true)) {
            throw new PlatformException(__('Ce moyen de paiement n’est pas proposé.'));
        }

        // Mobile Money par pays (Monerails) : payé dans la devise du pays, converti si besoin.
        $amount = $order->total;
        $currency = $order->currency;
        $country = null;
        $original = [];
        if ($method === 'mobile_money' && $gateway instanceof MonerailsGateway) {
            $country = strtoupper((string) (($details['country'] ?? null) ?: $order->customer->country));
            $currencies = MonerailsGateway::currenciesFor($country) ?: throw new PlatformException(__('Le paiement Mobile Money n’est pas disponible dans ce pays.'));
            // Devise choisie par le client (francs ou dollars en RD Congo), sinon celle du pays.
            $local = in_array($details['currency'] ?? null, $currencies, true) ? $details['currency'] : $currencies[0];
            $quote = self::localAmount($order, $local) ?? throw new PlatformException(__('Le paiement en :currency n’est pas encore disponible. Contactez-nous.', ['currency' => $local]));
            if ($local !== $order->currency) {
                $original = ['original_amount' => $order->total, 'original_currency' => $order->currency];
            } elseif ($quote !== $order->total) {
                throw new PlatformException(__('Le montant doit être un nombre entier dans la devise :currency.', ['currency' => $local]));
            }
            [$amount, $currency] = [$quote, $local];
            if (! array_key_exists($details['operator'] ?? '', $gateway->operatorsFor($country))) {
                throw new PlatformException(__('Choisissez votre opérateur Mobile Money.'));
            }
        } elseif ($method === 'mobile_money' && ! array_key_exists($details['operator'] ?? '', $gateway->operators())) {
            throw new PlatformException(__('Choisissez votre opérateur Mobile Money.'));
        }

        if ($previous = $this->settlePrevious($order, (string) ($details['phone'] ?? ''))) {
            return ['payment' => $previous, 'start' => new PaymentStart(message: __('Paiement confirmé.'))];
        }

        $payment = Payment::create([
            'order_id' => $order->id,
            'gateway' => $gateway->name(),
            'method' => $method,
            'operator' => $method === 'mobile_money' ? $details['operator'] : null,
            'phone' => $method === 'mobile_money' ? $details['phone'] : null,
            'country' => $country,
            'reference' => 'GPP-'.Str::upper(Str::random(16)),
            'status' => 'pending',
            'amount' => $amount,
            'currency' => $currency,
        ] + $original);

        try {
            $start = $gateway->start($payment, $details + ['return_url' => route('platform.customer.orders.show', $order)]);
        } catch (PaymentUncertain) {
            // Réponse perdue : la demande est peut-être partie. Le paiement reste en attente et sera revérifié.
            $start = new PaymentStart(message: __('La réponse du service de paiement s’est perdue. Si une demande arrive sur votre téléphone, validez-la : la commande sera confirmée automatiquement. Sinon, réessayez dans :minutes minutes.', ['minutes' => self::RETRY_MINUTES]));
        } catch (PlatformException $e) {
            $payment->update(['status' => 'failed', 'failure' => mb_substr($e->getMessage(), 0, 255)]);
            throw $e;
        }

        return ['payment' => $payment, 'start' => $start];
    }

    /**
     * Guichet CinetPay : le client donne seulement le pays de son compte Mobile Money, la commande est
     * convertie dans la devise de ce pays. Un guichet encore ouvert est repris au lieu d'en créer un second.
     *
     * @return array{payment: Payment, start: PaymentStart}
     */
    private function payWithCinetPay(Order $order, string $country): array
    {
        $currency = CinetPayGateway::enabled() ? (CinetPayClient::countries()[$country] ?? null) : null;
        if ($currency === null) {
            throw new PlatformException(__('Le paiement CinetPay n’est pas disponible dans ce pays.'));
        }
        $amount = self::localAmount($order, $currency) ?? throw new PlatformException(__('Le paiement en :currency n’est pas encore disponible. Contactez-nous.', ['currency' => $currency]));
        /** @var CinetPayGateway $gateway */
        $gateway = $this->payments->gateway('cinetpay');
        $return = route('platform.customer.orders.show', $order);

        if ($previous = $this->settlePrevious($order)) {
            return ['payment' => $previous, 'start' => new PaymentStart(redirectUrl: $return, message: __('Paiement confirmé.'))];
        }
        foreach ($order->payments()->where('gateway', 'cinetpay')->where('status', 'pending')->latest('id')->get() as $previous) {
            if ($previous->country === $country && $previous->amount === $amount && ($url = $gateway->openCheckout($previous))) {
                return ['payment' => $previous, 'start' => new PaymentStart(redirectUrl: $url)];
            }
        }

        $payment = Payment::create([
            'order_id' => $order->id, 'gateway' => 'cinetpay', 'method' => 'mobile_money', 'country' => $country,
            'reference' => 'GPP-'.Str::upper(Str::random(16)), 'status' => 'pending', 'amount' => $amount, 'currency' => $currency,
        ] + ($currency !== $order->currency ? ['original_amount' => $order->total, 'original_currency' => $order->currency] : []));
        try {
            return ['payment' => $payment, 'start' => $gateway->start($payment, ['return_url' => $return])];
        } catch (PlatformException $e) {
            $payment->update(['status' => 'failed', 'failure' => mb_substr($e->getMessage(), 0, 255)]);
            throw $e;
        }
    }

    /**
     * Total de la commande dans une devise de paiement Mobile Money, en unités entières
     * (arrondi au-dessus) ; converti au taux réglé dans la console si la devise diffère.
     * null : pas de taux pour cette devise.
     */
    public static function localAmount(Order $order, string $currency): ?int
    {
        $amount = $currency === $order->currency
            ? $order->total
            : app(Suppliers\SupplierPricing::class)->convert($order->total, $order->currency, $currency);
        if ($amount === null || $amount <= 0) {
            return null;
        }
        // Unités entières exigées par Monerails pour certaines devises (CDF…) ; ailleurs, les centimes passent.
        $unit = in_array($currency, MonerailsGateway::WHOLE_UNITS, true) || Money::decimals($currency) === 0 ? 10 ** Money::decimals($currency) : 1;

        return (int) (ceil($amount / $unit) * $unit);
    }

    /** Code de paiement (OTP) saisi par le client, transmis au prestataire. */
    public function authorize(Payment $payment, string $otp): void
    {
        $gateway = $this->payments->gateway($payment->gateway);
        if ($payment->status !== 'pending' || ! $gateway instanceof MonerailsGateway) {
            throw new PlatformException(__('Aucun code n’est attendu pour ce paiement.'));
        }
        $gateway->authorize($payment, $otp);
    }

    /**
     * Paiement avec le solde d’affiliation (même devise, solde suffisant) : débit et paiement
     * enregistrés ensemble, puis livraison comme pour un paiement Mobile Money.
     */
    public function payWithWallet(Order $order): Payment
    {
        return $this->exclusively($order, function () use ($order) {
            app(Availability::class)->assertPayable($order);

            return $this->settlePrevious($order) ?? $this->debitWallet($order);
        });
    }

    private function debitWallet(Order $order): Payment
    {
        [$payment, $paid] = DB::transaction(function () use ($order) {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending') {
                throw new PlatformException(__('Cette commande n’est plus en attente de paiement.'));
            }
            $payment = Payment::create([
                'order_id' => $locked->id, 'gateway' => 'wallet', 'method' => 'wallet',
                'reference' => 'GPW-'.Str::upper(Str::random(16)), 'status' => 'succeeded',
                'amount' => $locked->total, 'currency' => $locked->currency,
            ]);
            app(Referrals\Wallet::class)->debit($locked->customer, $locked->total, $locked->currency, 'payment',
                __('Paiement de la commande :number', ['number' => $locked->number]), $locked->number);

            return [$payment, $this->fulfiller->settle($payment)];
        });
        if ($paid) {
            $this->fulfiller->finish($paid);
        }

        return $payment->refresh();
    }

    /**
     * Redemande l'état au prestataire et livre la commande si le paiement est confirmé. Un paiement
     * classé « échoué » peut encore aboutir (réponse perdue, validation tardive) : il est revérifié aussi.
     */
    public function confirm(Payment $payment): Payment
    {
        if ($payment->status === 'succeeded' || $payment->review !== null) {
            return $payment;
        }
        $status = $this->payments->gateway($payment->gateway)->verify($payment);
        $payment->update(['checked_at' => now()]);
        if ($status === 'succeeded') {
            $this->fulfiller->paid($payment);
        } elseif ($status === 'mismatch') {
            $payment->update(['status' => 'failed', 'review' => 'mismatch', 'failure' => __('Montant encaissé différent du montant demandé.')]);
            PlatformNotifier::admins(new Notifications\OrderNeedsAttention($payment->order, 'mismatch'));
        } elseif ($status === 'failed' && $payment->status === 'pending') {
            $payment->update(['status' => 'failed', 'failure' => __('Paiement refusé ou annulé.')]);
        }

        return $payment->refresh();
    }

    /**
     * Tâche planifiée : paiements dont la notification s'est perdue, suites interrompues des
     * commandes payées, commandes jamais payées.
     *
     * @return array{confirmed: int, resumed: int, canceled: int}
     */
    public function recheck(): array
    {
        $confirmed = 0;
        // Toutes les dix minutes pendant deux heures, puis chaque heure.
        $pending = Payment::query()->where('status', 'pending')->where('created_at', '<=', now()->subMinutes(2))
            ->where(fn ($q) => $q->where('created_at', '>=', now()->subHours(2))->orWhereNull('checked_at')->orWhere('checked_at', '<=', now()->subMinutes(55)))
            ->orderBy('id')->get();
        foreach ($pending as $payment) {
            try {
                $payment = $this->confirm($payment);
                $confirmed += $payment->status === 'succeeded' ? 1 : 0;
                if ($payment->status === 'pending' && $payment->created_at->lt(now()->subDays(self::PENDING_DAYS))) {
                    $payment->update(['status' => 'failed', 'failure' => __('Paiement jamais confirmé.')]);
                }
            } catch (PlatformException) {
                // Prestataire injoignable ou retiré : prochain passage.
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $resumed = 0;
        foreach (Order::query()->where('status', 'paid')->whereNull('processed_at')->where('paid_at', '<=', now()->subMinutes(10))->get() as $order) {
            rescue(function () use ($order, &$resumed) {
                $this->fulfiller->resume($order);
                $resumed++;
            });
        }

        $canceled = Order::query()->where('status', 'pending')->where('created_at', '<=', now()->subDays(self::ORDER_DAYS))
            ->whereDoesntHave('payments', fn ($q) => $q->where('status', 'pending'))
            ->update(['status' => 'canceled', 'canceled_at' => now(), 'cancel_reason' => __('Jamais payée.')]);

        return compact('confirmed', 'resumed', 'canceled');
    }

    private function create(Customer $customer, string $kind, string $reference, string $description, int $amount, string $currency, array $meta = [], int $quantity = 1): Order
    {
        if (! $customer->isActive()) {
            throw new PlatformException(__('Ce compte est suspendu. Contactez-nous.'));
        }

        return DB::transaction(function () use ($customer, $kind, $reference, $description, $amount, $currency, $meta, $quantity) {
            $order = Order::create([
                'number' => 'GP-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
                'customer_id' => $customer->id,
                'status' => 'pending',
                'total' => $amount,
                'currency' => $currency,
            ]);
            $order->items()->create(compact('kind', 'reference', 'description', 'quantity', 'amount', 'meta'));

            return $order;
        });
    }
}
