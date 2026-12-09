<?php

namespace App\Platform\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Platform\Models\Operator;
use Illuminate\Http\Request;
use App\Notifications\TwoFactorRecoveryLink;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Connexion à la console d'exploitation (garde « operator »). Pas d'inscription : les comptes se créent en ligne de commande. */
class AuthController extends Controller
{
    public function show()
    {
        return view('platform.console.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);

        $guard = Auth::guard('operator');
        $credentials = ['email' => Str::lower($data['email']), 'password' => $data['password'], 'status' => 'active'];
        if (! $guard->validate($credentials)) {
            throw ValidationException::withMessages(['email' => __('Adresse e-mail ou mot de passe incorrect.')]);
        }
        $operator = $guard->getProvider()->retrieveByCredentials($credentials);
        // Mot de passe juste : avec la double authentification, le code de l'appli est encore demandé.
        if ($operator instanceof Operator && $operator->hasTwoFactor() && config('geniuspress.platform.operator_two_factor')) {
            $request->session()->regenerate();
            $request->session()->put('console_two_factor', ['id' => $operator->id, 'remember' => $request->boolean('remember'), 'until' => now()->getTimestamp() + 300]);

            return redirect()->route('console.two-factor.challenge');
        }

        return $this->enter($request, $operator, $request->boolean('remember'));
    }

    public function challenge(Request $request)
    {
        if (! $this->pending($request)) {
            return redirect()->route('console.login');
        }

        return view('platform.console.two-factor-challenge');
    }

    public function verify(Request $request)
    {
        $request->validate(['code' => ['required', 'string', 'max:20']]);
        $operator = $this->pending($request);
        if (! $operator) {
            return redirect()->route('console.login')->withErrors(['email' => __('Délai dépassé : reconnectez-vous.')]);
        }
        if (! $operator->verifyTwoFactor((string) $request->input('code'))) {
            throw ValidationException::withMessages(['code' => __('Code incorrect ou déjà utilisé.')]);
        }
        $remember = (bool) $request->session()->pull('console_two_factor.remember');
        $request->session()->forget('console_two_factor');

        return $this->enter($request, $operator, $remember);
    }

    /** Téléphone perdu : après le bon mot de passe, un lien est envoyé à l'adresse de l'exploitant (mot de passe + boîte e-mail). */
    public function lostDevice(Request $request)
    {
        $operator = $this->pending($request);
        if (! $operator) {
            return redirect()->route('console.login')->withErrors(['email' => __('Délai dépassé : reconnectez-vous.')]);
        }
        $url = URL::temporarySignedRoute('console.two-factor.recover', now()->addMinutes(30), ['operator' => $operator->id, 'h' => $operator->twoFactorStamp()]);
        try {
            $operator->notify(new TwoFactorRecoveryLink($url));
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['code' => __('L’e-mail n’a pas pu partir. Réessayez dans quelques minutes, ou utilisez un code de secours.')]);
        }

        return back()->with('status', __('Un lien vient d’être envoyé à votre adresse e-mail. Il est valable 30 minutes.'));
    }

    /** Exploitant qui a donné le bon mot de passe et doit encore donner son code (5 minutes). */
    private function pending(Request $request): ?Operator
    {
        $pending = $request->session()->get('console_two_factor');
        if (! is_array($pending) || ($pending['until'] ?? 0) < now()->getTimestamp()) {
            $request->session()->forget('console_two_factor');

            return null;
        }

        return Operator::query()->whereKey($pending['id'] ?? 0)->where('status', 'active')->first();
    }

    private function enter(Request $request, Operator $operator, bool $remember)
    {
        Auth::guard('operator')->login($operator, $remember);
        $request->session()->regenerate();
        $operator->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route('console.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::guard('operator')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('console.login');
    }
}
