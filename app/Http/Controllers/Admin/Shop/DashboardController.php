<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Commerce\Commerce;
use App\Commerce\Models\Location;
use App\Commerce\Models\Product;
use App\Commerce\Models\Purchase;
use App\Commerce\Models\RegisterSession;
use App\Commerce\Models\Sale;
use App\Commerce\Models\Stock;
use App\Commerce\Models\StockMovement;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Accueil de la boutique : ventes du jour, dettes, caisses ouvertes, chiffres du stock, alertes, achats en cours, derniers mouvements. */
class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $location = Commerce::locationOf($user);
        $stocks = Stock::query()->when($location, fn ($q, $id) => $q->where('location_id', $id))
            ->whereHas('product', fn ($q) => $q->where('track_stock', true));
        $value = (float) (clone $stocks)->join('shop_products', 'shop_products.id', '=', 'shop_stocks.product_id')
            ->selectRaw('COALESCE(SUM(shop_stocks.quantity * shop_products.cost_price), 0) as v')->value('v');

        $low = Product::query()->active()->sellable()->where('track_stock', true)->whereNotNull('min_stock')
            ->withSum(['stocks as on_hand' => fn ($q) => $q->when($location, fn ($q2, $id) => $q2->where('location_id', $id))], 'quantity')
            ->with('unit')->get()->filter(fn ($p) => (float) $p->on_hand <= (float) $p->min_stock)->sortBy('on_hand')->take(10);

        // Ventes du jour et dettes des clients (périmètre du magasin de l'utilisateur).
        $sales = null;
        if ($user->can('shop.sales') || $user->can('shop.pos')) {
            $valid = Sale::query()->where('status', Sale::VALIDATED)->whereIn('type', [Sale::TICKET, Sale::INVOICE])
                ->when($location, fn ($q, $id) => $q->where('location_id', $id));
            $sales = [
                'today' => (float) (clone $valid)->where('issued_at', '>=', today())->sum('total'),
                'count' => (clone $valid)->where('issued_at', '>=', today())->count(),
                'unpaid' => (float) (clone $valid)->whereRaw('total - paid_total - credited_total > 0.004')->selectRaw('COALESCE(SUM(total - paid_total - credited_total), 0) as v')->value('v'),
                'sessions' => RegisterSession::query()->whereNull('closed_at')->with(['register.location', 'user'])
                    ->when($location, fn ($q, $id) => $q->whereHas('register', fn ($r) => $r->where('location_id', $id)))->get(),
            ];
        }

        return view('admin.shop.dashboard', [
            'sales' => $sales,
            'products' => Product::query()->active()->sellable()->count(),
            'locations' => Location::query()->active()->count(),
            'stockValue' => $value,
            'low' => $low,
            // Lots périmés ou proches de la péremption (option « lots »).
            'expiring' => Commerce::feature('lots') && $user->can('shop.stock') ? [
                'expired' => \App\Commerce\Lots::expiring(0, $location)->whereDate('expires_at', '<', today())->count(),
                'soon' => \App\Commerce\Lots::expiring(null, $location)->whereDate('expires_at', '>=', today())->count(),
            ] : null,
            'pending' => $user->can('shop.purchases') ? Purchase::query()->with('supplier')->whereIn('status', [Purchase::ORDERED, Purchase::PARTIAL])->latest('id')->limit(5)->get() : collect(),
            'movements' => $user->can('shop.stock') ? StockMovement::query()->with(['product', 'location', 'user'])
                ->when($location, fn ($q, $id) => $q->where('location_id', $id))->latest('id')->limit(10)->get() : collect(),
        ]);
    }
}
