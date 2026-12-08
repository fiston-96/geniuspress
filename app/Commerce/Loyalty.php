<?php

namespace App\Commerce;

use App\Commerce\Models\Customer;
use App\Commerce\Models\LoyaltyEntry;
use App\Commerce\Models\Sale;
use App\Commerce\Models\ShopLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Fidélité (option « loyalty ») : un point par montant acheté, points utilisés en remise à la
 * caisse, repris ou rendus par les avoirs. Toute écriture de points passe ici ; le journal n'est
 * jamais modifié et le solde est la somme des écritures. Carte client : un code au hasard dans un
 * QR code, sans donnée personnelle, remplaçable si la carte est perdue.
 */
final class Loyalty
{
    /** Code d'une carte : préfixe + 14 signes sans confusion possible (ni 0/O, ni 1/I/L). */
    public const PREFIX = 'GPC';

    private const ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    private const LENGTH = 14;

    public static function active(): bool
    {
        return Commerce::feature('loyalty') && self::amount() > 0 && self::value() > 0;
    }

    /** Montant à acheter pour gagner un point. */
    public static function amount(): float
    {
        return max(0, (float) (Setting::read('shop_loyalty_amount') ?? (Money::decimals() === 0 ? 1000 : 1)));
    }

    /** Valeur d'un point utilisé en remise. */
    public static function value(): float
    {
        return max(0, (float) (Setting::read('shop_loyalty_value') ?? (Money::decimals() === 0 ? 10 : 0.01)));
    }

    /** Solde à atteindre avant de pouvoir utiliser ses points. */
    public static function minimum(): int
    {
        return max(0, (int) Setting::read('shop_loyalty_min', 0));
    }

    public static function balance(Customer $customer): int
    {
        return self::balances([$customer->id])[$customer->id];
    }

    /**
     * @param  array<int>  $ids
     * @return array<int, int>
     */
    public static function balances(array $ids): array
    {
        $sums = $ids === [] ? collect() : LoyaltyEntry::query()->whereIn('customer_id', $ids)->selectRaw('customer_id, SUM(points) as total')->groupBy('customer_id')->pluck('total', 'customer_id');

        return collect($ids)->mapWithKeys(fn ($id) => [$id => (int) ($sums[$id] ?? 0)])->all();
    }

    /** Points gagnés par une vente validée (sur le montant à payer, remises déduites). */
    public static function earn(Sale $sale): void
    {
        if (! self::active() || ! $sale->customer_id || ! $sale->isSale()) {
            return;
        }
        $points = (int) floor((float) $sale->total / self::amount() + 1e-6);
        if ($points > 0) {
            self::write($sale->customer_id, LoyaltyEntry::EARN, $points, (float) $sale->total, $sale);
        }
    }

    /**
     * Points demandés à la caisse → points utilisables : solde vérifié avec la fiche du client
     * verrouillée (deux caisses ne dépensent pas deux fois les mêmes points).
     */
    public static function reserve(?int $customerId, int $points): int
    {
        if ($points <= 0) {
            return 0;
        }
        if (! self::active()) {
            throw new SaleException(__('La fidélité n’est pas active dans cette boutique.'));
        }
        $customer = $customerId ? Customer::query()->lockForUpdate()->find($customerId) : null;
        if (! $customer) {
            throw new SaleException(__('Choisissez le client pour utiliser ses points.'));
        }
        $balance = self::balance($customer);
        if ($balance < self::minimum()) {
            throw new SaleException(__('Les points s’utilisent à partir de :min points : :name en a :balance.', ['min' => self::minimum(), 'name' => $customer->name, 'balance' => $balance]));
        }
        if ($points > $balance) {
            throw new SaleException(__(':name n’a que :balance point(s).', ['name' => $customer->name, 'balance' => $balance]));
        }

        return $points;
    }

    /**
     * Remise en points répartie sur des lignes déjà calculées (miroir : calc.js). Elle s'ajoute aux
     * remises du vendeur sans compter dans son plafond. Jamais plus de points que nécessaire.
     *
     * @param  array<int, array<string, mixed>>  $lines
     * @return int points réellement utilisés
     */
    public static function apply(array &$lines, int $points, bool $inclusive): int
    {
        $nets = array_map(fn ($l) => max(0, Money::round(Money::round($l['quantity'] * $l['unit_price']) - $l['discount'])), $lines);
        $sum = Money::round(array_sum($nets));
        $points = min($points, (int) ceil($sum / self::value() - 1e-6));
        $discount = min(Money::round($points * self::value()), $sum);
        if ($points <= 0 || $discount <= 0) {
            return 0;
        }
        $left = $discount;
        $last = array_key_last($lines);
        foreach ($lines as $i => &$line) {
            $share = min($i === $last ? $left : Money::round($discount * $nets[$i] / $sum), $nets[$i], $left);
            $left = Money::round($left - $share);
            $line['points_discount'] = $share;
        }
        unset($line);
        // Arrondis : ce que la dernière ligne ne peut pas absorber revient aux autres.
        foreach ($lines as $i => &$line) {
            $extra = min($left, Money::round($nets[$i] - $line['points_discount']));
            $left = Money::round($left - $extra);
            $line['points_discount'] = Money::round($line['points_discount'] + $extra);
            $line['discount'] = Money::round($line['discount'] + $line['points_discount']);
            $line = array_replace($line, Sales::amounts($line['quantity'], $line['unit_price'], $line['discount'], $line['tax_rate'], $inclusive));
        }
        unset($line);

        return $points;
    }

