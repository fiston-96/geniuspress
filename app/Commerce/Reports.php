<?php

namespace App\Commerce;

use App\Commerce\Models\Account;
use App\Commerce\Models\Category;
use App\Commerce\Models\Expense;
use App\Commerce\Models\Payment;
use App\Commerce\Models\Product;
use App\Commerce\Models\Purchase;
use App\Commerce\Models\RegisterSession;
use App\Commerce\Models\Sale;
use App\Commerce\Models\StockMovement;
use App\Commerce\Models\Transaction;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Rapports de la boutique, calculés sur les documents validés. Les avoirs sont déduits à leur
 * date ; un avoir sans remise en stock garde le coût de la marchandise perdue dans la marge.
 * Chaque tableau a la même forme : colonnes typées, lignes, totaux (écran et export CSV).
 */
final class Reports
{
    /** Regroupements du rapport des ventes. */
    public const GROUPS = ['jour', 'mois', 'produit', 'categorie', 'vendeur', 'magasin', 'client'];

    /** Regroupements du rapport des achats. */
    public const PURCHASE_GROUPS = ['jour', 'mois', 'fournisseur', 'produit', 'categorie', 'magasin'];

    /** Tranches d'ancienneté d'une dette, en jours de retard. */
    private const AGES = ['current' => 0, 'd30' => 30, 'd60' => 60, 'd90' => 90, 'older' => PHP_INT_MAX];

    public function __construct(public readonly Period $period, public readonly ?int $location = null) {}

    /** Rapports proposés : clé d'adresse → [titre, explication, icône]. */
    public static function catalog(): array
    {
        return array_filter([
            'ventes' => [__('Ventes et marge'), __('Par jour, produit, catégorie, vendeur, magasin ou client.'), 'chart-column'],
            'achats' => [__('Achats'), __('Marchandise reçue des fournisseurs, par jour, fournisseur, produit ou catégorie.'), 'package'],
            'stock' => [__('Stock valorisé'), __('Quantités, valeur au coût et au prix de vente, produits sous le seuil.'), 'boxes'],
            'creances' => [__('Créances clients'), __('Ce que les clients doivent, par ancienneté du retard.'), 'hand-coins'],
            'dettes' => [__('Dettes fournisseurs'), __('Ce que vous devez, par ancienneté du retard.'), 'truck'],
            'echeances' => [__('Échéancier fournisseurs'), __('Achats à payer, du plus urgent au plus lointain.'), 'calendar-clock'],
            'tresorerie' => [__('Flux de trésorerie'), __('Entrées et sorties de chaque compte sur la période.'), 'wallet'],
            'taxes' => [__('Taxes collectées'), __('Base hors taxe et taxe par taux, avoirs déduits.'), 'percent'],
            'caisses' => [__('Clôtures de caisse'), __('Espèces attendues, comptées et écarts de chaque session.'), 'lock'],
            'commissions' => Commerce::feature('commissions') ? [__('Commissions des vendeurs'), __('Commission de chaque vendeur sur ses ventes hors taxe.'), 'badge-percent'] : null,
            'fidelite' => Loyalty::active() ? [__('Fidélité'), __('Points gagnés et utilisés, remises accordées et points encore à utiliser.'), 'gift'] : null,
        ]);
    }

    /** Rapports qui décrivent la situation du jour : la période n'y change rien. */
    public static function isSnapshot(string $report): bool
    {
        return in_array($report, ['stock', 'creances', 'dettes', 'echeances'], true);
    }

    /** Regroupements proposés pour un rapport (ventes ou achats). */
    public static function groupsOf(string $report): array
    {
        $labels = self::groupLabels() + ['fournisseur' => __('Fournisseur')];

        return match ($report) {
            'ventes' => array_intersect_key($labels, array_flip(self::GROUPS)),
            'achats' => array_merge(array_flip(self::PURCHASE_GROUPS), array_intersect_key($labels, array_flip(self::PURCHASE_GROUPS))),
            default => [],
        };
    }

    public static function groupLabels(): array
    {
        return [
            'jour' => __('Jour'), 'mois' => __('Mois'), 'produit' => __('Produit'), 'categorie' => __('Catégorie'),
            'vendeur' => __('Vendeur'), 'magasin' => __('Magasin'), 'client' => __('Client'),
        ];
    }

    /** @return array{columns: array, rows: array, totals: array, note?: string} */
    public function table(string $report, array $options = []): array
    {
        return match ($report) {
            'ventes' => $this->sales($options['par'] ?? 'jour'),
            'achats' => $this->purchases($options['par'] ?? 'jour'),
            'stock' => $this->stock((bool) ($options['bas'] ?? false)),
            'creances' => $this->receivables(),
            'dettes' => $this->payables(),
            'echeances' => $this->dueDates(),
            'tresorerie' => $this->cashFlow(),
            'taxes' => $this->taxes(),
            'caisses' => $this->closings(),
            'commissions' => $this->commissions(),
            'fidelite' => $this->loyalty(),
        };
    }

