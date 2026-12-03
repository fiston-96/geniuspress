<?php

namespace App\Platform\Http\Controllers\Console;

use App\Ai\LlmGateway;
use App\Auth\GoogleOAuth;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Platform\Messaging\Sms;
use App\Platform\Payments\MonerailsGateway;
use App\Platform\Payments\PaymentManager;
use App\Platform\Suppliers\Lws\LwsClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Intégrations de la plateforme, au même endroit : état de chaque service (IA, connexion Google,
 * e-mails, paiements, SMS, fournisseurs) et saisie des clés qui ne sont pas réglées ailleurs.
 * Les clés sont chiffrées et jamais réaffichées (seul un indice « sk-ant-…abcd » l'est).
 */
class IntegrationController extends Controller
{
    public function index()
    {
        $mailer = (string) config('mail.default');

        return view('platform.admin.integrations', [
            // Même état des services que le tableau de bord (App\Platform\Console\Overview).
            'health' => app(\App\Platform\Console\Overview::class)->health(),
            'ai' => [
                'configured' => app(LlmGateway::class)->isConfigured(),
                'hint' => Setting::read('anthropic_api_key') ? Setting::read('anthropic_api_key_hint') : null,
                'env' => filled(config('geniuspress.ai.api_key')),
                'hosted' => filled(config('hosting.ai_key')),
            ],
            'google' => [
                'configured' => GoogleOAuth::configured(),
                'clientId' => GoogleOAuth::clientId(),
                'hint' => Setting::read('platform_google_client_secret') ? Setting::read('platform_google_client_secret_hint') : null,
                'redirects' => array_filter([route('platform.google.callback'), \Illuminate\Support\Facades\Route::has('google.callback') ? route('google.callback') : null]),
            ],
            'mail' => [
                'mailer' => $mailer,
                'real' => ! in_array($mailer, ['log', 'array'], true),
                'host' => config("mail.mailers.{$mailer}.host"),
                'from' => config('mail.from.address'),
            ],
            'payments' => ['gateway' => PaymentManager::active(), 'usable' => MonerailsGateway::usable(), 'mode' => MonerailsGateway::mode()],
            'sms' => ['enabled' => Sms::enabled()],
            'lws' => ['configured' => app(LwsClient::class)->configured(), 'test' => app(LwsClient::class)->testMode()],
        ]);
    }

    public function settings(Request $request)
    {
        $data = $request->validate([
            'anthropic_api_key' => ['nullable', 'string', 'max:300', 'regex:/^sk-ant-[A-Za-z0-9_\-]+$/'],
            'google_client_id' => ['nullable', 'string', 'max:200', 'regex:/^[A-Za-z0-9\-]+\.apps\.googleusercontent\.com$/'],
            'google_client_secret' => ['nullable', 'string', 'max:200', 'regex:/^[A-Za-z0-9_\-]{10,200}$/'],
        ], [
            'anthropic_api_key.regex' => __('La clé API doit commencer par « sk-ant- ».'),
            'google_client_id.regex' => __('L’identifiant client Google se termine par « .apps.googleusercontent.com ».'),
            'google_client_secret.regex' => __('Le secret client Google est invalide : copiez-le tel qu’il est affiché dans la console Google Cloud.'),
        ]);
        $values = [];
        if ($request->boolean('anthropic_remove')) {
            $values += ['anthropic_api_key' => null, 'anthropic_api_key_hint' => null];
        } elseif ($key = trim((string) ($data['anthropic_api_key'] ?? ''))) {
            $values += ['anthropic_api_key' => Crypt::encryptString($key), 'anthropic_api_key_hint' => 'sk-ant-…'.substr($key, -4)];
        }
        if ($request->boolean('google_remove')) {
            $values += ['platform_google_client_id' => null, 'platform_google_client_secret' => null, 'platform_google_client_secret_hint' => null];
        } else {
            if ($id = trim((string) ($data['google_client_id'] ?? ''))) {
                $values['platform_google_client_id'] = $id;
            }
            if ($secret = trim((string) ($data['google_client_secret'] ?? ''))) {
                $values += ['platform_google_client_secret' => Crypt::encryptString($secret), 'platform_google_client_secret_hint' => '…'.substr($secret, -4)];
            }
        }
        if ($values) {
            Setting::write($values);
        }

        return back()->with('status', __('Intégrations enregistrées.'));
    }

    /** E-mail d'essai à l'exploitant connecté : vérifie le serveur d'envoi (MAIL_* du .env). */
    public function mailTest(Request $request)
    {
        $operator = $request->user('operator');
        try {
            Mail::raw(__('E-mail d’essai de la console GeniusPress : l’envoi fonctionne.'), fn ($m) => $m->to($operator->email)->subject(__('E-mail d’essai GeniusPress')));
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['mail' => __('L’e-mail n’est pas parti : :error', ['error' => mb_substr($e->getMessage(), 0, 200)])]);
        }

        return back()->with('status', __('E-mail d’essai envoyé à :email.', ['email' => $operator->email]));
    }
}
