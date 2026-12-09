<?php

namespace App\Commerce;

use App\Commerce\Models\Customer;
use App\Commerce\Models\Product;
use App\Commerce\Models\RegisterSession;
use App\Commerce\Models\Sale;
use App\Commerce\Models\SaleLine;
use App\Commerce\Models\ShopLog;
use App\Commerce\Models\Stock as StockRow;
use App\Commerce\Models\StockMovement;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Documents de vente : calcul des lignes et des totaux (toujours côté serveur), brouillons,
 * validation (numéro, sortie de stock, contrôle du crédit), vente en caisse, avoirs,
 * annulation, devis transformé en facture.
 */
final class Sales
{
    /**
     * Montants d'une ligne : prix × quantité − remise ; taxe extraite (prix taxes comprises)
     * ou ajoutée (prix hors taxe).
     *
     * @return array{ht: float, tax: float, total: float}
     */
    public static function amounts(float $quantity, float $unitPrice, float $discount, float $rate, bool $inclusive): array
    {
        $net = max(0, Money::round(Money::round($quantity * $unitPrice) - $discount));
        if ($inclusive) {
            $tax = $rate > 0 ? Money::round($net - $net / (1 + $rate / 100)) : 0.0;

            return ['ht' => Money::round($net - $tax), 'tax' => $tax, 'total' => $net];
        }
        $tax = Money::round($net * $rate / 100);

        return ['ht' => $net, 'tax' => $tax, 'total' => Money::round($net + $tax)];
    }

