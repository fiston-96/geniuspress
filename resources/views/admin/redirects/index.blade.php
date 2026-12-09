@extends('layouts.admin')
@section('title', __('Redirections'))
@section('content')
    <h1 class="text-2xl font-semibold tracking-tight">{{ __('Redirections') }}</h1>
    <p class="mt-1 max-w-2xl text-sm text-slate-500">{{ __('Quand une page ou un article en ligne change d’adresse, l’ancienne adresse mène automatiquement à la nouvelle : les liens déjà partagés et les moteurs de recherche ne tombent pas sur une page introuvable. Ajoutez aussi vos propres redirections (ancien site, lien imprimé…).') }}</p>

    <form method="POST" action="{{ route('admin.redirects.store') }}" class="mt-6 grid max-w-3xl gap-3 rounded-xl border border-slate-200 bg-white p-5 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
        @csrf
        <x-field name="from_path" :label="__('Ancienne adresse')" placeholder="/ancienne-page" required />
        <x-field name="to_path" :label="__('Nouvelle adresse')" placeholder="/nouvelle-page" required />
        <button class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-500">{{ __('Ajouter') }}</button>
    </form>

    <form class="mt-6 flex max-w-3xl gap-2">
        <input name="q" value="{{ request('q') }}" placeholder="{{ __('Rechercher une adresse…') }}" class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </form>

    <div class="mt-4 overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr><th class="px-5 py-3">{{ __('Ancienne adresse') }}</th><th class="px-5 py-3">{{ __('Nouvelle adresse') }}</th><th class="px-5 py-3">{{ __('Origine') }}</th><th class="px-5 py-3">{{ __('Visites') }}</th><th class="px-5 py-3"></th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($redirects as $redirect)
                <tr>
                    <td class="px-5 py-3 font-mono text-xs">{{ $redirect->from_path }}</td>
                    <td class="px-5 py-3 font-mono text-xs"><a href="{{ str_starts_with($redirect->to_path, 'http') ? $redirect->to_path : url($redirect->to_path) }}" target="_blank" rel="noopener" class="text-brand-700 hover:underline">{{ $redirect->to_path }}</a></td>
                    <td class="px-5 py-3 text-slate-500">{{ $redirect->automatic ? __('Adresse changée') : __('Ajoutée à la main') }}</td>
                    <td class="px-5 py-3 text-slate-500">{{ $redirect->hits }}@if ($redirect->last_hit_at) <span class="text-xs">· {{ $redirect->last_hit_at->diffForHumans() }}</span>@endif</td>
                    <td class="px-5 py-3 text-right">
                        <form method="POST" action="{{ route('admin.redirects.destroy', $redirect) }}" onsubmit="return confirm(@js(__('Supprimer cette redirection ? L’ancienne adresse affichera de nouveau « page introuvable ».')))">@csrf @method('DELETE')
                            <button class="grid h-8 w-8 place-items-center rounded-lg text-red-600 hover:bg-red-50" title="{{ __('Supprimer') }}" aria-label="{{ __('Supprimer') }}"><x-icon name="trash-2" class="h-4 w-4" /></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">{{ __('Aucune redirection pour le moment.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $redirects->links() }}</div>
@endsection
