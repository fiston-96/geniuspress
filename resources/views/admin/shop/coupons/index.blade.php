@extends('layouts.admin')
@section('title', __('Codes promo'))
@section('content')
    @php
        use App\Commerce\Money;
    @endphp
    <a href="{{ route('admin.shop.online') }}" class="text-sm text-slate-500 hover:text-night">← {{ __('Vente en ligne') }}</a>
    <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-night">{{ __('Codes promo') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ __('Le client saisit le code dans son panier. La remise est reprise sur la commande et sur la facture.') }}</p>
        </div>
        <a href="{{ route('admin.shop.coupons.create') }}" class="grid h-10 w-10 place-items-center rounded-lg bg-brand-600 text-white hover:bg-brand-700" title="{{ __('Nouveau code promo') }}" aria-label="{{ __('Nouveau code promo') }}"><x-icon name="plus" /></a>
    </div>
    @include('admin.shop.partials.errors')

    <div class="mt-6 overflow-x-auto rounded-2xl border border-line bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase tracking-wide text-slate-500">
                <tr><th class="px-4 py-3">{{ __('Code') }}</th><th class="px-4 py-3">{{ __('Avantage') }}</th><th class="px-4 py-3">{{ __('Conditions') }}</th><th class="px-4 py-3">{{ __('Validité') }}</th><th class="px-4 py-3 text-right">{{ __('Utilisations') }}</th><th class="px-4 py-3 text-right">{{ __('Remises accordées') }}</th><th class="px-4 py-3"></th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($coupons as $coupon)
                    @php
                        [$state, $tone] = match (true) {
                            ! $coupon->is_active => [__('Inactif'), 'bg-slate-100 text-slate-500'],
                            $coupon->ends_at && $coupon->ends_at->lt(today()) => [__('Terminé'), 'bg-slate-100 text-slate-500'],
                            $coupon->max_uses !== null && $coupon->orders_count >= $coupon->max_uses => [__('Épuisé'), 'bg-slate-100 text-slate-500'],
                            $coupon->starts_at && $coupon->starts_at->gt(today()) => [__('À venir'), 'bg-amber-50 text-amber-800'],
                            default => [__('En cours'), 'bg-emerald-50 text-emerald-700'],
                        };
                        $conditions = array_filter([
                            (float) $coupon->min_total > 0 ? __('Dès :amount', ['amount' => Money::format($coupon->min_total)]) : null,
                            $coupon->category?->name,
                            $coupon->max_per_customer ? __(':count par client', ['count' => $coupon->max_per_customer]) : null,
                        ]);
                    @endphp
                    <tr class="hover:bg-paper/60">
                        <td class="px-4 py-3"><a href="{{ route('admin.shop.coupons.edit', $coupon) }}" class="font-mono font-semibold text-night hover:underline">{{ $coupon->code }}</a> <span class="ml-2 rounded-full px-2 py-0.5 text-xs {{ $tone }}">{{ $state }}</span></td>
                        <td class="px-4 py-3">{{ $coupon->advantage() }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $conditions ? implode(' · ', $conditions) : '—' }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $coupon->starts_at || $coupon->ends_at ? ($coupon->starts_at?->format('d/m/Y') ?? '…').' → '.($coupon->ends_at?->format('d/m/Y') ?? '…') : __('Sans limite') }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $coupon->orders_count }}{{ $coupon->max_uses !== null ? ' / '.$coupon->max_uses : '' }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ Money::format($coupon->orders_sum_discount_total ?? 0) }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.shop.coupons.edit', $coupon) }}" class="inline-grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-paper hover:text-night" title="{{ __('Modifier') }}" aria-label="{{ __('Modifier :name', ['name' => $coupon->code]) }}"><x-icon name="pencil" class="h-4 w-4" /></a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-10 text-center text-slate-500">{{ __('Aucun code promo pour l’instant.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $coupons->links() }}</div>
@endsection
