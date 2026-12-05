@extends('layouts.admin')
@section('title', $transfer->number)
@section('content')
    @php($labels = [\App\Commerce\Models\Transfer::DRAFT => __('Brouillon'), \App\Commerce\Models\Transfer::DONE => __('Validé'), \App\Commerce\Models\Transfer::CANCELLED => __('Annulé')])
    @php($draft = $transfer->status === \App\Commerce\Models\Transfer::DRAFT)
    <a href="{{ route('admin.shop.transfers.index') }}" class="text-sm text-slate-500 hover:text-night">← {{ __('Transferts') }}</a>
    <div class="mt-2 flex flex-wrap items-center gap-3">
        <h1 class="text-2xl font-semibold tracking-tight text-night">{{ $transfer->number }}</h1>
        @include('admin.shop.partials.status', ['status' => $transfer->status, 'label' => $labels[$transfer->status] ?? $transfer->status])
    </div>
    <p class="mt-1 text-sm text-slate-600">{{ collect([$transfer->from?->name.' → '.$transfer->to?->name, $transfer->user?->name, ($transfer->done_at ?? $transfer->created_at)?->format('d/m/Y H:i')])->filter()->join(' · ') }}</p>
    @if ($transfer->note)<p class="mt-2 text-sm text-slate-600">{{ $transfer->note }}</p>@endif
    <div class="mt-6">@include('admin.shop.partials.errors')</div>

    <div class="overflow-x-auto rounded-2xl border border-line bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase tracking-wide text-slate-500">
                <tr><th class="px-4 py-3">{{ __('Produit') }}</th><th class="px-4 py-3 text-right">{{ __('Quantité') }}</th>@if ($draft)<th class="px-4 py-3 text-right">{{ __('Disponible au départ') }}</th>@endif</tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($transfer->lines as $line)
                    @php($available = (float) ($line->product?->stocks->firstWhere('location_id', $transfer->from_location_id)?->quantity ?? 0))
                    <tr>
                        <td class="px-4 py-3">{{ $line->product?->name }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ \App\Commerce\Money::quantity($line->quantity) }} {{ $line->product?->unit?->symbol }}</td>
                        @if ($draft)<td class="px-4 py-3 text-right tabular-nums {{ $available < (float) $line->quantity ? 'font-medium text-red-700' : 'text-slate-600' }}">{{ \App\Commerce\Money::quantity($available) }}</td>@endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($draft)
        <div class="mt-6 flex flex-wrap gap-3">
            <form method="POST" action="{{ route('admin.shop.transfers.confirm', $transfer) }}">@csrf<button class="rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">{{ __('Valider le transfert') }}</button></form>
            <form method="POST" action="{{ route('admin.shop.transfers.cancel', $transfer) }}" onsubmit="return confirm(@js(__('Annuler ce transfert ?')))">@csrf<button class="rounded-lg border border-line bg-white px-5 py-2.5 text-sm font-medium text-red-700 hover:bg-red-50">{{ __('Annuler le transfert') }}</button></form>
        </div>
    @endif
@endsection
