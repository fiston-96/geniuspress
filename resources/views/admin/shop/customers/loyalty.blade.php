{{-- Fidélité : solde de points, carte à QR code, dernières écritures, correction par un gérant. --}}
@php($icon = 'grid h-9 w-9 place-items-center rounded-lg border border-line bg-white text-slate-600 hover:bg-paper hover:text-night')
@php($kinds = \App\Commerce\Models\LoyaltyEntry::kindLabels())
<section class="rounded-2xl border border-line bg-white p-6">
    <div class="flex items-start justify-between gap-4">
        <div class="min-w-0">
            <h2 class="flex items-center gap-2 text-sm font-semibold text-night"><x-icon name="gift" class="h-4 w-4" />{{ __('Fidélité') }}</h2>
            <p class="mt-3 text-2xl font-semibold tabular-nums text-night">{{ __(':points points', ['points' => \App\Commerce\Money::quantity($loyalty['balance'])]) }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ __('soit :amount de remise', ['amount' => \App\Commerce\Money::format(max(0, $loyalty['balance']) * \App\Commerce\Loyalty::value())]) }}</p>
            <div class="mt-4 flex gap-2">
                @if ($loyalty['qr'])
                    <a href="{{ route('admin.shop.customers.card', $customer) }}" target="_blank" class="{{ $icon }}" title="{{ __('Imprimer la carte') }}" aria-label="{{ __('Imprimer la carte') }}"><x-icon name="printer" class="h-4 w-4" /></a>
                    <form method="POST" action="{{ route('admin.shop.customers.card.renew', $customer) }}" onsubmit="return confirm(@js(__('Remplacer la carte ? L’ancien QR code ne marchera plus ; les points sont gardés.')))">@csrf
                        <button class="{{ $icon }}" title="{{ __('Remplacer la carte (perdue ou volée)') }}" aria-label="{{ __('Remplacer la carte (perdue ou volée)') }}"><x-icon name="refresh-cw" class="h-4 w-4" /></button>
                    </form>
                @else
                    <form method="POST" action="{{ route('admin.shop.customers.card.renew', $customer) }}">@csrf
                        <button class="{{ $icon }}" title="{{ __('Créer la carte à QR code') }}" aria-label="{{ __('Créer la carte à QR code') }}"><x-icon name="qr-code" class="h-4 w-4" /></button>
                    </form>
                @endif
            </div>
        </div>
        @if ($loyalty['qr'])<div class="w-28 shrink-0 overflow-hidden rounded-lg border border-line">{!! $loyalty['qr'] !!}</div>@endif
    </div>

    <div class="mt-5 max-h-64 space-y-3 overflow-y-auto border-t border-line pt-4">
        @forelse ($loyalty['entries'] as $entry)
            <div class="flex items-start justify-between gap-3 text-sm">
                <div class="min-w-0">
                    <p class="text-night">{{ $kinds[$entry->kind] ?? $entry->kind }}</p>
                    <p class="truncate text-xs text-slate-500">{{ $entry->created_at?->format('d/m/Y H:i') }}@if ($entry->sale) · <a href="{{ route('admin.shop.sales.show', $entry->sale) }}" class="hover:underline">{{ $entry->sale->number }}</a>@endif @if ($entry->label) · {{ $entry->label }}@endif</p>
                </div>
                <span @class(['shrink-0 tabular-nums', 'text-emerald-700' => $entry->points > 0, 'text-slate-700' => $entry->points < 0])>{{ $entry->points > 0 ? '+' : '−' }}{{ \App\Commerce\Money::quantity(abs($entry->points)) }}</span>
            </div>
        @empty
            <p class="text-sm text-slate-500">{{ __('Aucun point pour l’instant : ils arrivent avec le prochain achat.') }}</p>
        @endforelse
    </div>

    @can('shop.manage')
        <form method="POST" action="{{ route('admin.shop.customers.points', $customer) }}" class="mt-5 flex items-end gap-2 border-t border-line pt-4">
            @csrf
            <label class="block w-24 shrink-0 text-xs font-medium text-night">{{ __('Points (+ ou −)') }}
                <input type="number" name="points" value="{{ old('points') }}" step="1" required class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
            </label>
            <label class="block min-w-0 flex-1 text-xs font-medium text-night">{{ __('Motif') }}
                <input name="reason" value="{{ old('reason') }}" maxlength="190" required class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
            </label>
            <button class="grid h-[38px] w-[38px] shrink-0 place-items-center rounded-lg bg-brand-600 text-white hover:bg-brand-700" title="{{ __('Corriger les points') }}" aria-label="{{ __('Corriger les points') }}"><x-icon name="check" class="h-4 w-4" /></button>
        </form>
    @endcan
</section>
