<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Commerce\Commerce;
use App\Commerce\Models\Location;
use App\Commerce\Models\Product;
use App\Commerce\Models\Purchase;
use App\Commerce\Models\Stock;
use App\Commerce\Models\StockMovement;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Accueil de la boutique : chiffres du stock, alertes, achats en cours, derniers mouvements. */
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

        $low = Product::query()->active()->where('track_stock', true)->whereNotNull('min_stock')
            ->withSum(['stocks as on_hand' => fn ($q) => $q->when($location, fn ($q2, $id) => $q2->where('location_id', $id))], 'quantity')
            ->with('unit')->get()->filter(fn ($p) => (float) $p->on_hand <= (float) $p->min_stock)->sortBy('on_hand')->take(10);

        return view('admin.shop.dashboard', [
            'products' => Product::query()->active()->count(),
            'locations' => Location::query()->active()->count(),
            'stockValue' => $value,
            'low' => $low,
            'pending' => $user->can('shop.purchases') ? Purchase::query()->with('supplier')->whereIn('status', [Purchase::ORDERED, Purchase::PARTIAL])->latest('id')->limit(5)->get() : collect(),
            'movements' => $user->can('shop.stock') ? StockMovement::query()->with(['product', 'location', 'user'])
                ->when($location, fn ($q, $id) => $q->where('location_id', $id))->latest('id')->limit(10)->get() : collect(),
        ]);
    }
}
