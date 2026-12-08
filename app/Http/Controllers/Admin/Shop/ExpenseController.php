<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Commerce\Accounts;
use App\Commerce\Commerce;
use App\Commerce\Csv;
use App\Commerce\Expenses;
use App\Commerce\FinanceException;
use App\Commerce\Models\Account;
use App\Commerce\Models\Expense;
use App\Commerce\Models\ExpenseCategory;
use App\Commerce\Models\Location;
use App\Commerce\Period;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Dépenses : liste filtrée, saisie, pièce jointe privée, annulation, et catégories de dépenses. */
class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        Accounts::ensure();
        $period = Period::fromRequest($request);
        $query = Expense::query()->visibleTo($request->user())->whereDate('spent_at', '>=', $period->from)->whereDate('spent_at', '<=', $period->to)
            ->when($request->integer('categorie'), fn ($q, $id) => $q->where('expense_category_id', $id))
            ->when($request->integer('magasin'), fn ($q, $id) => $q->where('location_id', $id))
            ->when(trim((string) $request->query('q')), fn ($q, $term) => $q->where(fn ($w) => $w->where('label', 'like', "%{$term}%")->orWhere('payee', 'like', "%{$term}%")->orWhere('number', 'like', "%{$term}%")->orWhere('reference', 'like', "%{$term}%")));

        if ($request->query('format') === 'csv') {
            return Csv::download('depenses-'.$period->from->toDateString().'-'.$period->to->toDateString(),
                [__('Numéro'), __('Date'), __('Catégorie'), __('Libellé'), __('Bénéficiaire'), __('Magasin'), __('Compte'), __('Référence'), __('Montant'), __('Devise'), __('État'), __('Auteur')],
                (clone $query)->with(['category', 'location', 'account', 'user'])->orderBy('spent_at')->orderBy('id')->lazy(500)->map(fn (Expense $e) => [
                    $e->number, $e->spent_at->format('d/m/Y'), $e->category?->name, $e->label, $e->payee, $e->location?->name, $e->account?->name, $e->reference,
                    (float) $e->amount, Commerce::currency(), $e->isCancelled() ? __('Annulée') : '', $e->user?->name,
                ]));
        }

        return view('admin.shop.finance.expenses', [
            'period' => $period,
            'expenses' => (clone $query)->with(['category', 'location', 'account', 'user'])->latest('spent_at')->latest('id')->paginate(30)->withQueryString(),
            'total' => (float) (clone $query)->whereNull('cancelled_at')->sum('amount'),
            'categories' => ExpenseCategory::query()->withCount('expenses')->orderByDesc('is_active')->orderBy('name')->get(),
            'locations' => Commerce::locationOf($request->user()) ? collect() : Location::query()->active()->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function create(Request $request)
    {
        Accounts::ensure();

        return view('admin.shop.finance.expense-form', $this->formData($request, new Expense(['spent_at' => today(), 'location_id' => Commerce::locationOf($request->user())])));
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $request->validate($this->detailRules() + [
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'account_id' => ['required', 'integer', Rule::in(Account::query()->active()->usableBy($user)->pluck('id')->all())],
            'location_id' => ['nullable', 'integer', Rule::exists('shop_locations', 'id')],
            'spent_at' => ['required', 'date', 'before_or_equal:today'],
        ], [], $this->names());
        $data['location_id'] = Commerce::locationOf($user) ?? $data['location_id'] ?? null;
        try {
            $expense = Expenses::create($data, Account::findOrFail($data['account_id']), $user, $request->file('attachment'));
        } catch (FinanceException $e) {
            return back()->withInput()->withErrors(['amount' => $e->getMessage()]);
        }

        return redirect()->route($request->input('then') === 'new' ? 'admin.shop.expenses.create' : 'admin.shop.expenses.index')->with('status', __('Dépense :number enregistrée.', ['number' => $expense->number]));
    }

    public function edit(Request $request, Expense $expense)
    {
        $this->authorizeExpense($request, $expense);

        return view('admin.shop.finance.expense-form', $this->formData($request, $expense->load(['account', 'location', 'user', 'session.register'])));
    }

    public function update(Request $request, Expense $expense)
    {
        $this->authorizeExpense($request, $expense);
        abort_if($expense->isCancelled(), 422, __('Cette dépense est annulée.'));
        Expenses::update($expense, $request->validate($this->detailRules($expense), [], $this->names()), $request->file('attachment'));

        return redirect()->route('admin.shop.expenses.index')->with('status', __('Dépense enregistrée.'));
    }

    public function cancel(Request $request, Expense $expense)
    {
        $this->authorizeExpense($request, $expense);
        try {
            Expenses::cancel($expense, $request->user());
        } catch (FinanceException $e) {
            return back()->withErrors(['expense' => $e->getMessage()]);
        }

        return redirect()->route('admin.shop.expenses.index')->with('status', __('Dépense annulée : le montant est revenu sur le compte.'));
    }

    /** Pièce jointe : seulement pour qui peut voir la dépense, jamais par une adresse publique. */
    public function attachment(Request $request, Expense $expense)
    {
        $this->authorizeExpense($request, $expense);
        abort_unless($expense->attachment && Storage::disk(Expenses::DISK)->exists($expense->attachment), 404);

        return Storage::disk(Expenses::DISK)->response($expense->attachment, $expense->attachment_name, [
            'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store',
        ]);
    }

    public function storeCategory(Request $request)
    {
        ExpenseCategory::create($request->validate(['name' => ['required', 'string', 'max:100', Rule::unique('shop_expense_categories', 'name')]]));

        return back()->with('status', __('Catégorie ajoutée.'));
    }

    public function updateCategory(Request $request, ExpenseCategory $category)
    {
        $category->update($request->validate(['name' => ['required', 'string', 'max:100', Rule::unique('shop_expense_categories', 'name')->ignore($category->id)]]) + ['is_active' => $request->boolean('is_active')]);

        return back()->with('status', __('Catégorie enregistrée.'));
    }

    private function formData(Request $request, Expense $expense): array
    {
        return [
            'expense' => $expense,
            'categories' => ExpenseCategory::query()->where('is_active', true)->orWhere('id', $expense->expense_category_id)->orderBy('name')->get(),
            'accounts' => Account::query()->active()->usableBy($request->user())->orderBy('id')->get(),
            'locations' => Location::query()->active()->orderBy('name')->pluck('name', 'id'),
            'forced' => Commerce::locationOf($request->user()),
        ];
    }

    private function detailRules(?Expense $expense = null): array
    {
        return [
            'expense_category_id' => ['required', 'integer', Rule::exists('shop_expense_categories', 'id')->where(fn ($q) => $q->where(fn ($w) => $w->where('is_active', true)->orWhere('id', $expense?->expense_category_id)))],
            'label' => ['required', 'string', 'max:190'],
            'payee' => ['nullable', 'string', 'max:150'],
            'reference' => ['nullable', 'string', 'max:80'],
            'note' => ['nullable', 'string', 'max:2000'],
            'attachment' => Expenses::FILE_RULES,
        ];
    }

    private function names(): array
    {
        return ['expense_category_id' => __('catégorie'), 'label' => __('libellé'), 'amount' => __('montant'), 'account_id' => __('compte'), 'spent_at' => __('date'), 'attachment' => __('pièce jointe')];
    }

    private function authorizeExpense(Request $request, Expense $expense): void
    {
        abort_unless(Expense::query()->visibleTo($request->user())->whereKey($expense->id)->exists(), 403);
    }
}
