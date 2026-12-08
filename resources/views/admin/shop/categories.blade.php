@extends('layouts.admin')
@section('title', __('Catégories et unités'))
@section('content')
    <h1 class="text-2xl font-semibold tracking-tight text-night">{{ __('Catalogue') }}</h1>
    <div class="mt-6">@include('admin.shop.partials.catalog-tabs')</div>
    @include('admin.shop.partials.errors')

    <div class="grid grid-cols-1 gap-8 xl:grid-cols-[minmax(0,1fr)_24rem]">
        <section>
            <h2 class="text-lg font-semibold text-night">{{ __('Catégories') }}</h2>
            <div class="mt-3 space-y-2">
                @foreach ($categories as $category)
                    <div class="flex flex-wrap items-center gap-2 rounded-xl border border-line bg-white p-3">
                        <form method="POST" action="{{ route('admin.shop.categories.update', $category) }}" class="flex flex-1 flex-wrap items-center gap-2">
                            @csrf @method('PUT')
                            <input name="name" value="{{ $category->name }}" required maxlength="120" aria-label="{{ __('Nom') }}" class="min-w-0 basis-28 flex-1 rounded-lg border border-line px-3 py-2 text-sm">
                            <select name="parent_id" aria-label="{{ __('Catégorie parente') }}" class="min-w-0 max-w-full rounded-lg border border-line px-3 py-2 text-sm">
                                <option value="">{{ __('Aucune (premier niveau)') }}</option>
                                @foreach ($categories->where('id', '!=', $category->id) as $other)<option value="{{ $other->id }}" @selected($category->parent_id === $other->id)>{{ $other->path() }}</option>@endforeach
                            </select>
                            @if (\App\Commerce\Commerce::feature('commissions'))<input type="number" name="commission_rate" value="{{ $category->commission_rate !== null ? (float) $category->commission_rate : '' }}" min="0" max="100" step="0.01" placeholder="{{ __('Com. %') }}" title="{{ __('Commission des vendeurs sur cette catégorie, en % (vide : taux du vendeur)') }}" aria-label="{{ __('Commission des vendeurs sur cette catégorie, en % (vide : taux du vendeur)') }}" class="w-20 rounded-lg border border-line px-2 py-2 text-sm">@endif
                            <span class="text-xs text-slate-500">{{ trans_choice(':count produit|:count produits', $category->products_count, ['count' => $category->products_count]) }}</span>
                            <button class="grid h-9 w-9 place-items-center rounded-lg text-slate-500 hover:bg-paper hover:text-night" title="{{ __('Enregistrer') }}" aria-label="{{ __('Enregistrer') }}"><x-icon name="check" class="h-4 w-4" /></button>
                        </form>
                        <form method="POST" action="{{ route('admin.shop.categories.destroy', $category) }}" onsubmit="return confirm(@js(__('Supprimer cette catégorie ? Ses produits restent, sans catégorie.')))">
                            @csrf @method('DELETE')
                            <button class="grid h-9 w-9 place-items-center rounded-lg text-slate-400 hover:bg-red-50 hover:text-red-700" title="{{ __('Supprimer') }}" aria-label="{{ __('Supprimer') }}"><x-icon name="trash-2" class="h-4 w-4" /></button>
                        </form>
                    </div>
                @endforeach
                <form method="POST" action="{{ route('admin.shop.categories.store') }}" class="flex flex-wrap items-center gap-2 rounded-xl border border-dashed border-line bg-white/60 p-3">
                    @csrf
                    <input name="name" required maxlength="120" placeholder="{{ __('Nouvelle catégorie') }}" aria-label="{{ __('Nom') }}" class="min-w-0 basis-28 flex-1 rounded-lg border border-line px-3 py-2 text-sm">
                    <select name="parent_id" aria-label="{{ __('Catégorie parente') }}" class="min-w-0 max-w-full rounded-lg border border-line px-3 py-2 text-sm">
                        <option value="">{{ __('Aucune (premier niveau)') }}</option>
                        @foreach ($categories as $other)<option value="{{ $other->id }}">{{ $other->path() }}</option>@endforeach
                    </select>
                    @if (\App\Commerce\Commerce::feature('commissions'))<input type="number" name="commission_rate" value="" min="0" max="100" step="0.01" placeholder="{{ __('Com. %') }}" title="{{ __('Commission des vendeurs sur cette catégorie, en % (vide : taux du vendeur)') }}" aria-label="{{ __('Commission des vendeurs sur cette catégorie, en % (vide : taux du vendeur)') }}" class="w-20 rounded-lg border border-line px-2 py-2 text-sm">@endif
                    <button class="grid h-9 w-9 place-items-center rounded-lg bg-brand-600 text-white hover:bg-brand-700" title="{{ __('Ajouter') }}" aria-label="{{ __('Ajouter') }}"><x-icon name="plus" class="h-4 w-4" /></button>
                </form>
            </div>
        </section>

        <section>
            <h2 class="text-lg font-semibold text-night">{{ __('Unités de base') }}</h2>
            <p class="mt-1 text-xs text-slate-500">{{ __('Décimales : 0 pour compter à la pièce, 3 pour vendre au kilo ou au litre.') }}</p>
            <div class="mt-3 space-y-2">
                @foreach ($units as $unit)
                    <form method="POST" action="{{ route('admin.shop.units.update', $unit) }}" class="grid grid-cols-[minmax(0,1fr)_5rem_4rem_2.25rem] items-center *:min-w-0 gap-2 rounded-xl border border-line bg-white p-3">
                        @csrf @method('PUT')
                        <input name="name" value="{{ $unit->name }}" required maxlength="60" aria-label="{{ __('Nom') }}" class="rounded-lg border border-line px-3 py-2 text-sm">
                        <input name="symbol" value="{{ $unit->symbol }}" required maxlength="20" aria-label="{{ __('Symbole') }}" class="rounded-lg border border-line px-2 py-2 text-sm">
                        <input name="decimals" value="{{ $unit->decimals }}" type="number" min="0" max="3" required aria-label="{{ __('Décimales') }}" class="rounded-lg border border-line px-2 py-2 text-sm">
                        <button class="grid h-9 w-9 place-items-center rounded-lg text-slate-500 hover:bg-paper hover:text-night" title="{{ __('Enregistrer') }}" aria-label="{{ __('Enregistrer') }}"><x-icon name="check" class="h-4 w-4" /></button>
                    </form>
                @endforeach
                <form method="POST" action="{{ route('admin.shop.units.store') }}" class="grid grid-cols-[minmax(0,1fr)_5rem_4rem_2.25rem] items-center *:min-w-0 gap-2 rounded-xl border border-dashed border-line bg-white/60 p-3">
                    @csrf
                    <input name="name" required maxlength="60" placeholder="{{ __('Nouvelle unité') }}" aria-label="{{ __('Nom') }}" class="rounded-lg border border-line px-3 py-2 text-sm">
                    <input name="symbol" required maxlength="20" placeholder="{{ __('Symbole') }}" aria-label="{{ __('Symbole') }}" class="rounded-lg border border-line px-2 py-2 text-sm">
                    <input name="decimals" value="0" type="number" min="0" max="3" required aria-label="{{ __('Décimales') }}" class="rounded-lg border border-line px-2 py-2 text-sm">
                    <button class="grid h-9 w-9 place-items-center rounded-lg bg-brand-600 text-white hover:bg-brand-700" title="{{ __('Ajouter') }}" aria-label="{{ __('Ajouter') }}"><x-icon name="plus" class="h-4 w-4" /></button>
                </form>
            </div>
        </section>
    </div>
@endsection