    /** Lignes vendues et reprises de la période, avec leurs montants signés. */
    private function lines(?Period $period = null): Builder
    {
        $period ??= $this->period;

        return DB::table('shop_sale_lines as l')->join('shop_sales as s', 's.id', '=', 'l.sale_id')
            ->where('s.status', Sale::VALIDATED)->whereIn('s.type', [Sale::TICKET, Sale::INVOICE, Sale::CREDIT_NOTE])
            ->whereBetween('s.issued_at', $period->between())
            ->when($this->location, fn ($q, $id) => $q->where('s.location_id', $id));
    }

    private static function measures(): string
    {
        $sign = "CASE WHEN s.type = 'credit_note' THEN -1 ELSE 1 END";

        return "COALESCE(SUM($sign * (l.total - l.tax)), 0) as ht, COALESCE(SUM($sign * l.tax), 0) as tax, COALESCE(SUM($sign * l.total), 0) as ttc, "
            ."COALESCE(SUM($sign * l.discount), 0) as discount, COALESCE(SUM($sign * l.quantity * l.factor), 0) as quantity, "
            ."COALESCE(SUM(CASE WHEN s.type <> 'credit_note' THEN l.quantity * l.factor * l.unit_cost WHEN s.restocked = 1 THEN -l.quantity * l.factor * l.unit_cost ELSE 0 END), 0) as cost, "
            ."COUNT(DISTINCT CASE WHEN s.type <> 'credit_note' THEN s.id END) as documents";
    }

    /** Vendeur d'une ligne : pour un avoir, celui de la vente d'origine. */
    private const SELLER = "CASE WHEN s.type = 'credit_note' THEN COALESCE(o.user_id, s.user_id) ELSE s.user_id END";

    /** @return array{ht: float, tax: float, ttc: float, discount: float, cost: float, margin: float, rate: ?float, documents: int, basket: float} */
    public function salesTotals(?Period $period = null): array
    {
        $row = $this->lines($period)->selectRaw(self::measures())->first();

        return self::margin($row) + ['basket' => (int) $row->documents > 0 ? Money::round((float) $row->ttc / (int) $row->documents) : 0.0];
    }

    private static function margin(object $row): array
    {
        $ht = round((float) $row->ht, 2);
        $cost = round((float) $row->cost, 2);

        return [
            'documents' => (int) $row->documents, 'quantity' => round((float) $row->quantity, 3), 'discount' => round((float) $row->discount, 2),
            'ht' => $ht, 'tax' => round((float) $row->tax, 2), 'ttc' => round((float) $row->ttc, 2),
            'cost' => $cost, 'margin' => round($ht - $cost, 2), 'rate' => $ht > 0 ? round(($ht - $cost) / $ht * 100, 1) : null,
        ];
    }

    public function sales(string $by): array
    {
        $by = in_array($by, self::GROUPS, true) ? $by : 'jour';
        $query = $this->lines()->selectRaw(self::measures());
        $names = null;
        switch ($by) {
            case 'jour':
                $query->selectRaw('DATE(s.issued_at) as k')->groupByRaw('DATE(s.issued_at)');
                break;
            case 'mois':
                // Les sept premiers caractères de la date (AAAA-MM) : même écriture pour MySQL et SQLite.
                $query->selectRaw('SUBSTR(DATE(s.issued_at), 1, 7) as k')->groupByRaw('SUBSTR(DATE(s.issued_at), 1, 7)');
                break;
            case 'produit':
                // Ligne libre (livraison, service ponctuel) : regroupée par son libellé.
                $query->selectRaw('l.product_id as k, CASE WHEN l.product_id IS NULL THEN l.label END as free')->groupByRaw('l.product_id, CASE WHEN l.product_id IS NULL THEN l.label END');
                $names = fn ($ids) => Product::withTrashed()->whereIn('id', $ids)->pluck('name', 'id');
                break;
            case 'categorie':
                $query->leftJoin('shop_products as p', 'p.id', '=', 'l.product_id')->selectRaw('p.category_id as k')->groupBy('p.category_id');
                $names = fn ($ids) => Category::query()->with('parent')->whereIn('id', $ids)->get()->mapWithKeys(fn (Category $c) => [$c->id => $c->path()]);
                break;
            case 'vendeur':
                $query->leftJoin('shop_sales as o', 'o.id', '=', 's.parent_id')->selectRaw(self::SELLER.' as k')->groupByRaw(self::SELLER);
                $names = fn ($ids) => User::query()->whereIn('id', $ids)->pluck('name', 'id');
                break;
            case 'magasin':
                $query->selectRaw('s.location_id as k')->groupBy('s.location_id');
                $names = fn ($ids) => DB::table('shop_locations')->whereIn('id', $ids)->pluck('name', 'id');
                break;
            case 'client':
                $query->selectRaw('s.customer_id as k')->groupBy('s.customer_id');
                $names = fn ($ids) => DB::table('shop_customers')->whereIn('id', $ids)->pluck('name', 'id');
                break;
        }
        $found = $query->get();
        $labels = $names ? $names($found->pluck('k')->filter()->all()) : collect();
        $empty = ['produit' => '—', 'categorie' => __('Sans catégorie'), 'vendeur' => __('Sans vendeur (vente en ligne)'), 'client' => __('Client de passage')][$by] ?? '—';
        $rows = $found->map(fn ($r) => [
            'label' => match ($by) {
                'jour' => date('d/m/Y', strtotime($r->k)),
                'mois' => substr($r->k, 5, 2).'/'.substr($r->k, 0, 4),
                default => $labels[$r->k] ?? ($r->free ?? null) ?? $empty,
            },
            'key' => (string) $r->k,
        ] + self::margin($r));
        $rows = in_array($by, ['jour', 'mois'], true) ? $rows->sortBy('key') : $rows->sortByDesc('ht');
        $columns = ['label' => [self::groupLabels()[$by], 'text']];
        $columns += $by === 'produit' ? ['quantity' => [__('Quantité'), 'quantity']] : ['documents' => [__('Ventes'), 'integer']];
        $columns += [
            'discount' => [__('Remises'), 'money'], 'ht' => [__('Ventes HT'), 'money'], 'tax' => [__('Taxes'), 'money'], 'ttc' => [__('Ventes TTC'), 'money'],
            'cost' => [__('Coût'), 'money'], 'margin' => [__('Marge'), 'money'], 'rate' => [__('Marge %'), 'percent'],
        ];
        $totals = $this->salesTotals();
        unset($totals['quantity'], $totals['basket']); // des pièces et des kilos ne s'additionnent pas

        return ['columns' => $columns, 'rows' => $rows->values()->all(), 'totals' => $totals, 'note' => __('Avoirs déduits à leur date. La marge est calculée sur le coût moyen du produit au moment de la vente.')];
    }

