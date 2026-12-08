<?php

namespace Tests\Feature\Platform;

use App\Backup\Backups;
use App\Builder\RenderContext;
use App\Builder\WidgetRegistry;
use App\Hosting\CurrentSite;
use App\Hosting\Manifest;
use App\Hosting\Site;
use App\Hosting\SiteCommandRunner;
use App\Models\Setting;
use App\Platform\Availability;
use App\Platform\Checkout;
use App\Platform\Domains\DnsLookup;
use App\Platform\Models\ExternalDomain;
use App\Platform\Models\Operator;
use App\Platform\Models\Order;
use App\Platform\Models\Plan;
use App\Platform\Models\Service;
use App\Platform\Models\TldPrice;
use App\Platform\PlatformException;
use App\Platform\Website\OffersWidget;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/** Rien n'est affiché ni vendu qui ne puisse être livré. Fournisseurs simulés (Http::fake). */
class AvailabilityTest extends PlatformTestCase
{
    private float $balance = 0;

    private array $packages = ['gp_web5'];

    private int $accounts = 1;

    private bool $whmDown = false;

    protected function setUp(): void
    {
        parent::setUp();
        // Comme en production : aucun prestataire simulé. Identifiants inventés.
        config(['geniuspress.platform.sandbox' => false, 'hosting.enabled' => true]);
        Setting::write([
            'platform_lws_login' => '123456', 'platform_lws_key' => Crypt::encryptString('cle-de-test'), 'platform_lws_test' => false,
            'platform_whm_host' => 'serveur.exemple.test', 'platform_whm_port' => 2087, 'platform_whm_user' => 'revendeur', 'platform_whm_token' => Crypt::encryptString('JETONDETEST1234'),
        ]);
        Http::fake(function (Request $request) {
            $path = (string) parse_url($request->url(), PHP_URL_PATH);
            if (str_contains($request->url(), 'monerails.test')) {
                return Http::response('', 500); // liste d'opérateurs muette : liste de repli
            }
            if (! str_contains($request->url(), 'serveur.exemple.test')) {
                return Http::response(['code' => 200, 'info' => '', 'data' => str_ends_with($path, '/credit') ? $this->balance : []]);
            }
            if ($this->whmDown) {
                return Http::response('', 500);
            }

            return Http::response(['metadata' => ['result' => 1, 'reason' => 'OK'], 'data' => match (basename($path)) {
                'listpkgs' => ['pkg' => array_map(fn ($n) => ['name' => $n], $this->packages)],
                'acctcounts' => ['reseller' => ['limit' => '10', 'active' => $this->accounts, 'suspended' => 0]],
                default => [],
            }]);
        });
    }

    private function offers(): array
    {
        $base = ['kind' => 'web_hosting', 'currency' => 'USD', 'period' => 'year', 'active' => true, 'needs_domain' => true];

        return [
            Plan::create($base + ['slug' => 'web-essentiel', 'name' => ['fr' => 'Web Essentiel'], 'price' => 6300, 'provider' => 'lws', 'provider_ref' => 'LWS Perso', 'cost' => 4788, 'cost_currency' => 'EUR']),
            Plan::create($base + ['slug' => 'web-start-5', 'name' => ['fr' => 'Web Start'], 'price' => 4000, 'provider' => 'whm', 'provider_ref' => 'gp_web5', 'cost' => 2399, 'cost_currency' => 'EUR']),
        ];
    }

    private function showcase(): string
    {
        return app(WidgetRegistry::class)->get(OffersWidget::TYPE)->render(['kinds' => 'web_hosting,mail'], 'w1', new RenderContext);
    }

    public function test_offers_that_cannot_be_delivered_are_neither_shown_nor_sold(): void
    {
        [$lws, $whm] = $this->offers();
        $customer = $this->customer();

        // Jamais vérifiées : rien n'est promis.
        $this->assertStringNotContainsString('Web ', strip_tags($this->showcase()));

        // Solde vide chez le fournisseur : seule l'offre du serveur cPanel reste.
        $this->artisan('geniuspress:availability')->assertSuccessful();
        $this->assertStringContainsString('Web Start', $this->showcase());
        $this->assertStringNotContainsString('Web Essentiel', $this->showcase());
        $this->actingAs($customer, 'customer')->get(route('platform.customer.plans'))->assertOk()->assertSee('Web Start')->assertDontSee('Web Essentiel');
        $this->post(route('platform.customer.plans.buy', $lws), ['domain' => 'monasso.org'])->assertSessionHasErrors('plan');
        $this->post(route('platform.customer.plans.buy', $whm), ['domain' => 'monasso.org'])->assertSessionHasNoErrors();
        $this->assertSame(1, Order::count());

        // Solde rechargé (taxes comprises) : l'offre revient dès la vérification suivante.
        $this->balance = 50;
        app(Availability::class)->refresh();
        $this->assertStringNotContainsString('Web Essentiel', $this->showcase(), '47,88 € hors taxes ne tiennent pas dans 50 €.');
        $this->balance = 60;
        app(Availability::class)->refresh();
        $this->assertStringContainsString('Web Essentiel', $this->showcase());

        // État trop ancien : il ne prouve plus rien.
        $this->travel(25)->hours();
        $this->assertStringNotContainsString('Web Essentiel', $this->showcase());
    }