    /**
     * Lignes saisies → lignes calculées. Prix du catalogue (conditionnement compris) sauf pour un
     * gérant ; remise plafonnée sans droit de gérant ; une remise globale est répartie sur les
     * lignes au prorata (les taxes restent justes). $offline : vente déjà faite sans connexion,
     * le prix encaissé est gardé et tout écart avec le tarif actuel est journalisé.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    public static function buildLines(array $rows, bool $inclusive, User $user, float $globalDiscount = 0, ?Sale $sale = null, bool $offline = false): array
    {
        $manager = $user->can('shop.manage');
        // Tarif du client (option « tarifs ») : prix par quantité ou remise sur le catalogue.
        $list = Pricing::listFor($sale?->customer_id ? Customer::query()->find($sale->customer_id) : null);
        $lines = [];
        foreach ($rows as $row) {
            $qty = round((float) ($row['quantity'] ?? 0), 3);
            if ($qty <= 0) {
                continue;
            }
            $product = ! empty($row['product_id']) ? Product::query()->with(['unit', 'packagings'])->find($row['product_id']) : null;
            if (! $product && trim((string) ($row['label'] ?? '')) === '') {
                continue;
            }
            if ($product?->isModel()) {
                throw new SaleException(__('« :name » a des variantes : choisissez la variante vendue.', ['name' => $product->name]));
            }
            $packaging = $product && ! empty($row['packaging_id']) ? $product->packagings->firstWhere('id', (int) $row['packaging_id']) : null;
            $catalog = $product ? Pricing::price($product, $packaging, $qty, $list) : 0.0;
            $price = $catalog;
            // Un prix envoyé égal au prix de base du catalogue n'est pas une modification : le tarif s'applique.
            $base = $product ? Pricing::catalog($product, $packaging) : null;
            if (isset($row['unit_price']) && is_numeric($row['unit_price']) && ($offline || (($manager || ! $product)
                && ! ($product && abs((float) $row['unit_price'] - $base) < 0.005)))) {
                $price = Money::round(max(0, (float) $row['unit_price']));
                if ($product && abs($price - $catalog) >= 0.005 && $sale) {
                    ShopLog::record('sale.price_changed', $sale, ['product' => $product->name, 'catalog' => $catalog, 'price' => $price]);
                }
            }
            $rate = $product ? (float) $product->tax_rate : max(0, min(100, (float) ($row['tax_rate'] ?? 0)));
            $lines[] = [
                'product_id' => $product?->id,
                'packaging_id' => $packaging?->id,
                'label' => $product ? ($packaging ? $product->name.' — '.$packaging->name : $product->name) : Str::limit(trim((string) $row['label']), 186),
                'factor' => $packaging ? (float) $packaging->quantity : 1.0,
                'quantity' => $qty,
                'unit_price' => $price,
                'discount' => Money::round(max(0, (float) ($row['discount'] ?? 0))),
                'tax_rate' => $rate,
                'unit_cost' => round((float) ($product?->cost_price ?? 0), 4),
                'serials' => Serials::tracked($product) ? (Serials::normalize($row['serials'] ?? []) ?: null) : null,
            ];
        }
        // Remise globale répartie au prorata du montant de chaque ligne.
        $globalDiscount = Money::round(max(0, $globalDiscount));
        if ($globalDiscount > 0 && $lines) {
            $nets = array_map(fn ($l) => max(0, Money::round($l['quantity'] * $l['unit_price']) - $l['discount']), $lines);
            $sum = array_sum($nets);
            $globalDiscount = min($globalDiscount, $sum);
            $left = $globalDiscount;
            $last = array_key_last($lines);
            foreach ($lines as $i => &$line) {
                $share = $i === $last ? $left : Money::round($sum > 0 ? $globalDiscount * $nets[$i] / $sum : 0);
                $share = min($share, $nets[$i]);
                $line['discount'] = Money::round($line['discount'] + $share);
                $left = Money::round($left - $share);
            }
            unset($line);
        }
        foreach ($lines as &$line) {
            $gross = Money::round($line['quantity'] * $line['unit_price']);
            $line['discount'] = min($line['discount'], $gross);
            if (! $manager && $gross > 0 && $line['discount'] / $gross * 100 > Commerce::maxDiscount() + 0.001) {
                throw new SaleException(__('Remise trop élevée sur « :label » : :max % au plus sans accord du gérant.', ['label' => $line['label'], 'max' => rtrim(rtrim(number_format(Commerce::maxDiscount(), 2, ',', ''), '0'), ',')]));
            }
            $line += self::amounts($line['quantity'], $line['unit_price'], $line['discount'], $line['tax_rate'], $inclusive);
        }
        unset($line);

        return $lines;
    }

    /** Remplace les lignes d'un brouillon et recalcule ses totaux. */
    public static function fill(Sale $sale, array $lines): void
    {
        $sale->lines()->delete();
        $subtotal = $tax = $total = $discount = $cost = 0.0;
        foreach ($lines as $line) {
            $sale->lines()->create(array_intersect_key($line, array_flip(['product_id', 'packaging_id', 'source_line_id', 'label', 'factor', 'quantity', 'unit_price', 'discount', 'points_discount', 'tax_rate', 'tax', 'total', 'unit_cost', 'serials'])));
            $subtotal += $line['ht'];
            $tax += $line['tax'];
            $total += $line['total'];
            $discount += $line['discount'];
            $cost += $line['quantity'] * $line['factor'] * $line['unit_cost'];
        }
        $sale->update([
            'subtotal' => Money::round($subtotal), 'tax_total' => Money::round($tax), 'total' => Money::round($total),
            'discount_total' => Money::round($discount), 'cost_total' => round($cost, 2),
        ]);
    }

    /** Enregistre un brouillon (facture ou devis) depuis le formulaire. */
    public static function saveDraft(Sale $sale, array $data, User $user): Sale
    {
        if ($sale->exists && ! $sale->isDraft()) {
            throw new SaleException(__('Ce document est validé : il ne peut plus être modifié.'));
        }

        return DB::transaction(function () use ($sale, $data, $user) {
            $sale->fill([
                'type' => $data['type'] ?? $sale->type ?? Sale::INVOICE,
                'customer_id' => $data['customer_id'] ?? null,
                'location_id' => $data['location_id'],
                'due_at' => $data['due_at'] ?? null,
                'note' => $data['note'] ?? null,
                'prices_include_tax' => Commerce::pricesIncludeTax(),
            ]);
            if (! $sale->exists) {
                $sale->forceFill(['uuid' => (string) Str::uuid(), 'status' => Sale::DRAFT, 'user_id' => $user->id]);
            }
            $sale->save();
            self::fill($sale, self::buildLines($data['lines'] ?? [], $sale->prices_include_tax, $user, (float) ($data['discount'] ?? 0), $sale));

            return $sale->refresh();
        });
    }