    /**
     * Achats de la période : marchandise reçue (quantité reçue × coût hors taxe de la ligne), datée de
     * la dernière réception de l'achat ; retours au fournisseur déduits à leur date. Rien pour un
     * brouillon ou une commande pas encore reçue : la dette fournisseur naît à la réception.
     */
    public function purchases(string $by): array
    {
        $by = in_array($by, self::PURCHASE_GROUPS, true) ? $by : 'jour';
        $received = DB::table('shop_purchase_lines as l')->join('shop_purchases as p', 'p.id', '=', 'l.purchase_id')
            ->whereIn('p.status', [Purchase::PARTIAL, Purchase::RECEIVED])->where('l.received_quantity', '>', 0)
            ->whereBetween('p.received_at', $this->period->between())
            ->when($this->location, fn ($q, $id) => $q->where('p.location_id', $id))
            ->get(['p.id as document', 'p.received_at as at', 'p.supplier_id', 'p.location_id', 'l.product_id', 'l.label',
                'l.received_quantity as quantity', 'l.factor', 'l.unit_cost', 'l.tax_rate'])
            ->each(fn ($r) => $r->sign = 1);
        $returned = DB::table('shop_supplier_return_lines as l')->join('shop_supplier_returns as r', 'r.id', '=', 'l.supplier_return_id')
            ->whereBetween('r.created_at', $this->period->between())
            ->when($this->location, fn ($q, $id) => $q->where('r.location_id', $id))
            ->get(['r.purchase_id as document', 'r.created_at as at', 'r.supplier_id', 'r.location_id', 'l.product_id', 'l.label',
                'l.quantity', 'l.factor', 'l.unit_cost', 'l.tax_rate'])
            ->each(fn ($r) => $r->sign = -1);
        $lines = $received->concat($returned)->map(function ($r) {
            $ht = round($r->sign * (float) $r->quantity * (float) $r->unit_cost, 2);
            $r->ht = $ht;
            $r->tax = round($ht * (float) $r->tax_rate / 100, 2);
            $r->base = $r->sign * (float) $r->quantity * (float) $r->factor;
            $r->day = substr((string) $r->at, 0, 10);

            return $r;
        });

        $categories = $by === 'categorie' ? Product::withTrashed()->whereIn('id', $lines->pluck('product_id')->filter()->unique())->pluck('category_id', 'id') : collect();
        $key = fn ($r) => match ($by) {
            'jour' => $r->day,
            'mois' => substr($r->day, 0, 7),
            'fournisseur' => $r->supplier_id,
            'produit' => $r->product_id ?: 'libre:'.$r->label,
            'categorie' => $categories[$r->product_id] ?? '',
            'magasin' => $r->location_id,
        };
        $groups = $lines->groupBy($key);
        $names = match ($by) {
            'fournisseur' => DB::table('shop_suppliers')->whereIn('id', $groups->keys())->pluck('name', 'id'),
            'produit' => Product::withTrashed()->whereIn('id', $groups->keys()->filter(fn ($k) => is_numeric($k)))->pluck('name', 'id'),
            'categorie' => Category::query()->with('parent')->whereIn('id', $groups->keys()->filter())->get()->mapWithKeys(fn (Category $c) => [$c->id => $c->path()]),
            'magasin' => DB::table('shop_locations')->whereIn('id', $groups->keys())->pluck('name', 'id'),
            default => collect(),
        };
        $sum = fn (Collection $items) => [
            'documents' => $items->where('sign', 1)->pluck('document')->unique()->count(),
            'quantity' => round($items->sum('base'), 3),
            'ht' => round($items->sum('ht'), 2), 'tax' => round($items->sum('tax'), 2), 'ttc' => round($items->sum('ht') + $items->sum('tax'), 2),
            'returned' => round(-$items->where('sign', -1)->sum('ht'), 2),
        ];
        $rows = $groups->map(fn (Collection $items, $k) => [
            'label' => match ($by) {
                'jour' => date('d/m/Y', strtotime((string) $k)),
                'mois' => substr((string) $k, 5, 2).'/'.substr((string) $k, 0, 4),
                'produit' => $names[$k] ?? $items->first()->label,
                'categorie' => $names[$k] ?? __('Sans catégorie'),
                default => $names[$k] ?? '—',
            },
            'key' => (string) $k,
        ] + $sum($items));
        $rows = in_array($by, ['jour', 'mois'], true) ? $rows->sortBy('key') : $rows->sortByDesc('ht');

        $columns = ['label' => [$this->groupsOf('achats')[$by], 'text']];
        $columns += $by === 'produit' ? ['quantity' => [__('Quantité'), 'quantity']] : ['documents' => [__('Achats'), 'integer']];
        $columns += ['returned' => [__('Retours'), 'money'], 'ht' => [__('Montant HT'), 'money'], 'tax' => [__('Taxes'), 'money'], 'ttc' => [__('Montant TTC'), 'money']];
        $totals = $sum($lines);
        unset($totals['quantity']);

        return ['columns' => $columns, 'rows' => $rows->values()->all(), 'totals' => $totals,
            'note' => __('Marchandise reçue, datée de la dernière réception de chaque achat, au coût hors taxe de l’achat. Retours au fournisseur déduits à leur date. Un achat commandé mais pas encore reçu n’y figure pas.')];
    }

