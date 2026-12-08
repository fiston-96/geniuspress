@extends('layouts.admin')
@php($editing = $user->exists)
@section('title', $editing ? $user->name : __('Ajouter un utilisateur'))
@section('content')
    <a href="{{ route('admin.users.index') }}" class="text-sm text-slate-500 hover:text-night">← {{ __('Utilisateurs') }}</a>
    <h1 class="mt-2 text-2xl font-semibold tracking-tight text-night">{{ $editing ? $user->name : __('Ajouter un utilisateur') }}</h1>

    <form method="POST" action="{{ $editing ? route('admin.users.update', $user) : route('admin.users.store') }}" class="mt-6 max-w-2xl space-y-6">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="space-y-4 rounded-2xl border border-line bg-white p-6">
            <label class="block text-sm font-medium text-night">{{ __('Nom') }}
                <input name="name" value="{{ old('name', $user->name) }}" required maxlength="120" autocomplete="off" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
            </label>
            @error('name')<p class="text-xs text-red-700">{{ $message }}</p>@enderror
            <label class="block text-sm font-medium text-night">{{ __('Adresse e-mail') }}
                <input type="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="190" autocomplete="off" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
            </label>
            @error('email')<p class="text-xs text-red-700">{{ $message }}</p>@enderror
        </div>

        <fieldset class="rounded-2xl border border-line bg-white p-6">
            <legend class="px-1 text-sm font-semibold text-night">{{ __('Rôle') }}</legend>
            <div class="mt-2 grid gap-3 sm:grid-cols-3">
                @foreach ($roles as $key => $label)
                    <label class="flex cursor-pointer flex-col rounded-xl border border-line p-4 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50/40">
                        <span class="flex items-center gap-2 text-sm font-semibold text-night">
                            <input type="radio" name="role" value="{{ $key }}" @checked(old('role', $user->role) === $key) class="text-brand-600">{{ $label }}
                        </span>
                        <span class="mt-1 text-xs text-slate-500">{{ $help[$key] }}</span>
                    </label>
                @endforeach
            </div>
            @error('role')<p class="mt-2 text-xs text-red-700">{{ $message }}</p>@enderror
        </fieldset>

        @isset($shopRoles)
            <fieldset class="rounded-2xl border border-line bg-white p-6">
                <legend class="px-1 text-sm font-semibold text-night">{{ __('Boutique') }}</legend>
                <p class="text-xs text-slate-500">{{ __('Accès à la caisse, au stock et aux finances. Un administrateur a tous les droits de la boutique.') }}</p>
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    <label class="flex cursor-pointer flex-col rounded-xl border border-line p-4 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50/40">
                        <span class="flex items-center gap-2 text-sm font-semibold text-night"><input type="radio" name="shop_role" value="" @checked(! old('shop_role', $user->shop_role)) class="text-brand-600">{{ __('Aucun accès') }}</span>
                    </label>
                    @foreach ($shopRoles as $key => $label)
                        <label class="flex cursor-pointer flex-col rounded-xl border border-line p-4 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50/40">
                            <span class="flex items-center gap-2 text-sm font-semibold text-night"><input type="radio" name="shop_role" value="{{ $key }}" @checked(old('shop_role', $user->shop_role) === $key) class="text-brand-600">{{ $label }}</span>
                            <span class="mt-1 text-xs text-slate-500">{{ $shopHelp[$key] }}</span>
                        </label>
                    @endforeach
                </div>
                @error('shop_role')<p class="mt-2 text-xs text-red-700">{{ $message }}</p>@enderror
                <label class="mt-4 block text-sm font-medium text-night">{{ __('Magasin') }}
                    <select name="shop_location_id" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                        <option value="">{{ __('Tous les magasins') }}</option>
                        @foreach ($shopLocations as $id => $name)
                            <option value="{{ $id }}" @selected((int) old('shop_location_id', $user->shop_location_id) === $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                    <span class="mt-1 block text-xs font-normal text-slate-500">{{ __('Caissier, magasinier ou comptable rattaché à un magasin : il ne voit que celui-ci.') }}</span>
                </label>
                @if (\App\Commerce\Commerce::feature('commissions'))
                    <label class="mt-4 block text-sm font-medium text-night">{{ __('Commission sur ses ventes (%)') }}
                        <input type="number" name="shop_commission" value="{{ old('shop_commission', $user->shop_commission !== null ? (float) $user->shop_commission : '') }}" min="0" max="100" step="0.01" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                        <span class="mt-1 block text-xs font-normal text-slate-500">{{ __('Calculée hors taxe. Le taux d’une catégorie de produits, s’il existe, passe avant.') }}</span>
                    </label>
                @endif
            </fieldset>
        @endisset

        @unless ($editing)
            <fieldset class="space-y-4 rounded-2xl border border-line bg-white p-6">
                <legend class="px-1 text-sm font-semibold text-night">{{ __('Mot de passe') }}</legend>
                <label class="flex items-start gap-3 text-sm">
                    <input type="radio" name="invite" value="1" @checked(old('invite', '1') === '1') class="mt-0.5 text-brand-600">
                    <span><span class="font-medium text-night">{{ __('Envoyer une invitation par e-mail') }}</span><br><span class="text-xs text-slate-500">{{ __('La personne reçoit un lien et choisit elle-même son mot de passe. Recommandé.') }}</span></span>
                </label>
                <label class="flex items-start gap-3 text-sm">
                    <input type="radio" name="invite" value="0" @checked(old('invite', '1') === '0') class="mt-0.5 text-brand-600">
                    <span><span class="font-medium text-night">{{ __('Définir le mot de passe maintenant') }}</span><br><span class="text-xs text-slate-500">{{ __('Au moins 10 caractères, avec des lettres et des chiffres. Communiquez-le de façon sûre.') }}</span></span>
                </label>
                <div id="password-fields" class="grid gap-3 sm:grid-cols-2" @if (old('invite', '1') === '1') hidden @endif>
                    <label class="block text-sm">{{ __('Mot de passe') }}
                        <input type="password" name="password" autocomplete="new-password" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm">
                    </label>
                    <label class="block text-sm">{{ __('Confirmation') }}
                        <input type="password" name="password_confirmation" autocomplete="new-password" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm">
                    </label>
                </div>
                @error('password')<p class="text-xs text-red-700">{{ $message }}</p>@enderror
            </fieldset>
            <script>
                document.querySelectorAll('input[name=invite]').forEach((r) => r.addEventListener('change', () => {
                    document.getElementById('password-fields').hidden = r.value === '1' && r.checked;
                }));
            </script>
        @else
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-line bg-white p-6 text-sm">
                <div>
                    <p class="font-semibold text-night">{{ __('Mot de passe') }}</p>
                    <p class="text-xs text-slate-500">{{ __('Dernière connexion :') }} {{ $user->last_login_at?->translatedFormat('j M Y, H:i') ?? __('Jamais') }}</p>
                </div>
                <button form="send-link" class="inline-flex items-center gap-2 rounded-lg border border-line px-3 py-2 font-medium text-night hover:bg-paper"><x-icon name="key-round" class="h-4 w-4" />{{ __('Envoyer un lien pour choisir le mot de passe') }}</button>
            </div>
        @endunless

        <button class="rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">{{ $editing ? __('Enregistrer') : __('Ajouter') }}</button>
    </form>

    @if ($editing)
        <form id="send-link" method="POST" action="{{ route('admin.users.link', $user) }}" class="hidden">@csrf</form>
    @endif
@endsection
