<?php

namespace App\Platform\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Platform\Http\Middleware\AuthenticateLicense;
use App\Platform\LicenseKeys;
use App\Platform\SiteConnections;
use Illuminate\Http\Request;

/** API des sites : échange du code de connexion contre une clé de licence, et déconnexion. */
class ConnectController extends Controller
{
    public function token(Request $request, SiteConnections $connections)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'size:48'],
            'verifier' => ['required', 'string', 'min:43', 'max:128'],
        ]);
        $result = $connections->exchange($data['code'], $data['verifier']);
        if (! $result) {
            return AuthenticateLicense::error('invalid_code', __('La connexion a expiré ou a déjà été utilisée. Recommencez depuis votre site.'), 400);
        }

        return response()->json([
            'key' => $result['key'],
            'account' => ['name' => $result['customer']->name, 'email' => $result['customer']->email],
        ]);
    }

    /** Le site se déconnecte : sa clé est révoquée. */
    public function disconnect(Request $request, LicenseKeys $keys)
    {
        $keys->revoke($request->attributes->get('platform_license'));

        return response()->json(['ok' => true]);
    }
}
