@extends('layouts.admin')
@section('title', __('Fournisseurs'))
@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold tracking-tight text-night">{{ __('Fournisseurs') }}</h1>
        <a href="{{ route('admin.shop.suppliers.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700"><x-icon name="plus" class="h-4 w-4" />{{ __('Nouveau fournisseur') }}</a>
    </div>
    <form method="GET" class="mt-6">
        <div class="relative w-full sm:w-80">
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Nom, contact ou téléphone') }}" aria-label="{{ __('Rechercher') }}" class="w-full rounded-lg border border-line py-2 pl-9 pr-3 text-sm">
        </div>
    </form>
    <div class="mt-4 overflow-x-auto rounded-2xl border border-line bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase tracking-wide text-slate-500">
                <tr><th class="px-4 py-3">{{ __('Fournisseur') }}</th><th class="px-4 py-3">{{ __('Contact') }}</th><th class="px-4 py-3 text-right">{{ __('Achats') }}</th><th class="px-4 py-3 text-right">{{ __('Reste dû') }}</th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($suppliers as $supplier)
                    <tr @class(['hover:bg-paper/60', 'opacity-60' => ! $supplier->is_active])>
                        <td class="px-4 py-3"><a href="{{ route('admin.shop.suppliers.edit', $supplier) }}" class="font-medium text-night hover:underline">{{ $supplier->name }}</a>@unless ($supplier->is_active)<span class="ml-2 text-xs text-slate-500">{{ __('inactif') }}</span>@endunless</td>
                        <td class="px-4 py-3 text-slate-600">{{ collect([$supplier->contact_name, $supplier->phone])->filter()->join(' · ') ?: '—' }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $supplier->purchases_count }}</td>
                        <td class="px-4 py-3 text-right tabular-nums {{ (float) $supplier->due > 0 ? 'font-medium text-night' : 'text-slate-400' }}">{{ \App\Commerce\Money::format($supplier->due) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-10 text-center text-slate-500">{{ __('Aucun fournisseur pour l’instant.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $suppliers->links() }}</div>
@endsection