    public function test_payment_is_refused_when_the_server_filled_up_meanwhile_but_renewals_go_through(): void
    {
        [, $whm] = $this->offers();
        $customer = $this->customer();
        $availability = app(Availability::class);
        $order = app(Checkout::class)->forPlan($customer, $whm, ['domain' => 'monasso.org']);
        $availability->assertPayable($order);

        $this->accounts = 10;
        $this->assertRefused(fn () => $availability->assertPayable($order));
        $this->assertStringContainsString('10', (string) $availability->reason($whm));
        $this->accounts = 1;
        $this->packages = [];
        $this->assertRefused(fn () => $availability->assertPayable($order));
        $this->packages = ['gp_web5'];
        $this->whmDown = true;
        $this->assertRefused(fn () => $availability->assertPayable($order));

        // Service déjà livré : toujours renouvelable.
        Service::create(['customer_id' => $customer->id, 'plan_id' => $whm->id, 'kind' => 'web_hosting', 'provider' => 'whm', 'domain' => 'monasso.org', 'status' => 'active']);
        $availability->assertPayable($order);
    }

    private function assertRefused(callable $action): void
    {
        try {
            $action();
        } catch (PlatformException $e) {
            $this->assertStringContainsString('pas livrable', $e->getMessage());

            return;
        }
        $this->fail('Vente acceptée alors que la livraison est impossible.');
    }

    public function test_console_explains_why_an_offer_is_hidden(): void
    {
        $this->offers();
        $this->actingAs(Operator::create(['name' => 'Exploitant', 'email' => 'ops@test.local', 'password' => 'secret-password-1']), 'operator');
        $this->post(route('console.plans.availability'))->assertSessionHas('status');
        $this->get(route('console.plans.index'))->assertOk()->assertSee('Masquée')->assertSee('Solde prépayé insuffisant');
        $this->assertArrayNotHasKey('platform_supply', Setting::publicValues());
    }

    public function test_domain_prices_stay_hidden_while_sales_are_closed(): void
    {
        TldPrice::create(['tld' => 'org', 'register_price' => 1500, 'renew_price' => 1500, 'currency' => 'USD', 'active' => true]);
        $render = fn () => app(WidgetRegistry::class)->get(OffersWidget::TYPE)->render(['part' => 'domains'], 'w1', new RenderContext);
        $this->assertSame('', $render(), 'Registraire simulé : aucun domaine réel ne serait livré.');
        $this->assertFalse(Availability::facts()['domains']);

        Setting::write(['platform_domain_registrar' => 'lws']);
        $this->assertStringContainsString('.org', $render());
        $this->assertTrue(Availability::facts()['domains']);
    }

    public function test_site_offers_show_their_real_limits(): void
    {
        $this->plan(['features' => ['pages' => 15, 'posts' => 50, 'media_mb' => 500]]);
        $html = app(WidgetRegistry::class)->get(OffersWidget::TYPE)->render(['kinds' => 'hosting'], 'w1', new RenderContext);
        $this->assertStringContainsString('15 pages · 50 articles · 500 Mo de médias', $html);
    }

