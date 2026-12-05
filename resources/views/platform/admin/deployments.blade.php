@extends('platform.layouts.console')
@section('title', __('Installations'))
@section('content')
@php use App\Platform\Labels; use App\Platform\Deploy\Deployer; @endphp
    <x-console.header :title="__('Installations')" icon="cloud-upload" :eyebrow="__('Hébergement')"
        :subtitle="__('Sites GeniusPress installés par les clients sur leur hébergement cPanel. Une installation en échec peut être reprise ici, à l’étape qui a échoué.')" />
    @error('deployment')<p class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</p>@enderror

    @php($filters = ['all' => __('Toutes'), 'running' => __('En cours'), 'failed' => __('En échec'), 'done' => __('Terminées')])
    <nav class="mb-4 flex flex-wrap gap-1.5" aria-label="{{ __('Filtrer les installations') }}">
        @foreach ($filters as $key => $label)
            <a href="{{ route('console.deployments.index', $key === 'all' ? [] : ['etat' => $key]) }}" @class([
                'rounded-full px-3 py-1 text-xs font-semibold',
                'bg-night text-white' => $filter === $key,
                'border border-line bg-white text-slate-600 hover:border-brand-300' => $filter !== $key,
            ])>{{ $label }}@if ($key !== 'all' && ($counts[$key] ?? 0) > 0) <span class="opacity-70">· {{ $counts[$key] }}</span>@endif</a>
        @endforeach
    </nav>

    <div class="overflow-x-auto rounded-2xl border border-line bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase">
                <tr><th class="px-5 py-3">{{ __('Domaine') }}</th><th class="px-5 py-3">{{ __('Client') }}</th><th class="px-5 py-3">{{ __('Hébergement') }}</th><th class="px-5 py-3">{{ __('Avancement') }}</th><th class="px-5 py-3">{{ __('Date') }}</th><th class="px-5 py-3 text-right"><span class="sr-only">{{ __('Actions') }}</span></th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($deployments as $d)
                @php($index = array_search($d->step, Deployer::STEPS, true))
                <tr class="align-top" data-deployment="{{ $d->id }}">
                    <td class="px-5 py-3">
                        <a href="https://{{ $d->domain }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 whitespace-nowrap font-semibold text-night hover:text-brand-700">{{ $d->domain }}<x-icon name="external-link" class="h-3 w-3" /></a>
                        <span class="block text-xs text-slate-500">{{ __('Site : :name', ['name' => $d->site_name ?: $d->site_slug]) }}</span>
                    </td>
                    <td class="px-5 py-3">
                        @if ($d->customer)<a href="{{ route('console.customers.show', $d->customer) }}" class="font-medium text-night hover:text-brand-700">{{ $d->customer->name }}</a>@else — @endif
                    </td>
                    <td class="px-5 py-3 text-slate-600">
                        {{ $d->target === \App\Platform\Models\Deployment::TARGET_SERVICE ? __('Acheté chez nous') : __('Son propre cPanel') }}
                        <span class="block font-mono text-xs text-slate-500">{{ $d->target === \App\Platform\Models\Deployment::TARGET_SERVICE ? $d->service?->account : $d->cpanel_user.'@'.$d->cpanel_host }}</span>
                    </td>
                    <td class="px-5 py-3">
                        <span data-status @class(['inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold',
                            'bg-emerald-50 text-emerald-700' => $d->status === 'done',
                            'bg-sky-50 text-sky-700' => $d->status === 'running',
                            'bg-red-50 text-red-700' => $d->status === 'failed',
                        ])><span class="h-1.5 w-1.5 rounded-full bg-current"></span>{{ Labels::status($d->status) }}</span>
                        <span data-step class="mt-1 block text-xs text-slate-600">@unless ($d->isDone()){{ __('Étape :n sur :total : :label', ['n' => $index === false ? '?' : $index + 1, 'total' => count(Deployer::STEPS), 'label' => $labels[$d->step] ?? $d->step]) }}@endunless</span>
                        <span data-error class="mt-1 block max-w-md text-xs text-red-600">{{ $d->status === 'failed' ? $d->error : '' }}</span>
                        @if ($d->isDone() && $d->backup_dir)<span class="mt-1 block text-xs text-slate-500">{{ __('Ancien contenu mis de côté dans :dir', ['dir' => $d->backup_dir]) }}</span>@endif
                    </td>
                    <td class="whitespace-nowrap px-5 py-3 text-slate-500">{{ $d->created_at->isoFormat('ll LT') }}@if ($d->finished_at)<span class="block text-xs">{{ __('finie :date', ['date' => $d->finished_at->isoFormat('ll LT')]) }}</span>@endif</td>
                    <td class="px-5 py-3">
                        <div class="flex items-center justify-end gap-1">
                            @if ($d->status === 'failed')
                                <form method="POST" action="{{ route('console.deployments.retry', $d) }}">@csrf
                                    <button class="grid h-8 w-8 place-items-center rounded-lg text-slate-600 hover:bg-cream hover:text-night" title="{{ __('Reprendre à l’étape qui a échoué') }}" aria-label="{{ __('Reprendre à l’étape qui a échoué') }}"><x-icon name="rotate-ccw" class="h-4 w-4" /></button>
                                </form>
                            @elseif ($d->status === 'running')
                                <button type="button" data-drive="{{ route('console.deployments.advance', $d) }}" class="grid h-8 w-8 place-items-center rounded-lg text-sky-700 hover:bg-sky-50 disabled:opacity-50" title="{{ __('Faire avancer l’installation d’ici') }}" aria-label="{{ __('Faire avancer l’installation d’ici') }}"><x-icon name="circle-play" class="h-4 w-4" /></button>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-5 py-12 text-center text-slate-500">{{ __('Aucune installation dans cette liste.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $deployments->links() }}</div>

    <script>
        // « Faire avancer d'ici » : une étape par appel, jusqu'à la fin ou à une erreur (la page peut rester ouverte).
        document.querySelectorAll('[data-drive]').forEach((button) => button.addEventListener('click', async () => {
            const row = button.closest('tr');
            const token = @js(csrf_token());
            button.disabled = true;
            for (let i = 0; i < 40; i++) {
                let state;
                try {
                    const response = await fetch(button.dataset.drive, { method: 'POST', headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' } });
                    state = await response.json();
                } catch (e) {
                    row.querySelector('[data-error]').textContent = @js(__('Connexion perdue : réessayez.'));
                    break;
                }
                row.querySelector('[data-step]').textContent = state.label;
                row.querySelector('[data-error]').textContent = state.error || '';
                if (state.status !== 'running') {
                    location.reload();
                    return;
                }
            }
            button.disabled = false;
        }));
    </script>
@endsection
