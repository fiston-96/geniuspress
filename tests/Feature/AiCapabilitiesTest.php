<?php

namespace Tests\Feature;

use App\Ai\Assistant;
use App\Ai\Capabilities;
use App\Ai\LlmGateway;
use App\Builder\RenderContext;
use App\Builder\WidgetRegistry;
use App\Builder\Widgets\Widget;
use App\Models\AiRequest;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fakes\FakeLlm;
use Tests\TestCase;

/**
 * Cadre de l'assistant IA (App\Ai\Capabilities) : chaque tâche reçoit ses forces et ses
 * limites tirées du registre et des réglages, et ce qui sort du cadre est écarté.
 */
class AiCapabilitiesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->admin = User::create(['name' => 'Admin', 'email' => 'a@test.local', 'password' => 'secret-password-1', 'role' => 'admin']);
        Setting::write([
            'locales' => ['fr', 'en'],
            'primary_color' => '#aa4d26',
            'custom_colors' => [['id' => 'sable', 'name' => 'Sable', 'value' => '#fbf7f0']],
            'organization_description' => 'Association d’aide scolaire.',
        ]);
    }

    private function fake(array $responses = []): FakeLlm
    {
        $fake = new FakeLlm($responses);
        $this->app->instance(LlmGateway::class, $fake);

        return $fake;
    }

    private function page(array $attrs = []): Page
    {
        return Page::create($attrs + ['title' => 'Accueil', 'slug' => 'accueil', 'content' => ['sections' => [[
            'id' => 'section0001', 'columns' => [['id' => 'column0001', 'widgets' => [
                ['id' => 'heading001', 'type' => 'heading', 'settings' => ['text' => 'Bienvenue sur {{site.name}}']],
                ['id' => 'text000001', 'type' => 'text', 'settings' => ['html' => '<p>Notre mission</p>']],
            ]]],
        ]]]]);
    }

    private function section(array $widgets): array
    {
        return ['settings' => [], 'columns' => [['settings' => [], 'widgets' => $widgets]]];
    }

    public function test_page_generation_receives_the_real_framework(): void
    {
        $fake = $this->fake([['meta_title' => '', 'meta_description' => '', 'notice' => '', 'sections' => [$this->section([['type' => 'heading', 'settings' => ['text' => 'Hello']]])]]]);
        $page = $this->page(['locale' => 'en', 'slug' => 'home']);

        $this->actingAs($this->admin)->postJson("/admin/ai/pages/{$page->id}/generate", ['brief' => 'A page for our school charity'])->assertOk();
        $system = $fake->calls[0]['system'];

        // Forces : les widgets réels du registre, avec leur conseil, et ceux réservés à l'utilisateur.
        $capabilities = app(Capabilities::class);
        foreach ($capabilities->aiWidgets() as $type => $widget) {
            $this->assertStringContainsString("- {$type}: ".$widget->aiHint(), $system);
        }
        $this->assertStringContainsString('only the user can add them by hand', $system);
        $this->assertStringContainsString('map', $system);
        // Couleurs globales (de base et personnalisées) avec leur valeur, styles globaux, balises, langues.
        $this->assertStringContainsString('"global:primary" (Principale, #aa4d26)', $system);
        $this->assertStringContainsString('"global:accent"', $system);
        $this->assertStringContainsString('"global:sable" (Sable, #fbf7f0)', $system);
        $this->assertStringContainsString('Global styles', $system);
        $this->assertStringContainsString('{{site.name}}', $system);
        $this->assertStringContainsString('{{date.year}}', $system);
        $this->assertStringContainsString('Site languages: Français (fr), English (en)', $system);
        $this->assertStringContainsString('Association d’aide scolaire.', $system);
        // Limites.
        $this->assertStringContainsString('You never publish anything', $system);
        $this->assertStringContainsString('no Internet access', $system);
        $this->assertStringContainsString('placeholders in square brackets', $system);
        $this->assertStringContainsString('Never invent widget types, settings', $system);
        $this->assertStringContainsString('AI credits', $system);
        $this->assertStringContainsString('"notice"', $system);
        // Le contenu est écrit dans la langue de la page, pas dans celle de l'interface.
        $this->assertStringContainsString('Write the website content in English (en), the language of the page', $system);
        $this->assertStringContainsString('user interface (Français)', $system);
        // La réponse prévoit l'explication d'une demande hors cadre.
        $this->assertContains('notice', $fake->calls[0]['schema']['required']);
    }

    public function test_framework_follows_the_widget_registry(): void
    {
        app(WidgetRegistry::class)->register(new class extends Widget
        {
            public function type(): string { return 'acme-quote'; }

            public function label(): string { return 'Citation Acme'; }

            public function rules(): array { return ['text' => 'string:200']; }

            public function aiHint(): ?string { return 'Short quote from the Acme plugin.'; }

            public function render(array $s, string $id, RenderContext $ctx): string { return e($s['text'] ?? ''); }
        });

        $text = app(Capabilities::class)->describe('generate_page', 'fr');
        $this->assertStringContainsString('- acme-quote: Short quote from the Acme plugin.', $text);
        $this->assertStringContainsString('acme-quote', app(Capabilities::class)->describe('audit', 'fr'));
    }

    public function test_every_task_receives_the_framework(): void
    {
        Setting::write(['site_profile' => ['name' => 'École Lumière', 'sector' => 'ecole', 'city' => 'Bukavu']]);
        $fake = $this->fake([
            ['text' => 'Un titre', 'notice' => ''],
            ['items' => [['key' => '__title', 'text' => 'Home']]],
            ['items' => [['key' => '__title', 'text' => 'Accueil']]],
            ['score' => 80, 'summary' => 'Bien', 'meta_title' => '', 'meta_description' => '', 'issues' => [], 'image_alts' => []],
            ['sector' => 'autre', 'items' => [['id' => 'tpl-1', 'reason' => 'Sobre.']]],
        ]);
        $page = $this->page();

        $this->actingAs($this->admin)->postJson('/admin/ai/text', ['action' => 'write', 'format' => 'plain', 'instructions' => 'Un titre', 'page_id' => $page->id])->assertOk();
        $this->actingAs($this->admin)->postJson("/admin/ai/pages/{$page->id}/translate", ['locale' => 'en'])->assertOk();
        $this->actingAs($this->admin)->postJson("/admin/ai/pages/{$page->id}/fill")->assertOk();
        $this->actingAs($this->admin)->postJson("/admin/ai/pages/{$page->id}/audit", ['content' => $page->content])->assertOk();
        app(Assistant::class)->recommendTemplates(['name' => 'École Lumière'], [
            'templates' => [['id' => 'tpl-1', 'sector' => 'ecole', 'name' => ['en' => 'School'], 'description' => ['en' => 'A school site']]],
            'sectors' => ['ecole' => []],
        ]);

        $this->assertCount(5, $fake->calls);
        foreach ($fake->calls as $call) {
            $this->assertStringContainsString('GeniusPress framework', $call['system']);
            $this->assertStringContainsString('no Internet access', $call['system']);
            $this->assertStringContainsString('AI credits', $call['system']);
        }
        [$text, $translate, $fill, $audit] = array_column($fake->calls, 'system');
        $this->assertStringContainsString('"notice"', $text);
        $this->assertContains('notice', $fake->calls[0]['schema']['required']);
        // Traduction : les balises dynamiques restent intactes, le texte va dans la langue cible.
        $this->assertStringContainsString('keep them exactly as they are', $translate);
        $this->assertStringContainsString('Write the website content in English (en)', $translate);
        // Remplissage d'un modèle : le questionnaire est la seule source de faits.
        $this->assertStringContainsString('École Lumière', $fill);
        $this->assertStringContainsString('the only source of facts', $fill);
        // Audit : les couleurs globales avec leur valeur (pour juger les contrastes) et les widgets existants.
        $this->assertStringContainsString('"global:primary" (Principale, #aa4d26)', $audit);
        $this->assertStringContainsString('contact-form', $audit);
    }

    public function test_unknown_widgets_and_colours_from_the_ai_are_removed(): void
    {
        $this->fake([['meta_title' => 'T', 'meta_description' => 'D', 'notice' => '', 'sections' => [
            $this->section([
                ['type' => 'heading', 'settings' => ['text' => 'Titre', 'tag' => 'h1', 'color' => 'global:primary']],
                ['type' => 'shopping-cart', 'settings' => ['products' => 12]],
                ['type' => 'button', 'settings' => ['text' => 'Don', 'url' => '#don', 'bg_color' => 'global:inventee']],
                ['type' => 'heading', 'settings' => ['text' => 'Sous-titre', 'unknown_setting' => 'x', 'color' => 'global:sable']],
            ]),
            // Une section sans aucun widget connu disparaît.
            $this->section([['type' => 'booking-calendar', 'settings' => []]]),
        ]]]);
        $page = $this->page();

        $r = $this->actingAs($this->admin)->postJson("/admin/ai/pages/{$page->id}/generate", ['brief' => 'Une page avec une boutique en ligne'])->assertOk();

        $this->assertCount(1, $r->json('content.elements'));
        $widgets = $this->widgetsOf($r->json('content'));
        $this->assertSame(['heading', 'button', 'heading'], array_column($widgets, 'type'));
        $this->assertSame([], array_filter($widgets, fn ($w) => ! empty($w['orphan'])));
        $this->assertSame('global:primary', $widgets[0]['settings']['color']);
        $this->assertArrayNotHasKey('bg_color', $widgets[1]['settings']);
        $this->assertSame('global:sable', $widgets[2]['settings']['color']);
        $this->assertArrayNotHasKey('unknown_setting', $widgets[2]['settings']);
        $this->assertNull($r->json('notice'));
    }

    public function test_partly_out_of_scope_requests_come_with_an_explanation(): void
    {
        $this->fake([['meta_title' => 'T', 'meta_description' => 'D', 'notice' => 'Pas de boutique en ligne : j’ai mis une liste de prix et un formulaire de commande.', 'sections' => [
            $this->section([['type' => 'price-list', 'settings' => ['items' => [['title' => 'Pagne', 'price' => '[prix]']]]]]),
        ]]]);
        $page = $this->page();

        $this->actingAs($this->admin)->postJson("/admin/ai/pages/{$page->id}/generate", ['brief' => 'Une boutique en ligne avec panier'])
            ->assertOk()->assertJsonPath('notice', 'Pas de boutique en ligne : j’ai mis une liste de prix et un formulaire de commande.');
    }

    public function test_fully_out_of_scope_requests_are_explained_in_french_without_breaking_the_page(): void
    {
        $this->fake([
            ['meta_title' => '', 'meta_description' => '', 'sections' => [], 'notice' => 'GeniusPress ne gère pas les réservations en ligne.'],
            ['text' => '', 'notice' => 'Je ne peux pas créer d’image ; ajoutez une photo depuis la médiathèque.'],
        ]);
        $page = $this->page();

        $this->actingAs($this->admin)->postJson("/admin/ai/pages/{$page->id}/generate", ['brief' => 'Un système de réservation de chambres'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Cette demande dépasse ce que GeniusPress sait faire. GeniusPress ne gère pas les réservations en ligne.');
        $this->assertSame('Bienvenue sur {{site.name}}', $this->widgetsOf($page->fresh()->content)[0]['settings']['text']);

        $this->actingAs($this->admin)->postJson('/admin/ai/text', ['action' => 'write', 'format' => 'html', 'instructions' => 'Dessine un logo'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Cette demande dépasse ce que GeniusPress sait faire. Je ne peux pas créer d’image ; ajoutez une photo depuis la médiathèque.');
        // L'appel a bien eu lieu (crédits consommés) et il est journalisé.
        $this->assertSame(2, AiRequest::where('status', 'ok')->count());
    }

    public function test_interface_messages_are_translated(): void
    {
        $this->admin->forceFill(['locale' => 'en'])->save();
        $this->fake([['text' => '', 'notice' => 'I cannot draw a logo.']]);

        $this->actingAs($this->admin)->postJson('/admin/ai/text', ['action' => 'write', 'format' => 'plain', 'instructions' => 'Draw a logo'])
            ->assertUnprocessable()->assertJsonPath('message', fn ($m) => str_starts_with($m, 'This request is beyond what GeniusPress can do.'));
    }
}