    public function test_customer_connects_a_domain_bought_elsewhere_after_proving_ownership(): void
    {
        config(['hosting.path' => $this->sandbox.DIRECTORY_SEPARATOR.'hosting', 'hosting.domain' => 'plateforme.test', 'geniuspress.platform.server_ip' => '203.0.113.7']);
        $dns = new class extends DnsLookup
        {
            public array $a = [];

            public array $txt = [];

            public function a(string $name): array
            {
                return $this->a[$name] ?? [];
            }

            public function txt(string $name): array
            {
                return $this->txt[$name] ?? [];
            }
        };
        $this->app->instance(DnsLookup::class, $dns);
        $hosts = config('hosting.path').DIRECTORY_SEPARATOR.'hosts'.DIRECTORY_SEPARATOR;
        $customer = $this->customer();
        $other = $this->customer();
        foreach (['cooperative' => $customer, 'voisin' => $other] as $slug => $owner) {
            Site::create(['slug' => $slug, 'name' => ucfirst($slug), 'account_id' => 'customer:'.$owner->id, 'kind' => 'trial', 'status' => Site::STATUS_ACTIVE, 'host' => $slug.'.plateforme.test']);
        }

        $this->actingAs($customer, 'customer');
        foreach (['monasso', 'plateforme.test', 'voisin.plateforme.test', 'a b.org'] as $bad) {
            $this->post(route('platform.customer.domains.external.store'), ['external_domain' => $bad])->assertSessionHasErrors('external_domain');
        }
        $this->post(route('platform.customer.domains.external.store'), ['external_domain' => 'https://www.MonAsso.org/'])->assertSessionHasNoErrors();
        $this->post(route('platform.customer.domains.external.store'), ['external_domain' => 'monasso.org'])->assertSessionHasErrors('external_domain');
        $external = ExternalDomain::sole();
        $this->assertSame('monasso.org', $external->name);
        $this->get(route('platform.customer.domains'))->assertOk()->assertSee('203.0.113.7')->assertSee($external->proof())->assertDontSee('Vérifier la disponibilité');

        // Le domaine mène au serveur, mais rien ne prouve encore qu'il est à ce client.
        $connect = fn ($domain, $site) => $this->post(route('platform.customer.domains.external.connect', $domain), ['site' => $site]);
        $dns->a['monasso.org'] = ['203.0.113.7'];
        $connect($external, 'cooperative')->assertSessionHasErrors('external_domain');
        $dns->txt['_geniuspress.monasso.org'] = [$external->proof()];
        $dns->a['monasso.org'] = ['198.51.100.1'];
        $connect($external, 'cooperative')->assertSessionHasErrors('external_domain');
        $this->assertFileDoesNotExist($hosts.'monasso.org');

        $dns->a['monasso.org'] = ['203.0.113.7'];
        $connect($external, 'voisin')->assertSessionHasErrors('site');
        $connect($external, 'cooperative')->assertSessionHas('status');
        $this->assertSame('cooperative', file_get_contents($hosts.'monasso.org'));
        $this->assertSame('cooperative', file_get_contents($hosts.'www.monasso.org'));

        // Un autre client n'a ni accès à ce domaine, ni la même preuve.
        $this->actingAs($other, 'customer');
        $connect($external, 'voisin')->assertNotFound();
        $this->post(route('platform.customer.domains.external.store'), ['external_domain' => 'monasso.org'])->assertSessionHasNoErrors();
        $connect(ExternalDomain::query()->where('customer_id', $other->id)->sole(), 'voisin')->assertSessionHasErrors('external_domain');
        $this->delete(route('platform.customer.domains.external.destroy', $external))->assertNotFound();

        $this->actingAs($customer, 'customer')->delete(route('platform.customer.domains.external.destroy', $external))->assertSessionHas('status');
        $this->assertFileDoesNotExist($hosts.'monasso.org');
        $this->assertFileDoesNotExist($hosts.'www.monasso.org');
    }

    public function test_hosted_sites_are_backed_up_every_day_by_default(): void
    {
        $this->assertSame('off', Backups::frequency(), 'Installation ordinaire : au choix de son administrateur.');
        $this->app->instance(CurrentSite::class, new CurrentSite(new Manifest([])));
        $this->assertSame('daily', Backups::frequency());
        Setting::write(['backup_frequency' => 'weekly']);
        $this->assertSame('weekly', Backups::frequency(), 'Le réglage du site l’emporte.');

        // La plateforme passe sur chaque site en ligne, même sans visiteur ; un échec n'arrête pas les autres.
        $runner = new class extends SiteCommandRunner
        {
            public array $runs = [];

            public function run(string $slug, array $arguments, int $timeout = 600): string
            {
                $this->runs[] = [$slug, implode(' ', $arguments)];

                return $slug === 'un' ? throw new \RuntimeException('disque plein') : '';
            }
        };
        $this->app->instance(SiteCommandRunner::class, $runner);
        foreach (['un' => Site::STATUS_ACTIVE, 'deux' => Site::STATUS_ACTIVE, 'trois' => Site::STATUS_DELETED] as $slug => $status) {
            Site::create(['slug' => $slug, 'name' => $slug, 'account_id' => 'customer:1', 'kind' => 'trial', 'status' => $status, 'host' => $slug.'.plateforme.test']);
        }
        $this->artisan('geniuspress:trial', ['action' => 'backup'])->assertFailed();
        $this->assertSame([['un', 'geniuspress:backup --auto'], ['deux', 'geniuspress:backup --auto']], $runner->runs);
    }

