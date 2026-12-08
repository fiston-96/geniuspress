<?php

namespace App\Platform\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Platform\Http\Controllers\Customer\MerchantController as CustomerMerchantController;
use App\Platform\Merchants\Contract;
use App\Platform\Merchants\MerchantLedger;
use App\Platform\Merchants\Merchants;
use App\Platform\Merchants\MerchantTransfers;
use App\Platform\Models\Merchant;
use App\Platform\Models\MerchantContract;
use App\Platform\Models\MerchantDocument;
use App\Platform\Models\MerchantPayment;
use App\Platform\Models\MerchantTransfer;
use App\Platform\Money;
use App\Platform\Payments\CinetPayClient;
use App\Platform\PlatformException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Marchands : demandes à examiner, argent dû, reversements et remboursements à envoyer, conditions et contrat. */
class MerchantController extends Controller
{
    public function __construct(private Merchants $merchants) {}

    public function index(Request $request, MerchantLedger $ledger, MerchantTransfers $transfers)
    {
        $status = array_key_exists((string) $request->query('statut'), Merchant::statusLabels()) ? $request->query('statut') : null;

        return view('platform.admin.merchants.index', [
            'status' => $status,
            'merchants' => Merchant::query()->with('customer:id,name,email')->when($status, fn ($q) => $q->where('status', $status))
                ->orderByRaw("case when status = 'submitted' or payout_pending is not null then 0 else 1 end")->latest('updated_at')->paginate(30)->withQueryString(),
            'pending' => MerchantTransfer::query()->with(['merchant.customer:id,name', 'payment:id,order_number,reference'])->whereIn('status', ['requested', 'sending'])->oldest()->get(),
            'transfers' => $transfers,
            'owed' => $ledger->owed(),
            'conditions' => [
                'open' => (bool) Setting::read('platform_merchant_open'), 'rate' => Merchants::rate(), 'hold' => Merchants::holdDays(),
                'company' => Setting::read('platform_merchant_company'), 'law' => Setting::read('platform_merchant_law'), 'accounts' => CinetPayClient::countries(),
            ],
            'templates' => ['fr' => Contract::template('fr'), 'en' => Contract::template('en')],
        ]);
    }

    public function settings(Request $request)
    {
        $open = $request->boolean('open');
        $data = $request->validate([
            'rate' => [$open ? 'required' : 'nullable', 'string', 'regex:/^\d{1,2}([.,]\d{1,2})?$/'],
            'hold' => ['required', 'integer', 'min:0', 'max:90'],
            'company' => [$open ? 'required' : 'nullable', 'string', 'max:255'],
            'law' => [$open ? 'required' : 'nullable', 'string', 'max:120'],
            // Demandée à l'ouverture seulement : ensuite, les réglages se modifient sans la recocher.
            'confirmed' => [$open && ! Setting::read('platform_merchant_open') ? 'accepted' : 'nullable'],
        ], ['confirmed.accepted' => __('Confirmez l’accord de CinetPay et la validation du contrat avant d’ouvrir les demandes.')],
            ['rate' => __('commission'), 'hold' => __('délai'), 'company' => __('société'), 'law' => __('droit applicable')]);
        $rate = filled($data['rate'] ?? null) ? Money::scale($data['rate'], 2) : null;
        if ($rate !== null && $rate > 5000) {
            return back()->withErrors(['rate' => __('La commission ne peut pas dépasser 50 %.')])->withInput();
        }
        if ($open && CinetPayClient::countries() === []) {
            return back()->withErrors(['open' => __('Enregistrez d’abord un compte CinetPay utilisable dans Paiements.')])->withInput();
        }
        Setting::write([
            'platform_merchant_open' => $open, 'platform_merchant_rate' => $rate, 'platform_merchant_hold_days' => (int) $data['hold'],
            'platform_merchant_company' => $data['company'] ?? null, 'platform_merchant_law' => $data['law'] ?? null,
        ]);

        return back()->with('status', __('Conditions enregistrées. Les marchands déjà acceptés gardent les leurs jusqu’à ce qu’ils acceptent la nouvelle version du contrat.'));
    }

    public function contract(Request $request)
    {
        $data = $request->validate(['fr' => ['nullable', 'string', 'max:60000'], 'en' => ['nullable', 'string', 'max:60000']]);
        // Texte vide ou identique au projet fourni : rien à garder.
        $texts = [];
        foreach (Contract::LOCALES as $locale) {
            $text = trim(str_replace("\r\n", "\n", (string) ($data[$locale] ?? '')));
            if ($text !== '' && $text !== trim(str_replace("\r\n", "\n", Contract::draft($locale)))) {
                $texts[$locale] = $text;
            }
        }
        Setting::write(['platform_merchant_contract' => $texts]);

        return back()->with('status', __('Contrat enregistré.'));
    }

