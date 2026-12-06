@extends('layouts.admin')
@section('title', __('Tarifs'))
@section('content')
    <h1 class="text-2xl font-semibold tracking-tight text-night">{{ __('Tarifs') }}</h1>
    <div class="mt-6">@include('admin.shop.partials.catalog-tabs')</div>
    @include('admin.shop.partials.errors')
    <p class="max-w-3xl text-sm text-slate-500">{{ __('Un tarif regroupe des clients (détaillants, grossistes, revendeurs…) : une remise sur tout le catalogue et des prix fixés par produit, à partir d’une quantité. Le tarif par défaut s’applique aux clients qui n’en ont pas, par exemple pour des prix par quantité.') }}</p>

    <div class="mt-6 max-w-4xl overflow-x-auto rounded-2xl border border-line bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase tracking-wide text-slate-500">
                <tr><th class="px-4 py-3">{{ __('Tarif') }}</th><th class="px-4 py-3 text-right">{{ __('Remise') }}</th><th class="px-4 py-3 text-right">{{ __('Prix fixés') }}</th><th class="px-4 py-3 text-right">{{ __('Clients') }}</th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($lists as $list)
                    <tr class="hover:bg-paper/60">
                        <td class="px-4 py-3"><a href="{{ route('admin.shop.price-lists.edit', $list) }}" class="font-medium text-night hover:underline">{{ $list->name }}</a>
                            @if ($list->is_default)<span class="ml-2 rounded-full bg-brand-50 px-2 py-0.5 text-xs text-brand-700">{{ __('Par défaut') }}</span>@endif
                            @unless ($list->is_active)<span class="ml-2 rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-500">{{ __('Inactif') }}</span>@endunless
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $list->discount !== null && (float) $list->discount > 0 ? rtrim(rtrim(number_format((float) $list->discount, 2, ',', ''), '0'), ',').' %' : '—' }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $list->items_count }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $list->customers_count }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-10 text-center text-slate-500">{{ __('Aucun tarif pour l’instant.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <form method="POST" action="{{ route('admin.shop.price-lists.store') }}" class="mt-4 flex max-w-4xl flex-wrap items-center gap-2 rounded-2xl border border-dashed border-line bg-white/60 p-4">
        @csrf
        <input name="name" required maxlength="80" placeholder="{{ __('Nouveau tarif (Grossistes, Revendeurs…)') }}" aria-label="{{ __('Nom') }}" class="min-w-0 flex-1 rounded-lg border border-line px-3 py-2 text-sm">
        <input name="discount" type="number" min="0" max="100" step="0.01" placeholder="{{ __('Remise %') }}" aria-label="{{ __('Remise (%)') }}" class="w-32 rounded-lg border border-line px-3 py-2 text-sm">
        <button class="grid h-9 w-9 place-items-center rounded-lg bg-brand-600 text-white hover:bg-brand-700" title="{{ __('Ajouter') }}" aria-label="{{ __('Ajouter') }}"><x-icon name="plus" /></button>
    </form>
@endsection
