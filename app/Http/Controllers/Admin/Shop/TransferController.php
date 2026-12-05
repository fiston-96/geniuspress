<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Commerce\Models\Location;
use App\Commerce\Models\Product;
use App\Commerce\Models\Transfer;
use App\Commerce\Sequence;
use App\Commerce\Stock;
use App\Commerce\StockException;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Transferts de marchandise entre magasins et dépôts : brouillon, puis validation (stock déplacé). */
class TransferController extends Controller
{
    public function index()
    {
        return view('admin.shop.transfers.index', [
            'transfers' => Transfer::query()->with(['from', 'to', 'user'])->withCount('lines')->latest('id')->paginate(30),
        ]);
    }

    public function create()
    {
        return view('admin.shop.transfers.create', ['locations' => Location::query()->active()->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'from_location_id' => ['required', 'integer', Rule::exists('shop_locations', 'id')->where('is_active', true)],
            'to_location_id' => ['required', 'integer', 'different:from_location_id', Rule::exists('shop_locations', 'id')->where('is_active', true)],
            'note' => ['nullable', 'string', 'max:1000'],
            'lines' => ['required', 'array', 'min:1', 'max:200'],
            'lines.*.product_id' => ['required', 'integer', Rule::exists('shop_products', 'id')->whereNull('deleted_at')],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0', 'max:100000000'],
        ], [], ['to_location_id' => __('destination'), 'lines' => __('produits')]);
        // Un magasinier rattaché à un magasin n'envoie que depuis celui-ci.
        $forced = \App\Commerce\Commerce::locationOf($request->user());
        abort_if($forced && $forced !== (int) $data['from_location_id'], 403);

        $transfer = DB::transaction(function () use ($data, $request) {
            $transfer = Transfer::create([
                'number' => Sequence::next('transfer'), 'from_location_id' => $data['from_location_id'], 'to_location_id' => $data['to_location_id'],
                'note' => $data['note'] ?? null, 'user_id' => $request->user()->id,
            ]);
            // Une ligne par produit (quantités additionnées), en unités de base.
            foreach (collect($data['lines'])->groupBy('product_id') as $productId => $rows) {
                $transfer->lines()->create(['product_id' => $productId, 'quantity' => round($rows->sum(fn ($r) => (float) $r['quantity']), 3)]);
            }

            return $transfer;
        });
        if ($request->boolean('confirm')) {
            return $this->confirm($transfer);
        }

        return redirect()->route('admin.shop.transfers.show', $transfer)->with('status', __('Transfert enregistré en brouillon.'));
    }

    public function show(Transfer $transfer)
    {
        $transfer->load(['from', 'to', 'user', 'lines.product.unit', 'lines.product.stocks']);

        return view('admin.shop.transfers.show', ['transfer' => $transfer]);
    }

    public function confirm(Transfer $transfer)
    {
        try {
            Stock::transfer($transfer);
        } catch (StockException $e) {
            return redirect()->route('admin.shop.transfers.show', $transfer)->withErrors(['transfer' => $e->getMessage()]);
        }

        return redirect()->route('admin.shop.transfers.show', $transfer)->with('status', __('Transfert validé : le stock a été déplacé.'));
    }

    public function cancel(Transfer $transfer)
    {
        abort_unless($transfer->status === Transfer::DRAFT, 422);
        $transfer->update(['status' => Transfer::CANCELLED]);

        return back()->with('status', __('Transfert annulé.'));
    }
}
