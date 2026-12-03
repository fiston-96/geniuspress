<?php

namespace Tests\Feature\Platform;

use App\Hosting\HostedBootstrap;
use App\Hosting\HostingException;
use App\Hosting\LocalSiteProvisioner;
use App\Hosting\Site;
use App\Notifications\ResetPasswordLink;
use App\Platform\ConsoleHost;
use App\Platform\Models\Operator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;

/**
 * Console d'exploitation servie sur son sous-domaine (GP_CONSOLE_DOMAIN).
 * Les routes sont enregistrées au démarrage : le domaine est fixé avant la création de l'application.
 */
class ConsoleDomainTest extends PlatformTestCase
{
    private const DOMAIN = 'console.geniuspress.test';

    private Operator $operator;

    public function createApplication()
    {
        self::setServerEnv('GP_CONSOLE_DOMAIN', self::DOMAIN);

        return parent::createApplication();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->operator = Operator::create(['name' => 'Exploitant', 'email' => 'ops@test.local', 'password' => 'secret-password-1']);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        self::setServerEnv('GP_CONSOLE_DOMAIN', null);
    }

    public function test_console_is_served_at_the_root_of_its_subdomain_with_the_same_route_names(): void
    {
        $this->assertSame(self::DOMAIN, ConsoleHost::domain());
        $this->assertSame($this->console('/connexion'), route('console.login'));
        $this->assertSame($this->console('/customers'), route('console.customers.index'));

        // Visiteur non connecté : renvoyé vers la connexion de la console (pas celle du CMS).
        $this->get($this->console('/'))->assertRedirect(route('console.login'));
        $this->get($this->console('/orders'))->assertRedirect(route('console.login'));
        $this->get(route('console.login'))->assertOk()->assertSee('Console GeniusPress');

        // Retour à la page demandée avant la connexion, sur le sous-domaine.
        $this->post(route('console.login'), ['email' => 'ops@test.local', 'password' => 'secret-password-1'])
            ->assertRedirect($this->console('/orders'));
        $this->assertSame($this->operator->id, Auth::guard('operator')->id());
        $this->get(route('console.dashboard'))->assertOk()->assertSee('Console');
        $this->get(route('console.customers.index'))->assertOk();
        // Exploitant déjà connecté sur la page de connexion : vers le tableau de bord de la console.
        $this->get(route('console.login'))->assertRedirect(route('console.dashboard'));
        $this->post(route('console.logout'))->assertRedirect(route('console.login'));
    }

    public function test_operator_password_reset_stays_on_the_console_subdomain(): void
    {
        Notification::fake();
        $this->get(route('console.password.request'))->assertOk();
        $this->assertSame($this->console('/mot-de-passe-oublie'), route('console.password.request'));

        $this->post(route('console.password.email'), ['email' => 'ops@test.local'])->assertRedirect();
        Notification::assertSentTo($this->operator, ResetPasswordLink::class, function (ResetPasswordLink $notification) {
            $mail = $notification->toMail($this->operator);
            $this->assertStringStartsWith($this->console('/nouveau-mot-de-passe/'), $mail->actionUrl);

            return true;
        });
    }

    public function test_old_console_addresses_redirect_permanently_to_the_subdomain(): void
    {
        $this->get('/console')->assertStatus(301)->assertRedirect($this->console('/'));
        $this->get('/console/customers?q=Amani&page=2')->assertStatus(301)->assertRedirect($this->console('/customers?page=2&q=Amani'));
        $this->get('/console/nouveau-mot-de-passe/jeton?email=ops%40test.local')
            ->assertStatus(301)->assertRedirect($this->console('/nouveau-mot-de-passe/jeton?email=ops%40test.local'));
    }

    public function test_main_domain_no_longer_serves_the_console(): void
    {
        // Même un exploitant connecté n'a plus de console sur le domaine principal : seulement la redirection.
        // (Connexion sur la seule garde « operator » : actingAs changerait la garde par défaut du CMS.)
        Auth::guard('operator')->login($this->operator);
        $this->get('/console/orders')->assertStatus(301);
        $this->post('/console/connexion', ['email' => 'ops@test.local', 'password' => 'secret-password-1'])->assertNotFound();
        $this->post('/console/deconnexion')->assertNotFound();
        $this->put('/console/pricing/settings', ['multiplier' => '2'])->assertNotFound();

        // Le reste du domaine principal ne change pas.
        $this->get($this->main('/compte/connexion'))->assertOk();
        $this->get($this->main('/admin'))->assertRedirect(route('login'));
    }

