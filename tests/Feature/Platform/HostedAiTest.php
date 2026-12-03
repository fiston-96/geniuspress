<?php

namespace Tests\Feature\Platform;

use App\Hosting\Site;
use App\Hosting\SiteProvisioner;
use App\Install\EnvironmentFile;
use App\Platform\LicenseKeys;
use App\Platform\Models\License;

/**
 * IA des sites hébergés : chaque site reçoit à sa création une licence du compte de son client,
 * l'IA passe par le relais de la plateforme et consomme les crédits du client (pas de clé Anthropic).
 */
class HostedAiTest extends PlatformTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'hosting.enabled' => true,
            'hosting.path' => $this->sandbox.DIRECTORY_SEPARATOR.'hosting',
            'hosting.domain' => 'localhost',
            'hosting.scheme' => 'http',
            'hosting.port' => 8000,
            'hosting.database.driver' => 'sqlite',
            'hosting.ai_key' => 'sk-ant-cle-du-serveur-a-ne-pas-copier',
            'app.url' => 'https://plateforme.test',
        ]);
    }

    public function test_hosted_site_uses_the_customer_account_for_ai(): void
    {
        $this->plan(['trial_days' => 10]);
        $customer = $this->customer(['name' => 'Coopérative Amani']);
        $this->actingAs($customer, 'customer')->post(route('hosting.trial.store'), ['name' => 'Coopérative Amani', 'slug' => 'cooperative'])->assertRedirect();
        $site = Site::query()->sole();
        $this->assertSame(Site::STATUS_ACTIVE, $site->status, (string) $site->error);

        $env = new EnvironmentFile($site->directory().'/.env');
        $key = (string) $env->get('GP_LICENSE_KEY');
        $this->assertSame('https://plateforme.test', $env->get('GP_PLATFORM_URL'));
        $this->assertSame('', (string) $env->get('ANTHROPIC_API_KEY'), 'La clé Anthropic du serveur n’est jamais copiée dans un site client.');
        $license = app(LicenseKeys::class)->find($key);
        $this->assertTrue($license->isActive());
        $this->assertSame($customer->id, $license->customer_id);
        $this->assertSame('http://cooperative.localhost:8000', $license->site_url);

        // La commande ne recrée pas de licence pour un site déjà branché.
        $this->artisan('geniuspress:trial', ['action' => 'ai'])->expectsOutput('· cooperative')->assertSuccessful();
        $this->assertSame(1, License::query()->where('status', 'active')->count());

        // Site existant sans licence (créé avant) : branché par la commande.
        $env->set(['GP_LICENSE_KEY' => '', 'ANTHROPIC_API_KEY' => '']);
        $this->artisan('geniuspress:trial', ['action' => 'ai'])->expectsOutput('✓ cooperative')->assertSuccessful();
        $this->assertNotSame($key, (new EnvironmentFile($site->directory().'/.env'))->get('GP_LICENSE_KEY'));
        $this->assertFalse($license->fresh()->isActive(), 'L’ancienne licence du site est révoquée.');
        $this->assertSame(1, License::query()->where('status', 'active')->count());

        // Site supprimé : sa licence aussi.
        app(SiteProvisioner::class)->delete($site->fresh());
        $this->assertSame(0, License::query()->where('status', 'active')->count());
    }
}
