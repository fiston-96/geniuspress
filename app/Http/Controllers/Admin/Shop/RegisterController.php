<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Commerce\Accounts;
use App\Commerce\Commerce;
use App\Commerce\Expenses;
use App\Commerce\Models\Account;
use App\Commerce\Models\ExpenseCategory;
use App\Commerce\Models\Payment;
use App\Commerce\Models\Register;
use App\Commerce\Models\RegisterSession;
use App\Commerce\Models\Sale;
use App\Commerce\Registers;
use App\Commerce\SaleException;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Caisses (réglages) et sessions de caisse : liste, rapport (« X » en cours, « Z » à la
 * clôture), clôture avec le montant compté. Un caissier voit ses sessions ; un gérant ou un
 * comptable, toutes celles de son périmètre.
 */
class RegisterController extends Controller
{
    public function store(Request $request)
    {
        Register::create($request->validate([
            'location_id' => ['required', 'integer', Rule::exists('shop_locations', 'id')],
            'name' => ['required', 'string', 'max:80'],
        ]) + ['is_active' => true]);

        return back()->with('status', __('Caisse ajoutée.'));
    }

    public function update(Request $request, Register $register)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80']]);
        $active = $request->boolean('is_active');
        if (! $active && $register->openSession()->exists()) {
            return back()->withErrors(['register' => __('Clôturez d’abord la session ouverte de cette caisse.')]);
        }
        $register->update($data + ['is_active' => $active]);

