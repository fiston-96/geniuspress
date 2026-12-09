@extends('layouts.admin')
@section('title', __('Messages'))
@section('content')
    <h1 class="text-2xl font-semibold tracking-tight">{{ __('Messages') }}</h1>
    <p class="mt-1 max-w-2xl text-sm text-slate-500">{{ __('Messages envoyés par les formulaires du site (contact et formulaires personnalisés). Ils sont aussi envoyés par e-mail à l’adresse choisie dans les réglages ou dans le formulaire.') }}</p>
    <x-mail-warning class="mt-4 max-w-2xl" />

    {{-- Recherche dans toutes les réponses, filtre par formulaire, export CSV de ce qui est affiché. --}}
    <form class="mt-6 flex flex-wrap items-center gap-2">
        <input name="q" value="{{ request('q') }}" placeholder="{{ __('Rechercher dans les réponses…') }}" class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
        @if ($forms->count() > 1)
            <select name="form" class="rounded-lg border border-slate-300 px-3 py-2 text-sm" onchange="this.form.submit()">
                <option value="">{{ __('Tous les formulaires') }}</option>
                @foreach ($forms as $form)<option value="{{ $form }}" @selected(request('form') === $form)>{{ $form }}</option>@endforeach
            </select>
        @endif
        <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="unread" value="1" @checked(request()->boolean('unread')) onchange="this.form.submit()" class="rounded border-slate-300"> {{ __('Non lus') }}</label>
        <a href="{{ route('admin.messages.export', request()->only('q', 'form', 'unread')) }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50" title="{{ __('Exporter ces réponses (CSV, s’ouvre dans un tableur)') }}"><x-icon name="download" class="h-4 w-4" />{{ __('Exporter') }}</a>
    </form>

    @if ($messages->isEmpty() && request()->hasAny(['q', 'form', 'unread']))
        <p class="mt-8 rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">{{ __('Aucun message ne correspond à cette recherche.') }}</p>
    @elseif ($messages->isEmpty())
        <p class="mt-8 rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">{{ __('Aucun message pour l’instant. Ajoutez le widget « Formulaire de contact » à une page pour en recevoir.') }}</p>
    @else
        <div class="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr><th class="px-4 py-3">{{ __('De') }}</th><th class="px-4 py-3">{{ __('Message') }}</th><th class="px-4 py-3">{{ __('Page') }}</th><th class="px-4 py-3">{{ __('Reçu le') }}</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($messages as $m)
                        <tr class="{{ $m->read_at ? '' : 'bg-brand-50/40 font-medium' }}">
                            <td class="px-4 py-3"><a class="text-brand-700 hover:underline" href="{{ route('admin.messages.show', $m) }}">{{ $m->senderName() ?? $m->senderEmail() ?? $m->form_name ?? '—' }}</a><br><span class="text-xs font-normal text-slate-500">{{ $m->senderName() ? $m->senderEmail() : $m->form_name }}</span></td>
                            <td class="max-w-md px-4 py-3"><span class="line-clamp-2">{{ $m->excerpt() }}</span></td>
                            <td class="px-4 py-3 text-slate-600">{{ $m->source() }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $m->created_at->translatedFormat('j M Y, H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $messages->links() }}</div>
    @endif
@endsection
