<?php

namespace App\Platform\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Platform\Console\AiFinance;
use Illuminate\Http\Request;

/** Console → Crédits IA : ventes de crédits, consommation, coût réel, marge, par client et par site. */
class AiFinanceController extends Controller
{
    public function index(Request $request)
    {
        $period = in_array($request->query('periode'), AiFinance::PERIODS, true) ? $request->query('periode') : 'month';
        $finance = new AiFinance($period);

        return view('platform.admin.ai-finance', [
            'finance' => $finance,
            'period' => $period,
            'periods' => AiFinance::labels(),
            'totals' => $finance->totals(),
            'series' => $finance->series(),
            'customers' => $finance->customers(),
            'lowBalances' => $finance->lowBalances(),
        ]);
    }
}
