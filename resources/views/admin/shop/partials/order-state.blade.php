{{-- Pastilles d'une commande en ligne : statut et paiement. $order --}}
<span class="inline-flex flex-wrap gap-1">
    <span @class(['inline-flex rounded-full px-2 py-0.5 text-xs font-medium',
        'bg-sky-50 text-sky-800' => $order->status === 'new',
        'bg-amber-50 text-amber-800' => in_array($order->status, ['confirmed', 'ready'], true),
        'bg-emerald-50 text-emerald-800' => $order->status === 'completed',
        'bg-red-50 text-red-700' => $order->status === 'cancelled'])>{{ $order->statusLabel() }}</span>
    @if ($order->status !== 'cancelled')
        <span @class(['inline-flex rounded-full px-2 py-0.5 text-xs font-medium', 'bg-emerald-50 text-emerald-800' => $order->isPaid(), 'bg-slate-100 text-slate-700' => ! $order->isPaid()])>{{ $order->isPaid() ? __('Payée') : __('Non payée') }}</span>
    @endif
</span>