    /**
     * Valide un brouillon : numéro, date, échéance, sortie de stock (ticket, facture), contrôle du
     * plafond de crédit. $paidNow : montant réglé tout de suite (caisse). $soldAt : vente faite hors
     * ligne à cette heure ; la marchandise est déjà partie, un stock insuffisant est journalisé.
     */
    public static function validate(Sale $sale, ?User $user, bool $forceCredit = false, float $paidNow = 0, ?CarbonInterface $soldAt = null): Sale
    {
        return DB::transaction(function () use ($sale, $user, $forceCredit, $paidNow, $soldAt) {
            $sale = Sale::query()->lockForUpdate()->findOrFail($sale->id);
            if (! $sale->isDraft()) {
                throw new SaleException(__('Ce document est déjà validé.'));
            }
            $lines = $sale->lines()->with('product')->get();
            if ($lines->isEmpty()) {
                throw new SaleException(__('Ajoutez au moins une ligne avant de valider.'));
            }
            $customer = $sale->customer_id ? Customer::query()->find($sale->customer_id) : null;
            $selling = in_array($sale->type, [Sale::TICKET, Sale::INVOICE], true);
            if ($selling) {
                self::checkCredit($sale, $customer, Money::round((float) $sale->total - $paidNow), $user, $forceCredit);
            }
            $sale->forceFill([
                'status' => Sale::VALIDATED,
                'number' => Sequence::next($sale->type),
                'issued_at' => $soldAt ?? now(),
                'customer_name' => $customer?->name,
                'due_at' => $sale->due_at ?? ($sale->type === Sale::INVOICE ? ($soldAt ?? now())->copy()->addDays(Commerce::dueDays()) : ($soldAt ?? now())),
            ])->save();
            if ($selling) {
                self::takeStock($sale, $lines, $soldAt !== null);
                Loyalty::earn($sale);
            }

            return $sale;
        });
    }

    /** Plafond de crédit : une vente non réglée demande un client, et ne dépasse pas son plafond. */
    private static function checkCredit(Sale $sale, ?Customer $customer, float $newDebt, ?User $user, bool $force): void
    {
        if ($newDebt <= 0.004) {
            return;
        }
        if (! $customer) {
            throw new SaleException(__('Une vente non réglée en totalité demande un client (vente à crédit).'));
        }
        if ($customer->credit_limit === null) {
            return;
        }
        $balance = $customer->balance();
        if ($balance + $newDebt <= (float) $customer->credit_limit + 0.004) {
            return;
        }
        // Sans utilisateur : commande du site confirmée automatiquement (payée en ligne).
        if ($force && ($user === null || $user->can('shop.manage'))) {
            ShopLog::record('sale.credit_forced', $sale, ['customer' => $customer->name, 'balance' => $balance, 'debt' => $newDebt, 'limit' => (float) $customer->credit_limit]);

            return;
        }
        throw new SaleException(__('Plafond de crédit de :name dépassé : il doit déjà :balance pour un plafond de :limit.', [
            'name' => $customer->name, 'balance' => Money::format($balance), 'limit' => Money::format($customer->credit_limit),
        ]));
    }