    /** Ventes TTC de chaque jour (ou mois au-delà de 92 jours), jours sans vente compris. */
    public function chart(): array
    {
        $monthly = $this->period->days() > 92;
        $values = collect($this->sales($monthly ? 'mois' : 'jour')['rows'])->keyBy('key');
        $points = [];
        $start = $monthly ? $this->period->from->startOfMonth() : $this->period->from;
        for ($d = $start; $d->lte($this->period->to); $d = $monthly ? $d->addMonth() : $d->addDay()) {
            $row = $values[$d->format($monthly ? 'Y-m' : 'Y-m-d')] ?? null;
            $points[] = ['label' => $d->format($monthly ? 'm/Y' : 'd/m'), 'full' => $d->format($monthly ? 'm/Y' : 'd/m/Y'), 'value' => (float) ($row['ttc'] ?? 0), 'documents' => (int) ($row['documents'] ?? 0)];
        }

        return $points;
    }

    /**
     * Échelle du graphique : bornes rondes et graduations (cinq environ), zéro toujours compris.
     *
     * @return array{min: float, max: float, ticks: float[]}
     */
    public static function scale(array $values): array
    {
        $max = max(0, ...array_map('floatval', $values ?: [0]));
        $min = min(0, ...array_map('floatval', $values ?: [0]));
        $raw = ($max - $min) / 5 ?: 1;
        $power = 10 ** floor(log10($raw));
        $step = collect([1, 2, 2.5, 5, 10])->first(fn ($m) => $m * $power >= $raw - 1e-9) * $power;
        $low = floor($min / $step) * $step;
        $high = max($step, ceil($max / $step) * $step);

        return ['min' => $low, 'max' => $high, 'ticks' => array_map(fn ($i) => round($low + $i * $step, 4), range(0, (int) round(($high - $low) / $step)))];
    }

