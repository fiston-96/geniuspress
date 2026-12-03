@php use App\Platform\Labels; use App\Platform\Money; @endphp
{{-- Commandes (tableau de bord et liste) : numéro et date, client, montant, état en pastille. --}}
<div class="mt-3 overflow-x-auto rounded-2xl border border-line bg-white">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-line text-xs uppercase">
            <tr><th class="px-4 py-3">{{ __('Commande') }}</th><th class="px-4 py-3">{{ __('Client') }}</th><th class="px-4 py-3 text-right">{{ __('Montant') }}</th><th class="px-4 py-3">{{ __('État') }}</th></tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
        @forelse ($orders as $order)
            <tr>
                <td class="whitespace-nowrap px-4 py-3">
                    <a href="{{ route('console.orders.show', $order) }}" class="gp-mono font-medium text-night hover:text-brand-700">{{ $order->number }}</a>
                    <span class="block text-xs text-slate-500" title="{{ $order->created_at->isoFormat('lll') }}">{{ $order->created_at->isoFormat('ll') }}</span>
                </td>
                <td class="px-4 py-3">
                    <a href="{{ route('console.customers.show', $order->customer) }}" class="flex min-w-0 items-center gap-2.5 hover:text-brand-700">
                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-paper text-[11px] font-bold text-night">{{ mb_strtoupper(mb_substr($order->customer->name, 0, 1)) }}</span>
                        <span class="truncate">{{ $order->customer->name }}</span>
                    </a>
                </td>
                <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-night">{{ Money::format($order->total, $order->currency) }}</td>
                <td class="whitespace-nowrap px-4 py-3">
                    <span @class(['inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold',
                        'bg-emerald-50 text-emerald-700' => $order->status === 'paid',
                        'bg-amber-50 text-amber-800' => $order->status === 'pending',
                        'bg-red-50 text-red-700' => $order->status === 'failed',
                        'bg-slate-100 text-slate-600' => ! in_array($order->status, ['paid', 'pending', 'failed'], true)])>
                        <span class="h-1.5 w-1.5 rounded-full bg-current"></span>{{ Labels::status($order->status) }}
                    </span>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="px-4 py-10 text-center text-slate-500">{{ __('Aucune commande.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
