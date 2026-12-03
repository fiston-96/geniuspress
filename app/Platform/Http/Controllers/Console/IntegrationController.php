<?php

namespace App\Platform\Http\Controllers\Console;

use App\Ai\LlmGateway;
use App\Auth\GoogleOAuth;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Platform\MailSettings;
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
                'console' => MailSettings::configured(),
                'form' => MailSettings::form(),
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

    /**
     * Serveur d'envoi des e-mails : SMTP, identifiant, mot de passe chiffré (vide = gardé), expéditeur.
     * Les sites hébergés en activité reçoivent aussitôt les nouveaux réglages (au nom de chaque site).
     */
    public function mailSettings(Request $request)
    {
        $data = $request->validate([
            'mail_host' => ['nullable', 'string', 'max:190', 'regex:/^[A-Za-z0-9.-]+$/'],
            'mail_port' => ['nullable', 'integer', 'between:1,65535'],
            'mail_scheme' => ['required', 'in:'.implode(',', array_keys(MailSettings::SCHEMES))],
            'mail_username' => ['nullable', 'string', 'max:190'],
            'mail_password' => ['nullable', 'string', 'max:300'],
            'mail_from_address' => ['nullable', 'required_with:mail_host', 'email', 'max:190'],
            'mail_from_name' => ['nullable', 'string', 'max:80'],
        ], ['mail_host.regex' => __('Le serveur SMTP est un nom comme « mail.mondomaine.com », sans « https:// ».')]);
        $values = [
            'platform_mail_host' => $data['mail_host'] ?? null,
            'platform_mail_port' => isset($data['mail_port']) ? (string) $data['mail_port'] : null,
            'platform_mail_scheme' => $data['mail_scheme'],
            'platform_mail_username' => $data['mail_username'] ?? null,
            'platform_mail_from_address' => $data['mail_from_address'] ?? null,
            'platform_mail_from_name' => $data['mail_from_name'] ?? null,
            'platform_mail_hosted' => $request->boolean('mail_hosted'),
        ];
        if ($request->boolean('mail_password_remove')) {
            $values += ['platform_mail_password' => null, 'platform_mail_password_hint' => null];
        } elseif (($password = (string) ($data['mail_password'] ?? '')) !== '') {
            $values += ['platform_mail_password' => Crypt::encryptString($password), 'platform_mail_password_hint' => '…'.mb_substr($password, -2)];
        }
        Setting::write($values);
        MailSettings::apply();

        // Sites hébergés : nouveau serveur d'envoi tout de suite (sinon à leur prochaine création).
        if (config('hosting.enabled') && $request->boolean('mail_hosted') && MailSettings::configured()) {
            foreach (\App\Hosting\Site::query()->live()->get() as $site) {
                rescue(fn () => app(\App\Hosting\SiteProvisioner::class)->refreshMail($site), report: true);
            }
        }

        return back()->with('status', __('Serveur d’envoi enregistré. Envoyez-vous un e-mail d’essai pour le vérifier.'));
    }

    /** E-mail d'essai à l'exploitant connecté : vérifie le serveur d'envoi (console ou .env). */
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
