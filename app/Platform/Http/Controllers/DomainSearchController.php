<?php

namespace App\Platform\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Platform\Domains\DomainService;
use App\Platform\Money;
use App\Platform\PlatformException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Recherche de nom de domaine sur la vitrine (widget des offres) : disponibilité et prix pour
 * chaque extension vendue, sans compte. L'achat se fait ensuite dans l'espace client
 * (connexion ou inscription d'abord). Résultats gardés dix minutes par nom cherché.
 */
class DomainSearchController extends Controller
{
    public const MAX_RESULTS = 8;

    public function __invoke(Request $request, DomainService $domains)
    {
        $data = $request->validate(['q' => ['required', 'string', 'max:120']]);
        $query = mb_strtolower(trim($data['q']));

        try {
            [$label] = DomainService::parse($query);
            $results = Cache::remember('domain-search:'.md5($query), now()->addMinutes(10), fn () => $domains->search($query));
        } catch (PlatformException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }

        return response()->json([
            'label' => $label,
            'results' => array_map(fn (array $r) => [
                'domain' => $r['domain'],
                'available' => $r['available'],
                'price' => Money::short($r['price'], $r['currency']),
                'url' => route('platform.customer.domains', ['q' => $r['domain']]),
            ], array_slice($results, 0, self::MAX_RESULTS)),
        ]);
    }
}
