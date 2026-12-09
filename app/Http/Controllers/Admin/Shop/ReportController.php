<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Commerce\Accounts;
use App\Commerce\Commerce;
use App\Commerce\Csv;
use App\Commerce\Models\Location;
use App\Commerce\Period;
use App\Commerce\Reports;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Rapports : résultat de la période, puis un tableau par sujet, imprimable et exportable en CSV. */
class ReportController extends Controller
{
    public function index(Request $request)
    {
        Accounts::ensure();
        $reports = $this->reports($request);
        $previous = $reports->period->previous();

        return view('admin.shop.reports.index', $this->filters($request, $reports) + [
            'result' => $reports->result(), 'before' => $reports->result($previous), 'previous' => $previous,
            'points' => $reports->chart(), 'catalog' => Reports::catalog(),
        ]);
    }

    public function show(Request $request, string $report)
    {
        Accounts::ensure();
        $catalog = Reports::catalog();
        abort_unless(isset($catalog[$report]), 404);
        $reports = $this->reports($request);
        $by = array_key_exists((string) $request->query('par'), Reports::groupsOf($report)) ? $request->query('par') : 'jour';
        $table = $reports->table($report, ['par' => $by, 'bas' => $request->boolean('bas')]);

        if ($request->query('format') === 'csv') {
            $keys = array_keys($table['columns']);
            $rows = array_map(fn ($row) => array_map(fn ($k) => $row[$k] ?? '', $keys), $table['rows']);
            $rows[] = array_map(fn ($k, $i) => $i === 0 ? __('Total') : ($table['totals'][$k] ?? ''), $keys, array_keys($keys));
            $name = Reports::isSnapshot($report) ? now()->toDateString() : $reports->period->from->toDateString().'-'.$reports->period->to->toDateString();

            return Csv::download('rapport-'.$report.(Reports::groupsOf($report) ? '-'.$by : '').'-'.$name, array_column($table['columns'], 0), $rows);
        }

        return view('admin.shop.reports.show', $this->filters($request, $reports) + [
            'report' => $report, 'title' => $catalog[$report][0], 'help' => $catalog[$report][1], 'table' => $table, 'by' => $by, 'low' => $request->boolean('bas'), 'snapshot' => Reports::isSnapshot($report),
        ]);
    }

    private function reports(Request $request): Reports
    {
        $location = Commerce::locationOf($request->user()) ?? ($request->integer('magasin') ?: null);

        return new Reports(Period::fromRequest($request), $location && Location::query()->whereKey($location)->exists() ? $location : Commerce::locationOf($request->user()));
    }

    private function filters(Request $request, Reports $reports): array
    {
        $locations = Location::query()->orderBy('name')->pluck('name', 'id');

        return [
            'period' => $reports->period, 'location' => $reports->location, 'locationName' => $locations[$reports->location] ?? null,
            'locations' => Commerce::locationOf($request->user()) || $locations->count() < 2 ? collect() : $locations,
        ];
    }
}
