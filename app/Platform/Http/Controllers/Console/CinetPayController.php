<?php

namespace App\Platform\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Platform\Countries;
use App\Platform\Models\CinetPayTest;
use App\Platform\Payments\CinetPayClient;
use App\Platform\Payments\CinetPayTests;
use App\Platform\PlatformException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * CinetPay dans la console : un compte par pays (clé et mot de passe chiffrés, jamais réaffichés),
 * proposition aux clients, essai de connexion, et banc d'essai du sandbox avant la production.
 */
class CinetPayController extends Controller
{
    public function settings(Request $request)
    {
        $enabled = $request->boolean('enabled');
        if ($enabled && ! CinetPayClient::countries()) {
            return back()->withErrors(['cinetpay' => __('Ajoutez d’abord un compte CinetPay avec une clé de production.')]);
        }
        Setting::write(['platform_cinetpay_enabled' => $enabled]);

        return back()->with('status', $enabled ? __('CinetPay est proposé à vos clients.') : __('CinetPay n’est plus proposé à vos clients.'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'cinetpay_country' => ['required', Rule::in(array_keys(CinetPayClient::COUNTRIES))],
            'cinetpay_key' => ['required', 'string', 'max:200', 'regex:/^sk_(test|live)_[A-Za-z0-9_-]{4,190}$/D'],
            'cinetpay_password' => ['required', 'string', 'max:200'],
        ], ['cinetpay_key.regex' => __('La clé CinetPay commence par « sk_live_ » (production) ou « sk_test_ » (sandbox).')],
            ['cinetpay_country' => __('pays'), 'cinetpay_key' => __('clé d’API'), 'cinetpay_password' => __('mot de passe d’API')]);
        CinetPayClient::save($data['cinetpay_country'], trim($data['cinetpay_key']), trim($data['cinetpay_password']));

        return back()->with('status', __('Compte CinetPay enregistré : :country.', ['country' => Countries::name($data['cinetpay_country'])]));
    }

    public function destroy(string $country)
    {
        abort_unless(isset(CinetPayClient::COUNTRIES[$country]), 404);
        CinetPayClient::forget($country);

        return back()->with('status', __('Compte CinetPay retiré : :country.', ['country' => Countries::name($country)]));
    }

    /** Essai de connexion : jeton, puis solde. */
    public function test(string $country)
    {
        $client = CinetPayClient::load($country) ?? abort(404);
        try {
            $client->login();
        } catch (PlatformException) {
            return back()->withErrors(['cinetpay' => __('CinetPay refuse la connexion : vérifiez la clé, le mot de passe et l’adresse IP du serveur déclarée chez CinetPay (:ip).', ['ip' => config('geniuspress.platform.server_ip') ?: '—'])]);
        }
        $balance = rescue(fn () => $client->balance(), '—', false);

        return back()->with('status', __('Connexion à CinetPay réussie (:mode). Solde : :balance.', ['mode' => $client->testing() ? __('sandbox') : __('production'), 'balance' => $balance]));
    }

    // ─── Banc d'essai du sandbox ─────────────────────────────────────────

    public function tests(Request $request, CinetPayTests $tests)
    {
        // Retour du guichet : l'état de l'essai est demandé tout de suite.
        $returned = CinetPayTest::query()->find((int) $request->query('retour'));
        if ($returned) {
            rescue(fn () => $tests->check($returned), report: false);
        }
        $countries = CinetPayTests::countries();
        $asked = $returned?->country ?? $request->query('pays');
        $country = is_string($asked) && isset($countries[$asked]) ? $asked : array_key_first($countries);

        return view('platform.admin.cinetpay-tests', [
            'countries' => $countries,
            'country' => $country,
            'progress' => $country ? $tests->progress($country) : null,
            'balance' => $country ? rescue(fn () => CinetPayTests::client($country)->balance(), null, false) : null,
            'methods' => $country && CinetPayClient::canTransfer($country) ? CinetPayClient::METHODS[$country] : [],
            'numbers' => CinetPayTests::numbers(),
            'tests' => $country ? CinetPayTest::query()->where('country', $country)->latest('id')->limit(40)->get() : collect(),
        ]);
    }

    public function deposit(Request $request, CinetPayTests $tests)
    {
        $data = $request->validate([
            'country' => ['required', Rule::in(array_keys(CinetPayTests::countries()))],
            'means' => ['required', 'in:mobile_money,card'],
            'amount' => ['required', 'integer', 'min:'.CinetPayClient::PAYMENT_RANGE[0], 'max:'.CinetPayClient::PAYMENT_RANGE[1]],
        ], [], ['country' => __('pays'), 'means' => __('moyen'), 'amount' => __('montant')]);
        try {
            $test = $tests->deposit($data['country'], $data['means'], (int) $data['amount'], $request->user('operator'));
        } catch (PlatformException $e) {
            return back()->withInput()->withErrors(['deposit' => $e->getMessage()]);
        }

        return redirect()->away($test->checkout_url);
    }

    public function withdraw(Request $request, CinetPayTests $tests)
    {
        $data = $request->validate([
            'country' => ['required', Rule::in(array_keys(CinetPayTests::countries()))],
            'method' => ['required', 'string', 'max:30'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9 .-]{6,20}$/D'],
            'withdraw_amount' => ['required', 'integer', 'min:'.CinetPayClient::TRANSFER_RANGE[0], 'max:'.CinetPayClient::TRANSFER_RANGE[1]],
        ], [], ['country' => __('pays'), 'method' => __('opérateur'), 'phone' => __('numéro'), 'withdraw_amount' => __('montant')]);
        try {
            $test = $tests->withdraw($data['country'], $data['method'], $data['phone'], (int) $data['withdraw_amount'], $request->user('operator'));
        } catch (PlatformException $e) {
            return back()->withInput()->withErrors(['withdraw' => $e->getMessage()]);
        }
        $journal = redirect()->to($this->journal($test));

        return $test->status === 'failed'
            ? $journal->withErrors(['withdraw' => __('CinetPay a refusé ce retrait (solde du sandbox insuffisant, opérateur fermé ou numéro refusé).')])
            : $journal->with('status', $test->status === 'succeeded' ? __('Essai réussi.') : __('Retrait de test envoyé : vérifiez son état dans quelques secondes.'));
    }

    public function check(CinetPayTest $test, CinetPayTests $tests)
    {
        try {
            $tests->check($test);
        } catch (PlatformException $e) {
            return back()->withErrors(['check' => $e->getMessage()]);
        }

        return redirect()->to($this->journal($test))->with('status', match ($test->status) {
            'succeeded' => __('Essai réussi.'),
            'failed' => __('Essai échoué.'),
            default => __('Toujours en attente chez CinetPay.'),
        });
    }

    private function journal(CinetPayTest $test): string
    {
        return route('console.payments.tests', ['pays' => $test->country]).'#journal';
    }
}
