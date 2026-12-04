<?php

namespace Tests\Feature\Platform;

use App\Builder\RenderContext;
use App\Builder\WidgetRegistry;
use App\Platform\Models\TldPrice;
use App\Platform\Website\OffersWidget;

/** Recherche de nom de domaine sur la vitrine, sans compte (registraire bac à sable). */
class DomainSearchTest extends PlatformTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        TldPrice::create(['tld' => 'org', 'register_price' => 1500, 'renew_price' => 1500, 'currency' => 'USD', 'active' => true]);
        TldPrice::create(['tld' => 'cd', 'register_price' => 3000, 'renew_price' => 3500, 'currency' => 'USD', 'active' => true]);
    }

    public function test_visitors_check_availability_and_prices(): void
    {
        $json = $this->getJson(route('platform.domains.search', ['q' => 'https://www.MonAsso.cd/accueil']))->assertOk()->json();
        $this->assertSame('monasso', $json['label']);
        $this->assertSame(['monasso.cd', 'monasso.org'], array_column($json['results'], 'domain'), 'Extension demandée en premier.');
        $this->assertSame([true, true], array_column($json['results'], 'available'));
        $this->assertStringContainsString('30', $json['results'][0]['price']);
        $this->assertSame(route('platform.customer.domains', ['q' => 'monasso.cd']), $json['results'][0]['url']);

        $this->assertFalse($this->getJson(route('platform.domains.search', ['q' => 'dejapris.org']))->json('results.0.available'));
        $this->getJson(route('platform.domains.search', ['q' => 'pas valide!']))->assertStatus(422)->assertJsonPath('error', 'Nom de domaine invalide : lettres, chiffres et tirets seulement (sans accents), 63 caractères au plus.');
        $this->getJson(route('platform.domains.search', ['q' => 'monasso.xyz']))->assertStatus(422)->assertJsonPath('error', 'L’extension « .xyz » n’est pas proposée.');
        $this->getJson(route('platform.domains.search'))->assertStatus(422);
    }

    public function test_offers_widget_shows_the_search_form_with_the_domain_prices(): void
    {
        $widget = app(WidgetRegistry::class)->get(OffersWidget::TYPE);
        $html = $widget->render(['kinds' => 'hosting,web_hosting', 'show_domains' => true], 'w1', new RenderContext);
        $this->assertStringContainsString('data-gp-domain-search="'.route('platform.domains.search').'"', $html);
        $this->assertStringContainsString('action="'.route('platform.customer.domains').'"', $html, 'Sans JavaScript : recherche dans l’espace client.');
        $this->assertStringContainsString('Vérifier la disponibilité', $html);

        $this->assertStringNotContainsString('data-gp-domain-search', $widget->render(['kinds' => 'web_hosting', 'show_domains' => false], 'w2', new RenderContext));
    }
}
