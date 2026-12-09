<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\SiteMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Réglages → E-mails : serveur d'envoi du site et e-mail de test. */
class MailSettingController extends Controller
{
    public function update(Request $request)
    {
        $data = $request->validate([
            'mail_host' => ['nullable', 'string', 'max:190', 'regex:/^[A-Za-z0-9.-]+$/'],
            'mail_port' => ['nullable', 'integer', 'between:1,65535'],
            'mail_scheme' => ['required', 'in:'.implode(',', array_keys(SiteMail::SCHEMES))],
            'mail_username' => ['nullable', 'string', 'max:190'],
            'mail_password' => ['nullable', 'string', 'max:300'],
            'mail_from_address' => ['nullable', 'required_with:mail_host', 'email', 'max:190'],
            'mail_from_name' => ['nullable', 'string', 'max:120'],
        ]);
        $values = [
            'mail_host' => $data['mail_host'] ?? null,
            'mail_port' => isset($data['mail_port']) ? (string) $data['mail_port'] : null,
            'mail_scheme' => $data['mail_scheme'],
            'mail_username' => $data['mail_username'] ?? null,
            'mail_from_address' => $data['mail_from_address'] ?? null,
            'mail_from_name' => $data['mail_from_name'] ?? null,
        ];
        if ($request->boolean('mail_password_remove') || empty($data['mail_host'])) {
            $values += ['mail_password' => null, 'mail_password_hint' => null];
        } elseif (($password = (string) ($data['mail_password'] ?? '')) !== '') {
            $values += ['mail_password' => Crypt::encryptString($password), 'mail_password_hint' => '…'.mb_substr($password, -2)];
        }
        Setting::write($values);

        return redirect()->to(route('admin.settings.edit').'#emails')->with('status', empty($data['mail_host'])
            ? __('Serveur d’envoi retiré : le site utilise de nouveau la configuration du serveur (.env).')
            : __('Serveur d’envoi enregistré. Envoyez-vous un e-mail de test pour le vérifier.'));
    }

    /** E-mail de test à l'administrateur connecté : l'erreur du serveur est montrée telle quelle (sans mot de passe). */
    public function test(Request $request)
    {
        SiteMail::apply();
        $to = $request->user()->email;
        try {
            Mail::raw(__('Cet e-mail de test confirme que votre site :site envoie bien ses e-mails.', ['site' => Setting::read('site_name') ?: config('app.name')]), function ($message) use ($to) {
                $message->to($to)->subject(__('E-mail de test'));
            });
        } catch (Throwable $e) {
            report($e);

            return redirect()->to(route('admin.settings.edit').'#emails')->withErrors(['mail_test' => __('L’envoi a échoué : :error', ['error' => mb_substr(str_replace((string) config('mail.mailers.smtp.password'), '***', $e->getMessage()), 0, 300)])]);
        }

        return redirect()->to(route('admin.settings.edit').'#emails')->with('status', SiteMail::canSend()
            ? __('E-mail de test envoyé à :email. Vérifiez votre boîte de réception (et les indésirables).', ['email' => $to])
            : __('Aucun serveur d’envoi : l’e-mail de test a seulement été écrit dans le journal du site.'));
    }
}
