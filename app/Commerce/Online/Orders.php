<?php

namespace App\Commerce\Online;

use App\Commerce\Commerce;
use App\Commerce\Models\Customer;
use App\Commerce\Models\Order;
use App\Commerce\Models\Payment;
use App\Commerce\Models\Product;
use App\Commerce\Models\Sale;
use App\Commerce\Models\ShopLog;
use App\Commerce\Models\Stock as StockRow;
use App\Commerce\Money;
use App\Commerce\Payments;
use App\Commerce\SaleException;
use App\Commerce\Sales;
use App\Commerce\Sequence;
use App\Commerce\Serials;
use App\Models\User;
use App\Notifications\NewShopOrder;
use App\Notifications\ShopOrderStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Commandes de la boutique en ligne : passage de la commande (prix recalculés, stock vérifié et
 * réservé), confirmation en facture validée (stock sorti), paiement, avancement, annulation.
 */
final class Orders
{
    /**
     * Passe la commande du panier. $data : name, email, phone, address, city, country, note,
     * delivery (delivery|pickup), method (index de la méthode de livraison), pickup (magasin), payment.
     *
     * @throws CartException
     */
    public static function place(array $data, string $locale): Order
    {
        $summary = Cart::summary();
        if (! $summary['lines']) {
            throw new CartException(__('Votre panier est vide.'));
        }
        if ($summary['changed']) {
            throw new CartException(__('Votre panier a changé (prix ou disponibilité) : vérifiez-le avant de commander.'));
        }
        // Un code qui ne s'applique plus ne disparaît pas en silence : le client revoit son total d'abord.
        if (($summary['coupon']['problem'] ?? null) && ! $summary['coupon']['code']) {
            throw new CartException($summary['coupon']['problem']);
        }
        if (isset($data['seen']) && $data['seen'] !== Cart::seen($summary)) {
            throw new CartException(__('Le montant de votre panier a changé : vérifiez le récapitulatif, puis validez de nouveau.'));
        }
        $config = Storefront::config();
        if ($config['min_order'] > 0 && $summary['net'] + 0.004 < $config['min_order']) {
            throw new CartException(__('Commande minimale : :amount.', ['amount' => Money::format($config['min_order'])]));
        }
        $payments = Storefront::paymentMethods();
        if (! isset($payments[$data['payment'] ?? ''])) {
            throw new CartException(__('Choisissez un moyen de paiement.'));
        }

        // Livraison ou retrait : magasin d'où sort la marchandise et frais.
        if (($data['delivery'] ?? '') === Order::PICKUP) {
            $location = Storefront::pickupLocations()->firstWhere('id', (int) ($data['pickup'] ?? 0));
            if (! $location) {
                throw new CartException(__('Choisissez le magasin où retirer votre commande.'));
            }
            [$locationId, $methodName, $fee] = [$location->id, $location->name, 0.0];
        } else {
            $method = Storefront::deliveryMethods()[(int) ($data['method'] ?? -1)] ?? null;
            if (! $method) {
                throw new CartException(__('Choisissez un mode de livraison.'));
            }
            if (trim((string) ($data['address'] ?? '')) === '') {
                throw new CartException(__('Indiquez l’adresse de livraison.'));
            }
            [$locationId, $methodName, $fee] = [Storefront::locationId(), $method['name'], Storefront::cartFee($method, $summary)];
        }
        if (! $locationId) {
            throw new CartException(__('La boutique ne peut pas prendre de commande pour le moment.'));
        }

        $order = DB::transaction(function () use ($summary, $data, $locale, $locationId, $methodName, $fee) {
            // Verrou sur le stock des produits commandés : deux commandes simultanées ne vendent pas le même article.
            StockRow::query()->whereIn('product_id', array_column($summary['lines'], 'id'))->where('location_id', $locationId)->lockForUpdate()->get();
            foreach ($summary['lines'] as $line) {
                $available = Catalog::available($line['product'], $locationId);
                if ($available !== null && $line['quantity'] > $available + 0.0005) {
                    throw new CartException($available > 0.0005
                        ? __('Il ne reste que :quantity « :name » disponible(s) à cet endroit.', ['quantity' => Money::quantity($available), 'name' => $line['name']])
                        : __('« :name » n’est plus disponible à cet endroit.', ['name' => $line['name']]));
                }
            }
            $customer = self::customer($data);
            $coupon = $summary['coupon']['coupon'] ?? null;
            if ($coupon) {
                Coupons::reserve($coupon, $customer->id);
            }
            $total = Money::round($summary['net'] + $fee);
            $order = Order::create([
                'number' => Sequence::next('order'),
                'token' => Str::random(40),
                'status' => Order::NEW,
                // Commande entièrement offerte par un code : déjà réglée, rien à demander à une passerelle.
                'payment_status' => $total > 0.004 ? Order::UNPAID : Order::PAID,
                'paid_at' => $total > 0.004 ? null : now(),
                'payment_method' => $total > 0.004 || ! Gateways::get($data['payment']) ? $data['payment'] : 'cod',
                'customer_id' => $customer->id,
                'location_id' => $locationId,
                'delivery' => ($data['delivery'] ?? '') === Order::PICKUP ? Order::PICKUP : Order::DELIVERY,
                'delivery_method' => Str::limit($methodName, 76),
                'name' => $data['name'],
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'city' => $data['city'] ?? null,
                'country' => $data['country'] ?? null,
                'note' => $data['note'] ?? null,
                'locale' => $locale,
                'currency' => Commerce::currency(),
                'prices_include_tax' => $summary['inclusive'],
                'subtotal' => $summary['subtotal'],
                'coupon_id' => $coupon?->id,
                'coupon_code' => $coupon?->code,
                'discount_total' => $summary['discount'],
                'tax_total' => $summary['tax'],
                'shipping_fee' => Money::round($fee),
                'total' => $total,
            ]);
            foreach ($summary['lines'] as $line) {
                $order->lines()->create([
                    'product_id' => $line['id'], 'label' => Str::limit($line['name'], 186), 'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'], 'discount' => $line['discount'], 'tax_rate' => $line['tax_rate'], 'tax' => $line['tax'], 'total' => $line['net'],
                ]);
            }

            return $order;
        });
        Cart::clear();
        self::notifyPlaced($order);

