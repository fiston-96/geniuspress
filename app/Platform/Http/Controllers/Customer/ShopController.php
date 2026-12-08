<?php

namespace App\Platform\Http\Controllers\Customer;

use App\Platform\Availability;
use App\Platform\Checkout;
use App\Platform\Models\Order;
use App\Platform\Models\Plan;
use App\Platform\Models\Service;
use App\Platform\Models\Subscription;
use App\Platform\Models\TemplatePrice;
use App\Platform\PlatformAccounts;
use App\Platform\PlatformException;
use App\Templates\Catalog;
use Illuminate\Http\Request;
use Throwable;

/** Offres, packs de crédits IA et modèles de sites payants. */
class ShopController extends CustomerController
{
    public function plans(Request $request, Availability $availability)
    {
        $customer = $this->customer($request);

        return view('platform.customer.plans', [
            'plans' => $availability->sellable(Plan::query()->active()->orderBy('sort')->orderBy('price')->get())->groupBy('kind'),
            // Services et abonnements échus gardés à l'écran : le client les renouvelle en un clic.
            'services' => $customer->services()->with('plan')->whereIn('status', ['pending', 'active', 'failed', 'expired'])->latest('id')->get()
                ->filter(fn (Service $s) => $s->status !== 'expired' || $s->provider === 'whm' || $s->expires_at?->gt(now()->subDays(90))),
            'subscriptions' => $customer->subscriptions()->with('plan')->latest('id')->get()->unique('plan_id')
                ->filter(fn (Subscription $s) => $s->plan && ($s->isActive() || $s->renewalDue())),
            'domainNames' => $customer->domains()->where('status', 'active')->orderBy('name')->pluck('name'),
        ]);
    }

    public function buyPlan(Request $request, Plan $plan, Checkout $checkout)
    {
        $options = $request->validate([
            'domain' => ['nullable', 'string', 'max:190'],
            'request' => ['nullable', 'string', 'max:1000'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        try {
            $order = $checkout->forPlan($this->customer($request), $plan, $options);
        } catch (PlatformException $e) {
            return back()->withErrors(['plan' => $e->getMessage()]);
        }

        return redirect()->route('platform.customer.orders.show', $order);
    }

    public function renewService(Request $request, Service $service, Checkout $checkout)
    {
        $this->own($request, $service);

        return $this->renew(fn () => $checkout->forService($this->customer($request), $service));
    }

    public function renewSubscription(Request $request, Subscription $subscription, Checkout $checkout)
    {
        $this->own($request, $subscription);

        return $this->renew(fn () => $checkout->forSubscription($this->customer($request), $subscription));
    }

    /** @param  callable(): Order  $order */
    private function renew(callable $order)
    {
        try {
            return redirect()->route('platform.customer.orders.show', $order());
        } catch (PlatformException $e) {
            return back()->withErrors(['plan' => $e->getMessage()]);
        }
    }

    /** Modèles : tout le catalogue avec ses aperçus ; les modèles payants s'achètent ici. */
    public function templates(Request $request, Catalog $catalog)
    {
        $lang = app()->getLocale() === 'en' ? 'en' : 'fr';
        $templates = [];
        $sectors = [];
        try {
            $index = $catalog->index();
            $sectors = $index['sectors'];
            foreach ($index['templates'] as $t) {
                $templates[$t['id']] = $t + ['demo' => $catalog->demoUrl($t['id']), 'image' => $catalog->previewUrl($t, $lang)];
            }
        } catch (Throwable) {
            // Catalogue injoignable : seuls les modèles payants (identifiants) restent affichés.
        }
        $prices = TemplatePrice::query()->where('active', true)->orderBy('template_id')->get()->keyBy('template_id');

        return view('platform.customer.templates', [
            'templates' => $templates,
            'sectors' => $sectors,
            'prices' => $prices,
            'catalog' => $templates,
            'owned' => $this->customer($request)->templateIds(),
            'lang' => $lang,
        ]);
    }

    public function buyTemplate(Request $request, string $template, Checkout $checkout, Catalog $catalog)
    {
        $lang = app()->getLocale() === 'en' ? 'en' : 'fr';
        try {
            $name = $catalog->find($template)['name'][$lang] ?? $template;
        } catch (Throwable) {
            $name = $template;
        }
        try {
            $order = $checkout->forTemplate($this->customer($request), $template, $name);
        } catch (PlatformException $e) {
            return back()->withErrors(['template' => $e->getMessage()]);
        }

        return redirect()->route('platform.customer.orders.show', $order);
    }

    public function cancel(Request $request, Subscription $subscription, PlatformAccounts $accounts)
    {
        $this->own($request, $subscription);
        $accounts->cancel($subscription);

        return back()->with('status', __('Abonnement résilié : il reste actif jusqu’à la fin de la période payée.'));
    }
}
