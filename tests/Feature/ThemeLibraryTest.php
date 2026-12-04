<?php

namespace Tests\Feature;

use App\Builder\ContentSanitizer;
use App\Models\Layout;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use App\Support\TrustedCertificates;
use App\Templates\ResponsiveRules;
use App\Templates\ThemeLibrary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Modèles de thème prêts à l'emploi (en-têtes, pieds de page, articles, blog, recherche, 404). */
class ThemeLibraryTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Setting::write(['site_name' => 'Solidarité Nord', 'locales' => ['fr']]);
        $this->admin = User::create(['name' => 'Awa', 'email' => 'admin@ong.test', 'password' => 'secret-password-1', 'role' => 'admin']);
    }

    public function test_every_template_passes_the_sanitizer_without_loss(): void
    {
        $sanitizer = app(ContentSanitizer::class);
        foreach (['fr', 'en'] as $lang) {
            $items = ThemeLibrary::all($lang);
            $ids = array_column($items, 'id');
            $this->assertSame($ids, array_values(array_unique($ids)), 'Identifiants uniques.');
            foreach (ThemeLibrary::TYPES as $type) {
                $this->assertNotEmpty(array_filter($items, fn ($i) => $i['type'] === $type), "Au moins un modèle « {$type} ».");
            }
            foreach ($items as $item) {
                $this->assertMatchesRegularExpression('/^[a-z0-9-]{2,60}$/', $item['id']);
                $this->assertContains($item['type'], Layout::TYPES);
                $this->assertSame($this->sorted($item['content']), $this->sorted($sanitizer->sanitize($item['content'])), "{$lang} {$item['id']} : aucun réglage perdu.");
            }
        }
    }

    public function test_every_template_follows_the_responsive_rules_and_has_its_own_ids(): void
    {
        foreach (['fr', 'en'] as $lang) {
            $seen = [];
            foreach (ThemeLibrary::all($lang) as $item) {
                $this->assertSame([], ResponsiveRules::problems($item['content']['elements'], "{$lang} {$item['id']}"));
                // Identifiants propres à chaque modèle : un en-tête et un pied de page de la bibliothèque, ou un
                // en-tête et une page faite d'un modèle de site (c000000001…), n'ont jamais le même.
                foreach ($this->nodeIds($item['content']['elements']) as $id) {
                    $this->assertArrayNotHasKey($id, $seen, "{$lang} {$item['id']} : identifiant {$id} déjà pris par ".($seen[$id] ?? ''));
                    $this->assertDoesNotMatchRegularExpression('/^[a-z]0/', $id, 'Pas les identifiants des modèles de sites.');
                    $seen[$id] = $item['id'];
                }
            }
        }
    }

    /** @return list<string> */
    private function nodeIds(array $nodes): array
    {
        $ids = [];
        foreach ($nodes as $node) {
            $ids[] = $node['id'];
            $ids = array_merge($ids, $this->nodeIds($node['children'] ?? []));
        }

        return $ids;
    }

    public function test_header_and_footer_never_share_an_element_id_with_the_page(): void
    {
        // Même identifiant dans la page, l'en-tête et le pied de page (gabarits faits ailleurs, puis réunis).
        $box = fn (string $color, string $text) => ['version' => 2, 'elements' => [[
            'id' => 'commun001', 'type' => 'container', 'settings' => ['background_color' => $color],
            'children' => [['id' => 'titre0001', 'type' => 'heading', 'settings' => ['text' => $text, 'font_size' => 30]]],
        ]]];
        Page::create(['title' => 'Accueil', 'slug' => 'accueil', 'is_home' => true, 'status' => 'published', 'locale' => 'fr', 'content' => $box('#111111', 'Page')]);
        foreach (['header' => '#222222', 'footer' => '#333333'] as $type => $color) {
            Layout::create(['type' => $type, 'name' => $type, 'status' => 'published', 'priority' => 1,
                'conditions' => [['mode' => 'include', 'target' => 'all']], 'content' => $box($color, $type)]);
        }

        $html = $this->get('/')->assertOk()->getContent();
        preg_match_all('/\sid="([^"]+)"/', $html, $m);
        $this->assertSame([], array_keys(array_filter(array_count_values($m[1]), fn ($n) => $n > 1)), 'Aucun identifiant en double.');
        foreach (['gp-commun001', 'gp-commun001-h', 'gp-commun001-f', 'gp-titre0001-h'] as $id) {
            $this->assertContains($id, $m[1]);
        }
        // Le CSS de chaque partie suit son élément : celui de l'en-tête ne touche plus la page.
        $this->assertMatchesRegularExpression('/#gp-commun001\{[^}]*#111111/i', $html);
        $this->assertMatchesRegularExpression('/#gp-commun001-h\{[^}]*#222222/i', $html);
        $this->assertMatchesRegularExpression('/#gp-commun001-f\{[^}]*#333333/i', $html);
        $this->assertDoesNotMatchRegularExpression('/#gp-commun001\{[^}]*#(222222|333333)/i', $html);
    }

    /** Contenu aux clés triées (le sanitizer peut réordonner les réglages sans rien perdre). */
    private function sorted(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }
        if (! array_is_list($value)) {
            ksort($value);
        }

        return array_map(fn ($v) => $this->sorted($v), $value);
    }

    public function test_admin_previews_and_installs_a_template(): void
    {
        Page::create(['title' => 'Accueil', 'slug' => 'accueil', 'is_home' => true, 'status' => 'published', 'locale' => 'fr']);
        Post::create(['title' => 'Premier article', 'slug' => 'premier', 'locale' => 'fr', 'status' => 'published', 'published_at' => now(), 'author_id' => $this->admin->id]);
        $this->actingAs($this->admin);

        $this->get(route('admin.layouts.index'))->assertOk()->assertSee('Modèles de thème')->assertSee('En-tête classique')->assertSee('Pied de page en colonnes');
        foreach (['header-classic', 'footer-columns', 'single-light', 'archive-dark', 'search-classic', '404-simple'] as $id) {
            $this->get(route('admin.layouts.library.preview', $id))->assertOk();
        }
        $this->get(route('admin.layouts.library.preview', 'inconnu'))->assertNotFound();

        $old = Layout::create(['type' => 'header', 'name' => 'Ancien', 'status' => 'published', 'priority' => 3, 'conditions' => [['mode' => 'include', 'target' => 'all']]]);
        $response = $this->post(route('admin.layouts.library.install', 'header-dark'));
        $layout = Layout::query()->where('name', 'En-tête sombre')->firstOrFail();
        $response->assertRedirect(route('admin.layouts.builder', $layout));
        $this->assertTrue($layout->isPublished());
        $this->assertSame(4, $layout->priority, 'Prioritaire sur les gabarits existants du même type.');
        $this->assertSame([['mode' => 'include', 'target' => 'all']], $layout->conditions);
        $this->assertTrue($old->fresh()->isPublished(), 'L’ancien gabarit reste.');
        // Nouvelle requête (les gabarits sont chargés une fois par requête, aperçu forcé compris).
        $this->app->forgetScopedInstances();
        $this->get('/')->assertOk()->assertSee('gp-theme-header', false)->assertSee('gp-site-logo', false);
    }

    public function test_english_site_gets_english_texts(): void
    {
        Setting::write(['locales' => ['en', 'fr']]);
        $this->actingAs($this->admin)->post(route('admin.layouts.library.install', 'footer-minimal'));
        $this->assertTrue(Layout::query()->where('name', 'Minimal footer')->exists());
    }

    public function test_only_admins_use_the_library_and_posts_page_links_to_it(): void
    {
        $editor = User::create(['name' => 'Edith', 'email' => 'edith@ong.test', 'password' => 'secret-password-1', 'role' => 'editor']);
        $this->actingAs($editor)->post(route('admin.layouts.library.install', 'header-dark'))->assertForbidden();
        $this->get(route('admin.posts.index'))->assertOk()->assertDontSee('Choisir un modèle');

        $this->actingAs($this->admin)->get(route('admin.posts.index'))->assertSee('Page des articles')->assertSee('#modeles-archive', false);
        $this->post(route('admin.layouts.library.install', 'archive-light'));
        $this->get(route('admin.posts.index'))->assertSee('Modifier dans le builder');
    }

    public function test_windows_without_certificates_uses_the_system_store(): void
    {
        if (! defined('CURLSSLOPT_NATIVE_CA')) {
            $this->markTestSkipped('cURL sans CURLSSLOPT_NATIVE_CA.');
        }
        $this->assertSame([CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA], TrustedCertificates::detect('Windows', null, null));
        $this->assertSame([], TrustedCertificates::detect('Windows', __FILE__, null), 'Fichier de certificats configuré : rien à changer.');
        $this->assertSame([], TrustedCertificates::detect('Linux', null, null));
    }
}