    /**
     * Résultat de la période : marge brute, pertes de stock, dépenses, autres recettes, écarts de caisse.
     * Les dépenses communes (sans magasin) n'entrent que dans le résultat de toute la boutique.
     */
    public function result(?Period $period = null): array
    {
        $period ??= $this->period;
        $sales = $this->salesTotals($period);
        $losses = (float) StockMovement::query()->whereBetween('created_at', $period->between())
            ->where(fn ($q) => $q->where('type', StockMovement::LOSS)->orWhere(fn ($w) => $w->where('type', StockMovement::ADJUSTMENT)->where('source_type', 'count')))
            ->when($this->location, fn ($q, $id) => $q->where('location_id', $id))->selectRaw('COALESCE(SUM(quantity * unit_cost), 0) as v')->value('v');
        $expenses = Expense::query()->whereNull('cancelled_at')->whereDate('spent_at', '>=', $period->from)->whereDate('spent_at', '<=', $period->to)
            ->when($this->location, fn ($q, $id) => $q->where('location_id', $id))
            ->join('shop_expense_categories as c', 'c.id', '=', 'shop_expenses.expense_category_id')
            ->selectRaw('c.name, SUM(shop_expenses.amount) as total')->groupBy('c.id', 'c.name')->orderByDesc('total')->get()
            ->map(fn ($r) => ['name' => $r->name, 'total' => round((float) $r->total, 2)])->all();
        $flows = fn (string $kind) => (float) Transaction::query()->where('kind', $kind)->whereBetween('happened_at', $period->between())
            ->when($this->location, fn ($q, $id) => $kind === Transaction::DIFFERENCE
                ? $q->whereHas('session.register', fn ($r) => $r->where('location_id', $id))
                : $q->whereHas('account', fn ($a) => $a->where('location_id', $id)))->sum('value');
        $income = $flows(Transaction::INCOME);
        $differences = $flows(Transaction::DIFFERENCE);
        $spent = array_sum(array_column($expenses, 'total'));

        return [
            'sales' => $sales, 'losses' => round($losses, 2), 'expenses' => $expenses, 'expenses_total' => round($spent, 2),
            'income' => round($income, 2), 'differences' => round($differences, 2),
            'result' => round($sales['margin'] + $losses - $spent + $income + $differences, 2),
        ];
    }

    private function stock(bool $lowOnly): array
    {
        $rows = Product::query()->sellable()->where('track_stock', true)->with(['category.parent', 'unit'])
            ->withSum(['stocks as on_hand' => fn ($q) => $q->when($this->location, fn ($w, $id) => $w->where('location_id', $id))], 'quantity')
            ->orderBy('name')->get()
            ->filter(fn (Product $p) => $p->is_active || abs((float) $p->on_hand) > 0.0005)
            ->map(fn (Product $p) => [
                'label' => $p->name, 'sku' => $p->sku, 'category' => $p->category?->path(), 'quantity' => round((float) $p->on_hand, 3), 'unit' => $p->unit?->symbol,
                'min' => $p->min_stock !== null ? (float) $p->min_stock : null, 'unit_cost' => round((float) $p->cost_price, 2), 'cost' => round((float) $p->on_hand * (float) $p->cost_price, 2),
                'sale' => round((float) $p->on_hand * (float) $p->sale_price, 2),
                'alert' => $p->min_stock !== null && (float) $p->on_hand <= (float) $p->min_stock,
            ])->when($lowOnly, fn ($c) => $c->where('alert', true))->values();

        return [
            'columns' => [
                'label' => [__('Produit'), 'text'], 'sku' => [__('Référence'), 'text'], 'category' => [__('Catégorie'), 'text'], 'quantity' => [__('Quantité'), 'quantity'], 'unit' => [__('Unité'), 'text'],
                'min' => [__('Seuil'), 'quantity'], 'unit_cost' => [__('Coût unitaire'), 'money'], 'cost' => [__('Valeur au coût'), 'money'], 'sale' => [__('Valeur au prix de vente'), 'money'],
            ],
            'rows' => $rows->all(), 'totals' => ['cost' => round($rows->sum('cost'), 2), 'sale' => round($rows->sum('sale'), 2)],
        ];
    }

    private static function age(?CarbonInterface $due): string
    {
        $late = $due ? (int) $due->copy()->startOfDay()->diffInDays(today(), false) : 0;
        foreach (self::AGES as $key => $max) {
            if ($late <= $max) {
                return $key;
            }
        }

        return 'older';
    }

    private static function ageColumns(): array
    {
        return [
            'current' => [__('Non échu'), 'money'], 'd30' => [__('1 à 30 jours'), 'money'], 'd60' => [__('31 à 60 jours'), 'money'],
            'd90' => [__('61 à 90 jours'), 'money'], 'older' => [__('Plus de 90 jours'), 'money'], 'due' => [__('Total dû'), 'money'],
        ];
    }

    /** Documents dus regroupés par tiers et par tranche d'ancienneté. */
    private static function aging(Collection $documents, callable $party, callable $date): Collection
    {
        return $documents->groupBy($party)->map(function (Collection $docs, $id) use ($date) {
            $row = array_fill_keys(array_keys(self::AGES), 0.0) + ['id' => (int) $id, 'due' => 0.0];
            foreach ($docs as $doc) {
                $row[self::age($date($doc))] += $doc->due();
                $row['due'] += $doc->due();
            }

            return array_map(fn ($v) => is_float($v) ? round($v, 2) : $v, $row);
        });
    }

