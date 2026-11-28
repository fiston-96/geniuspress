<?php

namespace Tests\Feature\Platform;

use App\Ai\LlmGateway;
use App\Models\Setting;
use App\Models\User;
use App\Platform\Client\PlatformAiGateway;
use App\Platform\LicenseKeys;
use App\Platform\Models\License;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * « Connecter mon compte GeniusPress » : un site (même en local) se relie au compte client
 * par e-mail, sans clé à copier ; l'IA consomme ensuite les crédits du compte.
 */
class SiteConnectionTest extends PlatformTestCase
{
    private const VERIFIER = 'secret-du-site-gardé-cote-serveur-0123456789abcdefghijklmnop';

    private function params(array $over = []): array
    {
        return $over + [
            'name' => 'École Amani',
            'site' => 'http://localhost:8000',
            'return' => 'http://localhost:8000/admin/geniuspress/retour',
            'state' => str_repeat('a', 40),
            'challenge' => hash('sha256', self::VERIFIER),
        ];
    }

    public function test_customer_authorizes_a_site_and_the_site_exchanges_the_code(): void
    {
        $customer = $this->customer(['email' => 'amani@test.local']);

        $this->actingAs($customer, 'customer')->get(route('platform.customer.connect', $this->params()))
            ->assertOk()->assertSee('École Amani')->assertSee('http://localhost:8000')->assertSee('amani@test.local');

        $location = $this->post(route('platform.customer.connect.approve'), $this->params())->assertRedirect()->headers->get('Location');
        $this->assertStringStartsWith('http://localhost:8000/admin/geniuspress/retour?', $location);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->assertSame(str_repeat('a', 40), $query['state']);

        // Sans le secret du site, le code ne sert à rien.
        $this->postJson(route('platform.api.connect.token'), ['code' => $query['code'], 'verifier' => str_repeat('x', 60)])->assertStatus(400);
        $this->postJson(route('platform.api.connect.token'), ['code' => $query['code'], 'verifier' => self::VERIFIER])->assertStatus(400, 'Code déjà consommé.');

        // Nouveau code : échange réussi, une seule fois.
        $location = $this->post(route('platform.customer.connect.approve'), $this->params())->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $json = $this->postJson(route('platform.api.connect.token'), ['code' => $query['code'], 'verifier' => self::VERIFIER])
            ->assertOk()->assertJsonPath('account.email', 'amani@test.local')->json();
        $license = app(LicenseKeys::class)->find($json['key']);
        $this->assertTrue($license->isActive());
        $this->assertSame('http://localhost:8000', $license->site_url);
        $this->assertSame($customer->id, $license->customer_id);
        $this->postJson(route('platform.api.connect.token'), ['code' => $query['code'], 'verifier' => self::VERIFIER])->assertStatus(400);

        // Reconnecter le même site remplace l'ancienne clé, sans doublon.
        $location = $this->post(route('platform.customer.connect.approve'), $this->params())->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->postJson(route('platform.api.connect.token'), ['code' => $query['code'], 'verifier' => self::VERIFIER])->assertOk();
        $this->assertFalse($license->fresh()->isActive());
        $this->assertSame(1, License::query()->where('customer_id', $customer->id)->where('status', 'active')->count());

        // La clé reçue fonctionne, puis le site se déconnecte lui-même.
        $key = $this->postJson(route('platform.api.connect.token'), ['code' => $this->code($customer), 'verifier' => self::VERIFIER])->json('key');
        $this->withToken($key)->getJson(route('platform.api.account'))->assertOk()->assertJsonPath('customer.email', 'amani@test.local');
        $this->withToken($key)->deleteJson(route('platform.api.connect.disconnect'))->assertOk();
        $this->withToken($key)->getJson(route('platform.api.account'))->assertStatus(401);
    }

    private function code($customer): string
    {
        $location = $this->actingAs($customer, 'customer')->post(route('platform.customer.connect.approve'), $this->params())->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        return $query['code'];
    }

    public function test_return_address_must_belong_to_the_site(): void
    {
        $customer = $this->customer();
        $this->actingAs($customer, 'customer');
        foreach (['https://pirate.test/admin/geniuspress/retour', 'http://localhost:8000/ailleurs', 'http://localhost:9999/admin/geniuspress/retour'] as $return) {
            $this->get(route('platform.customer.connect', $this->params(['return' => $return])))->assertStatus(422);
            $this->post(route('platform.customer.connect.approve'), $this->params(['return' => $return]))->assertStatus(422);
        }
        // Site installé dans un sous-dossier : le chemin de retour suit.
        $this->get(route('platform.customer.connect', $this->params(['site' => 'http://localhost/monsite/public', 'return' => 'http://localhost/monsite/public/admin/geniuspress/retour'])))->assertOk();

        // Refus : le site est prévenu, aucun code.
        $location = $this->post(route('platform.customer.connect.deny'), $this->params())->headers->get('Location');
        $this->assertStringContainsString('error=denied', $location);
        $this->assertStringNotContainsString('code=', $location);
    }

