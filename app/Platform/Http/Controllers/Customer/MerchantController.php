<?php

namespace App\Platform\Http\Controllers\Customer;

use App\Platform\Countries;
use App\Platform\Merchants\Contract;
use App\Platform\Merchants\MerchantLedger;
use App\Platform\Merchants\Merchants;
use App\Platform\Merchants\MerchantTransfers;
use App\Platform\Models\Merchant;
use App\Platform\Models\MerchantDocument;
use App\Platform\Models\MerchantPayment;
use App\Platform\Money;
use App\Platform\Payments\CinetPayClient;
use App\Platform\PlatformException;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** « Encaissements » de l'espace client : demande (informations, pièces, contrat), puis ventes, solde et reversements. */
class MerchantController extends CustomerController
{
    public function __construct(private Merchants $merchants) {}

    public function index(Request $request, MerchantLedger $ledger)
    {
        $merchant = $this->customer($request)->merchant;
        $common = [
            'merchant' => $merchant, 'open' => Merchants::isOpen(), 'rate' => Merchants::rate(), 'holdDays' => Merchants::holdDays(),
            'contract' => Contract::text(app()->getLocale()), 'contractHash' => Contract::hash(), 'accepted' => $merchant ? Contract::isCurrent($merchant) : false,
            'countries' => array_intersect_key(Countries::all(), CinetPayClient::countries()),
        ];
        if (! $merchant?->hasAccount()) {
            return view('platform.customer.merchant.request', $common + ['missing' => $merchant ? $this->merchants->missing($merchant) : []]);
        }

        return view('platform.customer.merchant.account', $common + [
            'currency' => $merchant->currency(),
            'balances' => $ledger->balances($merchant) + [$merchant->currency() => ['total' => 0, 'available' => 0]],
            'payments' => $merchant->payments()->where('status', 'succeeded')->with('license:id,name')->paginate(25),
            'transfers' => $merchant->transfers()->with('payment:id,order_number')->limit(30)->get(),
            'adjustments' => $merchant->entries()->where('kind', 'adjustment')->limit(20)->get(),
            'signed' => $merchant->contracts()->first(),
        ]);
    }

    /** Commencer la demande, ou en refaire une après un refus. */
    public function start(Request $request)
    {
        abort_unless(Merchants::isOpen(), 404);
        $merchant = $this->merchants->start($this->customer($request));
        $this->merchants->restart($merchant);

        return redirect()->route('platform.customer.merchant');
    }