        return back()->with('status', __('Caisse enregistrée.'));
    }

    public function sessions(Request $request)
    {
        $user = $request->user();
        abort_unless($user->can('shop.pos') || $user->can('shop.reports'), 403);

        return view('admin.shop.registers.sessions', [
            'sessions' => $this->visible($user)->with(['register.location', 'user'])->latest('opened_at')->paginate(30),
            'current' => Registers::current($user),
        ]);
    }

    public function session(Request $request, RegisterSession $session)
    {
        $this->authorizeSession($request->user(), $session);
        $session->load(['register.location', 'user', 'closer']);
        $view = $request->boolean('imprimer') ? 'admin.shop.print.session' : 'admin.shop.registers.session';

        return view($view, [
            'session' => $session,
            'summary' => Registers::summary($session),
            'sales' => Sale::query()->where('register_session_id', $session->id)->where('status', Sale::VALIDATED)->with('customer')->latest('id')->limit(200)->get(),
            'payments' => Payment::query()->where('register_session_id', $session->id)->whereNull('sale_id')->whereNull('cancelled_at')->with('customer')->get(),
            'canClose' => $session->isOpen() && ($session->user_id === $request->user()->id || $request->user()->can('shop.manage')),
            'shop' => Commerce::identity(),
            'categories' => $session->isOpen() ? ExpenseCategory::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id') : collect(),
            'accounts' => $session->isOpen() ? $this->otherAccounts($request->user(), $session) : collect(),
        ]);
    }

    /** Comptes vers lesquels (ou depuis lesquels) le tiroir échange des espèces. */
    private function otherAccounts(User $user, RegisterSession $session)
    {
        $drawers = [Accounts::drawer($session)->id, $session->foreign_currency ? Accounts::drawer($session, true)->id : null];

        return Account::query()->active()->usableBy($user)->whereNotIn('id', array_filter($drawers))->orderBy('id')->get();
    }

    /** Mouvement du tiroir hors vente : dépense payée en espèces, remise vers un compte, ajout de monnaie. */
    public function move(Request $request, RegisterSession $session)
    {
        $user = $request->user();
        $this->authorizeSession($user, $session);
        abort_unless($session->user_id === $user->id || $user->can('shop.manage'), 403);
        $expense = $request->input('kind') === 'expense';
        $data = $request->validate([
            'kind' => ['required', Rule::in(['expense', 'out', 'in'])],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'currency' => ['nullable', Rule::in(array_filter([Commerce::currency(), $session->foreign_currency]))],
            'label' => [$expense ? 'required' : 'nullable', 'string', 'max:190'],
            'expense_category_id' => [$expense ? 'required' : 'nullable', 'integer', Rule::exists('shop_expense_categories', 'id')->where('is_active', true)],
            'account_id' => [$expense ? 'nullable' : 'required', 'integer', Rule::in($this->otherAccounts($user, $session)->pluck('id')->all())],
            'attachment' => Expenses::FILE_RULES,
        ], [], ['amount' => __('montant'), 'label' => __('libellé'), 'expense_category_id' => __('catégorie'), 'account_id' => __('compte'), 'attachment' => __('pièce jointe')]);
        $foreign = $session->foreign_currency && ($data['currency'] ?? null) === $session->foreign_currency;
        $drawer = Accounts::drawer($session, (bool) $foreign);
        $label = trim((string) ($data['label'] ?? '')) ?: null;
        try {
            if ($data['kind'] !== 'in' && (float) $data['amount'] > ($foreign ? Registers::expectedForeign($session) : Registers::expectedCash($session)) + 0.004) {
                throw new SaleException(__('Il n’y a pas assez d’espèces dans le tiroir.'));
            }
            if ($expense) {
                Expenses::create(['amount' => $data['amount'], 'label' => $label, 'expense_category_id' => $data['expense_category_id'], 'location_id' => $session->register->location_id], $drawer, $user, $request->file('attachment'), $session);
            } else {
                // Montant saisi : celui du tiroir ; l'autre compte est converti au taux du jour s'il est dans une autre devise.
                $other = Account::query()->findOrFail($data['account_id']);
                $amount = (float) $data['amount'];
                $data['kind'] === 'out'
                    ? Accounts::transfer($drawer, $other, $amount, $user, null, $label, null, null, $session, $drawer)
                    : Accounts::transfer($other, $drawer, $drawer->currencyCode() === $other->currencyCode() ? $amount : \App\Commerce\Money::round(Accounts::toMain($drawer, $amount) * Accounts::rate($other), $other->currencyCode()), $user, $amount, $label, null, null, $session, $drawer);
            }
        } catch (SaleException $e) {
            return back()->withInput()->withErrors(['amount' => $e->getMessage()]);
        }

        return back()->with('status', __('Mouvement de caisse enregistré.'));
    }

    public function close(Request $request, RegisterSession $session)
    {
        $user = $request->user();
        $this->authorizeSession($user, $session);
        abort_unless($session->user_id === $user->id || $user->can('shop.manage'), 403);
        $data = $request->validate([
            'counted_cash' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'counted_foreign' => [$session->foreign_currency ? 'required' : 'nullable', 'numeric', 'min:0', 'max:999999999999'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [], ['counted_cash' => __('espèces comptées')]);
        try {
            $session = Registers::close($session, (float) $data['counted_cash'], $user, trim((string) ($data['note'] ?? '')) ?: null, isset($data['counted_foreign']) ? (float) $data['counted_foreign'] : null);
        } catch (SaleException $e) {
            return back()->withErrors(['counted_cash' => $e->getMessage()]);
        }

        return redirect()->route('admin.shop.registers.session', $session)->with('status', __('Caisse clôturée. Imprimez le rapport Z pour l’archiver.'));
    }

    private function visible(User $user)
    {
        $location = Commerce::locationOf($user);

        return RegisterSession::query()
            ->when($location, fn ($q, $id) => $q->whereHas('register', fn ($r) => $r->where('location_id', $id)))
            ->when(! $user->can('shop.manage') && ! $user->can('shop.reports'), fn ($q) => $q->where('user_id', $user->id));
    }

    private function authorizeSession(User $user, RegisterSession $session): void
    {
        abort_unless($this->visible($user)->whereKey($session->id)->exists(), 403);
    }
}
