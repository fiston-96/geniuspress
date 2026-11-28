@extends('layouts.admin')
@section('title', __('Utilisateurs'))
@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-night">{{ __('Utilisateurs') }}</h1>
            <p class="mt-1 max-w-2xl text-sm text-slate-500">{{ __('Les personnes qui ont accès à l’administration. Chacune a un rôle : il décide de ce qu’elle peut voir et modifier.') }}</p>
        </div>
        <a href="{{ route('admin.users.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700"><x-icon name="plus" class="h-4 w-4" />{{ __('Ajouter un utilisateur') }}</a>
    </div>

    @if ($errors->any())
        <div class="mt-6 rounded-xl border border-red-200 bg-white px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
    @endif

    {{-- Onglets par rôle, avec compteurs. --}}
    <nav class="mt-6 flex flex-wrap gap-1 border-b border-line text-sm" aria-label="{{ __('Rôles') }}">
        @php($all = $counts->sum())
        @foreach (['' => [__('Tous'), $all]] + collect($roles)->map(fn ($label, $key) => [$label, $counts[$key] ?? 0])->all() as $key => [$label, $n])
            @php($active = (string) request('role') === (string) $key)
            <a href="{{ route('admin.users.index', array_filter(['role' => $key, 'q' => request('q')])) }}"
               class="-mb-px inline-flex items-center gap-2 border-b-2 px-3 py-2 font-medium {{ $active ? 'border-brand-600 text-night' : 'border-transparent text-slate-500 hover:text-night' }}">
                {{ $label }}<span class="rounded-full {{ $active ? 'bg-brand-600 text-white' : 'bg-paper text-slate-600' }} px-2 text-xs">{{ $n }}</span>
            </a>
        @endforeach
    </nav>

    <form class="mt-4 flex gap-2">
        @if (request('role'))<input type="hidden" name="role" value="{{ request('role') }}">@endif
        <label class="relative min-w-0 flex-1">
            <span class="sr-only">{{ __('Rechercher') }}</span>
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input name="q" value="{{ request('q') }}" placeholder="{{ __('Nom ou adresse e-mail…') }}" class="w-full rounded-lg border border-line bg-white py-2 pl-9 pr-3 text-sm">
        </label>
    </form>

    <div class="mt-4 overflow-x-auto rounded-2xl border border-line bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line bg-cream text-xs uppercase tracking-wide text-slate-500">
                <tr><th class="px-5 py-3">{{ __('Nom') }}</th><th class="px-5 py-3">{{ __('Rôle') }}</th><th class="px-5 py-3">{{ __('Contenus') }}</th><th class="px-5 py-3">{{ __('Dernière connexion') }}</th><th class="px-5 py-3"><span class="sr-only">{{ __('Actions') }}</span></th></tr>
            </thead>
            <tbody class="divide-y divide-line">
            @forelse ($users as $u)
                <tr>
                    <td class="px-5 py-3">
                        <div class="flex items-center gap-3">
                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-night text-xs font-semibold uppercase text-gold-light">{{ mb_substr($u->name, 0, 1) }}</span>
                            <div class="min-w-0">
                                <a href="{{ route('admin.users.edit', $u) }}" class="font-medium text-night hover:text-brand-700">{{ $u->name }}</a>
                                @if ($u->is(auth()->user()))<span class="ml-1 text-xs text-slate-400">({{ __('vous') }})</span>@endif
                                <p class="truncate text-xs text-slate-500">{{ $u->email }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="px-5 py-3">
                        <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ match ($u->role) { 'admin' => 'bg-night text-white', 'editor' => 'bg-gold/20 text-night', default => 'bg-paper text-slate-700' } }}">{{ $roles[$u->role] ?? $u->role }}</span>
                    </td>
                    <td class="px-5 py-3 text-slate-600">{{ trans_choice(':count page|:count pages', $u->pages_count) }}, {{ trans_choice(':count article|:count articles', $u->posts_count) }}</td>
                    <td class="whitespace-nowrap px-5 py-3 text-slate-500" title="{{ $u->last_login_at?->translatedFormat('j M Y, H:i') }}">{{ $u->last_login_at ? $u->last_login_at->diffForHumans() : __('Jamais') }}</td>
                    <td class="whitespace-nowrap px-5 py-3">
                        <div class="flex items-center justify-end gap-1">
                            <a href="{{ route('admin.users.edit', $u) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-paper hover:text-night" title="{{ __('Modifier') }}" aria-label="{{ __('Modifier') }}"><x-icon name="pencil" class="h-4 w-4" /></a>
                            <form method="POST" action="{{ route('admin.users.link', $u) }}">
                                @csrf
                                <button class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-paper hover:text-night" title="{{ __('Envoyer un lien pour choisir le mot de passe') }}" aria-label="{{ __('Envoyer un lien pour choisir le mot de passe') }}"><x-icon name="key-round" class="h-4 w-4" /></button>
                            </form>
                            @unless ($u->is(auth()->user()))
                                <form method="POST" action="{{ route('admin.users.destroy', $u) }}" onsubmit="return confirm(@js(__('Supprimer :name ? Ses pages et articles vous seront rattachés.', ['name' => $u->name])))">
                                    @csrf @method('DELETE')
                                    <button class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-red-50 hover:text-red-700" title="{{ __('Supprimer') }}" aria-label="{{ __('Supprimer') }}"><x-icon name="trash-2" class="h-4 w-4" /></button>
                                </form>
                            @endunless
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">{{ __('Aucun utilisateur ne correspond à cette recherche.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>

    <div class="mt-8 grid gap-3 sm:grid-cols-3">
        @foreach (\App\Models\User::roleHelp() as $key => $help)
            <div class="rounded-2xl border border-line bg-white p-4">
                <p class="text-sm font-semibold text-night">{{ $roles[$key] }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $help }}</p>
            </div>
        @endforeach
    </div>
@endsection
