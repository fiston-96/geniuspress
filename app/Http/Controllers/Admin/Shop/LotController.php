<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Commerce\Commerce;
use App\Commerce\Lots;
use App\Commerce\Models\Location;
use App\Commerce\Models\Lot;
use App\Commerce\Models\StockMovement;
use App\Commerce\Stock;
use App\Commerce\StockException;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Lots et péremption (option « lots ») : lots en stock, périmés ou proches de la péremption, sortie en perte. */
class LotController extends Controller
{
    public const FILTERS = ['bientot', 'perimes', 'tous'];

    public function index(Request $request)
    {
        abort_unless(Commerce::feature('lots'), 404);
        $filter = in_array($request->query('filtre'), self::FILTERS, true) ? $request->query('filtre') : 'bientot';
        $location = Commerce::locationOf($request->user()) ?? ($request->integer('magasin') ?: null);
        $term = trim((string) $request->query('q'));
        $lots = match ($filter) {
            'perimes' => Lot::query()->where('quantity', '>', 0)->whereNotNull('expires_at')->whereDate('expires_at', '<', today())
                ->whereHas('product', fn ($q) => $q->where('track_lots', true))->when($location, fn ($q, $id) => $q->where('location_id', $id)),
            'tous' => Lot::query()->where('quantity', '>', 0)->whereHas('product', fn ($q) => $q->where('track_lots', true))->when($location, fn ($q, $id) => $q->where('location_id', $id)),
            default => Lots::expiring(null, $location),
        };
        $lots = $lots->with(['product.unit', 'location'])
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('number', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%')
                ->orWhereHas('product', fn ($p) => $p->search($term))))
            ->orderByRaw('expires_at is null')->orderBy('expires_at')->orderBy('id')->paginate(50)->withQueryString();

        return view('admin.shop.lots.index', [
            'lots' => $lots,
            'filter' => $filter,
            'days' => Commerce::expiryDays(),
            'locations' => Commerce::locationOf($request->user()) ? collect() : Location::query()->active()->orderBy('name')->get(),
        ]);
    }

    /** Lot périmé ou abîmé : toute sa quantité sort du stock en perte. */
    public function loss(Request $request, Lot $lot)
    {
        abort_unless(Commerce::feature('lots'), 404);
        $mine = Commerce::locationOf($request->user());
        abort_if($mine && $mine !== $lot->location_id, 403);
        $quantity = (float) $lot->quantity;
        if ($quantity <= 0) {
            return back()->withErrors(['lot' => __('Ce lot est déjà vide.')]);
        }
        try {
            Stock::move($lot->product, $lot->location_id, -$quantity, StockMovement::LOSS, null, null, __('Lot :lot sorti en perte', ['lot' => $lot->label()]), null, ['ids' => [$lot->id]]);
        } catch (StockException $e) {
            return back()->withErrors(['lot' => $e->getMessage()]);
        }

        return back()->with('status', __('Lot sorti du stock en perte : :product, :lot.', ['product' => $lot->product->name, 'lot' => $lot->label()]));
    }
}
