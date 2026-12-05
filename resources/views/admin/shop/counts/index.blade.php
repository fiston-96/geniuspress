@extends('layouts.admin')
@section('title', __('Inventaires'))
@section('content')
    <h1 class="text-2xl font-semibold tracking-tight text-night">{{ __('Stock') }}</h1>
    <div class="mt-6">@include('admin.shop.partials.stock-tabs')</div>
    @include('admin.shop.partials.errors')

    <form method="POST" action="{{ route('admin.shop.counts.store') }}" class="flex flex-wrap items-end gap-3 rounded-2xl border border-line bg-white p-5">
        @csrf
        <label class="block text-sm font-medium text-night">{{ __('Magasin') }}
            <select name="location_id" class="mt-1 block rounded-lg border border-line px-3 py-2 text-sm font-normal">
                @foreach ($locations as $location)<option value="{{ $location->id }}">{{ $location->name }}</option>@endforeach
            </select>
        </label>
        <label class="block text-sm font-medium text-night">{{ __('Catégorie') }}
            <select name="category_id" class="mt-1 block rounded-lg border border-line px-3 py-2 text-sm font-normal">
                <option value="">{{ __('Tous les produits') }}</option>
                @foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->path() }}</option>@endforeach
            </select>
        </label>
        <label class="block min-w-48 flex-1 text-sm font-medium text-night">{{ __('Note') }}
            <input name="note" maxlength="1000" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
        </label>
        <button class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700"><x-icon name="clipboard-list" class="h-4 w-4" />{{ __('Commencer un inventaire') }}</button>
    </form>

    @php($labels = ['draft' => __('En cours'), 'done' => __('Validé'), 'cancelled' => __('Annulé')])
    <div class="mt-6 overflow-x-auto rounded-2xl border border-line bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase tracking-wide text-slate-500">
                <tr><th class="px-4 py-3">{{ __('Numéro') }}</th><th class="px-4 py-3">{{ __('Magasin') }}</th><th class="px-4 py-3">{{ __('Produits') }}</th><th class="px-4 py-3">{{ __('État') }}</th><th class="px-4 py-3">{{ __('Par') }}</th><th class="px-4 py-3">{{ __('Date') }}</th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($counts as $count)
                    <tr class="hover:bg-paper/60">
                        <td class="px-4 py-3"><a href="{{ route('admin.shop.counts.edit', $count) }}" class="font-medium text-night hover:underline">{{ $count->number }}</a></td>
                        <td class="px-4 py-3">{{ $count->location?->name }}</td>
                        <td class="px-4 py-3 tabular-nums">{{ $count->lines_count }}</td>
                        <td class="px-4 py-3">@include('admin.shop.partials.status', ['status' => $count->status, 'label' => $labels[$count->status] ?? $count->status])</td>
                        <td class="px-4 py-3 text-slate-500">{{ $count->user?->name }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ ($count->done_at ?? $count->created_at)?->format('d/m/Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">{{ __('Aucun inventaire pour l’instant.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $counts->links() }}</div>
@endsection
