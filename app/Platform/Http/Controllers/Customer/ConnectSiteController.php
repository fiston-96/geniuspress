<?php

namespace App\Platform\Http\Controllers\Customer;

use App\Platform\SiteConnections;
use Illuminate\Http\Request;

/**
 * « Connecter mon compte GeniusPress » : page où le client, connecté par e-mail ou Google,
 * autorise un site à utiliser ses crédits IA et ses modèles achetés.
 */
class ConnectSiteController extends CustomerController
{
    public function show(Request $request)
    {
        return view('platform.customer.connect-site', $this->request($request) + ['customer' => $this->customer($request)]);
    }

    public function approve(Request $request, SiteConnections $connections)
    {
        $data = $this->request($request);
        $code = $connections->authorize($this->customer($request), $data['name'], $data['site'], $data['challenge']);

        return redirect()->away($data['return'].'?'.http_build_query(['code' => $code, 'state' => $data['state']]));
    }

    public function deny(Request $request)
    {
        $data = $this->request($request);

        return redirect()->away($data['return'].'?'.http_build_query(['error' => 'denied', 'state' => $data['state']]));
    }

    /** Paramètres de la demande ; l'adresse de retour doit être celle de l'administration du site. */
    private function request(Request $request): array
    {
        $data = validator($request->all(), [
            'name' => ['required', 'string', 'max:120'],
            'site' => ['required', 'url:http,https', 'max:255'],
            'return' => ['required', 'url:http,https', 'max:300'],
            'state' => ['required', 'string', 'regex:/^[A-Za-z0-9]{32,128}$/'],
            'challenge' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/i'],
        ])->validate();
        abort_unless(SiteConnections::validReturn($data['site'], $data['return']), 422, __('Adresse de retour invalide pour ce site.'));
        $data['host'] = (string) parse_url($data['site'], PHP_URL_HOST);

        return $data;
    }
}
