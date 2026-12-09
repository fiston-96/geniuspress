<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Site\Analytics;
use App\Site\Consent;
use Illuminate\Http\Request;

/** Marketing → Statistiques : audience du site (sans cookie) et codes de suivi externes avec consentement. */
class StatsController extends Controller
{
    public const PERIODS = [7, 30, 90];

    public function index(Request $request)
    {
        $days = in_array($request->integer('jours'), self::PERIODS, true) ? $request->integer('jours') : 30;

        return view('admin.stats', [
            'days' => $days,
            'report' => Analytics::report($days),
            'enabled' => Analytics::enabled(),
            'tracking' => ['ga' => Setting::read('tracking_ga'), 'code' => Setting::read('tracking_code'), 'privacy' => Setting::read('privacy_url')],
        ]);
    }

    public function settings(Request $request)
    {
        if (filled($request->input('tracking_ga'))) {
            $request->merge(['tracking_ga' => strtoupper(trim((string) $request->input('tracking_ga')))]);
        }
        $data = $request->validate([
            'analytics_enabled' => ['sometimes', 'boolean'],
            'tracking_ga' => ['nullable', 'string', 'max:30', 'regex:'.Consent::GA_PATTERN],
            'tracking_code' => ['nullable', 'string', 'max:5000'],
            'privacy_url' => ['nullable', 'string', 'max:500', 'regex:#^(https?://|/(?!/))#'],
        ]);
        Setting::write([
            'analytics_enabled' => $request->boolean('analytics_enabled'),
            'tracking_ga' => isset($data['tracking_ga']) ? strtoupper($data['tracking_ga']) : null,
            'tracking_code' => filled($data['tracking_code'] ?? null) ? trim($data['tracking_code']) : null,
            'privacy_url' => $data['privacy_url'] ?? null,
        ]);

        return back()->with('status', __('Réglages des statistiques enregistrés.'));
    }
}
