@extends('layouts.admin')
@section('title', __('Achats'))
@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold tracking-tight text-night">{{ __('Achats') }}</h1>
        <a href="{{ route('admin.shop.purchases.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700"><x-icon name="plus" class="h-4 w-4" />{{ __('Nouvel achat') }}</a>
    </div>
    @php($labels = \App\Commerce\Models\Purchase::statusLabels())
    <nav class="mt-6 flex flex-wrap gap-2" aria-label="{{ __('Filtrer par état') }}">
        <a href="{{ route('admin.shop.purchases.index') }}" class="rounded-lg px-3 py-1.5 text-sm font-medium {{ ! $status ? 'bg-night text-white' : 'bg-white text-slate-600 ring-1 ring-line hover:bg-paper' }}">{{ __('Tous') }}</a>
        @foreach ($labels as $key => $label)
            <a href="{{ route('admin.shop.purchases.index', ['statut' => $key]) }}" class="rounded-lg px-3 py-1.5 text-sm font-medium {{ $status === $key ? 'bg-night text-white' : 'bg-white text-slate-600 ring-1 ring-line hover:bg-paper' }}">{{ $label }} <span class="opacity-60">{{ $counts[$key] ?? 0 }}</span></a>
        @endforeach
    </nav>
    <div class="mt-4 overflow-x-auto rounded-2xl border border-line bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase tracking-wide text-slate-500">
                <tr><th class="px-4 py-3">{{ __('Numéro') }}</th><th class="px-4 py-3">{{ __('Fournisseur') }}</th><th class="px-4 py-3">{{ __('Magasin') }}</th><th class="px-4 py-3">{{ __('État') }}</th><th class="px-4 py-3 text-right">{{ __('Total') }}</th><th class="px-4 py-3">{{ __('Date') }}</th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($purchases as $purchase)
                    <tr class="hover:bg-paper/60">
                        <td class="px-4 py-3"><a href="{{ route('admin.shop.purchases.show', $purchase) }}" class="font-medium text-night hover:underline">{{ $purchase->number }}</a></td>
                        <td class="px-4 py-3">{{ $purchase->supplier?->name }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $purchase->location?->name }}</td>
                        <td class="px-4 py-3">@include('admin.shop.partials.status', ['status' => $purchase->status, 'label' => $labels[$purchase->status] ?? $purchase->status])</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ \App\Commerce\Money::format($purchase->total) }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ ($purchase->ordered_at ?? $purchase->created_at)?->format('d/m/Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">{{ __('Aucun achat pour l’instant.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $purchases->links() }}</div>
@endsection