    /** La vitrine n'annonce que ce qui est ouvert : ici, ni carte, ni domaines, ni mises à jour signées. */
    public function test_showcase_announces_only_what_is_open(): void
    {
        config(['geniuspress.updates.public_key' => $this->sandbox.'/absente.txt']);
        $pages = fn () => collect((require base_path('website/site.php'))['pages']);
        $text = fn ($page) => strip_tags(json_encode($page, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $this->openSales();
        $closed = $pages();
        $hosting = $text($closed->firstWhere('slug', 'hebergement'));
        $this->assertStringContainsString('La carte bancaire n’est pas encore acceptée', $hosting);
        $this->assertStringContainsString('Nous ne vendons pas encore de noms de domaine', $hosting);
        $this->assertStringNotContainsString('#domaine', $hosting);
        $this->assertNull($closed->firstWhere('slug', 'documentation/mises-a-jour'));
        $this->assertStringNotContainsString('mises-a-jour.md', json_encode($closed->firstWhere('slug', 'documentation/installation'), JSON_UNESCAPED_SLASHES));
        $this->assertCount(2, $closed->where('slug', 'contact'), 'Une page pour écrire à l’équipe, par langue.');

        TldPrice::create(['tld' => 'org', 'register_price' => 1500, 'renew_price' => 1500, 'currency' => 'USD', 'active' => true]);
        Setting::write(['platform_domain_registrar' => 'lws']);
        $this->assertStringContainsString('#domaine', $text($pages()->firstWhere('slug', 'hebergement')));
    }

    /** Paiement réel possible (clé et adresse inventées, réponses simulées). */
    private function openSales(): void
    {
        config(['geniuspress.platform.payment_gateway' => 'monerails', 'geniuspress.platform.monerails.base_url' => 'https://monerails.test/v1', 'geniuspress.platform.monerails.key' => 'cle-inventee']);
        $this->mock(\App\Platform\Suppliers\SupplierPricing::class, fn ($m) => $m->shouldReceive('convert')->andReturn(1000));
    }

    /** Ventes en pause : la vitrine le dit, ne décrit aucune offre fermée et mène à l'essai gratuit. */
    public function test_showcase_says_when_sales_are_paused(): void
    {
        $pages = fn () => collect((require base_path('website/site.php'))['pages']);
        $text = fn (string $slug) => html_entity_decode(strip_tags(json_encode($pages()->firstWhere('slug', $slug), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)));
        $site = Plan::create(['slug' => 'site-essentiel', 'kind' => 'hosting', 'name' => ['fr' => 'Site Essentiel'], 'price' => 2400, 'currency' => 'USD', 'period' => 'year', 'trial_days' => 14, 'active' => true]);
        $mail = Plan::create(['slug' => 'mail-10', 'kind' => 'mail', 'name' => ['fr' => 'Mail 10'], 'price' => 200, 'currency' => 'USD', 'period' => 'month', 'active' => true, 'provider' => 'manual']);
        $card = fn () => app(WidgetRegistry::class)->get(OffersWidget::TYPE)->render(['kinds' => 'hosting', 'button_text' => 'Choisir'], 'w1', new RenderContext);

        $this->assertFalse(Availability::facts()['sales']);
        $this->assertSame([], Availability::facts()['kinds']);
        foreach (['accueil' => 'Les offres payantes ouvrent bientôt', 'hebergement' => 'Les offres payantes ouvrent bientôt', 'home' => 'Paid plans are opening soon', 'hosting' => 'Paid plans are opening soon'] as $slug => $notice) {
            $this->assertStringContainsString($notice, $text($slug), $slug);
        }
        foreach (['hebergement', 'hosting'] as $slug) {
            foreach (['Web Start', 'Mail pro', 'mail pro', 'usiness email', 'Mobile Money', 'cPanel', '#offres-', 'tockage en ligne', 'nline storage'] as $word) {
                $this->assertStringNotContainsString($word, $text($slug), $slug);
            }
        }
        $this->assertStringContainsString('/compte/inscription', $card());
        $this->assertStringNotContainsString('/compte/offres', $card());

        // Ventes ouvertes : seules les offres en vente sont décrites (ici, pas d'hébergement web).
        $this->openSales();
        $this->assertSame(['hosting', 'mail'], Availability::facts()['kinds']);
        $open = $text('hebergement');
        $this->assertStringNotContainsString('ouvrent bientôt', $open);
        $this->assertStringContainsString('#offres-mail', $open);
        $this->assertStringContainsString('Mobile Money', $open);
        $this->assertStringNotContainsString('Web Start', $open);
        $this->assertStringNotContainsString('#offres-web_hosting', $open);
        $this->assertStringContainsString('/compte/offres#hosting', $card());
    }
}
