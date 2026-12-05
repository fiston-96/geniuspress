<?php

namespace App\Platform\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Un exploitant désactivé dans la console perd aussi la session qu'il avait ouverte. */
class EnsureOperatorActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $operator = $request->user('operator');
        if ($operator && ! $operator->isActive()) {
            Auth::guard('operator')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('console.login')->withErrors(['email' => __('Ce compte d’exploitant est désactivé.')]);
        }

        return $next($request);
    }
}
