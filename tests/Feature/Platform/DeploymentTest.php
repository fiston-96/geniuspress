<?php

namespace Tests\Feature\Platform;

use App\Hosting\Site;
use App\Hosting\SiteCommandRunner;
use App\Models\Setting;
use App\Platform\Deploy\PublicAddress;
use App\Platform\Models\Customer;
use App\Platform\Models\Deployment;
use App\Platform\Models\License;
use App\Platform\Models\Service;
use App\Platform\Notifications\SiteDeployed;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use ZipArchive;

/**
 * « Installer mon site sur mon hébergement » : le client copie lui-même son site vers son cPanel.
 * Tout est simulé (Http::fake) : revendeur WHM, cPanel d'un autre hébergeur, installateur déposé.
 * Adresses, comptes et jetons inventés ; aucun appel réel.
 */
class DeploymentTest extends PlatformTestCase
{
    private const IP = '45.90.10.20';

    /** Réponses UAPI : « Module::fonction » → data, ou ['__error' => raison]. */
    private array $uapi = [];

    /** Appels UAPI reçus : [module::fonction, paramètres, voie (whm|token)]. */
    private array $uapiCalls = [];

    /** Réponses de l'installateur par étape : [statut HTTP, corps] ; une liste = réponses successives. */
    private array $installer = [];

    /** Appels reçus par l'installateur : [étape, clé X-GP-Key, adresse]. */
    private array $installerCalls = [];

    /** Statut HTTP renvoyé par le cPanel d'un autre hébergeur (401 = clé refusée). */
    private int $tokenStatus = 200;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        PublicAddress::$fake = self::IP;

        $package = $this->sandbox.'/geniuspress-test.zip';
        file_put_contents($package, 'paquet');
        config(['geniuspress.platform.deploy_package' => $package]);

        // Export du site : un vrai zip, sans lancer de processus.
        $this->app->instance(SiteCommandRunner::class, new class extends SiteCommandRunner
        {
            public array $runs = [];

            public function run(string $slug, array $arguments, int $timeout = 600): string
            {
                $this->runs[] = [$slug, $arguments];
                $zip = new ZipArchive;
                $zip->open($arguments[1], ZipArchive::CREATE);
                $zip->addFromString('manifest.json', '{}');
                $zip->close();

                return '';
            }
        });

        $this->uapi = [
            'DomainInfo::single_domain_data' => ['documentroot' => '/home/amani/public_html', 'ip' => self::IP],
            'LangPHP::php_get_installed_versions' => ['versions' => ['ea-php81', 'ea-php83']],
            'LangPHP::php_get_vhost_versions' => [['vhost' => 'amani.org', 'version' => 'ea-php81']],
            'Mysql::get_restrictions' => ['prefix' => 'amani_', 'max_database_name_length' => 64, 'max_username_length' => 16],
        ];

