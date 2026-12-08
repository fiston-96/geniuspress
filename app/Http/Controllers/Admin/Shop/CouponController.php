<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Commerce\Models\Category;
use App\Commerce\Models\Coupon;
use App\Commerce\Models\Order;
use App\Commerce\Online\Coupons;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Codes promo de la boutique en ligne : avantage, conditions, dates et nombre d'utilisations. */
class CouponController extends Controller
{
    public function index()
    {
        $active = fn ($q) => $q->where('status', '!=', Order::CANCELLED);

        return view('admin.shop.coupons.index', [
            'coupons' => Coupon::query()->with('category')->withCount(['orders' => $active])->withSum(['orders' => $active], 'discount_total')->latest('id')->paginate(30),
        ]);
    }

    public function create()
    {
        return $this->form(new Coupon(['kind' => Coupon::PERCENT, 'is_active' => true]));
    }

    public function store(Request $request)
    {
        Coupon::create($this->validated($request));

        return redirect()->route('admin.shop.coupons.index')->with('status', __('Code promo créé.'));
    }

    public function edit(Coupon $coupon)
    {
        return $this->form($coupon);
    }

    /** Les commandes déjà passées gardent la remise obtenue. */
    public function update(Request $request, Coupon $coupon)
    {
        $coupon->update($this->validated($request, $coupon));

        return redirect()->route('admin.shop.coupons.index')->with('status', __('Code promo enregistré.'));
    }

    public function destroy(Coupon $coupon)
    {
        $coupon->delete();

        return redirect()->route('admin.shop.coupons.index')->with('status', __('Code promo supprimé.'));
    }

    private function form(Coupon $coupon)
    {
        return view('admin.shop.coupons.form', ['coupon' => $coupon, 'categories' => Category::query()->orderBy('name')->get(['id', 'name'])]);
    }

    private function validated(Request $request, ?Coupon $coupon = null): array
    {
        $request->merge(['code' => Coupons::normalize(is_string($request->input('code')) ? $request->input('code') : '')]);
        $shipping = $request->input('kind') === Coupon::SHIPPING;
        $data = $request->validate([
            'code' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[A-Z0-9_-]+$/D', Rule::unique('shop_coupons', 'code')->ignore($coupon)],
            'kind' => ['required', Rule::in(Coupon::KINDS)],
            'value' => [$shipping ? 'nullable' : 'required', 'numeric', 'gt:0', $request->input('kind') === Coupon::PERCENT ? 'max:100' : 'max:1000000000'],
            'min_total' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'category_id' => ['nullable', 'integer', Rule::exists('shop_categories', 'id')],
            'starts_at' => ['nullable', 'date_format:Y-m-d'],
            'ends_at' => array_merge(['nullable', 'date_format:Y-m-d'], $request->filled('starts_at') ? ['after_or_equal:starts_at'] : []),
            'max_uses' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'max_per_customer' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ], ['code.regex' => __('Le code ne contient que des lettres sans accent, des chiffres, « - » et « _ ».')], [
            'code' => __('code'), 'value' => __('valeur'), 'ends_at' => __('date de fin'), 'starts_at' => __('date de début'),
        ]);

        return [
            'code' => $data['code'], 'kind' => $data['kind'],
            'value' => $shipping ? 0 : round((float) $data['value'], 2),
            'min_total' => round((float) ($data['min_total'] ?? 0), 2),
            'category_id' => $data['category_id'] ?? null,
            'starts_at' => $data['starts_at'] ?? null, 'ends_at' => $data['ends_at'] ?? null,
            'max_uses' => $data['max_uses'] ?? null, 'max_per_customer' => $data['max_per_customer'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
