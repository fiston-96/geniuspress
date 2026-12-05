<?php

namespace Tests\Feature\Platform;

use App\Builder\ContentSanitizer;
use App\Builder\RenderContext;
use App\Builder\WidgetRegistry;
use App\Platform\Website\BuilderDemoWidget;
use App\Site\SiteContext;

/** Démonstration du glisser-déposer de la vitrine : page terminée sans script, textes dans la langue de la page. */
class BuilderDemoWidgetTest extends PlatformTestCase
{
    public function test_demo_shows_the_finished_page_and_the_blocks_to_drag(): void
    {
        $html = app(WidgetRegistry::class)->get(BuilderDemoWidget::TYPE)->render(['site_name' => 'Coopérative du lac'], 'w1', new RenderContext);

        $this->assertStringContainsString('data-gp-builder-demo', $html);
        // Quatre blocs dans la palette, utilisables au clavier (boutons nommés).
        $this->assertSame(4, substr_count($html, 'class="gp-bd__block"'));
        $this->assertStringContainsString('aria-label="Ajouter le bloc « Titre »"', $html);
        // Sans script, la page terminée est déjà là ; les modèles servent au script.
        [$canvas] = explode('</div><p class="gp-bd__hint"', explode('data-canvas>', $html, 2)[1], 2);
        $this->assertSame(4, substr_count($canvas, 'gp-bd__el '));
        $this->assertSame(4, substr_count($html, '<template data-tpl='));
        $this->assertStringContainsString('Bienvenue à la Coopérative du lac', $html);
        $this->assertStringContainsString('href="/compte/inscription"', $html);
    }

    public function test_demo_texts_follow_the_page_language(): void
    {
        $ctx = new RenderContext(site: new SiteContext(SiteContext::PAGE, 'en'));
        $html = app(WidgetRegistry::class)->get(BuilderDemoWidget::TYPE)->render(['site_name' => 'Lakeside Cooperative'], 'w1', $ctx);

        $this->assertStringContainsString('Welcome to Lakeside Cooperative', $html);
        $this->assertStringContainsString('Your turn to try', $html);
        $this->assertSame('fr', app()->getLocale(), 'La langue de l’interface est rétablie après le rendu.');
    }

    public function test_settings_go_through_the_sanitizer(): void
    {
        $content = app(ContentSanitizer::class)->sanitize(['version' => 2, 'elements' => [[
            'type' => BuilderDemoWidget::TYPE, 'id' => 'demo1',
            'settings' => ['site_name' => '<script>x</script>Coop', 'try_url' => 'javascript:alert(1)'],
        ]]]);
        $settings = $content['elements'][0]['settings'];

        $html = app(WidgetRegistry::class)->get(BuilderDemoWidget::TYPE)->render($settings, 'demo1', new RenderContext);
        $this->assertStringNotContainsString('<script>x', $html);
        $this->assertStringNotContainsString('javascript:', $html);
    }
}