    public function show(Merchant $merchant, MerchantLedger $ledger)
    {
        return view('platform.admin.merchants.show', [
            'merchant' => $merchant->load(['customer', 'documents', 'contracts', 'events.operator:id,name', 'reviewer:id,name']),
            'missing' => $this->merchants->missing($merchant),
            'balances' => $ledger->balances($merchant),
            'payments' => $merchant->payments()->with('license:id,name')->paginate(25),
            'transfers' => $merchant->transfers()->with(['payment:id,order_number', 'operator:id,name'])->limit(30)->get(),
            'entries' => $merchant->entries()->with(['payment:id,order_number', 'operator:id,name'])->limit(40)->get(),
            'key' => Str::uuid()->toString(),
        ]);
    }

    public function decide(Request $request, Merchant $merchant)
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approve,changes,refuse,suspend,resume'],
            'note' => ['required_if:decision,changes,refuse,suspend', 'nullable', 'string', 'max:2000'],
        ], ['note.required_if' => __('Expliquez votre décision : le client lira ce texte.')], ['note' => __('motif')]);
        $operator = $request->user('operator');

        return $this->run(fn () => match ($data['decision']) {
            'approve' => $this->merchants->approve($merchant, $operator),
            'changes' => $this->merchants->askChanges($merchant, $data['note'], $operator),
            'refuse' => $this->merchants->refuse($merchant, $data['note'], $operator),
            'suspend' => $this->merchants->suspend($merchant, $data['note'], $operator),
            'resume' => $this->merchants->resume($merchant, $operator),
        }, __('Décision enregistrée. Le client est prévenu.'));
    }

    public function payoutAccount(Request $request, Merchant $merchant)
    {
        $accept = $request->validate(['accept' => ['required', 'boolean']])['accept'];

        return $this->run(fn () => $this->merchants->decidePayout($merchant, (bool) $accept, $request->user('operator')), __('Décision enregistrée. Le client est prévenu.'));
    }

    /** Pièce affichée à l'exploitant ; chaque consultation est notée dans le dossier. */
    public function document(Request $request, MerchantDocument $document)
    {
        $response = $this->merchants->response($document);
        $this->merchants->log($document->merchant, 'document_viewed', $document->name, $request->user('operator'), $request->ip());

        return $response;
    }

    public function signed(MerchantContract $contract)
    {
        return view('platform.admin.merchants.contract', ['contract' => $contract->load('merchant.customer')]);
    }

    public function adjust(Request $request, Merchant $merchant, MerchantLedger $ledger)
    {
        abort_unless($merchant->hasAccount(), 404);
        $data = $request->validate([
            'amount' => ['required', 'string', 'max:20', 'regex:/^-?\d+([.,]\d{1,2})?$/'], 'note' => ['required', 'string', 'max:255'], 'key' => ['required', 'uuid'],
        ], [], ['amount' => __('montant'), 'note' => __('motif')]);

        return $this->run(fn () => $ledger->adjust($merchant, Money::scale($data['amount'], Money::decimals((string) $merchant->currency())), $data['note'], $request->user('operator'), $data['key']), __('Correction enregistrée.'));
    }

    /** Litige : remboursement décidé par l'exploitant, même si le solde du marchand ne suffit pas. */
    public function refund(Request $request, MerchantPayment $payment, MerchantTransfers $transfers)
    {
        $data = $request->validate(CustomerMerchantController::refundRules($payment->merchant), [], CustomerMerchantController::names());

        return $this->run(fn () => $transfers->refund($payment, Money::parse($data['amount'], $payment->currency), CustomerMerchantController::refundDestination($data), $data['reason'], $request->user('operator')),
            __('Remboursement ajouté aux envois à faire.'));
    }

    public function transfer(Request $request, MerchantTransfer $transfer, string $action, MerchantTransfers $transfers)
    {
        $operator = $request->user('operator');
        $text = match ($action) {
            'envoye' => $request->validate(['reference' => ['required', 'string', 'max:120']], [], ['reference' => __('référence du transfert')])['reference'],
            'refuser' => $request->validate(['note' => ['required', 'string', 'max:255']], [], ['note' => __('motif')])['note'],
            default => '',
        };
        if ($action === 'envoye' && $transfer->status !== 'requested') {
            return back()->withErrors(['transfer' => __('Cette demande a déjà changé d’état : rechargez la page.')]);
        }

        return $this->run(fn () => match ($action) {
            'cinetpay' => $transfers->send($transfer, $operator),
            'verifier' => $transfers->check($transfer),
            'remettre' => $transfers->reopen($transfer),
            'envoye' => $transfers->paid($transfer, $text, $operator),
            'refuser' => $transfers->reject($transfer, $text, $operator),
        }, fn () => __('Envoi de :amount : :status.', ['amount' => Money::format($transfer->amount, $transfer->currency), 'status' => mb_strtolower($transfer->refresh()->statusLabel())]));
    }

    private function run(callable $work, string|callable $status)
    {
        try {
            $work();
        } catch (PlatformException $e) {
            return back()->withErrors(['merchant' => $e->getMessage()])->withInput();
        }

        return back()->with('status', is_string($status) ? $status : $status());
    }
}