    /** Écriture des points utilisés par une vente (après reserve et apply, dans la même transaction). */
    public static function spend(Sale $sale, int $points, float $discount): void
    {
        if ($points > 0) {
            self::write($sale->customer_id, LoyaltyEntry::USE, -$points, $discount, $sale);
        }
    }

    /**
     * Avoir : les points gagnés sont repris au prorata du montant repris, les points utilisés sont
     * rendus au prorata de la remise des articles repris. Vaut aussi une fois l'option désactivée.
     */
    public static function reverse(Sale $sale, Sale $credit): void
    {
        $entries = LoyaltyEntry::query()->where('sale_id', $sale->id)->get()->keyBy('kind');
        if ($entries->isEmpty()) {
            return;
        }
        $before = LoyaltyEntry::query()->whereIn('sale_id', $sale->children()->where('type', Sale::CREDIT_NOTE)->select('id'))
            ->selectRaw('kind, SUM(points) as total')->groupBy('kind')->pluck('total', 'kind');
        $lines = $sale->lines()->get();
        $all = $lines->every(fn ($l) => $l->returnable() <= 0);

        if ($earned = $entries->get(LoyaltyEntry::EARN)) {
            $total = (float) $sale->total;
            $kept = $all || $total <= 0 ? 0 : (int) floor($earned->points * max(0, $total - (float) $sale->credited_total) / $total + 1e-6);
            $back = $earned->points - $kept + (int) ($before[LoyaltyEntry::EARN_BACK] ?? 0);
            if ($back > 0) {
                self::write($earned->customer_id, LoyaltyEntry::EARN_BACK, -$back, (float) $credit->total, $credit);
            }
        }
        if ($used = $entries->get(LoyaltyEntry::USE)) {
            $discount = (float) $lines->sum('points_discount');
            $returned = $lines->sum(fn ($l) => $l->quantity > 0 ? (float) $l->points_discount * $l->returned_quantity / $l->quantity : 0);
            $due = $all ? -$used->points : (int) floor($discount > 0 ? -$used->points * $returned / $discount + 1e-6 : 0);
            $back = $due - (int) ($before[LoyaltyEntry::USE_BACK] ?? 0);
            if ($back > 0) {
                self::write($used->customer_id, LoyaltyEntry::USE_BACK, $back, Money::round($back * (float) $used->amount / -$used->points), $credit);
            }
        }
    }

    /** Correction par un gérant (geste commercial, erreur, reprise d'un ancien programme). */
    public static function adjust(Customer $customer, int $points, string $reason, User $user): void
    {
        DB::transaction(function () use ($customer, $points, $reason, $user) {
            $customer = Customer::query()->lockForUpdate()->findOrFail($customer->id);
            $balance = self::balance($customer);
            if ($points === 0) {
                throw new SaleException(__('Indiquez un nombre de points à ajouter ou à retirer.'));
            }
            if ($points < 0 && $balance + $points < 0) {
                throw new SaleException(__(':name n’a que :balance point(s).', ['name' => $customer->name, 'balance' => $balance]));
            }
            LoyaltyEntry::create(['customer_id' => $customer->id, 'kind' => LoyaltyEntry::ADJUSTMENT, 'points' => $points, 'label' => $reason, 'user_id' => $user->id]);
            ShopLog::record('loyalty.adjusted', $customer, ['customer' => $customer->name, 'points' => $points, 'reason' => $reason]);
        });
    }

    /**
     * Points d'une vente, pour le ticket : gagnés, utilisés et solde juste après elle.
     *
     * @return array{earned: int, used: int, discount: float, balance: int}|null
     */
    public static function summary(Sale $sale): ?array
    {
        $entries = LoyaltyEntry::query()->where('sale_id', $sale->id)->get();
        if ($entries->isEmpty()) {
            return null;
        }

        return [
            'earned' => (int) $entries->whereIn('kind', [LoyaltyEntry::EARN, LoyaltyEntry::EARN_BACK])->sum('points'),
            'used' => -(int) $entries->whereIn('kind', [LoyaltyEntry::USE, LoyaltyEntry::USE_BACK])->sum('points'),
            'discount' => (float) ($entries->firstWhere('kind', LoyaltyEntry::USE)?->amount ?? 0),
            'balance' => (int) LoyaltyEntry::query()->where('customer_id', $entries->first()->customer_id)->where('id', '<=', $entries->max('id'))->sum('points'),
        ];
    }

    /** Code de la carte du client, créé la première fois. */
    public static function card(Customer $customer): string
    {
        return $customer->card_code ?: self::renew($customer);
    }

    /** Nouvelle carte : l'ancien code ne marche plus, les points restent au client. */
    public static function renew(Customer $customer): string
    {
        do {
            $code = self::PREFIX;
            for ($i = 0; $i < self::LENGTH; $i++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
        } while (Customer::query()->where('card_code', $code)->exists());
        $customer->forceFill(['card_code' => $code])->save();

        return $code;
    }

    /** Texte lu par un lecteur → code de carte, ou null si ce n'en est pas un. */
    public static function parse(?string $text): ?string
    {
        $text = strtoupper(trim((string) $text));

        return preg_match('/^'.self::PREFIX.'['.self::ALPHABET.']{'.self::LENGTH.'}$/', $text) ? $text : null;
    }

    private static function write(int $customer, string $kind, int $points, float $amount, Sale $document): void
    {
        LoyaltyEntry::create(['customer_id' => $customer, 'kind' => $kind, 'points' => $points, 'amount' => Money::round($amount), 'sale_id' => $document->id, 'user_id' => $document->user_id]);
    }
}