    private function receivables(): array
    {
        $sales = Sale::query()->where('status', Sale::VALIDATED)->whereIn('type', [Sale::TICKET, Sale::INVOICE])->whereNotNull('customer_id')
            ->whereRaw('total - paid_total - credited_total > 0.004')->when($this->location, fn ($q, $id) => $q->where('location_id', $id))->get();
        $aging = self::aging($sales, fn (Sale $s) => $s->customer_id, fn (Sale $s) => $s->due_at ?? $s->issued_at);
        // Avances : règlements reçus qui ne sont encore imputés à aucune facture (communes à tous les magasins).
        $advances = $this->location ? collect() : Payment::query()->where('direction', Payment::IN)->whereNull('sale_id')->whereNull('purchase_id')->whereNotNull('customer_id')->whereNull('cancelled_at')
            ->selectRaw('customer_id, SUM(amount) as v')->groupBy('customer_id')->pluck('v', 'customer_id')->filter(fn ($v) => (float) $v > 0.004);
        $customers = DB::table('shop_customers')->whereIn('id', $aging->keys()->merge($advances->keys())->unique())->get()->keyBy('id');
        $blank = array_fill_keys([...array_keys(self::AGES), 'due'], 0.0);
        $rows = $customers->map(fn ($c) => ['label' => $c->name, 'phone' => $c->phone, 'advance' => round((float) ($advances[$c->id] ?? 0), 2), 'url' => route('admin.shop.customers.show', $c->id)] + ($aging[$c->id] ?? $blank))
            ->sortByDesc('due')->values();
        $columns = ['label' => [__('Client'), 'text'], 'phone' => [__('Téléphone'), 'text']] + self::ageColumns();

        return [
            'columns' => $this->location ? $columns : $columns + ['advance' => [__('Avances'), 'money']], 'rows' => $rows->all(),
            'totals' => collect([...array_keys($blank), ...($this->location ? [] : ['advance'])])->mapWithKeys(fn ($k) => [$k => round($rows->sum($k), 2)])->all(),
            'note' => __('Retard compté depuis l’échéance de chaque facture, situation d’aujourd’hui.'),
        ];
    }

    /** Achats reçus (en partie ou en totalité) et pas encore soldés. */
    private function unpaidPurchases(): Collection
    {
        return Purchase::query()->with(['supplier', 'location'])->whereIn('status', [Purchase::PARTIAL, Purchase::RECEIVED])
            ->whereRaw('total - returned_total - unreceived_total - paid_total > 0.004')->when($this->location, fn ($q, $id) => $q->where('location_id', $id))->get();
    }

    private static function purchaseDue(Purchase $purchase): ?CarbonInterface
    {
        return $purchase->due_at ?? $purchase->received_at ?? $purchase->ordered_at;
    }

    private function payables(): array
    {
        $purchases = $this->unpaidPurchases();
        $suppliers = $purchases->pluck('supplier', 'supplier_id');
        $rows = self::aging($purchases, fn (Purchase $p) => $p->supplier_id, self::purchaseDue(...))
            ->map(fn (array $row, $id) => ['label' => $suppliers[$id]?->name ?? '—', 'phone' => $suppliers[$id]?->phone, 'url' => route('admin.shop.purchases.index', ['fournisseur' => $id])] + $row)
            ->sortByDesc('due')->values();

        return [
            'columns' => ['label' => [__('Fournisseur'), 'text'], 'phone' => [__('Téléphone'), 'text']] + self::ageColumns(), 'rows' => $rows->all(),
            'totals' => collect([...array_keys(self::AGES), 'due'])->mapWithKeys(fn ($k) => [$k => round($rows->sum($k), 2)])->all(),
            'note' => __('Achats reçus et non soldés. Sans échéance saisie, le retard est compté depuis la réception.'),
        ];
    }

    private function dueDates(): array
    {
        $rows = $this->unpaidPurchases()->sortBy(fn (Purchase $p) => self::purchaseDue($p)?->timestamp ?? 0)->map(function (Purchase $p) {
            $date = self::purchaseDue($p);

            return [
                'label' => $p->number, 'supplier' => $p->supplier?->name, 'reference' => $p->supplier_reference, 'date' => $date?->format('d/m/Y'),
                'late' => max(0, $date ? (int) $date->copy()->startOfDay()->diffInDays(today(), false) : 0),
                'total' => $p->netTotal(), 'paid' => (float) $p->paid_total, 'due' => $p->due(), 'url' => route('admin.shop.purchases.show', $p),
            ];
        })->values();

        return [
            'columns' => [
                'label' => [__('Achat'), 'text'], 'supplier' => [__('Fournisseur'), 'text'], 'reference' => [__('Référence'), 'text'], 'date' => [__('Échéance'), 'text'], 'late' => [__('Jours de retard'), 'integer'],
                'total' => [__('Total'), 'money'], 'paid' => [__('Payé'), 'money'], 'due' => [__('Reste dû'), 'money'],
            ],
            'rows' => $rows->map(fn ($r) => $r + ['alert' => $r['late'] > 0])->all(),
            'totals' => ['total' => round($rows->sum('total'), 2), 'paid' => round($rows->sum('paid'), 2), 'due' => round($rows->sum('due'), 2)],
        ];
    }

