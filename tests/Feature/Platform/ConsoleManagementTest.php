<?php

namespace Tests\Feature\Platform;

use App\Hosting\Site;
use App\Hosting\SiteProvisioner;
use App\Models\Setting;
use App\Platform\Models\Deployment;
use App\Platform\Models\Operator;
use App\Platform\Models\Service;
use App\Platform\PlatformHostingAccounts;
use App\Platform\PlatformSettings;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Mockery;

/**
 * Console : sites hébergés, comptes cPanel, installations, exploitants et réglages.
 * Serveur cPanel simulé (Http::fake), provisionneur des sites simulé : rien de réel.
 */
class ConsoleManagementTest extends PlatformTestCase
{
    /** Appels reçus par le serveur WHM simulé : [fonction, paramètres]. */
    private array $calls = [];

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake(function (Request $request) {
            $function = basename((string) parse_url($request->url(), PHP_URL_PATH));
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
            $this->calls[] = [$function, $query];

            return Http::response(['metadata' => ['result' => 1, 'reason' => 'OK'], 'data' => match ($function) {
                'listaccts' => ['acct' => [
                    ['user' => 'ongkivu', 'domain' => 'ong-kivu.org', 'diskused' => '9000M', 'disklimit' => '10240M', 'suspended' => 0, 'plan' => 'revendeur_Pro'],
                    ['user' => 'ancien', 'domain' => 'ancien-client.cd', 'diskused' => '120M', 'disklimit' => 'unlimited', 'suspended' => 0, 'plan' => 'default'],
                ]],
                'listpkgs' => ['pkg' => [['name' => 'revendeur_Pro'], ['name' => 'revendeur_Business']]],
                'create_user_session' => ['url' => 'https://serveur.exemple.test:2083/cpsess1/login/?session=x'],
                default => [],
            }]);
        });
    }

    private function operator(array $attrs = []): Operator
    {
        return Operator::create($attrs + ['name' => 'Exploitant', 'email' => 'ops'.uniqid().'@test.local', 'password' => 'secret-password-1']);
    }

    private function whm(): void
    {
        // Serveur, revendeur et jeton inventés.
        Setting::write(['platform_whm_host' => 'serveur.exemple.test', 'platform_whm_port' => 2087, 'platform_whm_user' => 'revendeur',
            'platform_whm_token' => Crypt::encryptString('JETONDETEST1234')]);
    }

    private function site(array $attrs = []): Site
    {
        return Site::query()->forceCreate($attrs + [
            'slug' => 'cooperative', 'name' => 'Coopérative du lac', 'account_id' => 'customer:0', 'owner_email' => 'amani@test.local', 'kind' => 'trial',
            'plan' => 'essai', 'status' => Site::STATUS_ACTIVE, 'expires_at' => now()->addDays(10),
        ]);
    }

    private function calls(string $function): array
    {
        return array_values(array_map(fn ($c) => $c[1], array_filter($this->calls, fn ($c) => $c[0] === $function)));
    }

    public function test_console_pages_need_an_active_operator(): void
    {
        foreach (['console.sites.index', 'console.cpanel.index', 'console.deployments.index', 'console.operators.index'] as $route) {
            $this->get(route($route))->assertRedirect(route('console.login'));
        }

        // Un exploitant désactivé perd la session qu'il avait ouverte.
        $operator = $this->operator(['status' => 'disabled']);
        $this->actingAs($operator, 'operator')->get(route('console.sites.index'))->assertRedirect(route('console.login'));
        $this->assertGuest('operator');
    }

    public function test_hosted_sites_are_listed_with_their_owner_and_managed(): void
    {
        $customer = $this->customer(['name' => 'Amani Coop']);
        $site = $this->site(['account_id' => PlatformHostingAccounts::PREFIX.$customer->id]);
        $this->site(['slug' => 'ancienne', 'name' => 'Site supprimé', 'status' => Site::STATUS_DELETED]);

        $provisioner = Mockery::mock(SiteProvisioner::class);
        $provisioner->shouldReceive('suspend')->once()->withArgs(fn ($s, $reason) => $s->is($site) && $reason === 'Contenu signalé');
        $provisioner->shouldReceive('resume')->once();
        $provisioner->shouldReceive('extend')->once()->withArgs(fn ($s, $days) => $days === 15);
        $provisioner->shouldReceive('delete')->once();
        $this->app->instance(SiteProvisioner::class, $provisioner);

        $operator = $this->operator();
        $this->actingAs($operator, 'operator')->get(route('console.sites.index'))->assertOk()
            ->assertSee('Coopérative du lac')->assertSee('Amani Coop')->assertDontSee('Site supprimé');
        $this->get(route('console.sites.index', ['etat' => 'deleted']))->assertOk()->assertSee('Site supprimé');
        $this->get(route('console.sites.index', ['q' => 'introuvable']))->assertOk()->assertDontSee('Coopérative du lac');

        $this->post(route('console.sites.suspend', $site), ['reason' => 'Contenu signalé'])->assertSessionHas('status');
        $this->post(route('console.sites.resume', $site))->assertSessionHas('status');
        $this->post(route('console.sites.extend', $site), ['days' => 15])->assertSessionHas('status');
        $this->post(route('console.sites.extend', $site), ['days' => 0])->assertSessionHasErrors('days');

        // Suppression : il faut retaper l'adresse du site.
        $this->delete(route('console.sites.destroy', $site), ['confirm' => 'autre'])->assertSessionHasErrors('confirm');
        $this->delete(route('console.sites.destroy', $site), ['confirm' => 'cooperative'])->assertSessionHas('status');
    }

    public function test_cpanel_accounts_show_disk_usage_and_can_be_managed(): void
    {
        $this->whm();
        $customer = $this->customer(['name' => 'ONG Kivu']);
        Service::query()->create(['customer_id' => $customer->id, 'kind' => 'web_hosting', 'provider' => 'whm', 'account' => 'ongkivu', 'status' => 'delivered']);
        $operator = $this->operator();

        $this->actingAs($operator, 'operator')->get(route('console.cpanel.index'))->assertOk()
            ->assertSee('ong-kivu.org')->assertSee('ONG Kivu')->assertSee('88 %')
            ->assertSee('ancien-client.cd')->assertSee('Hors plateforme');

        $this->get(route('console.cpanel.open', 'ongkivu'))->assertRedirect('https://serveur.exemple.test:2083/cpsess1/login/?session=x');
        $this->assertSame('ongkivu', $this->calls('create_user_session')[0]['user']);

        $this->put(route('console.cpanel.package', 'ongkivu'), ['package' => 'revendeur_Business'])->assertSessionHas('status');
        $this->assertSame(['user' => 'ongkivu', 'pkg' => 'revendeur_Business'], array_intersect_key($this->calls('changepackage')[0], ['user' => 1, 'pkg' => 1]));
        $this->put(route('console.cpanel.package', 'ongkivu'), ['package' => 'inventee'])->assertSessionHasErrors('package');

        // Compte créé hors de la plateforme : suspendu directement sur le serveur.
        $this->put(route('console.cpanel.suspend', 'ancien'), ['suspended' => 1])->assertSessionHas('status');
        $this->assertSame('ancien', $this->calls('suspendacct')[0]['user']);

        // Compte inconnu du serveur : rien n'est appelé.
        $this->get(route('console.cpanel.open', 'inconnu'))->assertSessionHasErrors('whm');
        $this->assertCount(1, $this->calls('create_user_session'));
    }

    public function test_cpanel_page_without_server_points_to_suppliers(): void
    {
        $this->actingAs($this->operator(), 'operator')->get(route('console.cpanel.index'))->assertOk()
            ->assertSee('Le serveur cPanel n’est pas encore branché.');
        $this->assertSame([], $this->calls);
    }

    public function test_failed_installation_can_be_resumed_from_the_console(): void
    {
        $customer = $this->customer(['name' => 'Amani Coop']);
        $failed = Deployment::query()->create(['customer_id' => $customer->id, 'site_slug' => 'cooperative', 'site_name' => 'Coopérative',
            'target' => Deployment::TARGET_CPANEL, 'cpanel_host' => 'cpanel.exemple.test', 'cpanel_user' => 'coop', 'domain' => 'coop-lac.org',
            'status' => 'failed', 'step' => 'database', 'error' => 'La base de données n’a pas pu être créée.']);
        $operator = $this->operator();

        $this->actingAs($operator, 'operator')->get(route('console.deployments.index'))->assertOk()
            ->assertSee('coop-lac.org')->assertSee('Amani Coop')->assertSee('La base de données n’a pas pu être créée.');
        $this->get(route('console.deployments.index', ['etat' => 'done']))->assertOk()->assertDontSee('coop-lac.org');

        $this->post(route('console.deployments.retry', $failed))->assertSessionHas('status');
        $this->assertSame('running', $failed->fresh()->status);
        $this->post(route('console.deployments.retry', $failed))->assertSessionHasErrors('deployment');
    }

    public function test_operators_are_invited_and_never_disable_themselves(): void
    {
        Notification::fake();
        $me = $this->operator(['name' => 'Fiston']);

        $this->actingAs($me, 'operator')->post(route('console.operators.store'), ['name' => 'Grâce', 'email' => 'Grace@Test.Local'])->assertSessionHas('status');
        $grace = Operator::query()->where('email', 'grace@test.local')->firstOrFail();
        $this->assertTrue($grace->isActive());
        Notification::assertSentTo($grace, \App\Notifications\ResetPasswordLink::class);
        $this->post(route('console.operators.store'), ['name' => 'Double', 'email' => 'grace@test.local'])->assertSessionHasErrors('email');

        $this->put(route('console.operators.status', $me), ['active' => 0])->assertSessionHasErrors('operator');
        $this->assertTrue($me->fresh()->isActive());

        $this->put(route('console.operators.status', $grace), ['active' => 0])->assertSessionHas('status');
        $this->assertFalse($grace->fresh()->isActive());
        $this->get(route('console.operators.index'))->assertOk()->assertSee('Grâce')->assertSee('Désactivé');
    }

    public function test_platform_settings_replace_the_environment_values(): void
    {
        config(['hosting.max_sites' => 100, 'hosting.trial.grace_days' => 30]);

        $this->actingAs($this->operator(), 'operator')->put(route('console.operators.settings'), [
            'hosting_max_sites' => 250, 'hosting_sites_per_account' => 3, 'hosting_trial_grace_days' => 14, 'low_credit' => '2,5',
        ])->assertSessionHas('status');

        $this->assertSame(250, config('hosting.max_sites'));
        $this->assertSame(14, config('hosting.trial.grace_days'));
        $this->assertSame(2_500_000, (int) Setting::read('platform_low_credit_threshold'));

        config(['hosting.max_sites' => 100]);
        PlatformSettings::apply();
        $this->assertSame(250, config('hosting.max_sites'));

        $this->put(route('console.operators.settings'), ['hosting_max_sites' => -1, 'hosting_sites_per_account' => 0, 'hosting_trial_grace_days' => 0, 'low_credit' => 'abc'])
            ->assertSessionHasErrors(['hosting_max_sites', 'low_credit']);
    }
}
