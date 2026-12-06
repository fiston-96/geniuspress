<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Commerce\Commerce;
use App\Commerce\Models\Location;
use App\Commerce\ProductCsv;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Import et export CSV des produits (App\Commerce\ProductCsv). */
class ProductImportController extends Controller
{
    public function index(Request $request)
    {
        $forced = Commerce::locationOf($request->user());

        return view('admin.shop.products.import', [
            'locations' => Location::query()->active()->when($forced, fn ($q, $id) => $q->whereKey($id))->orderBy('name')->get(),
            'columns' => ProductCsv::COLUMNS,
            'report' => session('import_report'),
        ]);
    }

    public function export(Request $request)
    {
        $location = $request->integer('magasin') ?: Commerce::locationOf($request->user());

        return ProductCsv::export($location ?: null);
    }

    public function import(Request $request)
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
            'stock' => ['nullable', 'boolean'],
            'location_id' => ['nullable', 'integer', Rule::exists('shop_locations', 'id')->where('is_active', true)],
        ], [], ['file' => __('fichier')]);
        $setStock = $request->boolean('stock') && $request->user()->can('shop.stock');
        $location = $setStock && ! empty($data['location_id']) ? Location::query()->find($data['location_id']) : null;
        $forced = Commerce::locationOf($request->user());
        abort_if($location && $forced && $forced !== $location->id, 403);
        $report = ProductCsv::import($request->file('file')->getRealPath(), $location, $setStock);

        return redirect()->route('admin.shop.products.import')->with('import_report', $report)
            ->with('status', __('Import terminé : :created créé(s), :updated mis à jour, :errors erreur(s).', [
                'created' => $report['created'], 'updated' => $report['updated'], 'errors' => count($report['errors']),
            ]));
    }
}