    private function cashFlow(): array
    {
        [$from, $to] = $this->period->between();
        $rows = Account::query()->when($this->location, fn ($q, $id) => $q->where('location_id', $id))->orderBy('id')->get()->map(function (Account $a) use ($from, $to) {
            $opening = (float) $a->transactions()->where('happened_at', '<', $from)->sum('amount');
            $kinds = $a->transactions()->whereBetween('happened_at', [$from, $to])->selectRaw('kind, SUM(amount) as v')->groupBy('kind')->pluck('v', 'kind')->map(fn ($v) => (float) $v);

            return [
                'label' => $a->name, 'currency' => $a->currencyCode(), 'opening' => round($opening, 2), 'payments' => round($kinds[Transaction::PAYMENT] ?? 0, 2), 'expenses' => round($kinds[Transaction::EXPENSE] ?? 0, 2),
                'transfers' => round($kinds[Transaction::TRANSFER] ?? 0, 2), 'other' => round($kinds->except([Transaction::PAYMENT, Transaction::EXPENSE, Transaction::TRANSFER])->sum(), 2),
                'closing' => round($opening + $kinds->sum(), 2), 'url' => route('admin.shop.accounts.show', [$a] + $this->period->query()), 'active' => $a->is_active,
            ];
        })->filter(fn ($r) => $r['active'] || abs($r['opening']) + abs($r['closing']) > 0)->values();
        $main = $rows->where('currency', Commerce::currency());

        return [
            'columns' => [
                'label' => [__('Compte'), 'text'], 'opening' => [__('Solde au début'), 'money'], 'payments' => [__('Règlements'), 'money'], 'expenses' => [__('Dépenses'), 'money'],
                'transfers' => [__('Virements internes'), 'money'], 'other' => [__('Apports, retraits, écarts'), 'money'], 'closing' => [__('Solde à la fin'), 'money'],
            ],
            'rows' => $rows->all(), 'totals' => collect(['opening', 'payments', 'expenses', 'transfers', 'other', 'closing'])->mapWithKeys(fn ($k) => [$k => round($main->sum($k), 2)])->all(),
            'note' => $main->count() < $rows->count()
                ? __('Règlements des clients moins remboursements et paiements aux fournisseurs. Total des comptes en :currency seulement.', ['currency' => Commerce::currency()])
                : __('Règlements des clients moins remboursements et paiements aux fournisseurs.'),
        ];
    }

    private function taxes(): array
    {
        $rows = $this->lines()->selectRaw('l.tax_rate as k, '.self::measures())->groupBy('l.tax_rate')->orderByDesc('l.tax_rate')->get()->map(fn ($r) => [
            'label' => rtrim(rtrim(number_format((float) $r->k, 2, ',', ''), '0'), ',').' %', 'ht' => round((float) $r->ht, 2), 'tax' => round((float) $r->tax, 2), 'ttc' => round((float) $r->ttc, 2),
        ]);

        return [
            'columns' => ['label' => [__('Taux'), 'text'], 'ht' => [__('Base HT'), 'money'], 'tax' => [__('Taxe collectée'), 'money'], 'ttc' => [__('Total TTC'), 'money']],
            'rows' => $rows->all(), 'totals' => ['ht' => round($rows->sum('ht'), 2), 'tax' => round($rows->sum('tax'), 2), 'ttc' => round($rows->sum('ttc'), 2)],
        ];
    }

    private function closings(): array
    {
        $rows = RegisterSession::query()->whereNotNull('closed_at')->whereBetween('closed_at', $this->period->between())->with(['register.location', 'user'])
            ->when($this->location, fn ($q, $id) => $q->whereHas('register', fn ($r) => $r->where('location_id', $id)))->orderBy('closed_at')->get()->map(fn (RegisterSession $s) => [
                'label' => $s->register?->name, 'location' => $s->register?->location?->name, 'user' => $s->user?->name, 'date' => $s->closed_at->format('d/m/Y H:i'),
                'expected' => (float) $s->expected_cash, 'counted' => (float) $s->counted_cash, 'difference' => (float) $s->difference,
                'foreign' => $s->foreign_currency && $s->difference_foreign !== null ? Money::format($s->difference_foreign, $s->foreign_currency) : null,
                'alert' => (float) $s->difference < 0, 'url' => route('admin.shop.registers.session', $s),
            ]);
        $columns = [
            'label' => [__('Caisse'), 'text'], 'location' => [__('Magasin'), 'text'], 'user' => [__('Caissier'), 'text'], 'date' => [__('Clôture'), 'text'],
            'expected' => [__('Attendu'), 'money'], 'counted' => [__('Compté'), 'money'], 'difference' => [__('Écart'), 'money'],
        ];

        return [
            'columns' => $rows->whereNotNull('foreign')->isNotEmpty() ? $columns + ['foreign' => [__('Écart en seconde devise'), 'text']] : $columns,
            'rows' => $rows->all(), 'totals' => ['expected' => round($rows->sum('expected'), 2), 'counted' => round($rows->sum('counted'), 2), 'difference' => round($rows->sum('difference'), 2)],
        ];
    }