        Http::fake(function (Request $request) {
            $url = $request->url();
            $host = parse_url($url, PHP_URL_HOST);
            $data = $request->data();

            if (str_contains($url, '/json-api/uapi_cpanel')) {
                $key = $data['cpanel.module'].'::'.$data['cpanel.function'];
                $this->uapiCalls[] = [$key, $data, 'whm'];
                $answer = $this->uapi[$key] ?? [];

                return Http::response(['metadata' => ['result' => 1], 'data' => ['uapi' => isset($answer['__error'])
                    ? ['status' => 0, 'errors' => [$answer['__error']]] : ['status' => 1, 'data' => $answer]]]);
            }
            if (str_contains($url, ':2083/execute/')) {
                if ($this->tokenStatus !== 200) {
                    return Http::response('', $this->tokenStatus);
                }
                [, , $module, $function] = explode('/', (string) parse_url($url, PHP_URL_PATH));
                $key = $module.'::'.$function;
                $this->uapiCalls[] = [$key, $data, 'token'];
                $answer = $this->uapi[$key] ?? [];

                return Http::response(isset($answer['__error']) ? ['status' => 0, 'errors' => [$answer['__error']]] : ['status' => 1, 'data' => $answer]);
            }
            if (str_contains((string) parse_url($url, PHP_URL_PATH), 'gp-installer-')) {
                parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
                $step = $query['step'] ?? '';
                $this->installerCalls[] = [$step, $request->header('X-GP-Key')[0] ?? null, $url];
                $answer = $this->installer[$step] ?? null;
                if (is_array($answer) && array_is_list($answer) && is_array($answer[0] ?? null)) {
                    $answer = count($this->installer[$step]) > 1 ? array_shift($this->installer[$step]) : $answer[0];
                }
                [$status, $body] = $answer ?? [200, ['ok' => true] + match ($step) {
                    'extract' => ['backup' => 'ancien-site-2026-12-04-101500'],
                    'finish' => ['login_url' => 'https://'.$host.'/admin/nouveau-mot-de-passe/jeton?email=x'],
                    default => [],
                }];

                return Http::response($body, $status);
            }

            return Http::response('inattendu : '.$url, 599);
        });
    }

    protected function tearDown(): void
    {
        PublicAddress::$fake = null;
        parent::tearDown();
    }

    private function whm(): void
    {
        // Serveur, revendeur et jeton inventés.
        Setting::write(['platform_whm_host' => 'serveur.exemple.test', 'platform_whm_port' => 2087, 'platform_whm_user' => 'revendeur',
            'platform_whm_token' => Crypt::encryptString('JETONDETEST1234')]);
    }

    private function site(Customer $customer, string $slug = 'ecole-amani'): Site
    {
        return Site::create(['slug' => $slug, 'name' => 'École Amani', 'account_id' => 'customer:'.$customer->id, 'owner_email' => $customer->email,
            'kind' => 'paid', 'plan' => 'paid:pro', 'status' => Site::STATUS_ACTIVE]);
    }

    private function service(Customer $customer): Service
    {
        return Service::create(['customer_id' => $customer->id, 'kind' => 'web_hosting', 'provider' => 'whm', 'domain' => 'amani.org',
            'account' => 'amani', 'server_ip' => self::IP, 'status' => 'active', 'expires_at' => now()->addYear()]);
    }

    private function called(string $key): array
    {
        return array_values(array_map(fn ($c) => $c[1], array_filter($this->uapiCalls, fn ($c) => $c[0] === $key)));
    }

    /** Fait avancer l'installation comme la page de progression, jusqu'à la fin ou une erreur. */
    private function drive(Deployment $deployment, int $max = 30): array
    {
        $state = [];
        for ($i = 0; $i < $max; $i++) {
            $state = $this->postJson(route('platform.customer.deployments.advance', $deployment))->assertOk()->json();
            if ($state['status'] !== 'running') {
                break;
            }
        }

        return $state;
    }

    private function start(Customer $customer, Service $service): Deployment
    {
        $this->actingAs($customer, 'customer')->post(route('platform.customer.deployments.store'), [
            'site' => 'ecole-amani', 'target' => 'service', 'service' => $service->id, 'confirm' => '1',
        ])->assertRedirect();

        return Deployment::query()->latest('id')->firstOrFail();
    }

    public function test_the_customer_installs_a_site_on_their_own_cpanel_hosting(): void
    {
        $this->whm();
        $customer = $this->customer();
        $this->site($customer);
        $service = $this->service($customer);

        $this->actingAs($customer, 'customer')->get(route('platform.customer.deployments.create', ['site' => 'ecole-amani']))
            ->assertOk()->assertSee('École Amani')->assertSee('amani.org');

        $deployment = $this->start($customer, $service);
        $this->assertSame(['service', 'amani.org', 'running', 'prepare'], [$deployment->target, $deployment->domain, $deployment->status, $deployment->step]);
        $this->get(route('platform.customer.deployments.show', $deployment))->assertOk()->assertSee('Vérification de l’hébergement');

        $state = $this->drive($deployment);

        $this->assertSame('done', $state['status'], (string) ($state['error'] ?? ''));
        $this->assertSame('https://amani.org/admin', $state['admin_url']);
        $this->assertStringContainsString('/admin/nouveau-mot-de-passe/', (string) $state['login_url']);
        $this->assertSame('ancien-site-2026-12-04-101500', $state['backup_dir']);
        $this->assertTrue($state['dns_ok']);
        $this->assertSame(array_fill(0, 10, 'done'), array_column($state['steps'], 'state'));

        // PHP 8.3 choisi, base créée avec le préfixe du compte, installateur déposé dans le dossier du site.
        $this->assertSame('ea-php83', $this->called('LangPHP::php_set_vhost_versions')[0]['version']);
        $db = $this->called('Mysql::create_database')[0]['name'];
        $this->assertStringStartsWith('amani_gp', $db);
        $this->assertLessThanOrEqual(16, strlen($db));
        $this->assertSame($db, $this->called('Mysql::set_privileges_on_database')[0]['database']);
        $upload = $this->called('Fileman::save_file_content')[0];
        $this->assertSame('/home/amani/public_html', $upload['dir']);
        $this->assertMatchesRegularExpression('/^gp-installer-[a-z0-9]{20}\.php$/', $upload['file']);
        $this->assertStringContainsString($db, $upload['content']);
        $this->assertStringNotContainsString('JETONDETEST1234', $upload['content']);

        // L'installateur a été appelé étape par étape, avec sa clé, à l'adresse du domaine.
        $this->assertSame(['check', 'download', 'extract', 'site', 'install', 'finish'], array_column($this->installerCalls, 0));
        $this->assertNotEmpty($this->installerCalls[0][1]);
        $this->assertStringStartsWith('https://amani.org/gp-installer-', $this->installerCalls[0][2]);

        // Fin : secrets effacés, copie du site supprimée, licence propre au site, client prévenu.
        $deployment->refresh();
        $this->assertNull($deployment->db_password);
        $this->assertNull($deployment->script_key);
        $this->assertNull($deployment->download_hash);
        $this->assertDirectoryDoesNotExist(dirname(\App\Platform\Deploy\Deployer::exportPath($deployment)));
        $license = License::findOrFail($deployment->license_id);
        $this->assertSame('active', $license->status);
        $this->assertSame($customer->id, $license->customer_id);
        Notification::assertSentTo($customer, SiteDeployed::class);
    }

    public function test_an_error_is_explained_and_the_customer_retries_alone(): void
    {
        $this->whm();
        $customer = $this->customer();
        $this->site($customer);
        $deployment = $this->start($customer, $this->service($customer));
        $this->installer['check'] = [[200, ['ok' => false, 'error' => 'php', 'php' => '8.1.29']], [200, ['ok' => true]]];

        $state = $this->drive($deployment);

        $this->assertSame('failed', $state['status']);
        $this->assertSame('check', $state['step']);
        $this->assertStringContainsString('PHP 8.1.29', $state['error']);
        $this->assertSame('failed', collect($state['steps'])->firstWhere('key', 'check')['state']);
        $this->get(route('platform.customer.deployments.show', $deployment))->assertSee('Réessayer');

        // Le client règle PHP dans son cPanel, puis clique sur « Réessayer » : l'installation reprend à « check ».
        $this->post(route('platform.customer.deployments.retry', $deployment))->assertRedirect(route('platform.customer.deployments.show', $deployment));
        $this->assertSame('done', $this->drive($deployment)['status']);
        $this->assertSame(1, count($this->called('Mysql::create_database')));
    }

    public function test_an_expired_installer_is_uploaded_again_and_the_step_resumes(): void
    {
        $this->whm();
        $customer = $this->customer();
        $this->site($customer);
        $deployment = $this->start($customer, $this->service($customer));
        $this->installer['download'] = [[410, ['ok' => false, 'error' => 'expired']], [200, ['ok' => true]]];

        $state = $this->drive($deployment);

        $this->assertSame('done', $state['status'], (string) ($state['error'] ?? ''));
        $this->assertSame(['check', 'download', 'download', 'extract', 'site', 'install', 'finish'], array_column($this->installerCalls, 0));
        $uploads = $this->called('Fileman::save_file_content');
        $this->assertCount(2, $uploads);
        $this->assertSame($uploads[0]['file'], $uploads[1]['file']);
        // La clé de licence du premier dépôt est révoquée.
        $this->assertSame(1, License::query()->where('customer_id', $customer->id)->where('status', 'revoked')->count());
    }

    public function test_another_hosts_cpanel_with_an_api_key(): void
    {
        $customer = $this->customer();
        $this->site($customer);
        $form = ['site' => 'ecole-amani', 'target' => 'cpanel', 'cpanel_host' => 'cpanel.autre-hebergeur.test', 'cpanel_user' => 'amani',
            'cpanel_token' => 'ABCDEFGH12345678ABCDEFGH', 'domain' => 'amani.org', 'confirm' => '1'];
        $this->uapi['LangPHP::php_get_installed_versions'] = ['__error' => 'Fonction indisponible'];

        // Clé refusée : l'erreur s'affiche sur le formulaire, rien n'est créé.
        $this->tokenStatus = 401;
        $this->actingAs($customer, 'customer')->post(route('platform.customer.deployments.store'), $form)->assertSessionHasErrors('cpanel_token');
        $this->assertSame(0, Deployment::count());

        $this->tokenStatus = 200;
        $this->post(route('platform.customer.deployments.store'), $form)->assertRedirect();
        $deployment = Deployment::query()->firstOrFail();
        $this->assertSame('ABCDEFGH12345678ABCDEFGH', $deployment->cpanel_token);
        $this->assertNotSame('ABCDEFGH12345678ABCDEFGH', $deployment->getRawOriginal('cpanel_token'));

        $this->assertSame('done', $this->drive($deployment)['status']);
        $this->assertNotEmpty($this->called('Fileman::save_file_content'));
        $this->assertSame([], array_filter($this->uapiCalls, fn ($c) => $c[2] === 'whm'));
        $this->assertNull($deployment->fresh()->cpanel_token);
    }

    public function test_private_addresses_are_refused(): void
    {
        PublicAddress::$fake = '127.0.0.1';
        $customer = $this->customer();
        $this->site($customer);

        $this->actingAs($customer, 'customer')->post(route('platform.customer.deployments.store'), [
            'site' => 'ecole-amani', 'target' => 'cpanel', 'cpanel_host' => 'interne.test', 'cpanel_user' => 'amani',
            'cpanel_token' => 'ABCDEFGH12345678ABCDEFGH', 'domain' => 'amani.org', 'confirm' => '1',
        ])->assertSessionHasErrors('cpanel_token');
        $this->assertSame([], $this->uapiCalls);
    }

    public function test_validation_and_ownership(): void
    {
        $this->whm();
        $customer = $this->customer();
        $other = $this->customer();
        $this->site($other, 'site-autre');
        $this->site($customer);
        $service = $this->service($customer);

        // Le site d'un autre compte, ou sans confirmation : refusé.
        $this->actingAs($customer, 'customer')->post(route('platform.customer.deployments.store'), ['site' => 'site-autre', 'target' => 'service', 'service' => $service->id, 'confirm' => '1'])
            ->assertSessionHasErrors('site');
        $this->post(route('platform.customer.deployments.store'), ['site' => 'ecole-amani', 'target' => 'service', 'service' => $service->id])
            ->assertSessionHasErrors('confirm');

        $deployment = $this->start($customer, $service);
        // Une seconde demande vers le même domaine reprend l'installation en cours.
        $this->post(route('platform.customer.deployments.store'), ['site' => 'ecole-amani', 'target' => 'service', 'service' => $service->id, 'confirm' => '1'])
            ->assertRedirect(route('platform.customer.deployments.show', $deployment));
        $this->assertSame(1, Deployment::count());

        $this->actingAs($other, 'customer')->get(route('platform.customer.deployments.show', $deployment))->assertNotFound();
        $this->postJson(route('platform.customer.deployments.advance', $deployment))->assertNotFound();
        $this->post(route('platform.customer.deployments.retry', $deployment))->assertNotFound();
    }

    public function test_download_links_need_the_token_and_expire(): void
    {
        $this->whm();
        $customer = $this->customer();
        $this->site($customer);
        $deployment = $this->start($customer, $this->service($customer));
        foreach (range(1, 4) as $_) {
            $this->postJson(route('platform.customer.deployments.advance', $deployment));
        }
        $deployment->refresh();
        $this->assertSame('check', $deployment->step);

        $content = $this->called('Fileman::save_file_content')[0]['content'];
        preg_match("#'package_url' => '([^']+)'#", $content, $package);
        preg_match("#'site_url' => '([^']+)'#", $content, $site);
        $path = fn (string $url) => parse_url($url, PHP_URL_PATH).'?'.parse_url($url, PHP_URL_QUERY);

        $this->get($path($package[1]))->assertOk()->assertHeader('Content-Type', 'application/zip');
        $this->get($path($site[1]))->assertOk();
        $this->get(route('platform.deployments.file', [$deployment, 'paquet']).'?t=mauvais')->assertNotFound();

        $this->travel(5)->hours();
        $this->get($path($package[1]))->assertNotFound();
    }
}
