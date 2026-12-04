<?php

namespace Tests\Feature\Platform;

use App\Models\Setting;
use App\Platform\Domains\SandboxRegistrar;
use App\Platform\Models\Customer;
use App\Platform\Models\Domain;
use App\Platform\Models\Operator;
use App\Platform\Models\Order;
use App\Platform\Models\Plan;
use App\Platform\Models\Service;
use App\Platform\Notifications\ServiceDelivered;
use App\Platform\Notifications\ServiceToDeliver;
use App\Platform\Suppliers\Whm\WhmAccounts;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

/**
 * Serveur revendeur cPanel (WHM) : API simulée (Http::fake, jamais d'appel réel). Comptes cPanel
 * créés après paiement, ouverts en un clic, suspendus à l'échéance, réactivés au renouvellement.
 */
class WhmTest extends PlatformTestCase
{
    /** Appels reçus par le serveur simulé : [fonction, paramètres]. */
    private array $calls = [];

    /** Réponses : fonction → data, ou ['__fail' => raison] ; une liste = réponses successives. */
    private array $responses = [];

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake(function (Request $request) {
            $function = basename((string) parse_url($request->url(), PHP_URL_PATH));
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
            $this->calls[] = [$function, $query, $request->header('Authorization')[0] ?? null, $request->url()];
            $response = $this->responses[$function] ?? [];
            if (array_is_list($response) && $response !== [] && is_array($response[0])) {
                $response = count($this->responses[$function]) > 1 ? array_shift($this->responses[$function]) : $response[0];
            }
            if (isset($response['__fail'])) {
                return Http::response(['metadata' => ['result' => 0, 'reason' => $response['__fail']]]);
            }

            return Http::response(['metadata' => ['result' => 1, 'reason' => 'OK'], 'data' => $response]);
        });
    }

    private function configure(): void
    {
        // Serveur, revendeur et jeton inventés.
        Setting::write(['platform_whm_host' => 'serveur.exemple.test', 'platform_whm_port' => 2087, 'platform_whm_user' => 'revendeur',
            'platform_whm_token' => Crypt::encryptString('JETONDETEST1234')]);
    }

    private function calls(string $function): array
    {
        return array_values(array_map(fn ($c) => $c[1], array_filter($this->calls, fn ($c) => $c[0] === $function)));
    }

    private function cpanelPlan(): Plan
    {
        return Plan::create(['slug' => 'cpanel-pro', 'kind' => 'web_hosting', 'name' => ['fr' => 'Hébergement Pro'], 'price' => 6000, 'currency' => 'USD',
            'period' => 'year', 'active' => true, 'provider' => 'whm', 'provider_ref' => 'gp_pro', 'needs_domain' => true]);
    }

    private function buy(Customer $customer, Plan $plan, string $domain): void
    {
        $this->actingAs($customer, 'customer')->post(route('platform.customer.plans.buy', $plan), ['domain' => $domain])->assertRedirect();
        $order = Order::latest('id')->first();
        $this->post(route('platform.customer.orders.pay', $order), ['method' => 'mobile_money', 'operator' => 'mtn', 'phone' => '+243 81 000 0000'])->assertRedirect();
        $this->post(route('platform.sandbox.complete', $order->payments()->latest('id')->firstOrFail()), ['result' => 'success']);
    }

    private function operator(): Operator
    {
        return Operator::create(['name' => 'Exploitant', 'email' => 'ops'.uniqid().'@test.local', 'password' => 'secret-password-1']);
    }

    public function test_paid_hosting_creates_a_cpanel_account_opened_in_one_click(): void
    {
        Notification::fake();
        $this->configure();
        $this->responses['createacct'] = ['ip' => '203.0.113.20'];
        $this->responses['create_user_session'] = ['url' => 'https://serveur.exemple.test:2083/cpsess123/login/?session=abc'];
        $customer = $this->customer(['locale' => 'fr']);

        $this->buy($customer, $this->cpanelPlan(), 'Mon-Asso.org');

        [$create] = $this->calls('createacct');
        $this->assertSame(['monasso', 'mon-asso.org', 'gp_pro', $customer->email, 'fr', '1'], [$create['username'], $create['domain'], $create['plan'], $create['contactemail'], $create['language'], $create['api_version'] ?? $create['api.version'] ?? '1']);
        $this->assertGreaterThanOrEqual(20, strlen($create['password']), 'Mot de passe fort, jamais gardé.');
        $this->assertSame('whm revendeur:JETONDETEST1234', $this->calls[0][2]);
        $this->assertStringStartsWith('https://serveur.exemple.test:2087/json-api/createacct?', $this->calls[0][3]);

        $service = Service::sole();
        $this->assertSame(['active', 'monasso', '203.0.113.20', null], [$service->status, $service->account, $service->server_ip, $service->pending_action]);
        $this->assertStringNotContainsString($create['password'], json_encode($service->toArray()));
        Notification::assertSentTo($customer, ServiceDelivered::class);

        $page = $this->get(route('platform.customer.plans'))->assertOk()->assertSee('Ouvrir cPanel')->assertSee('Webmail')->getContent();
        $this->assertStringNotContainsStringIgnoringCase('whm', strip_tags($page));
        $this->post(route('platform.customer.services.open', [$service, 'cpanel']))->assertRedirect('https://serveur.exemple.test:2083/cpsess123/login/?session=abc');
        $this->post(route('platform.customer.services.open', [$service, 'webmail']))->assertRedirect();
        $this->assertSame([['monasso', 'cpaneld'], ['monasso', 'webmaild']], array_map(fn ($c) => [$c['user'], $c['service']], $this->calls('create_user_session')));
        $this->post('/compte/services/'.$service->id.'/ouvrir/whostmgr')->assertClientError();

        // Un autre client n'ouvre pas ce cPanel.
        $this->actingAs($this->customer(), 'customer')->post(route('platform.customer.services.open', [$service, 'cpanel']))->assertNotFound();
    }

    public function test_taken_usernames_are_skipped_and_server_errors_stay_internal(): void
    {
        $this->configure();
        $this->responses['createacct'] = [['__fail' => 'Sorry, a user with the name “monasso” already exists.'], ['ip' => '203.0.113.20']];
        $customer = $this->customer();
        $this->buy($customer, $this->cpanelPlan(), 'monasso.org');
        $names = array_column($this->calls('createacct'), 'username');
        $this->assertSame('monasso', $names[0]);
        $this->assertMatchesRegularExpression('/^monass\d\d$/', $names[1]);
        $this->assertSame($names[1], Service::sole()->account);

        $this->responses['create_user_session'] = ['__fail' => 'Internal WHM error on server42'];
        $this->post(route('platform.customer.services.open', [Service::sole(), 'cpanel']))
            ->assertSessionHasErrors(['service' => 'Votre hébergement est momentanément inaccessible. Réessayez dans quelques minutes.']);

        $this->assertSame(['gptestmo', 'gp1site', 'maison', 'ecolesai'], [WhmAccounts::usernames('testmonassociation.org')[0], WhmAccounts::usernames('1site.org')[0], WhmAccounts::usernames('maison.cd')[0], WhmAccounts::usernames('école-saint-paul.cd')[0]]);
    }

    public function test_hosting_waits_in_the_queue_until_the_server_is_connected(): void
    {
        Notification::fake();
        $operator = $this->operator();
        $customer = $this->customer();
        $this->buy($customer, $this->cpanelPlan(), 'monasso.org');
        $service = Service::sole();
        $this->assertSame(['pending', 'create', null], [$service->status, $service->pending_action, $service->account]);
        $this->assertSame([], $this->calls, 'Aucun appel sans serveur configuré.');
        Notification::assertSentTo($operator, ServiceToDeliver::class);

        // Branchement dans la console, puis création relancée depuis la file de livraison.
        $this->actingAs($operator, 'operator');
        $this->get(route('console.suppliers.index'))->assertOk()->assertSee('Serveur cPanel (WHM)')->assertDontSee('Créer le compte cPanel maintenant');
        $this->put(route('console.suppliers.whm'), ['whm_host' => 'https://serveur.exemple.test', 'whm_user' => 'revendeur'])->assertSessionHasErrors('whm_host');
        $this->put(route('console.suppliers.whm'), ['whm_host' => 'Serveur.Exemple.test', 'whm_port' => '', 'whm_user' => 'revendeur', 'whm_token' => 'JETONDETEST1234'])->assertSessionHas('status');
        $this->assertSame(['serveur.exemple.test', 2087, '…1234'], [Setting::read('platform_whm_host'), (int) Setting::read('platform_whm_port'), Setting::read('platform_whm_token_hint')]);
        $this->assertNotSame('JETONDETEST1234', Setting::read('platform_whm_token'));
        $this->assertArrayNotHasKey('platform_whm_token', Setting::publicValues());
        $this->assertArrayNotHasKey('platform_whm_host', Setting::publicValues());
        $this->get(route('console.suppliers.index'))->assertDontSee('JETONDETEST1234');

        $this->responses['listpkgs'] = ['pkg' => [['name' => 'gp_perso'], ['name' => 'gp_pro']]];
        $this->post(route('console.suppliers.whm.test'))->assertSessionHas('status', 'Connexion au serveur cPanel réussie : 2 formules disponibles.');
        $this->get(route('console.suppliers.index'))->assertSee('gp_perso')->assertSee('Créer le compte cPanel maintenant');

        $this->responses['createacct'] = ['__fail' => 'The package “gp_pro” does not exist.'];
        $this->post(route('console.suppliers.services.provision', $service))->assertSessionHasErrors('whm');
        $this->assertSame('create', $service->fresh()->pending_action);
        $this->responses['createacct'] = ['ip' => '203.0.113.20'];
        $this->post(route('console.suppliers.services.provision', $service))->assertSessionHas('status');
        $this->assertSame(['active', null, 'monasso', null], [$service->fresh()->status, $service->fresh()->pending_action, $service->fresh()->account, $service->fresh()->error]);
        Notification::assertSentTo($customer, ServiceDelivered::class);
        $this->post(route('console.suppliers.services.provision', $service))->assertSessionHasErrors('whm');

        // Suspension et réactivation manuelles.
        $this->put(route('console.suppliers.services.suspend', $service), ['suspended' => '1'])->assertSessionHas('status');
        $this->assertNotNull($service->fresh()->suspended_at);
        $this->put(route('console.suppliers.services.suspend', $service), ['suspended' => '0'])->assertSessionHas('status');
        $this->assertNull($service->fresh()->suspended_at);
        $this->assertSame([['monasso'], ['monasso']], [array_column($this->calls('suspendacct'), 'user'), array_column($this->calls('unsuspendacct'), 'user')]);
    }

    public function test_expired_accounts_are_suspended_and_reactivated_on_renewal(): void
    {
        Notification::fake();
        $this->configure();
        $this->responses['createacct'] = ['ip' => '203.0.113.20'];
        $customer = $this->customer();
        $plan = $this->cpanelPlan();
        $this->buy($customer, $plan, 'monasso.org');
        $service = Service::sole();

        $service->update(['expires_at' => now()->subDay()]);
        $this->artisan('geniuspress:renewal-reminders')->assertSuccessful();
        $service->refresh();
        $this->assertSame(['expired', 'monasso'], [$service->status, $this->calls('suspendacct')[0]['user']]);
        $this->assertNotNull($service->suspended_at);
        $this->artisan('geniuspress:renewal-reminders');
        $this->assertCount(1, $this->calls('suspendacct'), 'Suspendu une seule fois.');

        $this->actingAs($customer, 'customer')->get(route('platform.customer.plans'))->assertSee('Hébergement suspendu depuis l’échéance')->assertSee('Renouveler')->assertDontSee('Ouvrir cPanel');
        $this->buy($customer, $plan, 'monasso.org');
        $service->refresh();
        $this->assertSame(['active', null], [$service->status, $service->suspended_at]);
        $this->assertTrue($service->expires_at->gt(now()->addMonths(11)));
        $this->assertCount(1, $this->calls('unsuspendacct'));
        $this->assertSame(1, Service::count(), 'Le même compte est prolongé.');
        $this->assertCount(1, $this->calls('createacct'));
    }

    public function test_customer_points_a_managed_domain_to_the_hosting(): void
    {
        $this->configure();
        $this->responses['createacct'] = ['ip' => '203.0.113.20'];
        $customer = $this->customer();
        $domain = Domain::create(['customer_id' => $customer->id, 'name' => 'monasso.org', 'status' => 'active', 'registrar' => 'sandbox', 'expires_at' => now()->addYear()]);
        $zone = app(SandboxRegistrar::class);
        $zone->addRecord('monasso.org', ['type' => 'MX', 'name' => '@', 'value' => '10 mx.ailleurs.net', 'ttl' => 3600]);
        $zone->addRecord('monasso.org', ['type' => 'TXT', 'name' => '@', 'value' => 'google-site-verification=abc', 'ttl' => 3600]);
        $this->buy($customer, $this->cpanelPlan(), 'monasso.org');
        $service = Service::sole();

        $this->get(route('platform.customer.plans'))->assertSee('Relier automatiquement');
        $this->post(route('platform.customer.services.domain', $service))->assertSessionHasNoErrors()->assertSessionHas('status');
        $records = collect($zone->records('monasso.org'))->map(fn ($r) => $r['type'].' '.$r['name'].' '.$r['value'])->sort()->values()->all();
        $this->assertSame(['A @ 203.0.113.20', 'A mail 203.0.113.20', 'A www 203.0.113.20', 'MX @ 0 mail.monasso.org', 'TXT @ google-site-verification=abc'], $records);

        $domain->update(['site_slug' => 'monasso']);
        $this->post(route('platform.customer.services.domain', $service))->assertSessionHasErrors('service');

        // Domaine géré ailleurs : les enregistrements à créer sont affichés.
        $other = Service::create(['customer_id' => $customer->id, 'kind' => 'web_hosting', 'provider' => 'whm', 'domain' => 'ailleurs.org', 'account' => 'ailleurs', 'server_ip' => '203.0.113.20', 'status' => 'active', 'expires_at' => now()->addYear()]);
        $this->get(route('platform.customer.plans'))->assertSee('0 mail.ailleurs.org');
        $this->post(route('platform.customer.services.domain', $other))->assertSessionHasErrors('service');
    }

    public function test_cpanel_offers_need_a_package_and_a_domain(): void
    {
        $this->actingAs($this->operator(), 'operator');
        $base = ['slug' => 'cpanel-test', 'kind' => 'web_hosting', 'name_fr' => 'Hébergement', 'price' => '60', 'currency' => 'USD', 'period' => 'year', 'provider' => 'whm'];
        $this->post(route('console.plans.store'), $base)->assertSessionHasErrors('provider_ref');
        $this->post(route('console.plans.store'), ['kind' => 'storage', 'provider_ref' => 'gp_pro'] + $base)->assertSessionHasErrors('provider');
        $this->post(route('console.plans.store'), ['kind' => 'mail', 'provider_ref' => 'gp_mail', 'needs_domain' => '0'] + $base)->assertSessionHasNoErrors();
        $this->assertTrue(Plan::where('slug', 'cpanel-test')->sole()->needs_domain);
    }
}