    /**
     * Lots d'où un produit vendu est sorti, moins ce que les avoirs précédents y ont déjà remis :
     * [[lot, quantité], …] ; le reste (sans lot connu) va au lot sans numéro.
     */
    private static function returnLots(Sale $sale, Product $product, float $quantity): array
    {
        if (! Lots::tracked($product)) {
            return [[null, $quantity]];
        }
        $credits = Sale::query()->where('parent_id', $sale->id)->where('type', Sale::CREDIT_NOTE)->pluck('id');
        $taken = StockMovement::query()->where(['product_id' => $product->id, 'source_type' => 'sale', 'type' => StockMovement::SALE, 'source_id' => $sale->id])
            ->whereNotNull('lot_id')->orderBy('id')->get(['lot_id', 'quantity']);
        $back = StockMovement::query()->where(['product_id' => $product->id, 'source_type' => 'sale', 'type' => StockMovement::RETURN])->whereIn('source_id', $credits)
            ->whereNotNull('lot_id')->selectRaw('lot_id, SUM(quantity) as total')->groupBy('lot_id')->pluck('total', 'lot_id');
        $parts = [];
        $remaining = $quantity;
        foreach ($taken->groupBy('lot_id') as $lot => $rows) {
            $free = round(-$rows->sum('quantity') - (float) ($back[$lot] ?? 0), 3);
            $qty = round(min($free, $remaining), 3);
            if ($qty > 0) {
                $parts[] = [(int) $lot, $qty];
                $remaining = round($remaining - $qty, 3);
            }
        }
        if ($remaining > 0.0005) {
            $parts[] = [null, $remaining];
        }

        return $parts;
    }

    /** Sortie de stock d'une vente validée, en unités de base, après contrôle des quantités. */
    private static function takeStock(Sale $sale, $lines, bool $offline = false): void
    {
        $needs = [];
        foreach ($lines as $line) {
            if ($line->product && $line->product->track_stock) {
                $needs[$line->product_id] = ($needs[$line->product_id] ?? 0) + round($line->quantity * $line->factor, 3);
            }
        }
        if (! Commerce::allowNegativeStock()) {
            foreach ($needs as $productId => $qty) {
                $available = (float) (StockRow::query()->where(['product_id' => $productId, 'location_id' => $sale->location_id])->lockForUpdate()->value('quantity') ?? 0);
                if ($available + 0.0005 < $qty) {
                    $name = $lines->firstWhere('product_id', $productId)->product->name;
                    if ($offline) {
                        ShopLog::record('sale.offline_stock', $sale, ['product' => $name, 'available' => $available, 'sold' => $qty]);

                        continue;
                    }
                    throw new StockException(__('Stock insuffisant pour « :product » : :available disponible(s).', ['product' => $name, 'available' => Money::quantity($available)]));
                }
            }
        }
        foreach ($lines as $line) {
            if ($line->product && $line->product->track_stock) {
                Stock::move($line->product, $sale->location_id, -round($line->quantity * $line->factor, 3), StockMovement::SALE, $sale, (float) $line->unit_cost);
            }
            Serials::sell($line, $sale->location_id);
        }
    }

