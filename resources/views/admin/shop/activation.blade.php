@extends('layouts.admin')
@section('title', __('Boutique'))
@section('content')
    <div class="max-w-2xl">
        <h1 class="text-2xl font-semibold tracking-tight text-night">{{ __('Boutique et gestion commerciale') }}</h1>
        <p class="mt-2 text-sm text-slate-600">{{ __('Gérez votre commerce depuis GeniusPress : catalogue et conditionnements, stock dans plusieurs magasins et dépôts, fournisseurs et achats. La caisse, les factures, les finances et la boutique en ligne arrivent ensuite, sur les mêmes données.') }}</p>
        <ul class="mt-5 grid gap-3 text-sm sm:grid-cols-2">
            @foreach ([['package', __('Produits, catégories, conditionnements (carton, pack, sac…)')], ['boxes', __('Stock par magasin et dépôt, transferts, inventaires')], ['truck', __('Fournisseurs, commandes et réceptions')], ['users', __('Rôles : gérant, caissier, magasinier, comptable')]] as [$icon, $text])
                <li class="flex items-start gap-3 rounded-xl border border-line bg-white p-4"><x-icon :name="$icon" class="h-5 w-5 text-brand-600" /><span>{{ $text }}</span></li>
            @endforeach
        </ul>
        @if ($available)
            <form method="POST" action="{{ route('admin.shop.activate') }}" class="mt-6 flex flex-wrap items-end gap-3 rounded-2xl border border-line bg-white p-6">
                @csrf
                <label class="block text-sm font-medium text-night">{{ __('Devise de la boutique') }}
                    <select name="shop_currency" class="mt-1 block rounded-lg border border-line px-3 py-2 text-sm font-normal">
                        @foreach (array_keys(\App\Commerce\Commerce::CURRENCIES) as $code)<option value="{{ $code }}" @selected($code === 'USD')>{{ $code }}</option>@endforeach
                    </select>
                </label>
                <button class="rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">{{ __('Activer la boutique') }}</button>
            </form>
        @else
            <p class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">{{ __('La boutique n’est pas comprise dans l’offre de ce site. Passez à une offre qui l’inclut pour l’activer.') }}</p>
        @endif
    </div>
@endsection