    public function update(Request $request)
    {
        $merchant = $this->merchant($request);
        $company = $request->input('kind') === 'company';
        $data = $request->validate([
            'kind' => ['required', Rule::in(array_keys(Merchants::kinds()))],
            'legal_name' => ['required', 'string', 'max:160'],
            'trade_name' => ['nullable', 'string', 'max:120'],
            'registration_number' => [$company ? 'required' : 'nullable', 'string', 'max:80'],
            'tax_number' => ['nullable', 'string', 'max:80'],
            'representative' => ['required', 'string', 'max:120'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:120'],
            'country' => ['required', $this->validCountry()],
            'phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9 .-]{6,20}$/'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'activity' => ['required', Rule::in(array_keys(Merchants::activities()))],
            'activity_description' => ['required', 'string', 'min:20', 'max:2000'],
            'monthly_volume' => ['required', Rule::in(array_keys(Merchants::volumes()))],
            'collect_country' => ['required', Rule::in(array_keys(CinetPayClient::countries()))],
        ], [], self::names());
        $data['payout'] = $this->payoutInput($request, $data['collect_country']);

        return $this->run(fn () => $this->merchants->update($merchant, $data), __('Informations enregistrées.'), 'pieces');
    }

    public function storeDocument(Request $request)
    {
        $merchant = $this->merchant($request);
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(Merchants::documentTypes()))],
            'file' => ['required', 'file', 'max:'.Merchants::MAX_KB, 'mimetypes:'.implode(',', Merchants::MIMES)],
        ], ['file.mimetypes' => __('Envoyez un fichier PDF, JPG, PNG ou WebP.'), 'file.max' => __('Le fichier dépasse 8 Mo.')], ['type' => __('type de pièce'), 'file' => __('fichier')]);

        return $this->run(fn () => $this->merchants->addDocument($merchant, $data['type'], $request->file('file')), __('Pièce ajoutée.'), 'pieces');
    }

    public function showDocument(Request $request, MerchantDocument $document)
    {
        $this->ownDocument($request, $document);

        return $this->merchants->response($document);
    }

    public function destroyDocument(Request $request, MerchantDocument $document)
    {
        $this->ownDocument($request, $document);

        return $this->run(fn () => $this->merchants->removeDocument($document), __('Pièce retirée.'), 'pieces');
    }

    /** Contrat accepté et demande envoyée d'un même geste ; un marchand déjà accepté accepte une nouvelle version. */
    public function submit(Request $request)
    {
        $merchant = $this->merchant($request);
        if ($merchant->isEditable() && $missing = $this->merchants->missing($merchant)) {
            return back()->withErrors($missing);
        }

        return $this->run(function () use ($request, $merchant) {
            if (! Contract::isCurrent($merchant)) {
                $data = $request->validate([
                    'contract_name' => ['required', 'string', 'min:3', 'max:120'], 'contract_hash' => ['required', 'string', 'size:64'], 'accept' => ['accepted'],
                ], ['accept.accepted' => __('Lisez le contrat jusqu’au bout, puis cochez la case pour l’accepter.')], ['contract_name' => __('nom et prénom')]);
                $this->merchants->acceptContract($merchant, $data['contract_name'], $data['contract_hash'], app()->getLocale(), $request->ip());
            }
            if ($merchant->isEditable()) {
                $this->merchants->submit($merchant, $request->ip());
            }
        }, $merchant->hasAccount() ? __('Contrat accepté.') : __('Demande envoyée. Vous serez prévenu dès qu’elle est examinée.'));
    }

    // ─── Marchand accepté ────────────────────────────────────────────────

    public function payout(Request $request, MerchantTransfers $transfers)
    {
        $merchant = $this->merchant($request);
        $data = $request->validate(['amount' => $this->amountRules()], [], ['amount' => __('montant')]);

        return $this->run(fn () => $transfers->payout($merchant, Money::parse($data['amount'], (string) $merchant->currency())), __('Demande de reversement envoyée.'), 'envois');
    }

    public function refund(Request $request, MerchantPayment $payment, MerchantTransfers $transfers)
    {
        $merchant = $this->merchant($request);
        abort_unless($payment->merchant_id === $merchant->id, 404);
        // L'argent part vers un numéro saisi ici : mot de passe redemandé, comme pour un reversement.
        $request->validate(['current_password' => $this->customer($request)->password ? ['required', 'current_password:customer'] : ['nullable']], [], ['current_password' => __('mot de passe')]);
        $data = $request->validate(self::refundRules($merchant), [], self::names());

        return $this->run(fn () => $transfers->refund($payment, Money::parse($data['amount'], $payment->currency), self::refundDestination($data), $data['reason']),
            __('Demande de remboursement envoyée. Nous envoyons l’argent à votre client.'), 'envois');
    }

    public function changePayout(Request $request)
    {
        $merchant = $this->merchant($request);
        $request->validate(['current_password' => $this->customer($request)->password ? ['required', 'current_password:customer'] : ['nullable']], [], ['current_password' => __('mot de passe')]);
        $payout = $this->payoutInput($request, (string) $merchant->collect_country);

        return $this->run(fn () => $this->merchants->askPayout($merchant, $payout, $request->ip()), __('Nouveau compte enregistré. Nous le vérifions avant de l’utiliser.'), 'compte');
    }

    // ─── Outils ──────────────────────────────────────────────────────────

    public static function refundRules(Merchant $merchant): array
    {
        return [
            'amount' => ['required', 'string', 'max:20', 'regex:/^\d+([.,]\d{1,2})?$/'],
            'refund_operator' => ['required', Rule::in(array_keys(Merchants::payoutOperators($merchant->collect_country)))],
            'refund_phone' => ['required', 'string', 'regex:/^\+?[0-9 .-]{6,20}$/'],
            'refund_holder' => ['required', 'string', 'max:120'],
            'reason' => ['required', 'string', 'max:255'],
        ];
    }

    public static function refundDestination(array $data): array
    {
        return ['operator' => $data['refund_operator'], 'phone' => preg_replace('/[^0-9+]/', '', $data['refund_phone']), 'holder' => $data['refund_holder']];
    }

    public static function names(): array
    {
        return [
            'kind' => __('type de marchand'), 'legal_name' => __('nom légal'), 'trade_name' => __('nom commercial'), 'registration_number' => __('numéro d’enregistrement'),
            'tax_number' => __('numéro d’impôt'), 'representative' => __('responsable'), 'address' => __('adresse'), 'city' => __('ville'), 'country' => __('pays'),
            'phone' => __('téléphone'), 'website' => __('site web'), 'activity' => __('activité'), 'activity_description' => __('description de l’activité'),
            'monthly_volume' => __('ventes prévues'), 'collect_country' => __('pays d’encaissement'), 'payout_method' => __('mode de reversement'), 'payout_operator' => __('opérateur'),
            'payout_phone' => __('numéro'), 'payout_bank' => __('banque'), 'payout_account' => __('numéro de compte'), 'payout_holder' => __('titulaire du compte'),
            'amount' => __('montant'), 'refund_operator' => __('opérateur'), 'refund_phone' => __('numéro'), 'refund_holder' => __('nom du client'), 'reason' => __('motif'),
        ];
    }

    private function payoutInput(Request $request, string $country): array
    {
        $bank = $request->input('payout_method') === 'bank';
        $data = $request->validate([
            'payout_method' => ['required', 'in:mobile_money,bank'],
            'payout_holder' => ['required', 'string', 'max:120'],
            'payout_operator' => [$bank ? 'exclude' : 'required', Rule::in(array_keys(Merchants::payoutOperators($country)))],
            'payout_phone' => [$bank ? 'exclude' : 'required', 'string', 'regex:/^\+?[0-9 .-]{6,20}$/'],
            'payout_bank' => [$bank ? 'required' : 'exclude', 'string', 'max:120'],
            'payout_account' => [$bank ? 'required' : 'exclude', 'string', 'max:60'],
        ], [], self::names());

        return ['method' => $data['payout_method'], 'holder' => $data['payout_holder']] + ($bank
            ? ['bank' => $data['payout_bank'], 'account' => $data['payout_account']]
            : ['operator' => $data['payout_operator'], 'phone' => preg_replace('/[^0-9+]/', '', $data['payout_phone'])]);
    }

    private function amountRules(): array
    {
        return ['required', 'string', 'max:20', 'regex:/^\d+([.,]\d{1,2})?$/'];
    }

    private function validCountry(): Closure
    {
        return fn (string $attribute, mixed $value, Closure $fail) => is_string($value) && Countries::valid($value) ? null : $fail(__('Choisissez votre pays dans la liste.'));
    }

    private function merchant(Request $request): Merchant
    {
        return $this->customer($request)->merchant ?? abort(404);
    }

    private function ownDocument(Request $request, MerchantDocument $document): void
    {
        abort_unless($document->merchant_id === $this->merchant($request)->id, 404);
    }

    private function run(callable $work, string $status, string $anchor = '')
    {
        $back = redirect()->to(route('platform.customer.merchant').($anchor !== '' ? '#'.$anchor : ''));
        try {
            $work();
        } catch (PlatformException $e) {
            return $back->withErrors(['merchant' => $e->getMessage()])->withInput();
        }

        return $back->with('status', $status);
    }
}