    /**
     * Vente en caisse, en une fois : ticket (ou facture) validé et règlements. Idempotente :
     * le même identifiant (uuid, créé par l'appareil) renvoie la vente déjà enregistrée.
     * $data['offline'] : vente faite sans connexion (App\Commerce\OfflineSales), avec son heure, son
     * ticket provisoire, son vendeur, son taux et le total encaissé.
     *
     * @return array{sale: Sale, change: float, created: bool}
     */
    public static function pos(array $data, User $user, RegisterSession $session): array
    {
        if ($existing = Sale::query()->where('uuid', $data['uuid'])->first()) {
            return ['sale' => $existing, 'change' => 0.0, 'created' => false];
        }
        if (! $session->isOpen()) {
            throw new SaleException(__('Cette session de caisse est clôturée.'));
        }

        $offline = $data['offline'] ?? null;

        return DB::transaction(function () use ($data, $user, $session, $offline) {
            $soldAt = $offline['sold_at'] ?? null;
            $sale = new Sale;
            $sale->forceFill([
                'uuid' => $data['uuid'], 'type' => ! empty($data['invoice']) ? Sale::INVOICE : Sale::TICKET, 'status' => Sale::DRAFT,
                'customer_id' => $data['customer_id'] ?? null, 'location_id' => $session->register->location_id,
                'register_session_id' => $session->id, 'user_id' => $offline['seller_id'] ?? $user->id, 'note' => $data['note'] ?? null,
                'offline_ref' => $offline['ref'] ?? null,
                'prices_include_tax' => Commerce::pricesIncludeTax(),
            ])->save();
            $lines = self::buildLines($data['lines'] ?? [], $sale->prices_include_tax, $user, (float) ($data['discount'] ?? 0), $sale, $offline !== null);
            if ($lines === []) {
                throw new SaleException(__('Ajoutez au moins une ligne avant de valider.'));
            }
            // Points du client utilisés en remise (option « fidélité »), hors plafond de remise du vendeur.
            $points = $offline ? 0 : Loyalty::reserve($sale->customer_id, (int) ($data['points'] ?? 0));
            $points = $points > 0 ? Loyalty::apply($lines, $points, $sale->prices_include_tax) : 0;
            self::fill($sale, $lines);
            Loyalty::spend($sale, $points, array_sum(array_column($lines, 'points_discount')));
            $total = (float) $sale->total;

            // Règlements : la monnaie rendue sort de l'espèce reçue. Double devise : un règlement
            // peut être reçu dans la seconde devise (converti au taux du jour), la monnaie rendue dans l'une ou l'autre.
            $second = $session->foreign_currency && $session->foreign_currency === Commerce::secondCurrency() ? $session->foreign_currency : null;
            $rate = $offline['rate'] ?? Commerce::exchangeRate();
            $payments = collect($data['payments'] ?? [])->filter(fn ($p) => (float) ($p['amount'] ?? 0) > 0 && in_array($p['method'] ?? '', \App\Commerce\Models\Payment::METHODS, true))
                ->map(function ($p) use ($second, $rate) {
                    $foreign = $second && ($p['currency'] ?? null) === $second ? Money::round((float) $p['amount'], $second) : null;

                    return $p + ['foreign' => $foreign, 'main' => $foreign !== null ? Money::round($foreign / $rate) : Money::round((float) $p['amount'])];
                })->values();
            $tendered = Money::round($payments->sum('main'));
            $change = max(0, Money::round($tendered - $total));
            $cash = Money::round($payments->where('method', 'cash')->sum('main'));
            $changeForeign = $second && ($data['change_currency'] ?? null) === $second;
            $changeOut = $changeForeign ? Money::round($change * $rate, $second) : $change;
            if ($change > $cash + 0.004) {
                throw new SaleException(__('Le montant reçu dépasse le total : seule une partie en espèces peut être rendue.'));
            }
            $paid = Money::round(min($tendered, $total));
            self::validate($sale, $user, (bool) ($data['force_credit'] ?? false), $paid, $soldAt);
            $sale->refresh();
            $toReturn = $change;
            $toReturnOut = $changeOut;
            foreach ($payments as $p) {
                $amount = $p['main'];
                $back = 0.0;
                if ($p['method'] === 'cash' && $toReturn > 0) {
                    $back = min($amount, $toReturn);
                    $amount = Money::round($amount - $back);
                    $toReturn = Money::round($toReturn - $back);
                }
                $extra = $p['foreign'] !== null ? ['currency' => $second, 'foreign_amount' => $p['foreign'], 'rate' => $rate] : [];
                if ($second && $p['method'] === 'cash') {
                    // Effet sur le tiroir, devise par devise : reçu moins la monnaie rendue par ce règlement.
                    $cashMain = $p['foreign'] === null ? $p['main'] : 0.0;
                    $cashForeign = $p['foreign'] ?? 0.0;
                    if ($back > 0) {
                        $out = $toReturn <= 0 ? $toReturnOut : ($changeForeign ? Money::round($back * $rate, $second) : $back);
                        $toReturnOut = Money::round($toReturnOut - $out, $changeForeign ? $second : null);
                        $changeForeign ? $cashForeign -= $out : $cashMain -= $out;
                    }
                    $extra += ['cash_main' => Money::round($cashMain), 'cash_foreign' => Money::round($cashForeign, $second)];
                }
                if ($amount > 0) {
                    Payments::forSale($sale, $amount, $p['method'], $user, $session, $p['reference'] ?? null, null, $soldAt, $extra);
                    $sale->refresh();
                } elseif (abs($extra['cash_main'] ?? 0) > 0.004 || abs($extra['cash_foreign'] ?? 0) > 0.004) {
                    // Espèces reçues puis entièrement rendues dans l'autre devise : rien d'imputé, mais le tiroir a bougé.
                    $moved = \App\Commerce\Models\Payment::create(['direction' => 'in', 'method' => 'cash', 'amount' => 0, 'sale_id' => $sale->id, 'customer_id' => $sale->customer_id,
                        'register_session_id' => $session->id, 'user_id' => $user->id, 'paid_at' => $soldAt ?? now()] + $extra);
                    Accounts::post($moved);
                }
            }
            if ($sale->customer_id) {
                Payments::allocate($sale->customer);
            }
            if ($offline) {
                ShopLog::record('sale.offline', $sale, ['ref' => $offline['ref']]);
                if (isset($offline['total']) && abs($offline['total'] - $total) >= 0.005) {
                    ShopLog::record('sale.offline_total', $sale, ['charged' => $offline['total'], 'total' => $total]);
                }
            }

            return ['sale' => $sale->refresh(), 'change' => $change, 'change_out' => $changeOut, 'change_currency' => $changeForeign ? $second : Commerce::currency(), 'created' => true];
        });
    }

