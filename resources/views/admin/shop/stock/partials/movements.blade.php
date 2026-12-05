{{-- Liste de mouvements de stock : $movements, $showProduct (défaut : oui) --}}
@php($showProduct = $showProduct ?? true)
@php($labels = \App\Commerce\Models\StockMovement::typeLabels())
@if ($movements->isEmpty())
    <p class="mt-3 text-sm text-slate-500">{{ __('Aucun mouvement.') }}</p>
@else
    <div class="mt-3 overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="py-2 pr-3">{{ __('Date') }}</th>
                    @if ($showProduct)<th class="py-2 pr-3">{{ __('Produit') }}</th>@endif
                    <th class="py-2 pr-3">{{ __('Magasin') }}</th>
                    <th class="py-2 pr-3">{{ __('Type') }}</th>
                    <th class="py-2 pr-3 text-right">{{ __('Quantité') }}</th>
                    <th class="py-2 pr-3 text-right">{{ __('Solde') }}</th>
                    <th class="py-2 pr-3">{{ __('Par') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($movements as $m)
                    <tr>
                        <td class="whitespace-nowrap py-2 pr-3 text-slate-500">{{ $m->created_at?->format('d/m/Y H:i') }}</td>
                        @if ($showProduct)<td class="py-2 pr-3">{{ $m->product?->name ?? '—' }}</td>@endif
                        <td class="py-2 pr-3 text-slate-600">{{ $m->location?->name }}</td>
                        <td class="py-2 pr-3"><span class="rounded-full bg-paper px-2 py-0.5 text-xs text-slate-700">{{ $labels[$m->type] ?? $m->type }}</span>@if ($m->note)<span class="ml-1 text-xs text-slate-500">{{ $m->note }}</span>@endif</td>
                        <td class="whitespace-nowrap py-2 pr-3 text-right tabular-nums {{ (float) $m->quantity < 0 ? 'text-red-700' : 'text-emerald-700' }}">{{ (float) $m->quantity > 0 ? '+' : '' }}{{ \App\Commerce\Money::quantity($m->quantity) }}</td>
                        <td class="whitespace-nowrap py-2 pr-3 text-right tabular-nums">{{ \App\Commerce\Money::quantity($m->balance) }}</td>
                        <td class="py-2 pr-3 text-slate-500">{{ $m->user?->name ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
