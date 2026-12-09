<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Commerce\Commerce;
use App\Commerce\Models\ShopLog;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Journal de la boutique (shop_logs, jamais modifié) : avoirs, annulations, remises forcées, caisses
 * clôturées, remboursements… filtré par action, personne et période. Gérant et comptable.
 */
class LogController extends Controller
{
    /** Pages de l'administration où ouvrir l'objet d'une ligne du journal. */
    private const LINKS = [
        'Sale' => 'admin.shop.sales.show', 'Order' => 'admin.shop.orders.show', 'Customer' => 'admin.shop.customers.show',
        'Purchase' => 'admin.shop.purchases.show', 'Account' => 'admin.shop.accounts.show',
        'Product' => 'admin.shop.products.edit', 'StockCount' => 'admin.shop.counts.edit',
    ];

    public function index(Request $request)
    {
        $labels = ShopLog::actionLabels();
        $filters = $request->validate([
            'action' => ['nullable', 'string', 'max:60'], 'user' => ['nullable', 'integer'],
            'du' => ['nullable', 'date'], 'au' => ['nullable', 'date'],
        ]);
        // Utilisateur rattaché à un magasin : les actions des personnes de ce magasin seulement.
        $forced = Commerce::locationOf($request->user());
        $logs = ShopLog::query()->with('user')
            ->when($filters['action'] ?? null, fn ($q, $a) => $q->where('action', $a))
            ->when($filters['user'] ?? null, fn ($q, $u) => $q->where('user_id', $u))
            ->when($filters['du'] ?? null, fn ($q, $d) => $q->where('created_at', '>=', \Illuminate\Support\Carbon::parse($d)->startOfDay()))
            ->when($filters['au'] ?? null, fn ($q, $d) => $q->where('created_at', '<=', \Illuminate\Support\Carbon::parse($d)->endOfDay()))
            ->when($forced, fn ($q, $id) => $q->whereIn('user_id', User::query()->where('shop_location_id', $id)->select('id')))
            ->latest('id')->paginate(50)->withQueryString();

        return view('admin.shop.logs.index', [
            'logs' => $logs, 'labels' => $labels, 'filters' => $filters,
            'users' => User::query()->whereIn('id', ShopLog::query()->whereNotNull('user_id')->select('user_id')->distinct())->orderBy('name')->get(['id', 'name']),
            'link' => fn (ShopLog $log) => isset(self::LINKS[$log->subject_type]) && $log->subject_id ? route(self::LINKS[$log->subject_type], $log->subject_id) : null,
        ]);
    }
}
