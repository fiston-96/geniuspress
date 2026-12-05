<?php

namespace Tests\Feature\Platform;

use App\Auth\GoogleOAuth;
use App\Hosting\HostingAccounts;
use App\Hosting\Plan as HostingPlan;
use App\Hosting\Site;
use App\Hosting\SiteProvisioner;
use App\Hosting\Trials;
use App\Models\Setting;
use App\Platform\Models\Operator;
use App\Platform\Models\Plan;
use App\Platform\PlanLimits;
use App\Platform\PlatformAccounts;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;

/** Console : limites des offres d'hébergement appliquées aux sites des clients, et page Intégrations. */
class PlanLimitsTest extends PlatformTestCase
{
    private Operator $operator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->operator = Operator::create(['name' => 'Exploitant', 'email' => 'ops@test.local', 'password' => 'secret-password-1']);
    }

    private function form(array $over = []): array
    {
        return $over + ['slug' => 'pro', 'kind' => 'hosting', 'name_fr' => 'Pro', 'price' => '15', 'currency' => 'USD', 'period' => 'month', 'active' => '1'];
    }

    public function test_operator_sets_the_limits_of_a_hosting_plan(): void
    {
        $this->actingAs($this->operator, 'operator')
            ->post(route('console.plans.store'), $this->form(['features' => "Support prioritaire", 'limits' => ['sites' => '3', 'pages' => '200', 'posts' => '', 'media_mb' => '2000', 'ai_requests' => '', 'custom_domain' => '1']]))
            ->assertRedirect(route('console.plans.index'));

        $plan = Plan::query()->where('slug', 'pro')->firstOrFail();
        $this->assertSame(['sites' => 3, 'pages' => 200, 'posts' => null, 'media_mb' => 2000, 'ai_requests' => null, 'custom_domain' => true, 'commerce' => false], PlanLimits::of($plan));
        $this->assertSame(['Support prioritaire'], $plan->featureList('fr'), 'Les limites ne sont pas des points forts.');
        $this->get(route('console.plans.index'))->assertSee('3 sites · 200 pages · articles illimités · 2 000 Mo de médias · domaine personnalisé');
        $this->get(route('console.plans.edit', $plan))->assertOk()->assertSee('name="limits[sites]"', false);

        // Modifier l'offre garde les limites saisies, « 0 site » devient 1.
        $this->put(route('console.plans.update', $plan), $this->form(['limits' => ['sites' => '0', 'pages' => '50', 'custom_domain' => '0', 'commerce' => '1']]));
        $this->assertSame(['sites' => 1, 'pages' => 50, 'posts' => null, 'media_mb' => null, 'ai_requests' => null, 'custom_domain' => false, 'commerce' => true], PlanLimits::of($plan->fresh()));
    }

    public function test_paid_customers_get_their_plan_limits_and_sites(): void
    {
        config(['hosting.enabled' => true]);
        $customer = $this->customer();
        $customer->forceFill(['trial_used_at' => now()])->save();
        $accounts = app(HostingAccounts::class);
        $this->assertNull(PlanLimits::forCustomer($customer));
        $this->assertNull($accounts->paidSites($customer));
        $this->assertSame('Vous avez déjà utilisé votre essai gratuit.', app(Trials::class)->refusal($customer));

        // Un site existant (essai terminé), et un faux provisionneur qui note les conversions.
        $site = Site::create(['slug' => 'ecole-amani', 'name' => 'École', 'account_id' => 'customer:'.$customer->id, 'owner_email' => $customer->email, 'kind' => 'trial', 'plan' => 'trial', 'status' => Site::STATUS_EXPIRED, 'limits' => ['pages' => 40]]);
        $converted = [];
        $this->app->instance(SiteProvisioner::class, $fake = \Mockery::mock(SiteProvisioner::class));
        $fake->shouldReceive('convert')->andReturnUsing(function (Site $s, HostingPlan $p) use (&$converted) {
            $converted[] = [$s->slug, $p];
        });

        $plan = $this->plan(['slug' => 'pro', 'trial_days' => 0, 'features' => ['fr' => ['Support'], 'sites' => 2, 'pages' => 300, 'custom_domain' => false]]);
        app(PlatformAccounts::class)->activatePlan($customer, $plan);

        $this->assertCount(1, $converted, 'Le site du client prend l’offre dès le paiement.');
        [$slug, $hosting] = $converted[0];
        $this->assertSame('ecole-amani', $slug);
        $this->assertSame('paid', $hosting->kind);
        $this->assertSame(300, $hosting->limits['pages']);
        $this->assertNull($hosting->limits['posts']);
        $this->assertGreaterThanOrEqual(30 + PlanLimits::GRACE_DAYS, $hosting->days);

        $this->assertSame(2, $accounts->paidSites($customer));
        $this->assertSame('paid', $accounts->trialPlan($customer)->kind, 'Les nouveaux sites partent avec l’offre payée.');
        $this->assertNull(app(Trials::class)->refusal($customer), 'Un deuxième site est permis par l’offre.');
        Site::create(['slug' => 'ecole-deux', 'name' => 'Deux', 'account_id' => 'customer:'.$customer->id, 'owner_email' => $customer->email, 'kind' => 'paid', 'plan' => 'paid:pro', 'status' => Site::STATUS_ACTIVE]);
        $this->assertSame('Votre offre comprend 2 sites.', app(Trials::class)->refusal($customer));
        $this->assertFalse(PlanLimits::forCustomer($customer)['custom_domain']);
    }

    public function test_operator_saves_api_keys_in_the_integrations_page(): void
    {
        $this->actingAs($this->operator, 'operator')->get(route('console.integrations.index'))
            ->assertOk()->assertSee('Intégrations')->assertSee(route('platform.google.callback'));

        $this->put(route('console.integrations.settings'), ['anthropic_api_key' => 'pas-une-cle'])->assertSessionHasErrors('anthropic_api_key');
        $this->put(route('console.integrations.settings'), [
            'anthropic_api_key' => 'sk-ant-api03-cle-de-test-abcd',
            'google_client_id' => '1234-abc.apps.googleusercontent.com',
            'google_client_secret' => 'GOCSPX-secret-de-test',
        ])->assertSessionHasNoErrors();

        $this->assertSame('sk-ant-api03-cle-de-test-abcd', Crypt::decryptString(Setting::read('anthropic_api_key')));
        $this->assertSame('1234-abc.apps.googleusercontent.com', GoogleOAuth::clientId());
        $this->assertSame('GOCSPX-secret-de-test', GoogleOAuth::clientSecret());
        $this->assertTrue(GoogleOAuth::configured());
        foreach (['platform_google_client_secret', 'platform_google_client_id', 'anthropic_api_key'] as $key) {
            $this->assertArrayNotHasKey($key, Setting::publicValues());
        }
        $this->get(route('console.integrations.index'))->assertDontSee('GOCSPX-secret-de-test')->assertDontSee('cle-de-test-abcd')->assertSee('sk-ant-…abcd');

        $this->put(route('console.integrations.settings'), ['google_remove' => '1']);
        $this->assertNull(Setting::read('platform_google_client_secret'));

        Mail::fake();
        $this->post(route('console.integrations.mail'))->assertSessionHas('status');
    }

    public function test_integrations_are_for_operators_only(): void
    {
        $this->get(route('console.integrations.index'))->assertRedirect(route('console.login'));
        $this->actingAs($this->customer(), 'customer')->put(route('console.integrations.settings'), ['anthropic_api_key' => 'sk-ant-x'])->assertRedirect(route('console.login'));
        $this->assertNull(Setting::read('anthropic_api_key'));
    }
}