    /**
     * Avoir sur une vente validée : quantités reprises par ligne, remise en stock au choix,
     * remboursement au choix (dans la limite de ce que le client a payé en trop).
     *
     * @param  array<int, float>  $quantities  ligne d'origine → quantité reprise
     */
    public static function creditNote(Sale $sale, array $quantities, bool $restock, User $user, ?string $note = null, ?array $refund = null, ?RegisterSession $session = null): Sale
    {
        return DB::transaction(function () use ($sale, $quantities, $restock, $user, $note, $refund, $session) {
            $sale = Sale::query()->lockForUpdate()->findOrFail($sale->id);
            if (! $sale->isSale()) {
                throw new SaleException(__('Un avoir ne se fait que sur un ticket ou une facture validés.'));
            }
            $rows = [];
            foreach ($sale->lines()->lockForUpdate()->get() as $line) {
                $qty = round(min((float) ($quantities[$line->id] ?? 0), $line->returnable()), 3);
                if ($qty <= 0) {
                    continue;
                }
                $discount = $line->quantity > 0 ? Money::round((float) $line->discount * $qty / $line->quantity) : 0.0;
                $rows[] = ['line' => $line, 'qty' => $qty] + [
                    'product_id' => $line->product_id, 'packaging_id' => $line->packaging_id, 'source_line_id' => $line->id,
                    'label' => $line->label, 'factor' => $line->factor, 'quantity' => $qty, 'unit_price' => (float) $line->unit_price,
                    'discount' => $discount, 'tax_rate' => (float) $line->tax_rate, 'unit_cost' => $line->unit_cost,
                ] + self::amounts($qty, (float) $line->unit_price, $discount, (float) $line->tax_rate, $sale->prices_include_tax);
            }
            if ($rows === []) {
                throw new SaleException(__('Indiquez au moins une quantité à reprendre.'));
            }
            $credit = new Sale;
            $credit->forceFill([
                'uuid' => (string) Str::uuid(), 'type' => Sale::CREDIT_NOTE, 'status' => Sale::DRAFT, 'customer_id' => $sale->customer_id,
                'location_id' => $sale->location_id, 'parent_id' => $sale->id, 'user_id' => $user->id, 'note' => $note,
                'prices_include_tax' => $sale->prices_include_tax, 'register_session_id' => $session?->id, 'restocked' => $restock,
            ])->save();
            self::fill($credit, $rows);
            $credit->forceFill(['status' => Sale::VALIDATED, 'number' => Sequence::next('credit_note'), 'issued_at' => now(), 'due_at' => now(), 'customer_name' => $sale->customer_name])->save();
            foreach ($rows as $row) {
                $row['line']->update(['returned_quantity' => round($row['line']->returned_quantity + $row['qty'], 3)]);
                $product = $row['line']->product;
                if ($restock && $product && $product->track_stock) {
                    // Retour dans les lots d'où la marchandise était sortie.
                    foreach (self::returnLots($sale, $product, round($row['qty'] * $row['factor'], 3)) as [$lot, $qty]) {
                        Stock::move($product, $sale->location_id, $qty, StockMovement::RETURN, $credit, (float) $row['unit_cost'], null, null, $lot ? ['ids' => [$lot]] : null);
                    }
                    Serials::restore($row['line'], (int) round($row['qty'] * $row['factor']), $sale->location_id);
                }
            }
            $sale->update(['credited_total' => Money::round((float) $sale->credited_total + (float) $credit->total)]);
            Loyalty::reverse($sale, $credit);
            ShopLog::record('sale.credit_note', $sale, ['credit_note' => $credit->number, 'total' => (float) $credit->total, 'restock' => $restock]);

            if ($refund && (float) ($refund['amount'] ?? 0) > 0) {
                $refundable = self::refundable($sale->refresh());
                $amount = Money::round(min((float) $refund['amount'], $refundable, (float) $credit->total));
                if ($amount > 0) {
                    Payments::refund($credit, $amount, $refund['method'] ?? 'cash', $user, $session, $refund['reference'] ?? null);
                }
            }
            // Ce qui n'est pas rendu paie d'abord les autres dettes du client.
            if ($sale->customer) {
                Payments::allocate($sale->customer);
            }

            return $credit->refresh();
        });
    }

