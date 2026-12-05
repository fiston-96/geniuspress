<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Commerce\Models\Location;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Magasins et dépôts (réglages de la boutique). Un magasin n'est jamais supprimé : on le désactive. */
class LocationController extends Controller
{
    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(Location::TYPES)],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
        ];
    }

    public function store(Request $request)
    {
        Location::create($request->validate($this->rules()) + ['is_active' => true]);

        return back()->with('status', __('Magasin ajouté.'));
    }

    public function update(Request $request, Location $location)
    {
        $data = $request->validate($this->rules() + ['is_active' => ['nullable', 'boolean']]);
        $active = $request->boolean('is_active');
        if (! $active && Location::query()->active()->whereKeyNot($location->id)->doesntExist()) {
            return back()->withErrors(['location' => __('Gardez au moins un magasin actif.')]);
        }
        $location->update($data + ['is_active' => $active]);

        return back()->with('status', __('Magasin enregistré.'));
    }
}
