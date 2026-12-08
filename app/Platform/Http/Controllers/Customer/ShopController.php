<?php

namespace App\Platform\Http\Controllers\Customer;

use App\Platform\Availability;
use App\Platform\Checkout;
use App\Platform\Models\Plan;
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
            // Comptes cPanel suspendus (échus) gardés à l'écran : le client les renouvelle en un clic.
            'services' => $customer->services()->with('plan')->where(fn ($q) => $q->whereIn('status', ['pending', 'active', 'failed'])
                ->orWhere(fn ($q) => $q->where('provider', 'whm')->where('status', 'expired')))->latest('id')->get(),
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
