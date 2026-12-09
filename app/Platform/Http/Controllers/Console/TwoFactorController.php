<?php

namespace App\Platform\Http\Controllers\Console;

use App\Commerce\QrCode;
use App\Http\Controllers\Controller;
use App\Notifications\TwoFactorReset;
use App\Platform\Models\Operator;
use App\Platform\PlatformNotifier;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Double authentification des exploitants (appli à code, TOTP). Obligatoire : un exploitant qui ne l'a
 * pas encore configurée est mené ici (EnsureOperatorTwoFactor). Téléphone perdu : un autre exploitant la
 * réinitialise, l'exploitant lui-même par un lien reçu par e-mail (après son mot de passe), ou
 * `php artisan geniuspress:operator reset-2fa adresse`.
 */
class TwoFactorController extends Controller
{
    public function show(Request $request)
    {
        $operator = $request->user('operator');
        $secret = null;
        $qr = null;
        if (! $operator->hasTwoFactor()) {
            $secret = $request->session()->get('console_two_factor_setup') ?: Totp::secret();
            $request->session()->put('console_two_factor_setup', $secret);
            $qr = QrCode::svg(Totp::uri($secret, $operator->email, 'GeniusPress'), __('QR code à lire avec votre appli d’authentification'));
        }

        return view('platform.admin.two-factor', [
            'operator' => $operator, 'secret' => $secret, 'qr' => $qr,
            'codes' => $request->session()->get('two_factor_codes'),
        ]);
    }

    public function confirm(Request $request)
    {
        $operator = $request->user('operator');
        if ($operator->hasTwoFactor()) {
            return redirect()->route('console.two-factor.show');
        }
        $request->validate(['code' => ['required', 'string', 'max:20']]);
        $secret = (string) $request->session()->get('console_two_factor_setup');
        $step = $secret !== '' ? Totp::verify($secret, (string) $request->input('code')) : null;
        if ($step === null) {
            throw ValidationException::withMessages(['code' => __('Code incorrect : vérifiez l’heure de votre téléphone, puis entrez le code affiché maintenant.')]);
        }
        $codes = $operator->enableTwoFactor($secret, $step);
        $request->session()->forget('console_two_factor_setup');

        return redirect()->route('console.two-factor.show')->with('two_factor_codes', $codes)
            ->with('status', __('Double authentification activée. Gardez vos codes de secours en lieu sûr.'));
    }

    public function recovery(Request $request)
    {
        $operator = $request->user('operator');
        $request->validate(['code' => ['required', 'string', 'max:20']]);
        if (! $operator->verifyTwoFactor((string) $request->input('code'))) {
            throw ValidationException::withMessages(['code' => __('Code incorrect ou déjà utilisé.')]);
        }

        return redirect()->route('console.two-factor.show')->with('two_factor_codes', $operator->renewRecoveryCodes())
            ->with('status', __('Nouveaux codes de secours créés : les anciens ne marchent plus.'));
    }

    /** Lien « téléphone perdu » reçu par e-mail : page de confirmation (un simple aperçu du lien ne change rien). */
    public function recoverForm(Request $request, Operator $operator)
    {
        abort_unless($this->validStamp($request, $operator), 410, __('Ce lien n’est plus valable. Demandez-en un nouveau.'));

        return view('platform.console.two-factor-recover', ['operator' => $operator]);
    }

    public function recover(Request $request, Operator $operator)
    {
        abort_unless($this->validStamp($request, $operator), 410, __('Ce lien n’est plus valable. Demandez-en un nouveau.'));
        $operator->disableTwoFactor();
        $operator->forceFill(['remember_token' => Str::random(60)])->save();
        $request->session()->forget('console_two_factor');
        PlatformNotifier::admins(new TwoFactorReset($operator->name, $operator->email));

        return redirect()->route('console.login')->with('status', __('Double authentification retirée. Connectez-vous avec votre mot de passe pour la configurer de nouveau.'));
    }

    private function validStamp(Request $request, Operator $operator): bool
    {
        return $operator->isActive() && $operator->hasTwoFactor() && hash_equals($operator->twoFactorStamp(), (string) $request->query('h'));
    }

    /** Téléphone perdu : un autre exploitant la réinitialise ; l'intéressé la configure de nouveau à sa prochaine visite. */
    public function reset(Request $request, Operator $operator)
    {
        if ($operator->is($request->user('operator'))) {
            return back()->withErrors(['operator' => __('Un autre exploitant doit réinitialiser votre double authentification.')]);
        }
        $operator->disableTwoFactor();
        $operator->forceFill(['remember_token' => Str::random(60)])->save();

        return back()->with('status', __('Double authentification réinitialisée : :name la configurera à sa prochaine connexion.', ['name' => $operator->name]));
    }
}