        return $order;
    }

    /** Client retrouvé par e-mail, puis par téléphone ; sinon créé. Les champs vides sont complétés. */
    private static function customer(array $data): Customer
    {
        $email = trim((string) ($data['email'] ?? ''));
        $phone = trim((string) ($data['phone'] ?? ''));
        $customer = ($email !== '' ? Customer::query()->whereRaw('LOWER(email) = ?', [mb_strtolower($email)])->first() : null)
            ?? ($phone !== '' ? Customer::query()->where('phone', $phone)->first() : null);
        $address = trim(implode(', ', array_filter([trim((string) ($data['address'] ?? '')), trim((string) ($data['city'] ?? ''))])));
        if ($customer) {
            $customer->fill(array_filter([
                'email' => $customer->email ? null : ($email ?: null),
                'phone' => $customer->phone ? null : ($phone ?: null),
                'address' => $customer->address ? null : ($address ?: null),
            ]))->save();

            return $customer;
        }

        return Customer::create([
            'name' => $data['name'], 'email' => $email ?: null, 'phone' => $phone ?: null,
            'address' => Str::limit($address, 250) ?: null, 'credit_limit' => null, 'note' => __('Client de la boutique en ligne'),
        ]);
    }

    /** Les produits de la commande demandent-ils des numéros de série (saisis à la confirmation) ? */
    public static function needsSerials(Order $order): bool
    {
        return $order->lines->contains(fn ($line) => $line->product && Serials::tracked($line->product));
    }

    /**
     * Confirme la commande : facture validée (numéro, sortie du stock du magasin de la commande),
     * frais de livraison en ligne à part ; un paiement déjà reçu est imputé dessus.
     * $serials : [identifiant de ligne de commande => numéros] pour les produits suivis.
     */
    public static function confirm(Order $order, ?User $user, array $serials = []): Order
    {
        return DB::transaction(function () use ($order, $user, $serials) {
            $order = Order::query()->lockForUpdate()->with('lines.product')->findOrFail($order->id);
            if ($order->sale_id) {
                return $order;
            }
            if ($order->status === Order::CANCELLED) {
                throw new SaleException(__('Cette commande est annulée.'));
            }
            $inclusive = (bool) $order->prices_include_tax;
            $lines = [];
            foreach ($order->lines as $line) {
                $product = $line->product;
                $lines[] = [
                    'product_id' => $product?->trashed() ? null : $product?->id,
                    'packaging_id' => null,
                    'label' => $line->label,
                    'factor' => 1.0,
                    'quantity' => (float) $line->quantity,
                    'unit_price' => (float) $line->unit_price,
                    'discount' => (float) $line->discount,
                    'tax_rate' => (float) $line->tax_rate,
                    'unit_cost' => round((float) ($product?->cost_price ?? 0), 4),
                    'serials' => $product && Serials::tracked($product) ? (Serials::normalize($serials[$line->id] ?? []) ?: null) : null,
                ] + Sales::amounts((float) $line->quantity, (float) $line->unit_price, (float) $line->discount, (float) $line->tax_rate, $inclusive);
            }
            if ((float) $order->shipping_fee > 0) {
                $lines[] = [
                    'product_id' => null, 'packaging_id' => null, 'label' => Str::limit(__('Livraison : :method', ['method' => $order->delivery_method], $order->locale), 186),
                    'factor' => 1.0, 'quantity' => 1.0, 'unit_price' => (float) $order->shipping_fee, 'discount' => 0.0, 'tax_rate' => 0.0, 'unit_cost' => 0.0, 'serials' => null,
                ] + Sales::amounts(1, (float) $order->shipping_fee, 0, 0, $inclusive);
            }
            $sale = new Sale([
                'type' => Sale::INVOICE,
                'customer_id' => $order->customer_id,
                'location_id' => $order->location_id,
                'note' => __('Commande en ligne :number', ['number' => $order->number]),
                'prices_include_tax' => $inclusive,
            ]);
            $sale->forceFill(['uuid' => (string) Str::uuid(), 'status' => Sale::DRAFT, 'user_id' => $user?->id])->save();
            Sales::fill($sale, $lines);
            // Une commande est un engagement du client : le plafond de crédit ne la bloque pas.
            Sales::validate($sale, $user, true, $order->isPaid() ? (float) $order->total : 0);
            $order->forceFill(['sale_id' => $sale->id, 'status' => $order->status === Order::NEW ? Order::CONFIRMED : $order->status])->save();
            // Paiement reçu avant la facture (acompte) : imputé maintenant.
            if ($order->customer) {
                Payments::allocate($order->customer);
            }
            ShopLog::record('order.confirmed', $order, ['sale' => $sale->number]);

            return $order;
        });
    }

    /**
     * Enregistre le paiement de la commande (passerelle en ligne, ou encaissement par le marchand).
     * Sans facture encore, la commande est confirmée d'abord ; si elle attend des numéros de
     * série, le paiement est gardé comme acompte du client.
     */
    public static function markPaid(Order $order, string $method, ?User $user, ?string $reference = null, ?\App\Commerce\Models\RegisterSession $session = null): Order
    {
        $problem = null;
        $order = DB::transaction(function () use ($order, $method, $user, $reference, $session, &$problem) {
            $order = Order::query()->lockForUpdate()->with('lines.product')->findOrFail($order->id);
            if ($order->isPaid()) {
                return $order;
            }
            if ($order->status === Order::CANCELLED) {
                throw new SaleException(__('Cette commande est annulée.'));
            }
            $order->forceFill(['payment_status' => Order::PAID, 'paid_at' => now()])->save();
            if (! $order->sale_id && ! self::needsSerials($order)) {
                try {
                    $order = self::confirm($order, $user);
                } catch (SaleException|\App\Commerce\StockException $e) {
                    // Article vendu entre-temps (en caisse…) : l'argent est gardé en acompte du client, le gérant décide.
                    $problem = $e->getMessage();
                }
            }
            $note = __('Commande en ligne :number', ['number' => $order->number]);
            if ($order->sale_id) {
                $sale = Sale::query()->findOrFail($order->sale_id);
                $due = $sale->due();
                if ($due > 0.004) {
                    Payments::forSale($sale, $due, $method, $user, $session, $reference, $note);
                }
            } elseif ($order->customer) {
                Payments::fromCustomer($order->customer, (float) $order->total, $method, $user, $session, $reference, $note);
            }
            ShopLog::record('order.paid', $order, ['method' => $method, 'amount' => (float) $order->total] + ($problem ? ['problem' => $problem] : []));

            return $order;
        });
        self::notifyStatus($order, 'paid');
        if ($problem) {
            self::alertManagers($order, 'La commande :number est payée mais n’a pas pu être confirmée (stock insuffisant ?). L’argent est au crédit du client : complétez le stock puis confirmez-la, ou annulez-la et remboursez.');
        }

        return $order;
    }

    /**
     * Argent reçu pour une commande annulée, ou déjà réglée autrement (facture, autre tentative) :
     * enregistré au crédit du client (une fois par référence de la passerelle) et signalé au gérant
     * pour remboursement. Jamais ignoré.
     */
    public static function receiveExtra(Order $order, string $method, string $reference): void
    {
        $order = DB::transaction(function () use ($order, $method, $reference) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            if (! $order->customer || self::recorded($reference)) {
                return null;
            }
            $cancelled = $order->status === Order::CANCELLED;
            Payments::fromCustomer($order->customer, (float) $order->total, $method, null, null, $reference,
                $cancelled ? __('Paiement reçu après l’annulation de la commande :number : à rembourser', ['number' => $order->number])
                    : __('Second paiement de la commande :number : à rembourser', ['number' => $order->number]));
            if (! $order->isPaid()) {
                $order->forceFill(['payment_status' => Order::PAID, 'paid_at' => now()])->save();
            }
            ShopLog::record('order.extra_payment', $order, ['reference' => $reference, 'amount' => (float) $order->total, 'cancelled' => $cancelled]);

            return $order;
        });
        if ($order) {
            self::alertManagers($order, $order->status === Order::CANCELLED
                ? 'Un paiement est arrivé pour la commande annulée :number. Il est au crédit du client (imputé sur ses dettes s’il en a) : remboursez-le depuis sa fiche.'
                : 'La commande :number a été payée deux fois. Le second paiement est au crédit du client (imputé sur ses dettes s’il en a) : remboursez-le depuis sa fiche.');
        }
    }

    /**
     * Commande réglée depuis sa facture (encaissement par le marchand) : elle passe « payée », pour que
     * le client ne paie pas une seconde fois en ligne.
     */
    public static function settledBySale(Sale $sale): void
    {
        if ($sale->due() > 0.004) {
            return;
        }
        $order = Order::query()->where('sale_id', $sale->id)->where('payment_status', '!=', Order::PAID)->first();
        if (! $order) {
            return;
        }
        $order->forceFill(['payment_status' => Order::PAID, 'paid_at' => now()])->save();
        ShopLog::record('order.paid', $order, ['method' => 'invoice', 'amount' => (float) $order->total]);
        DB::afterCommit(fn () => self::notifyStatus($order, 'paid'));
    }

    /** Ce paiement de la passerelle (sa référence) est-il déjà enregistré ? */
    private static function recorded(string $reference): bool
    {
        return Payment::query()->where('reference', $reference)->where('direction', Payment::IN)->whereNull('cancelled_at')->exists();
    }

    private static function alertManagers(Order $order, string $reason): void
    {
        try {
            $managers = User::query()->where(fn ($q) => $q->where('role', User::ROLE_ADMIN)->orWhere('shop_role', Commerce::MANAGER))->get();
            Notification::send($managers, new \App\Notifications\ShopPaymentIssue($order, $reason));
        } catch (\Throwable $e) {
            Log::warning('Boutique : alerte de paiement non envoyée', ['order' => $order->number, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Paiements en ligne vérifiés auprès de la passerelle : la tentative en cours et les précédentes
     * (encore récentes), car un client peut payer sur une ancienne page. Chaque paiement trouvé est
     * enregistré une fois : sur la commande, ou au crédit du client si elle est annulée ou déjà réglée.
     */
    public static function syncGateway(Order $order): string
    {
        $gateway = Gateways::get($order->payment_method);
        if (! $gateway) {
            return $order->isPaid() ? Gateway::PAID : Gateway::PENDING;
        }
        $attempts = $order->payment_reference ? [[$order->payment_reference, null]] : [];
        foreach (array_reverse((array) $order->payment_history) as $old) {
            if (! empty($old['reference']) && now()->subDays(3)->lte($old['at'] ?? '2000-01-01')) {
                $attempts[] = [(string) $old['reference'], (array) ($old['data'] ?? [])];
            }
        }
        $result = $order->isPaid() ? Gateway::PAID : Gateway::PENDING;
        foreach ($attempts as [$reference, $data]) {
            $label = Str::limit($gateway->name().' · '.$reference, 76);
            if (self::recorded($label)) {
                continue;
            }
            $current = $data === null;
            try {
                $state = $gateway->verify($current ? $order : self::probe($order, $reference, $data), Gateways::config($gateway->key()));
            } catch (\Throwable $e) {
                Log::warning('Boutique : vérification du paiement impossible', ['order' => $order->number, 'error' => $e->getMessage()]);

                continue;
            }
            if ($state === Gateway::PAID) {
                $order->refresh();
                if ($order->isPaid() || $order->status === Order::CANCELLED) {
                    self::receiveExtra($order, self::paymentMethodFor($order), $label);
                } else {
                    self::markPaid($order, self::paymentMethodFor($order), null, $label);
                }
                $result = Gateway::PAID;
            } elseif ($current && $state === Gateway::FAILED && $order->paymentPending()) {
                // Demande refusée ou expirée : le client peut en envoyer une autre.
                $order->forceFill(['payment_data' => ['state' => 'failed'] + $order->payment_data])->save();
                $result = $state;
            } elseif ($current && $result !== Gateway::PAID) {
                $result = $state;
            }
        }

        return $result;
    }

    /** Copie de la commande avec une ancienne tentative, pour interroger la passerelle ; jamais enregistrée. */
    private static function probe(Order $order, string $reference, array $data): Order
    {
        $copy = clone $order;
        $copy->probe = true;
        $copy->payment_reference = $reference;
        $copy->payment_data = $data;

        return $copy;
    }

    /**
     * Commandes à payer en ligne restées impayées après le délai de la boutique : le paiement est
     * revérifié auprès de la passerelle, puis la commande est annulée et son stock libéré. Les
     * paiements à la livraison ou par virement restent au marchand. Rend le nombre d'annulations.
     */
    public static function expireUnpaid(): int
    {
        $hours = Storefront::config()['unpaid_hours'];
        $expired = 0;
        Order::query()->where('status', Order::NEW)->whereNull('sale_id')->where('payment_status', '!=', Order::PAID)
            ->whereIn('payment_method', array_keys(Gateways::CLASSES))->where('created_at', '<', now()->subHours($hours))
            ->orderBy('id')->limit(200)->get()
            ->each(function (Order $order) use (&$expired) {
                if ($order->payment_reference || $order->payment_history) {
                    self::syncGateway($order);
                }
                $done = DB::transaction(function () use ($order) {
                    $order = Order::query()->lockForUpdate()->find($order->id);
                    if (! $order || $order->isPaid() || $order->sale_id || $order->status !== Order::NEW || $order->paymentPending()) {
                        return null;
                    }
                    $order->forceFill(['status' => Order::CANCELLED, 'cancelled_at' => now()])->save();
                    ShopLog::record('order.expired', $order, []);

                    return $order;
                });
                if ($done) {
                    $expired++;
                    self::notifyStatus($done, Order::CANCELLED);
                }
            });

        return $expired;
    }

    /** Avance la commande : prête / expédiée, puis terminée (la facture est créée au besoin). */
    public static function advance(Order $order, string $status, User $user): Order
    {
        if (! in_array($status, [Order::CONFIRMED, Order::READY, Order::COMPLETED], true) || ! $order->isOpen()) {
            throw new SaleException(__('Cette commande ne peut plus changer de statut.'));
        }
        if (! $order->sale_id) {
            $order = self::confirm($order, $user);
        }
        $order->forceFill(['status' => $status])->save();
        ShopLog::record('order.status', $order, ['status' => $status]);
        self::notifyStatus($order, $status);

        return $order;
    }

    /** Annule la commande : réservation libérée ; une facture déjà émise est annulée par un avoir. */
    public static function cancel(Order $order, User $user, ?string $note = null): Order
    {
        if (! $order->isOpen()) {
            throw new SaleException(__('Cette commande ne peut plus être annulée.'));
        }
        DB::transaction(function () use ($order, $user, $note) {
            if ($order->sale_id && ($sale = Sale::query()->find($order->sale_id)) && $sale->status === Sale::VALIDATED) {
                Sales::cancel($sale, $user, $note ?: __('Annulation de la commande :number', ['number' => $order->number]));
            }
            $order->forceFill(['status' => Order::CANCELLED, 'cancelled_at' => now()])->save();
            ShopLog::record('order.cancelled', $order, ['note' => $note]);
        });
        self::notifyStatus($order, Order::CANCELLED);

        return $order;
    }

    /** Accusé de réception au client et alerte aux gérants ; une erreur d'envoi n'interrompt rien. */
    private static function notifyPlaced(Order $order): void
    {
        try {
            if ($order->email) {
                Notification::route('mail', $order->email)->notify((new ShopOrderStatus($order, 'placed'))->locale($order->locale));
            }
        } catch (\Throwable $e) {
            Log::warning('Boutique : accusé de réception non envoyé', ['order' => $order->number, 'error' => $e->getMessage()]);
        }
        try {
            $managers = User::query()->where(fn ($q) => $q->where('role', User::ROLE_ADMIN)->orWhere('shop_role', Commerce::MANAGER))->get();
            Notification::send($managers, new NewShopOrder($order));
        } catch (\Throwable $e) {
            Log::warning('Boutique : alerte de commande non envoyée', ['order' => $order->number, 'error' => $e->getMessage()]);
        }
    }

    private static function notifyStatus(Order $order, string $kind): void
    {
        if (! $order->email) {
            return;
        }
        try {
            Notification::route('mail', $order->email)->notify((new ShopOrderStatus($order, $kind))->locale($order->locale));
        } catch (\Throwable $e) {
            Log::warning('Boutique : e-mail de suivi non envoyé', ['order' => $order->number, 'error' => $e->getMessage()]);
        }
    }

    /** Moyen de règlement de la caisse correspondant à la commande (encaissement par le marchand). */
    public static function paymentMethodFor(Order $order): string
    {
        return match ($order->payment_method) {
            'manual' => 'transfer',
            'stripe' => 'card',
            'cinetpay', 'monerails' => 'mobile_money',
            'cod' => Payment::CASH,
            default => 'other',
        };
    }

    /** Produits à numéro de série de la commande, pour la saisie à la confirmation. */
    public static function serialLines(Order $order): array
    {
        return $order->lines->filter(fn ($l) => $l->product instanceof Product && Serials::tracked($l->product))->values()->all();
    }
}
