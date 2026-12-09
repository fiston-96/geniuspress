<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Commerce\Commerce;
use App\Commerce\Models\Location;
use App\Commerce\Models\Product;
use App\Commerce\Models\ShopLog;
use App\Commerce\Models\StockMovement;
use App\Commerce\Stock;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** État du stock par magasin, journal des mouvements, ajustements à la main. */
class StockController extends Controller
{
    public function index(Request $request)
    {
        $forced = Commerce::locationOf($request->user());
        $locations = Location::query()->active()->when($forced, fn ($q, $id) => $q->whereKey($id))->orderBy('name')->get();
        $products = Product::query()->active()->sellable()->where('track_stock', true)->with(['unit', 'stocks', 'category'])
            ->search($request->query('q'))
            ->when($request->query('etat') === 'alerte', fn ($q) => $q->whereNotNull('min_stock')
                ->whereRaw('(select coalesce(sum(quantity), 0) from shop_stocks where shop_stocks.product_id = shop_products.id) <= shop_products.min_stock'))
            ->orderBy('name')->paginate(40)->withQueryString();

        return view('admin.shop.stock.index', ['products' => $products, 'locations' => $locations]);
    }

    public function movements(Request $request)
    {
        $forced = Commerce::locationOf($request->user());

        return view('admin.shop.stock.movements', [
            'movements' => StockMovement::query()->with(['product.unit', 'location', 'user'])
                ->when($forced ?? $request->integer('magasin'), fn ($q, $id) => $q->where('location_id', $id))
                ->when($request->integer('produit'), fn ($q, $id) => $q->where('product_id', $id))
                ->when(in_array($request->query('type'), StockMovement::TYPES, true), fn ($q) => $q->where('type', $request->query('type')))
                ->latest('id')->paginate(50)->withQueryString(),
            'locations' => Location::query()->when($forced, fn ($q, $id) => $q->whereKey($id))->orderBy('name')->get(),
            'product' => $request->integer('produit') ? Product::withTrashed()->find($request->integer('produit')) : null,
        ]);
    }

    /** Ajustement : nouvelle quantité comptée, ou entrée/sortie (perte, casse, retour). */
    public function adjust(Request $request, Product $product)
    {
        $data = $request->validate([
            'location_id' => ['required', 'integer', Rule::exists('shop_locations', 'id')->where('is_active', true)],
            'mode' => ['required', Rule::in(['set', 'add', 'remove'])],
            'quantity' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'reason' => ['required', Rule::in([StockMovement::ADJUSTMENT, StockMovement::LOSS, StockMovement::RETURN, StockMovement::INITIAL])],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $forced = Commerce::locationOf($request->user());
        abort_if($forced && $forced !== (int) $data['location_id'], 403);
        abort_unless($product->track_stock, 422, __('Ce produit n’a pas de suivi de stock.'));
        $qty = (float) $data['quantity'];
        $movement = match ($data['mode']) {
            'set' => Stock::set($product, (int) $data['location_id'], $qty, $data['reason'], null, $data['note'] ?? null),
            'add' => Stock::move($product, (int) $data['location_id'], $qty, $data['reason'], null, null, $data['note'] ?? null),
            'remove' => Stock::move($product, (int) $data['location_id'], -$qty, $data['reason'], null, null, $data['note'] ?? null),
        };

        if ($movement) {
            // Correction à la main : au journal de la boutique (qui, quoi, pourquoi), en plus du mouvement de stock.
            ShopLog::record('stock.adjusted', $product, [
                'product' => $product->name, 'location' => (string) Location::query()->whereKey($data['location_id'])->value('name'),
                'reason' => StockMovement::typeLabels()[$data['reason']], 'quantity' => (float) $movement->quantity,
                'balance' => (float) $movement->balance, 'note' => $data['note'] ?? null,
            ]);
        }

        return back()->with('status', $movement ? __('Stock mis à jour.') : __('Aucun changement : la quantité est déjà celle-ci.'));
    }
}
