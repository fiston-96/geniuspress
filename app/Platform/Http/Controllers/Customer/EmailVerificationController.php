<?php

namespace App\Platform\Http\Controllers\Customer;

use App\Platform\EmailVerification;
use App\Platform\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Confirmation de l'adresse e-mail (le lien marche aussi sans être connecté, sur un autre appareil). */
class EmailVerificationController extends CustomerController
{
    public function verify(Request $request, int $customer, string $hash)
    {
        $account = Customer::query()->find($customer);
        $target = redirect()->route(Auth::guard('customer')->check() ? 'platform.customer.dashboard' : 'platform.login');
        if (! $account || ! $request->hasValidSignature() || ! hash_equals(EmailVerification::hash($account), $hash)) {
            return $target->withErrors(['email' => __('Ce lien de confirmation n’est plus valable. Demandez-en un nouveau depuis votre espace.')]);
        }
        EmailVerification::confirm($account);

        return $target->with('status', __('Votre adresse e-mail est confirmée. Merci !'));
    }

    public function send(Request $request)
    {
        $customer = $this->customer($request);
        if ($customer->email_verified_at) {
            return back();
        }

        return EmailVerification::send($customer)
            ? back()->with('status', __('Un lien de confirmation vient d’être envoyé à :email. Pensez à regarder dans les courriers indésirables.', ['email' => $customer->email]))
            : back()->withErrors(['email' => __('L’e-mail n’a pas pu partir. Réessayez dans quelques minutes.')]);
    }
}
