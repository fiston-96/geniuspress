<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Commerce\Commerce;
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
        ]);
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
