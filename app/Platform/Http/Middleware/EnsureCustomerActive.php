<?php

namespace App\Platform\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Un client suspendu dans la console perd aussi la session qu'il avait ouverte. */
class EnsureCustomerActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $customer = $request->user('customer');
        if ($customer && ! $customer->isActive()) {
            Auth::guard('customer')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('platform.login')->withErrors(['email' => __('Ce compte est suspendu. Contactez-nous.')]);
        }

        return $next($request);
    }
}
