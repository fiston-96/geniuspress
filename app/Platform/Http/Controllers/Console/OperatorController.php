<?php

namespace App\Platform\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Platform\EmailVerification;
use App\Platform\Invoices\Invoices;
use App\Platform\Models\Operator;
use App\Platform\Money;
use App\Platform\PlatformSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Exploitants de la console (invitation par e-mail, désactivation) et réglages généraux de la
 * plateforme. Un exploitant choisit toujours lui-même son mot de passe, par le lien reçu.
 */
class OperatorController extends Controller
{
    public function index()
    {
        return view('platform.admin.operators', [
            'operators' => Operator::query()->orderByRaw("status = 'active' desc")->orderBy('name')->get(),
            'issuer' => Invoices::issuer(),
            'invoicing' => Invoices::ready(),
            'settings' => [
                'require_verified' => EmailVerification::required(),
                'hosting_max_sites' => (int) config('hosting.max_sites'),
                'hosting_sites_per_account' => (int) config('hosting.sites_per_account'),
                'hosting_trial_grace_days' => (int) config('hosting.trial.grace_days'),
                'low_credit' => rtrim(rtrim(number_format((int) Setting::read('platform_low_credit_threshold', 500_000) / 1_000_000, 2, ',', ''), '0'), ','),
            ],
        ]);
    }

    /** Invite un exploitant : compte créé sans mot de passe connu, lien envoyé pour le choisir. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('platform_operators', 'email')],
        ]);
        $operator = Operator::query()->create([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'password' => Str::password(40),
            'locale' => app()->getLocale(),
        ]);

        return back()->with('status', $this->invite($operator)
            ? __('Exploitant ajouté : :email a reçu un lien pour choisir son mot de passe.', ['email' => $operator->email])
            : __('Exploitant ajouté, mais l’e-mail n’a pas pu partir. Vérifiez l’envoi des e-mails (Intégrations), puis renvoyez le lien.'));
    }

    public function resend(Operator $operator)
    {
        return back()->with('status', $this->invite($operator)
            ? __('Lien envoyé à :email (valable 30 minutes).', ['email' => $operator->email])
            : __('Le lien n’a pas pu être envoyé. Attendez une minute entre deux envois, et vérifiez l’envoi des e-mails.'));
    }

    public function status(Request $request, Operator $operator)
    {
        $active = $request->boolean('active');
        if (! $active && $operator->is($request->user('operator'))) {
            return back()->withErrors(['operator' => __('Vous ne pouvez pas désactiver votre propre compte.')]);
        }
        if (! $active && Operator::query()->where('status', 'active')->whereKeyNot($operator->id)->doesntExist()) {
            return back()->withErrors(['operator' => __('Il faut garder au moins un exploitant actif.')]);
        }
        $operator->forceFill(['status' => $active ? 'active' : 'disabled', 'remember_token' => Str::random(60)])->save();

        return back()->with('status', $active ? __('Exploitant réactivé.') : __('Exploitant désactivé : il ne peut plus se connecter à la console.'));
    }

    public function settings(Request $request)
    {
        $data = $request->validate([
            'hosting_max_sites' => ['required', 'integer', 'min:0', 'max:100000'],
            'hosting_sites_per_account' => ['required', 'integer', 'min:0', 'max:1000'],
            'hosting_trial_grace_days' => ['required', 'integer', 'min:0', 'max:365'],
            'low_credit' => ['required', 'string', 'regex:/^\d{1,4}([.,]\d{1,2})?$/'],
        ]);
        PlatformSettings::save([
            'hosting_max_sites' => (int) $data['hosting_max_sites'],
            'hosting_sites_per_account' => (int) $data['hosting_sites_per_account'],
            'hosting_trial_grace_days' => (int) $data['hosting_trial_grace_days'],
            'platform_low_credit_threshold' => Money::usdToMicros($data['low_credit']),
        ]);

        Setting::write(['platform_require_verified_email' => $request->boolean('require_verified')]);

        return back()->with('status', __('Réglages enregistrés.'));
    }

    /** Identité portée sur les factures : les factures déjà émises ne changent pas. */
    public function invoices(Request $request)
    {
        $data = $request->validateWithBag('invoice', [
            'invoice_name' => ['required', 'string', 'max:120'],
            'invoice_address' => ['required', 'string', 'max:300'],
            'invoice_registration' => ['required', 'string', 'max:200'],
            'invoice_email' => ['nullable', 'email', 'max:190'],
            'invoice_tax_name' => ['nullable', 'string', 'max:20'],
            'invoice_tax_rate' => ['nullable', 'string', 'regex:/^\d{1,2}([.,]\d{1,2})?$/D'],
            'invoice_note' => ['nullable', 'string', 'max:300'],
        ], [], [
            'invoice_name' => __('raison sociale'), 'invoice_address' => __('adresse'), 'invoice_registration' => __('immatriculation'), 'invoice_tax_rate' => __('taux de la taxe'),
        ]);
        Setting::write(['platform_invoice' => [
            'name' => $data['invoice_name'], 'address' => $data['invoice_address'], 'registration' => $data['invoice_registration'],
            'email' => $data['invoice_email'] ?? '', 'tax_name' => $data['invoice_tax_name'] ?? '',
            'tax_rate' => (float) str_replace(',', '.', $data['invoice_tax_rate'] ?? '0'), 'note' => $data['invoice_note'] ?? '',
        ]]);

        return back()->with('status', __('Facturation enregistrée : chaque commande payée reçoit sa facture numérotée.'));
    }

    private function invite(Operator $operator): bool
    {
        try {
            return Password::broker('operators')->sendResetLink(['email' => $operator->email]) === Password::RESET_LINK_SENT;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }
}