    /** Trop-perçu d'une vente (payé + avoirs − total − déjà remboursé) : ce qui peut être rendu au client. */
    public static function refundable(Sale $sale): float
    {
        $refunded = (float) \App\Commerce\Models\Payment::query()->whereIn('sale_id', $sale->children()->where('type', Sale::CREDIT_NOTE)->select('id'))
            ->where('direction', 'out')->whereNull('cancelled_at')->sum('amount');

        return max(0, Money::round((float) $sale->paid_total + (float) $sale->credited_total - (float) $sale->total - $refunded));
    }

    /**
     * Annule un document. Brouillon ou devis : simplement annulé. Ticket ou facture validés :
     * avoir sur tout ce qui reste, marchandise remise en stock.
     */
    public static function cancel(Sale $sale, User $user, ?string $note = null): ?Sale
    {
        if ($sale->isDraft() || $sale->type === Sale::QUOTE) {
            if (! in_array($sale->status, [Sale::DRAFT, Sale::VALIDATED], true)) {
                throw new SaleException(__('Ce document ne peut plus être annulé.'));
            }
            $sale->update(['status' => Sale::CANCELLED]);
            ShopLog::record('sale.cancelled', $sale, ['type' => $sale->type]);

            return null;
        }
        $quantities = $sale->lines->mapWithKeys(fn (SaleLine $l) => [$l->id => $l->returnable()])->all();
        $credit = self::creditNote($sale, $quantities, true, $user, $note ?? __('Annulation de :number', ['number' => $sale->number]));
        ShopLog::record('sale.cancelled', $sale, ['credit_note' => $credit->number]);

        return $credit;
    }

    /** Devis → facture brouillon (mêmes lignes et prix) ; le devis est marqué « transformé ». */
    public static function convert(Sale $quote, User $user): Sale
    {
        if ($quote->type !== Sale::QUOTE || ! in_array($quote->status, [Sale::DRAFT, Sale::VALIDATED], true)) {
            throw new SaleException(__('Seul un devis en cours peut être transformé en facture.'));
        }

        return DB::transaction(function () use ($quote, $user) {
            $invoice = new Sale;
            $invoice->forceFill([
                'uuid' => (string) Str::uuid(), 'type' => Sale::INVOICE, 'status' => Sale::DRAFT, 'customer_id' => $quote->customer_id,
                'location_id' => $quote->location_id, 'parent_id' => $quote->id, 'user_id' => $user->id, 'note' => $quote->note,
                'prices_include_tax' => $quote->prices_include_tax,
            ])->save();
            self::fill($invoice, $quote->lines->map(fn (SaleLine $l) => $l->only(['product_id', 'packaging_id', 'label', 'factor', 'quantity', 'unit_price', 'discount', 'tax_rate', 'unit_cost'])
                + self::amounts($l->quantity, (float) $l->unit_price, (float) $l->discount, (float) $l->tax_rate, $quote->prices_include_tax))->all());
            $quote->update(['status' => Sale::CONVERTED]);

            return $invoice;
        });
    }
}
