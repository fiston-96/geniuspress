<?php

namespace Tests\Feature;

use App\Builder\Renderer;
use App\Commerce\Commerce;
use App\Commerce\Models\Category;
use App\Commerce\Models\Order;
use App\Commerce\Models\Product;
use App\Commerce\Models\Unit;
use App\Commerce\Online\Storefront;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use App\Templates\DemoShop;
use App\Transfer\ShopImporter;
use App\Transfer\SiteImporter;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Modèles de boutiques en ligne : démonstration (produits, panier, commande) et installation des produits. */
class DemoShopTest extends TestCase
{
    use RefreshDatabase;

    private const MODE = 'boutique-mode-saison';

    private const GROCERY = 'boutique-epicerie-marche';

    private User $admin;

    private static ?string $built = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@test.local', 'password' => 'secret-password-1', 'role' => 'admin']);
        if (self::$built === null) {
            config(['geniuspress.catalog.photos_path' => $this->sandbox.'/sans-photos']);
            self::$built = sys_get_temp_dir().'/gp-catalog-shop-'.getmypid();
            foreach ([self::MODE, self::GROCERY] as $id) {
                $this->artisan('geniuspress:templates', ['--output' => self::$built, '--only' => $id])->assertSuccessful();
            }
        }
        config(['geniuspress.catalog.path' => self::$built, 'geniuspress.catalog.local' => true, 'geniuspress.catalog.demos' => true]);
        Setting::write(['locales' => ['fr']]);
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$built !== null) {
            (new Filesystem)->deleteDirectory(self::$built);
            self::$built = null;
        }
        parent::tearDownAfterClass();
    }

    private function install(string $template, bool $replace = true, array $locales = ['fr']): array
    {
        return app(SiteImporter::class)->import(self::$built.'/'.$template.'.zip', $this->admin, replace: $replace, withSettings: true, locales: $locales);
    }

    public function test_the_demo_shows_products_without_touching_the_site(): void
    {
        $base = '/catalogue/'.self::MODE;
        $this->get($base)->assertOk()->assertSee('Les pièces du moment')->assertSee('Manteau en laine Brume')->assertSee('289,00', false);
        $this->get($base.'/boutique')->assertOk()->assertSee('Robe longue Solène')->assertHeader('X-Robots-Tag', 'noindex');
        $this->get($base.'/boutique?q=foulard')->assertOk()->assertSee('Foulard en soie Rive')->assertDontSee('Trench Averse');
        $this->get($base.'/boutique/categorie/robes')->assertOk()->assertSee('Petite robe noire Soir')->assertDontSee('Trench Averse');
        // Prix barré du modèle, valable pour toutes ses variantes.
        $this->get($base.'/boutique/trench-averse')->assertOk()->assertSee('229,00', false)->assertSee('279,00', false)->assertSee('XS');
        $this->get($base.'/boutique/inconnu')->assertNotFound();

        $this->assertFalse(DemoShop::active());
        $this->assertNull((new Product)->getConnectionName());
        $this->assertFalse(Storefront::open());
        $this->assertSame(0, Product::count());
    }

    public function test_the_demo_speaks_the_language_of_the_page_not_of_the_browser(): void
    {
        $this->get('/catalogue/'.self::MODE.'/en/shop', ['Accept-Language' => 'fr'])->assertOk()->assertSee('$149.00')->assertSee('One or two updates a month');
        $this->get('/catalogue/'.self::MODE.'/boutique', ['Accept-Language' => 'en'])->assertOk()->assertSee('Une ou deux nouvelles par mois')->assertDontSee('€149.00');
    }

    public function test_the_header_search_looks_for_products_when_the_shop_is_open(): void
    {
        $base = '/catalogue/'.self::GROCERY;
        $this->get($base)->assertOk()->assertSee('action="'.url($base.'/boutique').'"', false)->assertSee('name="q"', false);
        $this->get($base.'/boutique?q=tomates')->assertOk()->assertSee('value="tomates"', false)->assertSee('Tomates de plein champ')->assertDontSee('Bananes');

        // Boutique fermée : la même recherche porte sur les articles du site.
        $html = app(Renderer::class)->render(['version' => 2, 'elements' => [['id' => 'c1', 'type' => 'container', 'settings' => [], 'children' => [['id' => 'w1', 'type' => 'search-form', 'settings' => ['scope' => 'shop']]]]]])['html'];
        $this->assertStringContainsString('name="s"', $html);
        $this->assertStringNotContainsString('name="q"', $html);
    }

    public function test_the_footer_leads_to_every_link_of_the_pack_with_its_own_hours(): void
    {
        $html = $this->get('/catalogue/'.self::GROCERY)->assertOk()->getContent();
        $footer = substr($html, (int) strrpos($html, '<footer'));
        foreach (['/professionnels', '/le-magasin', '/contact', '/boutique/categorie/cremerie-et-oeufs'] as $path) {
            $this->assertStringContainsString('/catalogue/'.self::GROCERY.$path.'"', $footer);
        }
        $this->assertStringContainsString('8 h 30 – 13 h', $footer);
    }

    public function test_the_demo_cart_is_separate_and_no_order_can_be_placed(): void
    {
        $base = '/catalogue/'.self::MODE;
        $url = route('catalog.cart', self::MODE);
        $bag = 4; // « Sac Arche en cuir », quatrième produit du pack
        $this->postJson($url, ['action' => 'add', 'product' => $bag, 'quantity' => 2, 'locale' => 'fr'])->assertOk()->assertJson(['count' => 2, 'error' => false])->assertJsonFragment(['cart' => url($base.'/panier')]);
        $this->get($base.'/panier')->assertOk()->assertSee('Sac Arche en cuir')->assertSee('378,00', false);
        $this->get('/catalogue/'.self::GROCERY.'/panier')->assertOk()->assertSee('Votre panier est vide');
        $this->get($base.'/commande')->assertOk()->assertSee('aucune commande n’est envoyée')->assertSee('Livraison express');
        $this->postJson($url, ['action' => 'set', 'product' => $bag, 'quantity' => 1, 'locale' => 'fr'])->assertJson(['count' => 1]);
        $this->postJson($url, ['action' => 'remove', 'product' => $bag, 'locale' => 'fr'])->assertJson(['count' => 0]);
        $this->postJson($url, ['action' => 'add', 'product' => 999, 'locale' => 'en'])->assertStatus(422)->assertJson(['message' => 'This product is no longer for sale.']);

        $this->post(route('shop.checkout'), ['name' => 'X'])->assertNotFound();
        $this->assertSame(0, Order::count());
    }

    public function test_installing_a_shop_template_creates_its_products_and_opens_the_shop(): void
    {
        $report = $this->install(self::MODE);
        $this->assertSame(12, $report['products']);
        $this->assertSame([], $report['warnings']);
        $this->assertTrue(Commerce::enabled());
        $this->assertTrue(Storefront::open());
        $this->assertTrue(Commerce::feature('variants'));
        $this->assertSame('EUR', Commerce::currency());
        $this->assertSame(4, Category::count());

        $coat = Product::where('slug', 'manteau-en-laine-brume')->firstOrFail();
        $this->assertTrue($coat->isModel());
        $this->assertSame(5, $coat->variants()->count());
        $this->assertNotNull($coat->media_id);

        // Les widgets de l'accueil désignent les produits créés.
        $home = Page::where('is_home', true)->where('locale', 'fr')->firstOrFail();
        $html = app(Renderer::class)->render($home->content, $home->id)['html'];
        $this->assertStringContainsString('Manteau en laine Brume', $html);
        $this->get('/boutique')->assertOk()->assertSee('Trench Averse');
        $this->get('/boutique/categorie/robes')->assertOk()->assertSee('Robe longue Solène');
    }

    public function test_links_and_widgets_follow_products_whose_number_or_address_changed(): void
    {
        $map = ['products' => [1 => 41], 'categories' => [2 => 9], 'slugs' => ['categories' => ['dresses' => 'robes'], 'products' => ['silk-scarf' => 'foulard']], 'fallback' => null];
        $out = ShopImporter::remap([
            ['type' => 'product-grid', 'settings' => ['source' => 'selected', 'products' => [['id' => 1], ['id' => 7]]]],
            ['type' => 'product-grid', 'settings' => ['source' => 'category', 'category' => 5]],
            ['type' => 'button', 'settings' => ['url' => '/en/shop/category/dresses']],
            ['type' => 'button', 'settings' => ['url' => '/shop/silk-scarf']],
            ['type' => 'button', 'settings' => ['url' => '/shop/unknown']],
            ['type' => 'button', 'settings' => ['url' => '/contact']],
        ], $map);
        $this->assertSame([['id' => 41]], $out[0]['settings']['products']);
        $this->assertSame(['source' => 'latest'], $out[1]['settings']);
        $this->assertSame(['/en/shop/category/robes', '/shop/foulard', '/shop', '/contact'], array_map(fn ($b) => $b['settings']['url'], array_slice($out, 2)));
    }

    public function test_the_merchants_own_products_are_never_replaced(): void
    {
        Commerce::enable();
        $mine = Product::create(['name' => 'Mon produit', 'slug' => 'mon-produit', 'unit_id' => Unit::query()->value('id'), 'sale_price' => 10, 'is_active' => true, 'online' => true]);
        Setting::write(['shop_currency' => 'CDF']);
        $report = $this->install(self::MODE);
        $this->assertSame(0, $report['products']);
        $this->assertCount(1, $report['warnings']);
        $this->assertSame([$mine->id], Product::pluck('id')->all());
        $this->assertSame('CDF', Commerce::currency());
    }

    public function test_another_shop_template_replaces_untouched_demo_products(): void
    {
        $this->install(self::MODE);
        $report = $this->install(self::GROCERY);
        $this->assertSame(16, $report['products']);
        $this->assertSame(16, Product::whereNull('parent_id')->count());
        $this->assertSame(0, Product::withTrashed()->where('slug', 'trench-averse')->count());
        $this->assertSame(4, Category::count());

        // Un produit repris par le marchand : sa boutique n'est plus une démonstration.
        $this->travel(5)->minutes();
        Product::where('slug', 'miel-de-fleurs')->firstOrFail()->update(['name' => 'Miel de ma ruche']);
        $again = $this->install(self::MODE);
        $this->assertSame(0, $again['products']);
        $this->assertTrue(Product::where('name', 'Miel de ma ruche')->exists());
    }

    public function test_demo_products_are_removed_from_the_product_list_except_those_taken_over(): void
    {
        $this->install(self::MODE);
        $this->travel(5)->minutes();
        Product::where('slug', 'sac-arche-en-cuir')->firstOrFail()->update(['sale_price' => 150]);
        $this->actingAs($this->admin)->get('/admin/boutique/produits')->assertOk()->assertSee('11 produits viennent du modèle de site');
        $this->delete('/admin/boutique/produits/demonstration')->assertRedirect('/admin/boutique/produits');
        $this->assertSame(['Sac Arche en cuir'], Product::withTrashed()->pluck('name')->all());
        $this->assertSame(['Accessoires'], Category::pluck('name')->all());
        $this->get('/admin/boutique/produits')->assertOk()->assertDontSee('viennent du modèle de site');

        $cashier = User::create(['name' => 'C', 'email' => 'c@test.local', 'password' => 'secret-password-1', 'role' => 'editor', 'shop_role' => 'cashier']);
        $this->actingAs($cashier)->delete('/admin/boutique/produits/demonstration')->assertForbidden();
    }

    public function test_installing_from_the_catalogue_page_announces_the_demo_products(): void
    {
        $this->actingAs($this->admin)->post('/admin/templates/'.self::MODE.'/install', ['locales' => ['fr'], 'mode' => 'replace', 'design' => 1])
            ->assertRedirect()->assertSessionHas('status', fn ($m) => str_contains($m, '12 produits de démonstration'));
    }

    public function test_a_countdown_can_start_again_every_week(): void
    {
        $this->travelTo('2026-12-07 10:00:00');
        $render = fn (array $s) => app(Renderer::class)->render(['version' => 2, 'elements' => [['id' => 'c1', 'type' => 'container', 'settings' => [], 'children' => [['id' => 'w1', 'type' => 'countdown', 'settings' => $s]]]]])['html'];
        $this->assertStringContainsString('data-gp-countdown="2026-12-13T20:00:00', $render(['date' => '2026-01-04T20:00', 'repeat' => 'weekly']));
        $this->assertStringContainsString('data-gp-countdown="2026-01-04T20:00:00', $render(['date' => '2026-01-04T20:00']));
        $this->assertStringContainsString('data-gp-countdown="2027-01-04T20:00:00', $render(['date' => '2027-01-04T20:00', 'repeat' => 'daily']));
    }

    public function test_cart_forms_are_sent_to_their_address_attribute(): void
    {
        // Ces formulaires ont un champ « action », qui masque form.action : le script doit lire l'attribut.
        $js = file_get_contents(resource_path('js/site.js'));
        $this->assertStringContainsString("fetch(form.getAttribute('action')", $js);
        $this->assertDoesNotMatchRegularExpression('/fetch\(form\.action/', $js);
    }
}