    public function test_guest_logs_in_then_comes_back_to_the_authorization(): void
    {
        $this->customer(['email' => 'amani@test.local']);
        $url = route('platform.customer.connect', $this->params());
        $this->get($url)->assertRedirect(route('platform.login'));
        $location = $this->post(route('platform.login'), ['email' => 'amani@test.local', 'password' => 'secret-password-1'])->assertRedirect()->headers->get('Location');
        $this->assertSame(route('platform.customer.connect'), strtok($location, '?'));
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->assertEqualsCanonicalizing($this->params(), $query);
    }

    public function test_site_admin_connects_and_disconnects_the_account(): void
    {
        // Ce site n'est pas la plateforme : il l'appelle.
        config(['geniuspress.platform.enabled' => false, 'geniuspress.license.platform_url' => 'https://plateforme.test']);
        $key = 'gpl_abcdefghijkl_abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMN';
        $admin = User::create(['name' => 'Amani', 'email' => 'a@test.local', 'password' => 'secret-password-1', 'role' => 'admin']);
        Http::fake([
            'plateforme.test/api/platform/v1/connect/token' => Http::response(['key' => $key, 'account' => ['name' => 'Amani', 'email' => 'amani@test.local']]),
            'plateforme.test/api/platform/v1/license' => Http::response(['ok' => true]),
            'plateforme.test/*' => Http::response(['customer' => ['name' => 'Amani', 'email' => 'amani@test.local'], 'ai' => ['balance' => 0]]),
        ]);

        $this->actingAs($admin)->get(route('admin.settings.edit'))->assertOk()->assertSee('Connecter mon compte GeniusPress');
        $location = $this->post(route('admin.platform.connect'))->assertRedirect()->headers->get('Location');
        $this->assertStringStartsWith('https://plateforme.test/compte/connecter-un-site?', $location);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->assertSame(route('admin.platform.callback'), $query['return']);
        $saved = session('gp_platform_connect');
        $this->assertSame(hash('sha256', $saved['verifier']), $query['challenge'], 'Le secret reste sur le site ; seule son empreinte part.');

        // Mauvais état : refusé, rien n'est enregistré.
        $this->get(route('admin.platform.callback', ['code' => str_repeat('c', 48), 'state' => 'autre']))->assertSessionHasErrors('platform');
        $this->assertNull(Setting::read('gp_license_key'));

        $this->post(route('admin.platform.connect'));
        $state = session('gp_platform_connect')['state'];
        $verifier = session('gp_platform_connect')['verifier'];
        $this->get(route('admin.platform.callback', ['code' => str_repeat('c', 48), 'state' => $state]))->assertSessionHasNoErrors()->assertSessionHas('status');
        Http::assertSent(fn (HttpRequest $r) => str_ends_with($r->url(), '/connect/token') && $r['verifier'] === $verifier && $r['code'] === str_repeat('c', 48));
        $this->assertSame($key, Crypt::decryptString(Setting::read('gp_license_key')));
        $this->assertSame('amani@test.local', Setting::read('gp_account_email'));
        $this->assertArrayNotHasKey('gp_account_email', Setting::publicValues());
        $this->assertInstanceOf(PlatformAiGateway::class, app(LlmGateway::class));
        $this->get(route('admin.settings.edit'))->assertSee('Connecté au compte GeniusPress')->assertSee('amani@test.local')->assertDontSee($key);

        $this->post(route('admin.platform.disconnect'))->assertRedirect();
        Http::assertSent(fn (HttpRequest $r) => $r->method() === 'DELETE' && str_ends_with($r->url(), '/license') && $r->hasHeader('Authorization', 'Bearer '.$key));
        $this->assertNull(Setting::read('gp_license_key'));
        $this->assertNull(Setting::read('gp_account_email'));
    }

    public function test_platform_itself_has_no_connect_button(): void
    {
        $admin = User::create(['name' => 'Exploitant', 'email' => 'e@test.local', 'password' => 'secret-password-1', 'role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.settings.edit'))->assertOk()->assertDontSee('Connecter mon compte GeniusPress');
        $this->post(route('admin.platform.connect'))->assertNotFound();
    }
}
