<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Commerce\Accounts;
use App\Commerce\Commerce;
use App\Commerce\Csv;
use App\Commerce\FinanceException;
use App\Commerce\Models\Account;
use App\Commerce\Models\Location;
use App\Commerce\Models\Payment;
use App\Commerce\Models\Transaction;
use App\Commerce\Period;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Comptes financiers : soldes, journal d'un compte, virements, apports et retraits, correction
 * du solde. Un comptable rattaché à un magasin ne voit que les comptes de ce magasin.
 */
class AccountController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('admin.shop.finance.accounts', Accounts::balances($user) + [
            'usable' => Account::query()->active()->usableBy($user)->orderBy('id')->get(),
            'locations' => Location::query()->active()->orderBy('name')->pluck('name', 'id'),
            'canEdit' => Commerce::locationOf($user) === null,
        ]);
    }

    public function store(Request $request)
    {
        abort_if(Commerce::locationOf($request->user()), 403);
        $data = $this->validated($request);
        $second = Commerce::secondCurrency();
        $extra = $request->validate([
            'currency' => ['nullable', Rule::in(array_filter([Commerce::currency(), $second]))],
            'opening' => ['nullable', 'numeric', 'min:-9999999999', 'max:9999999999'],
        ]);
        $currency = $extra['currency'] ?? null;
        DB::transaction(function () use ($data, $extra, $currency, $request) {
            $account = Account::create($data + ['currency' => $currency === Commerce::currency() ? null : $currency, 'is_active' => true]);
            if (abs((float) ($extra['opening'] ?? 0)) > 0) {
                Accounts::adjust($account, (float) $extra['opening'], $request->user());
            }
        });

        return back()->with('status', __('Compte ajouté.'));
    }

    public function show(Request $request, Account $account)
    {
        $this->authorizeAccount($request, $account);
        $period = Period::fromRequest($request);
        $kind = in_array($request->query('type'), Transaction::KINDS, true) ? $request->query('type') : null;
        $query = $account->transactions()->whereBetween('happened_at', $period->between())->when($kind, fn ($q, $k) => $q->where('kind', $k))
            ->with(['payment.sale', 'payment.purchase', 'payment.customer', 'payment.supplier', 'expense.category', 'user', 'reversals', 'session.register']);

        if ($request->query('format') === 'csv') {
            return Csv::download('compte-'.$account->id.'-'.$period->from->toDateString().'-'.$period->to->toDateString(),
                [__('Date'), __('Type'), __('Libellé'), __('Référence'), __('Entrée'), __('Sortie'), __('Devise'), __('Auteur')],
                $query->orderBy('happened_at')->orderBy('id')->lazy(500)->map(fn (Transaction $t) => [
                    $t->happened_at->format('d/m/Y H:i'), Transaction::kindLabels()[$t->kind], $this->describe($t), $t->reference,
                    (float) $t->amount > 0 ? (float) $t->amount : '', (float) $t->amount < 0 ? -(float) $t->amount : '', $account->currencyCode(), $t->user?->name,
                ]));
        }

        $opening = (float) $account->transactions()->where('happened_at', '<', $period->from)->sum('amount');
        $sums = $account->transactions()->whereBetween('happened_at', $period->between())
            ->selectRaw('COALESCE(SUM(CASE WHEN amount > 0 THEN amount ELSE 0 END), 0) as total_in, COALESCE(SUM(CASE WHEN amount < 0 THEN -amount ELSE 0 END), 0) as total_out')->first();
        $transactions = (clone $query)->orderByDesc('happened_at')->orderByDesc('id')->paginate(50)->withQueryString();

        // Solde après chaque écriture (journal complet seulement) : on part de la fin de la période.
        $running = [];
        if (! $kind) {
            $balance = $opening + (float) $sums->total_in - (float) $sums->total_out;
            if ($transactions->currentPage() > 1) {
                $balance -= (float) DB::query()->fromSub($account->transactions()->whereBetween('happened_at', $period->between())
                    ->orderByDesc('happened_at')->orderByDesc('id')->limit(($transactions->currentPage() - 1) * 50)->select('amount'), 't')->sum('amount');
            }
            foreach ($transactions as $t) {
                $running[$t->id] = round($balance, 2);
                $balance -= (float) $t->amount;
            }
        }

        return view('admin.shop.finance.account', [
            'account' => $account->load('location'), 'period' => $period, 'kind' => $kind, 'transactions' => $transactions, 'running' => $running,
            'labels' => $transactions->getCollection()->mapWithKeys(fn (Transaction $t) => [$t->id => $this->describe($t)]),
            'balance' => $account->balance(), 'opening' => round($opening, 2), 'in' => (float) $sums->total_in, 'out' => (float) $sums->total_out,
            'closing' => round($opening + (float) $sums->total_in - (float) $sums->total_out, 2),
            'locations' => Location::query()->active()->orderBy('name')->pluck('name', 'id'),
            'canEdit' => Commerce::locationOf($request->user()) === null,
        ]);
    }

    public function update(Request $request, Account $account)
    {
        abort_if(Commerce::locationOf($request->user()), 403);
        $data = $this->validated($request);
        $active = $request->boolean('is_active');
        // Chaque mode de règlement garde un compte commun : un encaissement n'est jamais sans compte.
        $missing = Accounts::uncovered($account, $data['methods'], $active, $data['location_id']);
        if ($missing !== []) {
            return back()->withInput()->withErrors(['methods' => __('Aucun autre compte commun actif ne recevrait : :methods. Attribuez d’abord ce mode à un autre compte.', [
                'methods' => implode(', ', array_intersect_key(Payment::methodLabels(), array_flip($missing))),
            ])]);
        }
        $account->update($data + ['is_active' => $active]);

        return back()->with('status', __('Compte enregistré.'));
    }

    /** Apport, retrait, autre recette, ou correction du solde. */
    public function operate(Request $request, Account $account)
    {
        $this->authorizeAccount($request, $account);
        $data = $request->validate([
            'kind' => ['required', Rule::in([Transaction::DEPOSIT, Transaction::WITHDRAWAL, Transaction::INCOME, Transaction::ADJUSTMENT])],
            'amount' => ['required', 'numeric', $request->input('kind') === Transaction::ADJUSTMENT ? 'min:-9999999999' : 'gt:0', 'max:9999999999'],
            'label' => ['nullable', 'string', 'max:190'],
            'reference' => ['nullable', 'string', 'max:80'],
            'date' => ['nullable', 'date', 'before_or_equal:today'],
        ], [], ['amount' => __('montant')]);
        $label = trim((string) ($data['label'] ?? '')) ?: null;
        try {
            $data['kind'] === Transaction::ADJUSTMENT
                ? Accounts::adjust($account, (float) $data['amount'], $request->user(), $label)
                : Accounts::operate($account, $data['kind'], (float) $data['amount'], $request->user(), $label, $data['reference'] ?? null, $this->when($data['date'] ?? null));
        } catch (FinanceException $e) {
            return back()->withInput()->withErrors(['amount' => $e->getMessage()]);
        }

        return back()->with('status', __('Opération enregistrée.'));
    }

    public function transfer(Request $request)
    {
        $usable = Account::query()->active()->usableBy($request->user())->pluck('id')->all();
        $data = $request->validate([
            'from' => ['required', 'integer', Rule::in($usable)],
            'to' => ['required', 'integer', 'different:from', Rule::in($usable)],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'received' => ['nullable', 'numeric', 'gt:0', 'max:999999999999'],
            'label' => ['nullable', 'string', 'max:190'],
            'reference' => ['nullable', 'string', 'max:80'],
            'date' => ['nullable', 'date', 'before_or_equal:today'],
        ], ['to.different' => __('Choisissez deux comptes différents.')], ['from' => __('compte débité'), 'to' => __('compte crédité'), 'amount' => __('montant')]);
        try {
            Accounts::transfer(Account::findOrFail($data['from']), Account::findOrFail($data['to']), (float) $data['amount'], $request->user(),
                isset($data['received']) ? (float) $data['received'] : null, trim((string) ($data['label'] ?? '')) ?: null, $data['reference'] ?? null, $this->when($data['date'] ?? null));
        } catch (FinanceException $e) {
            return back()->withInput()->withErrors(['amount' => $e->getMessage()]);
        }

        return back()->with('status', __('Virement enregistré.'));
    }

    public function cancel(Request $request, Transaction $transaction)
    {
        $this->authorizeAccount($request, $transaction->account);
        try {
            Accounts::cancel($transaction, $request->user());
        } catch (FinanceException $e) {
            return back()->withErrors(['transaction' => $e->getMessage()]);
        }

        return back()->with('status', __('Opération annulée par une écriture inverse.'));
    }

    /** Date choisie, ou l'instant présent pour aujourd'hui (l'ordre du journal reste celui de la saisie). */
    private function when(?string $date)
    {
        return $date && ! now()->isSameDay($date) ? $date : null;
    }

    private function describe(Transaction $t): string
    {
        $parts = [$t->reverses_id ? __('Annulation') : null];
        if ($t->payment) {
            $parts[] = $t->payment->sale?->number ?? $t->payment->purchase?->number;
            $parts[] = $t->payment->customer?->name ?? $t->payment->supplier?->name;
        } elseif ($t->expense) {
            $parts[] = $t->expense->number;
            $parts[] = $t->expense->label;
        } elseif (! $t->reverses_id) {
            $parts[] = $t->label;
        }
        if ($t->register_session_id && ! $t->payment_id) {
            $parts[] = $t->label === $t->session?->register?->name ? null : $t->session?->register?->name;
        }

        return implode(' · ', array_filter($parts)) ?: Transaction::kindLabels()[$t->kind];
    }

    private function authorizeAccount(Request $request, Account $account): void
    {
        abort_unless(Account::query()->visibleTo($request->user())->whereKey($account->id)->exists(), 403);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(Account::TYPES)],
            'location_id' => ['nullable', 'integer', Rule::exists('shop_locations', 'id')],
            'methods' => ['nullable', 'array'],
            'methods.*' => [Rule::in(Payment::METHODS)],
            'number' => ['nullable', 'string', 'max:80'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        return [
            'name' => trim($data['name']), 'type' => $data['type'], 'location_id' => isset($data['location_id']) ? (int) $data['location_id'] : null, 'methods' => array_values(array_unique($data['methods'] ?? [])),
            'number' => trim((string) ($data['number'] ?? '')) ?: null, 'note' => trim((string) ($data['note'] ?? '')) ?: null,
        ];
    }
}
