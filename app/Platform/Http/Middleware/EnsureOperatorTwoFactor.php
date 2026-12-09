<?php

namespace App\Platform\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Double authentification obligatoire : un exploitant qui ne l'a pas configurée ne voit que l'écran qui la configure. */
class EnsureOperatorTwoFactor
{
    private const OPEN = ['console.two-factor.show', 'console.two-factor.confirm', 'console.logout'];

    public function handle(Request $request, Closure $next): Response
    {
        $operator = $request->user('operator');
        if ($operator && config('geniuspress.platform.operator_two_factor') && ! $operator->hasTwoFactor() && ! $request->routeIs(...self::OPEN)) {
            return redirect()->route('console.two-factor.show');
        }

        return $next($request);
    }
}
