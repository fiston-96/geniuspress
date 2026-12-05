@extends('layouts.admin')
@section('title', __('Transferts'))
@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold tracking-tight text-night">{{ __('Stock') }}</h1>
        <a href="{{ route('admin.shop.transfers.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700"><x-icon name="arrow-left-right" class="h-4 w-4" />{{ __('Nouveau transfert') }}</a>
    </div>
    <div class="mt-6">@include('admin.shop.partials.stock-tabs')</div>
    @php($labels = [\App\Commerce\Models\Transfer::DRAFT => __('Brouillon'), \App\Commerce\Models\Transfer::DONE => __('Validé'), \App\Commerce\Models\Transfer::CANCELLED => __('Annulé')])
    <div class="overflow-x-auto rounded-2xl border border-line bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase tracking-wide text-slate-500">
                <tr><th class="px-4 py-3">{{ __('Numéro') }}</th><th class="px-4 py-3">{{ __('De') }}</th><th class="px-4 py-3">{{ __('Vers') }}</th><th class="px-4 py-3">{{ __('Produits') }}</th><th class="px-4 py-3">{{ __('État') }}</th><th class="px-4 py-3">{{ __('Date') }}</th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($transfers as $transfer)
                    <tr class="hover:bg-paper/60">
                        <td class="px-4 py-3"><a href="{{ route('admin.shop.transfers.show', $transfer) }}" class="font-medium text-night hover:underline">{{ $transfer->number }}</a></td>
                        <td class="px-4 py-3">{{ $transfer->from?->name }}</td>
                        <td class="px-4 py-3">{{ $transfer->to?->name }}</td>
                        <td class="px-4 py-3 tabular-nums">{{ $transfer->lines_count }}</td>
                        <td class="px-4 py-3">@include('admin.shop.partials.status', ['status' => $transfer->status, 'label' => $labels[$transfer->status] ?? $transfer->status])</td>
                        <td class="px-4 py-3 text-slate-500">{{ ($transfer->done_at ?? $transfer->created_at)?->format('d/m/Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">{{ __('Aucun transfert pour l’instant.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $transfers->links() }}</div>
@endsection
