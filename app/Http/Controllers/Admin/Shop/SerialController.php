<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Commerce\Commerce;
use App\Commerce\Models\Serial;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Numéros de série (option « serials ») : où est un appareil, à qui et quand il a été vendu (garantie). */
class SerialController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(Commerce::feature('serials'), 404);
        $term = trim((string) $request->query('q'));
        $status = array_key_exists((string) $request->query('etat'), Serial::statusLabels()) ? $request->query('etat') : null;
        $serials = Serial::query()->with(['product', 'location', 'purchase.supplier', 'saleLine.sale.customer'])
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('serial', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%')
                ->orWhereHas('product', fn ($p) => $p->search($term))))
            ->when($status, fn ($q, $s) => $q->where('status', $s))
            ->latest('updated_at')->paginate(50)->withQueryString();

        return view('admin.shop.serials.index', ['serials' => $serials, 'status' => $status]);
    }
}
