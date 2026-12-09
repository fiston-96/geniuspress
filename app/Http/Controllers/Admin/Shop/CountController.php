<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Commerce\Commerce;
use App\Commerce\Models\Location;
use App\Commerce\Models\Product;
use App\Commerce\Models\ShopLog;
use App\Commerce\Models\Stock as StockRow;
use App\Commerce\Models\StockCount;
use App\Commerce\Sequence;
use App\Commerce\Stock;
use App\Commerce\StockException;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Inventaires : la liste des produits d'un magasin (ou d'une catégorie) est figée, on saisit
 * les quantités comptées, la validation ajuste le stock. Un produit laissé vide n'est pas touché.
 */
class CountController extends Controller
{
    public function index(Request $request)
    {
        $forced = Commerce::locationOf($request->user());

        return view('admin.shop.counts.index', [
            'counts' => StockCount::query()->with(['location', 'user'])->withCount('lines')
                ->when($forced, fn ($q, $id) => $q->where('location_id', $id))->latest('id')->paginate(30),
            'locations' => Location::query()->active()->when($forced, fn ($q, $id) => $q->whereKey($id))->orderBy('name')->get(),
            'categories' => \App\Commerce\Models\Category::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'location_id' => ['required', 'integer', Rule::exists('shop_locations', 'id')->where('is_active', true)],
            'category_id' => ['nullable', 'integer', Rule::exists('shop_categories', 'id')],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        $forced = Commerce::locationOf($request->user());
        abort_if($forced && $forced !== (int) $data['location_id'], 403);

        $count = DB::transaction(function () use ($data, $request) {
            $count = StockCount::create(['number' => Sequence::next('count'), 'location_id' => $data['location_id'], 'note' => $data['note'] ?? null, 'user_id' => $request->user()->id]);
            $stock = StockRow::query()->where('location_id', $data['location_id'])->pluck('quantity', 'product_id');
            Product::query()->active()->sellable()->where('track_stock', true)
                ->when($data['category_id'] ?? null, fn ($q, $id) => $q->where('category_id', $id))
                ->orderBy('name')->pluck('id')
                ->each(fn ($id) => $count->lines()->create(['product_id' => $id, 'expected' => (float) ($stock[$id] ?? 0)]));

            return $count;
        });

        return redirect()->route('admin.shop.counts.edit', $count);
    }

    public function edit(Request $request, StockCount $count)
    {
        $this->authorizeLocation($request, $count);
        $count->load(['location', 'user', 'lines.product.unit']);

        return view('admin.shop.counts.edit', ['count' => $count]);
    }

    /** Enregistre les quantités comptées ; « apply » valide l'inventaire. */
    public function update(Request $request, StockCount $count)
    {
        $this->authorizeLocation($request, $count);
        abort_unless($count->status === StockCount::DRAFT, 422);
        $data = $request->validate(['counted' => ['nullable', 'array'], 'counted.*' => ['nullable', 'numeric', 'min:0', 'max:100000000']]);
        foreach ($count->lines as $line) {
            if (array_key_exists($line->id, $data['counted'] ?? [])) {
                $value = $data['counted'][$line->id];
                $value = $value === null || $value === '' ? null : round((float) $value, 3);
                // Heure du comptage : seulement quand le chiffre change (un nouvel enregistrement ne la décale pas).
                if ($value === null || $line->counted === null || abs((float) $line->counted - $value) > 0.0005) {
                    $line->update(['counted' => $value, 'counted_at' => $value === null ? null : now()]);
                }
            }
        }
        if ($request->boolean('apply')) {
            try {
                $changed = Stock::applyCount($count);
                ShopLog::record('stock.counted', $count, ['number' => $count->number, 'adjusted' => $changed]);
            } catch (StockException $e) {
                return back()->withErrors(['count' => $e->getMessage()]);
            }

            return redirect()->route('admin.shop.counts.edit', $count)->with('status', trans_choice('Inventaire validé : :count produit ajusté.|Inventaire validé : :count produits ajustés.', $changed, ['count' => $changed]));
        }

        return back()->with('status', __('Quantités enregistrées.'));
    }

    /** Un utilisateur rattaché à un magasin ne voit ni ne valide l'inventaire d'un autre magasin. */
    private function authorizeLocation(Request $request, StockCount $count): void
    {
        $forced = Commerce::locationOf($request->user());
        abort_if($forced && $forced !== (int) $count->location_id, 403);
    }
}
