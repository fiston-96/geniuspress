@extends('layouts.admin')
@section('title', __('Journal'))
@section('content')
    @php($input = 'rounded-lg border border-line bg-white px-3 py-2 text-sm')
    <div>
        <h1 class="text-2xl font-semibold tracking-tight text-night">{{ __('Journal') }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ __('Actions sensibles de la boutique : avoirs, annulations, remises et crédits forcés, remboursements, caisses clôturées. Rien ne s’y efface.') }}</p>
    </div>

    <form method="GET" class="mt-6 flex flex-wrap items-end gap-2">
        <select name="action" aria-label="{{ __('Action') }}" class="{{ $input }}">
            <option value="">{{ __('Toutes les actions') }}</option>
            @foreach ($labels as $key => $label)<option value="{{ $key }}" @selected(($filters['action'] ?? '') === $key)>{{ $label }}</option>@endforeach
        </select>
        <select name="user" aria-label="{{ __('Personne') }}" class="{{ $input }}">
            <option value="">{{ __('Tout le monde') }}</option>
            @foreach ($users as $u)<option value="{{ $u->id }}" @selected((int) ($filters['user'] ?? 0) === $u->id)>{{ $u->name }}</option>@endforeach
        </select>
        <input type="date" name="du" value="{{ $filters['du'] ?? '' }}" aria-label="{{ __('Du') }}" title="{{ __('Du') }}" class="{{ $input }}">
        <input type="date" name="au" value="{{ $filters['au'] ?? '' }}" aria-label="{{ __('Au') }}" title="{{ __('Au') }}" class="{{ $input }}">
        <button class="grid h-10 w-10 place-items-center rounded-lg bg-night text-white hover:bg-night/90" title="{{ __('Filtrer') }}" aria-label="{{ __('Filtrer') }}"><x-icon name="search" class="h-4 w-4" /></button>
    </form>

    <div class="mt-4 overflow-x-auto rounded-2xl border border-line bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line bg-paper text-xs uppercase tracking-wide text-slate-500">
                <tr><th class="px-4 py-3">{{ __('Date') }}</th><th class="px-4 py-3">{{ __('Action') }}</th><th class="px-4 py-3">{{ __('Personne') }}</th><th class="px-4 py-3">{{ __('Détails') }}</th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($logs as $log)
                    @php($url = $link($log))
                    <tr class="align-top">
                        <td class="whitespace-nowrap px-4 py-3 tabular-nums text-slate-600">{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3 font-medium text-night">
                            {{ $labels[$log->action] ?? $log->action }}
                            @if ($log->subject_type)
                                <span class="block text-xs font-normal text-slate-500">@if ($url)<a href="{{ $url }}" class="hover:underline">{{ $log->subject_type }} #{{ $log->subject_id }}</a>@else{{ $log->subject_type }} #{{ $log->subject_id }}@endif</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $log->user?->name ?? __('Automatique') }}</td>
                        <td class="px-4 py-3 text-xs text-slate-600">
                            @foreach ((array) $log->data as $key => $value)
                                <span class="mr-3 inline-block"><span class="text-slate-400">{{ $key }}</span> {{ is_scalar($value) || $value === null ? \Illuminate\Support\Str::limit((string) (is_bool($value) ? ($value ? __('oui') : __('non')) : $value), 80) : \Illuminate\Support\Str::limit(json_encode($value, JSON_UNESCAPED_UNICODE), 80) }}</span>
                            @endforeach
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-10 text-center text-slate-500">{{ __('Aucune action pour ces filtres.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $logs->links() }}</div>
@endsection