    public function test_console_subdomain_serves_only_the_console(): void
    {
        $this->get($this->console('/admin'))->assertNotFound();
        $this->get($this->console('/compte/connexion'))->assertNotFound();
        $this->get($this->console('/une-page-publique'))->assertNotFound();
        $this->get($this->console('/console/customers'))->assertNotFound();
    }

    public function test_console_keeps_its_own_session_cookie(): void
    {
        // Même avec SESSION_DOMAIN réglé par erreur sur tout le domaine, la console a son cookie à elle.
        config(['session.domain' => '.geniuspress.test']);
        $name = config('session.cookie');

        $response = $this->get(route('console.login'))->assertOk();
        $cookie = collect($response->headers->getCookies())->firstWhere(fn ($c) => $c->getName() === $name.'_console');
        $this->assertNotNull($cookie, 'Cookie de session de la console.');
        $this->assertNull($cookie->getDomain(), 'Cookie limité au sous-domaine de la console.');
        $this->assertNull(collect($response->headers->getCookies())->firstWhere(fn ($c) => $c->getName() === $name));

        // Réglages rétablis après la requête : le domaine principal garde son cookie habituel.
        $this->assertSame($name, config('session.cookie'));
        $this->assertSame('.geniuspress.test', config('session.domain'));
        $main = $this->get($this->main('/compte/connexion'))->assertOk();
        $this->assertNotNull(collect($main->headers->getCookies())->firstWhere(fn ($c) => $c->getName() === $name));
        $this->assertNull(collect($main->headers->getCookies())->firstWhere(fn ($c) => $c->getName() === $name.'_console'));
    }

    public function test_console_subdomain_is_never_taken_for_a_hosted_site(): void
    {
        $root = $this->sandbox.DIRECTORY_SEPARATOR.'hosting';
        config(['hosting.enabled' => true, 'hosting.path' => $root, 'hosting.domain' => 'geniuspress.test']);

        // Pas de « Site introuvable » sur le sous-domaine de la console, alors qu'il finit par le domaine des sites.
        $this->get(route('console.login'))->assertOk()->assertSee('Console GeniusPress');
        $this->get('http://inconnu.geniuspress.test/')->assertNotFound()->assertSee('Site introuvable');

        // Même avec une entrée dans l'index des adresses, le démarrage ne choisit pas de site pour la console.
        File::ensureDirectoryExists($root.'/sites/cooperative');
        File::ensureDirectoryExists($root.'/hosts');
        file_put_contents($root.'/sites/cooperative/.env', "APP_KEY=x\n");
        file_put_contents($root.'/hosts/'.self::DOMAIN, 'cooperative');
        $this->assertNull(HostedBootstrap::resolve($root, false, 'Console.Geniuspress.test:443'));

        // Un client ne peut pas rattacher l'adresse de la console à son site.
        $site = new Site(['slug' => 'cooperative', 'host' => 'cooperative.geniuspress.test', 'status' => Site::STATUS_ACTIVE]);
        try {
            app(LocalSiteProvisioner::class)->addHost($site, 'console.geniuspress.test');
            $this->fail('Adresse de la console acceptée.');
        } catch (HostingException $e) {
            $this->assertStringContainsString('réservée', $e->getMessage());
        }
    }

    public function test_console_domain_setting_is_normalized(): void
    {
        config(['geniuspress.platform.console_domain' => 'https://Console.GeniusPress.test/']);
        $this->assertSame(self::DOMAIN, ConsoleHost::domain());
        config(['geniuspress.platform.console_domain' => '']);
        $this->assertNull(ConsoleHost::domain());
    }

    /** Adresse sur le sous-domaine de la console (schéma et port de APP_URL, comme route()). */
    private function console(string $path): string
    {
        $url = parse_url((string) config('app.url'));

        return ($url['scheme'] ?? 'http').'://'.self::DOMAIN.(isset($url['port']) ? ':'.$url['port'] : '').$path;
    }

    /** Adresse absolue sur le domaine principal (une adresse relative reprendrait le dernier hôte visité). */
    private function main(string $path): string
    {
        return rtrim((string) config('app.url'), '/').$path;
    }

    private static function setServerEnv(string $key, ?string $value): void
    {
        if ($value === null) {
            putenv($key);
            unset($_ENV[$key], $_SERVER[$key]);

            return;
        }
        putenv($key.'='.$value);
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }
}
