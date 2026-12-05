{{-- Pastille de règlement d'une vente validée : $sale --}}
@php($state = $sale->paymentState())
@if ($state !== '')
    <span @class(['inline-flex rounded-full px-2 py-0.5 text-xs font-medium',
        'bg-emerald-50 text-emerald-800' => $state === 'paid',
        'bg-amber-50 text-amber-800' => $state === 'partial',
        'bg-red-50 text-red-700' => $state === 'unpaid' && $sale->isOverdue(),
        'bg-slate-100 text-slate-700' => ($state === 'unpaid' && ! $sale->isOverdue()) || $state === 'credited'])>{{ \App\Commerce\Models\Sale::paymentLabels()[$state] }}@if ($state !== 'paid' && $state !== 'credited' && $sale->isOverdue()) · {{ __('échue') }}@endif</span>
@endif