    /** Commission = ventes HT × taux de la catégorie du produit, sinon taux du vendeur ; avoirs déduits. */
    private function commissions(): array
    {
        $found = $this->lines()->leftJoin('shop_sales as o', 'o.id', '=', 's.parent_id')->leftJoin('shop_products as p', 'p.id', '=', 'l.product_id')->leftJoin('shop_categories as c', 'c.id', '=', 'p.category_id')
            ->selectRaw(self::SELLER.' as seller, c.commission_rate as category_rate, '.self::measures())->groupByRaw(self::SELLER.', c.commission_rate')->get()->whereNotNull('seller');
        $users = User::query()->whereIn('id', $found->pluck('seller')->unique())->get()->keyBy('id');
        $rows = $found->groupBy('seller')->map(function (Collection $parts, $id) use ($users) {
            $own = (float) ($users[$id]?->shop_commission ?? 0);
            $ht = $parts->sum(fn ($r) => (float) $r->ht);
            $commission = $parts->sum(fn ($r) => (float) $r->ht * ($r->category_rate !== null ? (float) $r->category_rate : $own) / 100);

            return ['label' => $users[$id]?->name ?? '—', 'own' => $own, 'ht' => round($ht, 2), 'commission' => Money::round($commission)];
        })->sortByDesc('commission')->values();

        return [
            'columns' => ['label' => [__('Vendeur'), 'text'], 'own' => [__('Taux du vendeur'), 'percent'], 'ht' => [__('Ventes HT'), 'money'], 'commission' => [__('Commission'), 'money']],
            'rows' => $rows->all(), 'totals' => ['ht' => round($rows->sum('ht'), 2), 'commission' => round($rows->sum('commission'), 2)],
            'note' => __('Le taux d’une catégorie de produits l’emporte sur celui du vendeur. Un avoir réduit la commission du vendeur d’origine.'),
        ];
    }

    /** Points de la période par client (avoirs déduits) ; le solde est celui d'aujourd'hui, tous magasins. */
    private function loyalty(): array
    {
        $found = DB::table('shop_loyalty_entries as e')->leftJoin('shop_sales as s', 's.id', '=', 'e.sale_id')
            ->whereBetween('e.created_at', $this->period->between())->when($this->location, fn ($q, $id) => $q->where('s.location_id', $id))
            ->selectRaw("e.customer_id, SUM(CASE WHEN e.kind IN ('earn', 'earn_back') THEN e.points ELSE 0 END) as earned, SUM(CASE WHEN e.kind IN ('use', 'use_back') THEN -e.points ELSE 0 END) as used, "
                ."SUM(CASE WHEN e.kind = 'adjustment' THEN e.points ELSE 0 END) as adjusted, SUM(CASE WHEN e.kind = 'use' THEN e.amount WHEN e.kind = 'use_back' THEN -e.amount ELSE 0 END) as discount")
            ->groupBy('e.customer_id')->get()->keyBy('customer_id');
        $balances = DB::table('shop_loyalty_entries')->selectRaw('customer_id, SUM(points) as v')->groupBy('customer_id')->pluck('v', 'customer_id');
        // Un magasin précis : seulement ses clients de la période ; sinon aussi ceux qui ont encore des points.
        $ids = $this->location ? $found->keys() : $found->keys()->merge($balances->filter(fn ($v) => (int) $v !== 0)->keys())->unique();
        $rows = DB::table('shop_customers')->whereIn('id', $ids)->get(['id', 'name'])->map(fn ($c) => [
            'label' => $c->name, 'url' => route('admin.shop.customers.show', $c->id),
            'earned' => (int) ($found[$c->id]->earned ?? 0), 'used' => (int) ($found[$c->id]->used ?? 0), 'adjusted' => (int) ($found[$c->id]->adjusted ?? 0),
            'discount' => round((float) ($found[$c->id]->discount ?? 0), 2), 'balance' => (int) ($balances[$c->id] ?? 0),
            'worth' => Money::round(max(0, (int) ($balances[$c->id] ?? 0)) * Loyalty::value()),
        ])->sortByDesc('balance')->values();

        return [
            'columns' => [
                'label' => [__('Client'), 'text'], 'earned' => [__('Points gagnés'), 'quantity'], 'used' => [__('Points utilisés'), 'quantity'], 'adjusted' => [__('Corrections'), 'quantity'],
                'discount' => [__('Remises en points'), 'money'], 'balance' => [__('Solde de points'), 'quantity'], 'worth' => [__('Valeur du solde'), 'money'],
            ],
            'rows' => $rows->all(), 'totals' => collect(['earned', 'used', 'adjusted', 'discount', 'balance', 'worth'])->mapWithKeys(fn ($k) => [$k => round($rows->sum($k), 2)])->all(),
            'note' => __('La valeur du solde est la remise que vos clients peuvent encore demander.'),
        ];
    }
}
