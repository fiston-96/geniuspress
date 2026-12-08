@extends('platform.layouts.console')
@section('title', __('Contrat accepté'))
@section('content')
@php use App\Platform\Merchants\Contract; @endphp
    <x-console.header :title="__('Contrat accepté')" icon="scroll-text" :eyebrow="$contract->merchant->displayName()">
        <x-slot:actions><a href="{{ route('console.merchants.show', $contract->merchant) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium hover:bg-slate-50">{{ __('Retour au dossier') }}</a></x-slot:actions>
    </x-console.header>
    <dl class="mb-6 grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
        <div><dt class="text-slate-500">{{ __('Accepté par') }}</dt><dd class="font-medium">{{ $contract->name }} ({{ $contract->merchant->customer->email }})</dd></div>
        <div><dt class="text-slate-500">{{ __('Date et heure') }}</dt><dd class="font-medium">{{ $contract->created_at->isoFormat('LLL') }}</dd></div>
        <div><dt class="text-slate-500">{{ __('Adresse IP') }}</dt><dd class="font-medium">{{ $contract->ip ?? '—' }}</dd></div>
        <div><dt class="text-slate-500">{{ __('Conditions') }}</dt><dd class="font-medium">{{ __(':rate % de commission, :days jour(s)', ['rate' => Contract::percent($contract->rate_bps), 'days' => $contract->hold_days]) }}</dd></div>
    </dl>
    <article class="max-w-3xl rounded-2xl border border-line bg-white p-8 text-sm leading-relaxed text-slate-700 [&_h1]:text-xl [&_h2]:mt-6 [&_h2]:font-semibold [&_li]:mt-1 [&_p]:mt-2 [&_ul]:mt-2 [&_ul]:list-disc [&_ul]:pl-5">{{ Contract::html($contract->text) }}</article>
    <p class="mt-4 break-all font-mono text-xs text-slate-400">SHA-256 {{ $contract->hash }}</p>
@endsection
