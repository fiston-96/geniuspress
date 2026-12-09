<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Commerce\Commerce;
use App\Commerce\Loyalty;
use App\Commerce\Models\Customer;
use App\Commerce\Models\Payment;
use App\Commerce\Models\PriceList;
use App\Commerce\Models\Sale;
use App\Commerce\Money;
use App\Commerce\Payments;
use App\Commerce\QrCode;
use App\Commerce\Registers;
use App\Commerce\SaleException;
use App\Commerce\Models\ShopLog;
use App\Http\Controllers\Controller;
use App\Notifications\ShopDebtReminder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;

/**
 * Clients : fiche, solde (dette ou avance), documents et règlements, encaissement d'un
 * règlement imputé sur les dettes les plus anciennes, relance par e-mail, relevé de compte.
 */
class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $term = trim((string) $request->query('q'));
        $debtors = $request->query('filtre') === 'dettes';
        $balance = $this->balanceSql();

        $customers = Customer::query()->search($term)
            ->select('shop_customers.*')->selectRaw("({$balance}) as balance")
            ->when($debtors, fn ($q) => $q->whereRaw("({$balance}) > 0.004")->orderByRaw("({$balance}) desc"))
            ->orderByDesc('is_active')->orderBy('name')->paginate(30)->withQueryString();

        return view('admin.shop.customers.index', [
            'customers' => $customers,
            'points' => Loyalty::active() ? Loyalty::balances($customers->pluck('id')->all()) : null,
            'debtors' => $debtors,
            'totalDebt' => (float) Customer::query()->selectRaw("COALESCE(SUM(CASE WHEN ({$balance}) > 0 THEN ({$balance}) ELSE 0 END), 0) as v")->value('v'),
        ]);
    }

    public function create()
    {
        return view('admin.shop.customers.form', ['customer' => new Customer(['is_active' => true]), 'priceLists' => $this->priceLists()]);
    }

    public function store(Request $request)
    {
        $customer = Customer::create($this->validated($request) + ['is_active' => true]);

        return redirect()->route('admin.shop.customers.show', $customer)->with('status', __('Client ajouté : :name.', ['name' => $customer->name]));
    }

    public function show(Request $request, Customer $customer)
    {
        $location = Commerce::locationOf($request->user());
        $sales = $customer->sales()->with('location')->where('status', '!=', Sale::DRAFT)
            ->when($location, fn ($q, $id) => $q->where('location_id', $id))->limit(50)->get();
        $open = Sale::query()->where('customer_id', $customer->id)->where('status', Sale::VALIDATED)
            ->whereIn('type', [Sale::TICKET, Sale::INVOICE])->orderBy('issued_at')->get()->filter(fn (Sale $s) => $s->due() > 0)->values();

        return view('admin.shop.customers.show', [
            'customer' => $customer,
            'balance' => $customer->balance(),
            'refundableAdvance' => Payments::refundableAdvance($customer),
            'sales' => $sales,
            'open' => $open,
            'payments' => $customer->payments()->with(['sale', 'user'])->limit(50)->get(),
            'stats' => [
                'count' => Sale::query()->where('customer_id', $customer->id)->where('status', Sale::VALIDATED)->whereIn('type', [Sale::TICKET, Sale::INVOICE])->count(),
                'total' => (float) Sale::query()->where('customer_id', $customer->id)->where('status', Sale::VALIDATED)->whereIn('type', [Sale::TICKET, Sale::INVOICE])->sum('total'),
                'overdue' => $open->filter(fn (Sale $s) => $s->isOverdue())->sum(fn (Sale $s) => $s->due()),
            ],
            'session' => Registers::current($request->user()),
            'loyalty' => Loyalty::active() ? [
                'balance' => Loyalty::balance($customer),
                'entries' => $customer->loyaltyEntries()->with(['sale', 'user'])->limit(20)->get(),
                'qr' => $customer->card_code ? QrCode::svg($customer->card_code, __('QR code de la carte')) : null,
            ] : null,
        ]);
    }

    public function edit(Customer $customer)
    {
        return view('admin.shop.customers.form', ['customer' => $customer, 'priceLists' => $this->priceLists()]);
    }

    public function update(Request $request, Customer $customer)
    {
        $customer->update($this->validated($request) + ['is_active' => $request->boolean('is_active')]);

        return redirect()->route('admin.shop.customers.show', $customer)->with('status', __('Client enregistré.'));
    }

    /** Règlement reçu du client : imputé sur ses dettes les plus anciennes ; le reste devient une avance. */
    public function pay(Request $request, Customer $customer)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'reference' => ['nullable', 'string', 'max:80'],
            'note' => ['nullable', 'string', 'max:255'],
            'currency' => ['nullable', 'string', 'size:3'],
        ] + \App\Commerce\Models\Account::choiceRules($request->user()));
        $session = $data['method'] === Payment::CASH ? Registers::current($request->user()) : null;
        try {
            [$amount, $extra, $session] = Payments::inCurrency((float) $data['amount'], $data['currency'] ?? null, $data['method'], $session);
            Payments::fromCustomer($customer, $amount, $data['method'], $request->user(), $session, $data['reference'] ?? null, $data['note'] ?? null, \App\Commerce\Models\Account::find($data['account_id'] ?? null), $extra);
        } catch (SaleException $e) {
            return back()->withErrors(['amount' => $e->getMessage()]);
        }
        $balance = $customer->balance();

        return back()->with('status', $balance < 0
            ? __('Règlement enregistré. Le client a maintenant une avance de :amount.', ['amount' => Money::format(-$balance)])
            : __('Règlement enregistré. Reste dû : :amount.', ['amount' => Money::format($balance)]));
    }

    /** Rembourse l'avance du client (droit « avoirs ») ; les espèces sortent de la caisse ouverte. */
    public function refund(Request $request, Customer $customer)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'reference' => ['nullable', 'string', 'max:80'],
        ]);
        $session = $data['method'] === Payment::CASH ? Registers::current($request->user()) : null;
        try {
            Payments::refundAdvance($customer, (float) $data['amount'], $data['method'], $request->user(), $session, $data['reference'] ?? null);
        } catch (SaleException $e) {
            return back()->withErrors(['amount' => $e->getMessage()]);
        }

        return back()->with('status', __('Remboursement enregistré.'));
    }

    /** Relance par e-mail : liste des documents non soldés. Une erreur d'envoi n'interrompt rien. */
    public function remind(Customer $customer)
    {
        if (! $customer->email) {
            return back()->withErrors(['remind' => __('Ce client n’a pas d’adresse e-mail.')]);
        }
        $open = Sale::query()->where('customer_id', $customer->id)->where('status', Sale::VALIDATED)
            ->whereIn('type', [Sale::TICKET, Sale::INVOICE])->orderBy('issued_at')->get()->filter(fn (Sale $s) => $s->due() > 0)->values();
        if ($open->isEmpty()) {
            return back()->withErrors(['remind' => __('Ce client ne doit rien.')]);
        }
        try {
            Notification::route('mail', $customer->email)->notify(new ShopDebtReminder($customer, $open, $customer->balance()));
        } catch (\Throwable $e) {
            Log::warning('Relance client non envoyée', ['customer' => $customer->id, 'error' => $e->getMessage()]);

            return back()->withErrors(['remind' => __('La relance n’a pas pu être envoyée. Vérifiez les réglages d’envoi des e-mails.')]);
        }

        return back()->with('status', __('Relance envoyée à :email.', ['email' => $customer->email]));
    }

    /** Relevé de compte imprimable : solde d'ouverture, mouvements de la période, solde final. */
    public function statement(Request $request, Customer $customer)
    {
        $from = $request->date('du') ?? now()->subMonths(3)->startOfDay();
        $to = ($request->date('au') ?? now())->copy()->endOfDay();
        $entries = $this->entries($customer);
        $opening = $entries->filter(fn ($e) => $e['date']->lt($from))->sum(fn ($e) => $e['debit'] - $e['credit']);
        $running = $opening;
        $rows = $entries->filter(fn ($e) => $e['date']->betweenIncluded($from, $to))->values()->map(function ($e) use (&$running) {
            $running = round($running + $e['debit'] - $e['credit'], 2);

            return $e + ['balance' => $running];
        });

        return view('admin.shop.print.statement', [
            'customer' => $customer, 'from' => $from, 'to' => $to, 'opening' => round($opening, 2), 'rows' => $rows, 'closing' => $running,
            'shop' => Commerce::identity(),
        ]);
    }

    /** Correction des points par un gérant, avec son motif. */
    public function points(Request $request, Customer $customer)
    {
        abort_unless(Loyalty::active() && $request->user()->can('shop.manage'), 403);
        $data = $request->validate([
            'points' => ['required', 'integer', 'between:-10000000,10000000'],
            'reason' => ['required', 'string', 'max:190'],
        ], [], ['points' => __('points'), 'reason' => __('motif')]);
        try {
            Loyalty::adjust($customer, (int) $data['points'], trim($data['reason']), $request->user());
        } catch (SaleException $e) {
            return back()->withInput()->withErrors(['points' => $e->getMessage()]);
        }

        return back()->with('status', __('Points corrigés. Nouveau solde : :points.', ['points' => Loyalty::balance($customer)]));
    }

    /** Crée la carte, ou la remplace (perdue, volée) : l'ancien QR code ne marche plus. */
    public function renewCard(Customer $customer)
    {
        abort_unless(Loyalty::active(), 403);
        $replaced = $customer->card_code !== null;
        Loyalty::renew($customer);
        if ($replaced) {
            ShopLog::record('loyalty.renewed', $customer, ['customer' => $customer->name]);
        }

        return back()->with('status', $replaced ? __('Nouvelle carte créée : l’ancien QR code ne marche plus. Les points sont gardés.') : __('Carte créée : vous pouvez l’imprimer.'));
    }

    /** Carte d'un client à imprimer (format carte bancaire). */
    public function card(Customer $customer)
    {
        abort_unless(Loyalty::active(), 403);

        return $this->printCards(collect([$customer]), true);
    }

    /** Planche A4 de cartes (10 par page) : clients actifs de la recherche en cours. */
    public function cards(Request $request)
    {
        abort_unless(Loyalty::active(), 403);

        return $this->printCards(Customer::query()->where('is_active', true)->search($request->query('q'))->orderBy('name')->limit(200)->get(), false);
    }

    private function printCards($customers, bool $single)
    {
        return view('admin.shop.print.cards', [
            'single' => $single, 'shop' => Commerce::identity(),
            'cards' => $customers->map(fn (Customer $c) => ['name' => $c->name, 'code' => $code = Loyalty::card($c), 'svg' => QrCode::svg($code)])->all(),
        ]);
    }

    /** Client tel que la caisse et les factures le reçoivent. */
    private function present(Customer $c, float $balance, ?int $points): array
    {
        return [
            'id' => $c->id, 'name' => $c->name, 'phone' => $c->phone, 'email' => $c->email,
            'balance' => $balance, 'credit_limit' => $c->credit_limit === null ? null : (float) $c->credit_limit,
            'price_list_id' => $c->price_list_id, 'points' => $points,
        ];
    }

    /** Recherche (caisse, factures) : nom, téléphone, e-mail ou carte scannée, avec le solde et les points. */
    public function search(Request $request)
    {
        abort_unless($request->user()->can('shop.pos') || $request->user()->can('shop.sales'), 403);
        $customers = Customer::query()->where('is_active', true)->search($request->query('q'))->orderBy('name')->limit(15)->get();
        $balances = Customer::balances($customers->pluck('id')->all());

        $points = Loyalty::active() ? Loyalty::balances($customers->pluck('id')->all()) : [];

        return response()->json($customers->map(fn (Customer $c) => $this->present($c, $balances[$c->id] ?? 0.0, $points[$c->id] ?? null)));
    }

    /** Création rapide depuis la caisse ou une facture : nom et téléphone. */
    public function quick(Request $request)
    {
        abort_unless($request->user()->can('shop.pos') || $request->user()->can('shop.sales'), 403);
        $data = $request->validate(['name' => ['required', 'string', 'max:150'], 'phone' => ['nullable', 'string', 'max:40'], 'email' => ['nullable', 'email', 'max:190']]);
        $customer = Customer::create(array_map(fn ($v) => is_string($v) ? (trim($v) ?: null) : $v, $data) + ['is_active' => true]);

        return response()->json($this->present($customer, 0.0, Loyalty::active() ? 0 : null), 201);
    }

    /**
     * Mouvements du compte client, du plus ancien au plus récent : ventes (débit), avoirs et
     * règlements (crédit), remboursements (débit).
     *
     * @return \Illuminate\Support\Collection<int, array{date: Carbon, label: string, number: ?string, debit: float, credit: float}>
     */
    private function entries(Customer $customer)
    {
        $types = Sale::typeLabels();
        $sales = Sale::query()->where('customer_id', $customer->id)->where('status', Sale::VALIDATED)
            ->whereIn('type', [Sale::TICKET, Sale::INVOICE, Sale::CREDIT_NOTE])->get()
            ->map(fn (Sale $s) => [
                'date' => $s->issued_at ?? $s->created_at, 'label' => $types[$s->type], 'number' => $s->number,
                'debit' => $s->type === Sale::CREDIT_NOTE ? 0.0 : (float) $s->total, 'credit' => $s->type === Sale::CREDIT_NOTE ? (float) $s->total : 0.0,
            ]);
        $methods = Payment::methodLabels();
        $payments = Payment::query()->where('customer_id', $customer->id)->whereNull('cancelled_at')->with('sale')->get()
            ->map(fn (Payment $p) => [
                'date' => $p->paid_at ?? $p->created_at,
                'label' => ($p->direction === Payment::OUT ? __('Remboursement') : __('Règlement')).' · '.($methods[$p->method] ?? $p->method),
                'number' => $p->sale?->number ?? $p->reference,
                'debit' => $p->direction === Payment::OUT ? (float) $p->amount : 0.0, 'credit' => $p->direction === Payment::IN ? (float) $p->amount : 0.0,
            ]);

        return $sales->concat($payments)->sortBy(fn ($e) => $e['date']->getTimestamp())->values();
    }

    /** Solde d'un client en SQL (même calcul que Customer::balances), pour trier et filtrer. */
    private function balanceSql(): string
    {
        return "COALESCE((SELECT SUM(CASE WHEN s.type = 'credit_note' THEN -s.total ELSE s.total END) FROM shop_sales s WHERE s.customer_id = shop_customers.id AND s.status = 'validated' AND s.type IN ('ticket', 'invoice', 'credit_note')), 0)"
            ." + COALESCE((SELECT SUM(CASE WHEN p.direction = 'out' THEN p.amount ELSE -p.amount END) FROM shop_payments p WHERE p.customer_id = shop_customers.id AND p.cancelled_at IS NULL), 0)";
    }

    /** Tarifs proposés sur la fiche (option « tarifs », gérants). */
    private function priceLists()
    {
        return Commerce::feature('price_lists') && request()->user()->can('shop.manage')
            ? PriceList::query()->orderBy('name')->get(['id', 'name', 'is_active'])
            : null;
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:190'],
            'address' => ['nullable', 'string', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:60'],
            'credit_limit' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);
        $data = array_map(fn ($v) => is_string($v) ? (trim($v) ?: null) : $v, $data);
        $data['credit_limit'] = isset($data['credit_limit']) && $data['credit_limit'] !== '' ? Money::round((float) $data['credit_limit']) : null;
        // Le plafond de crédit engage l'argent de la boutique : gérant ou comptable seulement.
        if (! $request->user()->can('shop.finance')) {
            unset($data['credit_limit']);
        }
        // Le tarif d'un client change ses prix : seul un gérant le choisit.
        if (Commerce::feature('price_lists') && $request->user()->can('shop.manage') && $request->has('price_list_id')) {
            $data += $request->validate(['price_list_id' => ['nullable', 'integer', Rule::exists('shop_price_lists', 'id')]]);
        }

        return $data;
    }
}
