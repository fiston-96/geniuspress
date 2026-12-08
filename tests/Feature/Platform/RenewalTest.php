<?php

namespace Tests\Feature\Platform;

use App\Hosting\CurrentSite;
use App\Hosting\HostingAccounts;
use App\Hosting\Manifest;
use App\Hosting\Quotas;
use App\Hosting\QuotaExceeded;
use App\Hosting\Site;
use App\Hosting\Trials;
use App\Models\AiRequest;
use App\Models\Setting;
use App\Platform\Countries;
use App\Platform\Models\Customer;
use App\Platform\Models\Operator;
use App\Platform\Models\Order;
use App\Platform\Models\Payment;
use App\Platform\Models\Plan;
use App\Platform\Models\Service;
use App\Platform\Notifications\Ended;
use App\Platform\Notifications\ExpiringSoon;
use App\Platform\OrderFulfiller;
use App\Platform\PlanLimits;
use App\Platform\PlatformAccounts;
use App\Site\Navigation;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;

/** Vie d'une offre payée : sites créés, rappels, échéance, renouvellement, crédits IA. */
class RenewalTest extends PlatformTestCase
{
    private Customer $buyer;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        config(['hosting.enabled' => true, 'hosting.unlimited' => false, 'hosting.path' => $this->sandbox.'/hosting', 'hosting.domain' => 'geniuspress.test']);
        $this->buyer = $this->customer();
        $this->buyer->forceFill(['email_verified_at' => now()])->save();
        $this->actingAs($this->buyer, 'customer');
    }

    private function site(string $slug, array $attrs = []): Site
    {
        $site = Site::create($attrs + ['slug' => $slug, 'name' => $slug, 'account_id' => 'customer:'.$this->buyer->id, 'owner_email' => $this->buyer->email,
            'kind' => 'paid', 'plan' => 'paid:pro', 'status' => Site::STATUS_ACTIVE, 'host' => $slug.'.geniuspress.test', 'expires_at' => now()->addDays(10), 'limits' => []]);
        File::ensureDirectoryExists($site->directory());

        return $site;
    }

    private function settle(Order $order): void
    {
        app(OrderFulfiller::class)->paid(Payment::create(['order_id' => $order->id, 'gateway' => 'sandbox', 'method' => 'card', 'reference' => 'REF-'.$order->id, 'status' => 'pending', 'amount' => $order->total, 'currency' => $order->currency]));
    }

    public function test_a_paid_offer_opens_the_creation_form_even_after_a_deleted_trial(): void
    {
        $this->buyer->forceFill(['trial_used_at' => now()->subMonths(3)])->save();
        Site::create(['name' => 'Ancien essai', 'account_id' => 'customer:'.$this->buyer->id, 'kind' => 'trial', 'plan' => 'trial', 'status' => Site::STATUS_DELETED]);
        app(PlatformAccounts::class)->activatePlan($this->buyer, $this->plan(['slug' => 'pro', 'trial_days' => 0, 'features' => ['sites' => 2]]));

        $this->get(route('hosting.trial'))->assertOk()->assertSee('name="slug"', false)->assertDontSee('Gratuit, sans limite');
        $this->site('premier');
        $this->get(route('hosting.trial'))->assertOk()->assertSee('premier')->assertSee('name="slug"', false);
        $this->assertNull(app(Trials::class)->refusal($this->buyer));
        $this->site('second');
        $this->assertSame('Votre offre comprend 2 sites.', app(Trials::class)->refusal($this->buyer));
        $this->get(route('platform.customer.dashboard'))->assertOk()->assertSee('premier')->assertSee('second');
    }

    public function test_subscriptions_are_reminded_then_ended_and_can_be_renewed(): void
    {
        $plan = $this->plan(['slug' => 'pro', 'trial_days' => 0, 'period' => 'year', 'features' => ['sites' => 1]]);
        $subscription = app(PlatformAccounts::class)->activatePlan($this->buyer, $plan);
        $site = $this->site('mon-site');
        $this->get(route('platform.customer.plans'))->assertOk()->assertDontSee('Renouveler');

        $subscription->update(['current_period_end' => now()->addDays(14)]);
        $this->artisan('geniuspress:renewal-reminders');
        $this->artisan('geniuspress:renewal-reminders');
        Notification::assertSentToTimes($this->buyer, ExpiringSoon::class, 1);
        $this->get(route('platform.customer.plans'))->assertSee(route('platform.customer.subscriptions.renew', $subscription));

        // Échéance passée : le client est prévenu une fois, et peut renouveler même une offre retirée de la vente.
        $this->travel(15)->days();
        $this->artisan('geniuspress:renewal-reminders');
        $this->artisan('geniuspress:renewal-reminders');
        Notification::assertSentToTimes($this->buyer, Ended::class, 1);
        $this->assertSame('expired', $subscription->fresh()->status);
        $site->forceFill(['status' => Site::STATUS_EXPIRED, 'expires_at' => now()->subDay()])->save();
        $this->get(route('hosting.trial'))->assertOk()->assertSee('mon-site')->assertSee('Renouveler');

        $plan->update(['active' => false]);
        $this->post(route('platform.customer.subscriptions.renew', $subscription))->assertRedirect(route('platform.customer.orders.show', Order::sole()));
        $this->settle(Order::sole());
        $this->assertSame(Site::STATUS_ACTIVE, $site->fresh()->status);
        $this->assertTrue($site->fresh()->expires_at->gt(now()->addDays(360)));
        $this->get(route('platform.customer.plans'))->assertOk()->assertDontSee('Renouveler');

        $this->actingAs($this->customer(), 'customer')->post(route('platform.customer.subscriptions.renew', $subscription))->assertNotFound();
    }

    public function test_services_are_renewed_one_by_one_with_their_quantity(): void
    {
        $plan = $this->plan(['slug' => 'mail-10', 'kind' => 'mail', 'provider' => 'manual', 'trial_days' => 0, 'period' => 'year', 'price' => 500]);
        $make = fn (int $quantity) => Service::create(['customer_id' => $this->buyer->id, 'plan_id' => $plan->id, 'kind' => 'mail', 'provider' => 'manual', 'domain' => 'asso.org', 'status' => 'active', 'quantity' => $quantity, 'expires_at' => now()->addDays(10)]);
        [$three, $one] = [$make(3), $make(1)];

        $this->get(route('platform.customer.plans'))->assertOk()->assertSee(route('platform.customer.services.renew', $three));
        $this->post(route('platform.customer.services.renew', $three))->assertSessionHasNoErrors();
        $order = Order::sole();
        $this->assertSame(1500, $order->total);
        $this->settle($order);

        $this->assertSame(2, Service::count(), 'Aucun nouveau service créé.');
        $this->assertSame('renew', $three->fresh()->pending_action);
        $this->assertTrue($one->fresh()->expires_at->lt(now()->addDays(11)), 'L’autre service ne bouge pas.');
    }

    public function test_a_refund_can_stop_a_paid_site(): void
    {
        $plan = $this->plan(['slug' => 'pro', 'trial_days' => 0, 'features' => ['sites' => 1]]);
        $order = app(\App\Platform\Checkout::class)->forPlan($this->buyer, $plan);
        $this->settle($order);
        $site = $this->site('a-rembourser');

        $operator = Operator::create(['name' => 'Exploitant', 'email' => 'ops@test.local', 'password' => 'secret-password-1']);
        $this->actingAs($operator, 'operator')->post(route('console.orders.refund', $order), ['amount' => '10', 'reference' => 'R1', 'reason' => 'Rétractation', 'stop' => '1'])->assertSessionHasNoErrors();
        $this->assertSame('expired', $this->buyer->subscriptions()->sole()->status);
        $this->assertSame(Site::STATUS_EXPIRED, $site->fresh()->status);
    }

    public function test_bought_credits_lift_the_ai_quota_of_the_sites(): void
    {
        $this->plan();
        $trial = $this->site('essai', ['kind' => 'trial', 'plan' => 'trial', 'limits' => ['pages' => 5, 'ai_requests' => 0, 'ai_tokens' => 0]]);
        $accounts = app(HostingAccounts::class);
        config(['hosting.trial.ai_requests' => 0]);
        $this->assertSame(0, $accounts->trialPlan($this->buyer)->limits['ai_requests']);

        $pack = $this->plan(['slug' => 'pack', 'kind' => 'ai_credits', 'period' => 'once', 'trial_days' => 0, 'ai_credits' => 5_000_000]);
        app(PlatformAccounts::class)->activatePlan($this->buyer, $pack);
        $this->assertNull($trial->fresh()->manifest()->limit('ai_requests'));
        $this->assertSame(5, $trial->fresh()->manifest()->limit('pages'));
        $this->assertNull($accounts->trialPlan($this->buyer)->limits['ai_requests']);
    }

    public function test_the_ai_quota_of_an_offer_starts_again_with_each_paid_period(): void
    {
        $plan = $this->plan(['slug' => 'pro', 'trial_days' => 0, 'features' => ['sites' => 1, 'ai_requests' => 2]]);
        app(PlatformAccounts::class)->activatePlan($this->buyer, $plan);
        app(PlatformAccounts::class)->activatePlan($this->buyer, $plan); // deux mois payés d'avance
        $limits = PlanLimits::hostingPlan($this->buyer)->limits;
        $manifest = new Manifest(['slug' => 's', 'kind' => 'paid', 'status' => 'active', 'limits' => $limits]);
        $this->assertTrue($manifest->aiSince()->between(now()->subDays(2), now()->addSecond()));

        $this->app->instance(CurrentSite::class, new CurrentSite($manifest));
        $this->app->forgetInstance(Quotas::class);
        foreach ([1, 2] as $i) {
            AiRequest::create(['action' => 'text', 'status' => 'ok', 'model' => 'test', 'input_tokens' => 1, 'output_tokens' => 1]);
        }
        try {
            app(Quotas::class)->checkAi();
            $this->fail('Quota épuisé.');
        } catch (QuotaExceeded $e) {
            $this->assertStringContainsString('épuisées pour cette période', $e->getMessage());
        }
        $this->travel(32)->days();
        app(Quotas::class)->checkAi();
    }

    public function test_a_closed_paid_site_never_mentions_a_trial(): void
    {
        $manifest = fn (string $kind) => new Manifest(['slug' => 's', 'kind' => $kind, 'status' => Manifest::STATUS_EXPIRED, 'limits' => []]);
        $this->app->instance(CurrentSite::class, new CurrentSite($manifest('paid')));
        $this->get('/')->assertForbidden()->assertSee('momentanément indisponible')->assertDontSee('essai');
    }

    public function test_countries_are_listed_once_and_the_footer_keeps_its_legal_links(): void
    {
        $countries = Countries::all();
        $this->assertSame(count($countries), count(array_unique($countries)));
        foreach (['CD', 'BJ', 'BF', 'FR', 'DE', 'GB'] as $code) {
            $this->assertArrayHasKey($code, $countries);
        }
        $labels = fn () => array_column((require base_path('website/site.php'))['settings']['navigation']['locales']['fr']['footer_links'], 'label');
        $this->assertContains('Confidentialité', array_slice($labels(), 0, Navigation::MAX_LINKS));
        $this->assertNotContains('Mentions légales', $labels());

        // Identité du vendeur connue : pages légales publiées, dans les deux langues, sans dépasser le pied de page.
        Setting::write(['platform_invoice' => ['name' => 'Vendeur <Test>', 'address' => '1 rue du Test', 'registration' => 'RC 1']]);
        $this->assertContains('Mentions légales', array_slice($labels(), 0, Navigation::MAX_LINKS));
        $pages = collect((require base_path('website/site.php'))['pages']);
        foreach (\App\Platform\Legal::SLUGS as $slugs) {
            $this->assertCount(2, $pages->whereIn('slug', $slugs));
        }
        $this->assertStringContainsString('Vendeur &lt;Test&gt;', json_encode($pages->firstWhere('slug', 'mentions-legales'), JSON_UNESCAPED_UNICODE));
    }
}
