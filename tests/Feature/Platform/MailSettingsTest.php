<?php

namespace Tests\Feature\Platform;

use App\Hosting\Site;
use App\Hosting\SiteProvisioner;
use App\Models\Setting;
use App\Platform\MailSettings;
use App\Platform\Models\Operator;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;

/** Console → Intégrations → E-mails : serveur SMTP réglé dans la console, appliqué à la plateforme et aux sites hébergés. */
class MailSettingsTest extends PlatformTestCase
{
    public function test_operator_sets_the_smtp_server_from_the_console(): void
    {
        config(['hosting.enabled' => true, 'mail.default' => 'log']);
        $operator = Operator::create(['name' => 'Exploitant', 'email' => 'ops@test.local', 'password' => 'secret-password-1']);
        $site = Site::create(['slug' => 'ecole', 'name' => 'École', 'account_id' => 'customer:1', 'owner_email' => 'a@test.local', 'kind' => 'free', 'plan' => 'free', 'status' => Site::STATUS_ACTIVE]);
        $refreshed = [];
        $this->app->instance(SiteProvisioner::class, $fake = \Mockery::mock(SiteProvisioner::class));
        $fake->shouldReceive('refreshMail')->andReturnUsing(function (Site $s) use (&$refreshed) {
            $refreshed[] = $s->slug;
        });

        $this->actingAs($operator, 'operator')->get(route('console.integrations.index'))->assertOk()->assertSee('Serveur SMTP');
        $this->put(route('console.integrations.mailer'), ['mail_host' => 'https://mail.test', 'mail_scheme' => 'smtps', 'mail_from_address' => 'noreply@geniuspress.test'])->assertSessionHasErrors('mail_host');

        $this->put(route('console.integrations.mailer'), [
            'mail_host' => 'mail.geniuspress.test', 'mail_port' => 465, 'mail_scheme' => 'smtps', 'mail_username' => 'noreply@geniuspress.test',
            'mail_password' => 'mot-de-passe-smtp-42', 'mail_from_address' => 'noreply@geniuspress.test', 'mail_from_name' => 'GeniusPress', 'mail_hosted' => '1',
        ])->assertSessionHasNoErrors()->assertSessionHas('status');

        $this->assertSame('mot-de-passe-smtp-42', Crypt::decryptString(Setting::read('platform_mail_password')));
        $this->assertArrayNotHasKey('platform_mail_password', Setting::publicValues());
        $this->assertSame(['ecole'], $refreshed, 'Les sites hébergés reçoivent le nouveau serveur.');

        MailSettings::apply();
        $this->assertSame(['smtp', 'smtps', 'mail.geniuspress.test', 465, 'noreply@geniuspress.test', 'mot-de-passe-smtp-42', 'noreply@geniuspress.test', 'smtp'], [
            config('mail.default'), config('mail.mailers.smtp.scheme'), config('mail.mailers.smtp.host'), config('mail.mailers.smtp.port'),
            config('mail.mailers.smtp.username'), config('mail.mailers.smtp.password'), config('mail.from.address'), config('hosting.mailer'),
        ]);
        $this->get(route('console.integrations.index'))->assertDontSee('mot-de-passe-smtp-42')->assertSee('…42');

        // Laisser le mot de passe vide le garde.
        $this->put(route('console.integrations.mailer'), ['mail_host' => 'mail.geniuspress.test', 'mail_port' => 587, 'mail_scheme' => 'smtp', 'mail_from_address' => 'noreply@geniuspress.test']);
        $this->assertSame('mot-de-passe-smtp-42', Crypt::decryptString(Setting::read('platform_mail_password')));

        Mail::fake();
        $this->post(route('console.integrations.mail'))->assertSessionHas('status');
    }
}
