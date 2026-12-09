<?php

namespace App\Http\Controllers;

use App\Commerce\Commerce;
use App\Commerce\Models\Sale;

/** Document de la boutique ouvert depuis l'e-mail du client (lien signé, aucune connexion). */
class ShopDocumentController extends Controller
{
    public function show(Sale $sale)
    {
        abort_unless(Commerce::enabled() && $sale->number && in_array($sale->status, [Sale::VALIDATED, Sale::CONVERTED], true), 404);
        $sale->load(['customer', 'location', 'user', 'parent', 'lines.product.unit', 'payments' => fn ($q) => $q->whereNull('cancelled_at')]);

        return response()->view('admin.shop.print.document', [
            'sale' => $sale, 'delivery' => false, 'shop' => Commerce::identity(),
            'loyalty' => \App\Commerce\Loyalty::summary($sale), 'autoprint' => false, 'change' => 0.0, 'changeCurrency' => null,
        ])->header('X-Robots-Tag', 'noindex, nofollow')->header('Referrer-Policy', 'no-referrer');
    }
}
