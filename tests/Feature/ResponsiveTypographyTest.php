<?php

namespace Tests\Feature;

use App\Builder\Renderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tailles de texte fluides : elles glissent d'un appareil à l'autre au lieu de sauter aux seuils. */
class ResponsiveTypographyTest extends TestCase
{
    use RefreshDatabase;

    private function css(array $settings): string
    {
        return app(Renderer::class)->render(['version' => 2, 'elements' => [['id' => 'w000000001', 'type' => 'heading', 'settings' => ['text' => 'Titre'] + $settings]]])['css'];
    }

    public function test_font_size_slides_between_devices(): void
    {
        $css = $this->css(['font_size' => 60, 'font_size_tablet' => 44, 'font_size_mobile' => 32]);

        // Ordinateur : de 44 px (1024 px de large) à 60 px (1920 px et plus, écran de 24 pouces).
        $this->assertStringContainsString('font-size:clamp(44px, calc(44px + 16 * (100vw - 1024px) / 896), 60px)', $css);
        // Tablette : de 32 px (767 px) à 44 px (1024 px).
        $this->assertStringContainsString('font-size:clamp(32px, calc(32px + 12 * (100vw - 767px) / 257), 44px)', $css);
        // Mobile : taille fixe.
        $this->assertMatchesRegularExpression('~@media \(max-width: 767px\) \{[^@]*font-size:32px~', $css);
    }

    public function test_without_a_tablet_size_it_slides_from_the_mobile_size(): void
    {
        $this->assertStringContainsString('font-size:clamp(30px, calc(30px + 26 * (100vw - 767px) / 1153), 56px)', $this->css(['font_size' => 56, 'font_size_mobile' => 30]));
    }

    public function test_fixed_sizes_stay_fixed(): void
    {
        $this->assertStringNotContainsString('clamp(', $this->css(['font_size' => 40]));
        // Taille plus grande sur mobile que sur ordinateur : pas de glissement, valeurs telles quelles.
        $this->assertStringNotContainsString('clamp(', $this->css(['font_size' => 20, 'font_size_mobile' => 24]));
    }

    /** Tailles pensées pour un écran de 24 pouces : mêmes proportions sur un portable (unité --gp-u de site.css). */
    public function test_desktop_sizes_keep_their_proportions_on_laptops(): void
    {
        $css = $this->css(['font_size' => 40, 'font_size_mobile' => 48, 'padding' => ['t' => 120, 'r' => 0, 'b' => 6, 'l' => 24], 'margin' => ['t' => -40]]);
        $this->assertStringContainsString('font-size:max(16px, calc(40 * var(--gp-u, 1px)))', $css, 'Jamais sous 16 px.');
        $this->assertStringContainsString('padding-top:calc(120 * var(--gp-u, 1px));padding-right:0;padding-bottom:6px;padding-left:calc(24 * var(--gp-u, 1px))', $css, 'Les petites valeurs ne bougent pas.');
        $this->assertStringContainsString('margin-top:calc(-40 * var(--gp-u, 1px))', $css);
        // Les tailles réglées pour la tablette ou le mobile restent telles quelles.
        $this->assertMatchesRegularExpression('~@media \(max-width: 767px\) \{[^@]*font-size:48px~', $css);

        $this->assertStringContainsString('font-size:16px', $this->css(['font_size' => 16]), 'Texte courant inchangé.');
        $this->assertSame('calc(100% - 20px)', \App\Builder\RenderContext::fit('width', 'calc(100% - 20px)'), 'Valeurs calculées inchangées.');
        $this->assertSame('20px', \App\Builder\RenderContext::fit('border-width', '20px'));
        $this->assertStringContainsString('--gp-u: clamp(.8px, calc(.4px + 100vw / 3200), 1px)', file_get_contents(resource_path('css/site.css')));
    }
}
