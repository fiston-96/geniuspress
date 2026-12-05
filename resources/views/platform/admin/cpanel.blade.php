@extends('platform.layouts.console')
@section('title', __('Comptes cPanel'))
@section('content')
@php use App\Platform\Http\Controllers\Console\CpanelController as C; @endphp
    <x-console.header :title="__('Comptes cPanel')" icon="server" :eyebrow="__('Hébergement')"
        :subtitle="__('Espace occupé par chaque compte du serveur, mis à jour toutes les dix minutes. Orange à :warn %, rouge à :alert % : prévenez le client ou passez-le à une formule plus grande.', ['warn' => C::WARN, 'alert' => C::ALERT])">
        @if ($configured)
            <x-slot:actions>
                <a href="{{ route('console.cpanel.index', ['actualiser' => 1]) }}" class="inline-flex items-center gap-2 rounded-xl border border-line bg-white px-3 py-2 text-sm font-semibold text-night hover:border-brand-300" title="{{ __('Relire le serveur maintenant') }}"><x-icon name="refresh-cw" class="h-4 w-4" />{{ __('Actualiser') }}</a>
            </x-slot:actions>
        @endif
    </x-console.header>

    @error('whm')<p class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</p>@enderror
    @if (! $configured)
        <p class="rounded-2xl border border-line bg-white px-5 py-10 text-center text-slate-600">{{ __('Le serveur cPanel n’est pas encore branché.') }} <a href="{{ route('console.suppliers.index') }}#cpanel" class="font-semibold text-brand-700 hover:text-brand-600">{{ __('Le configurer dans Fournisseurs') }}</a></p>
    @elseif ($error)
        <p class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $error }}</p>
    @else
        <div class="mb-6 grid gap-3 sm:grid-cols-3">
            <div class="rounded-2xl border border-line bg-white px-5 py-4"><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('Comptes') }}</p><p class="mt-1 text-2xl font-semibold tabular-nums text-night">{{ $totals['count'] }}</p></div>
            <div class="rounded-2xl border border-line bg-white px-5 py-4"><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('Espace réellement utilisé') }}</p><p class="mt-1 text-2xl font-semibold tabular-nums text-night">{{ C::megabytes($totals['used']) }}</p></div>
            <div class="rounded-2xl border border-line bg-white px-5 py-4"><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('Espace promis aux clients') }}</p><p class="mt-1 text-2xl font-semibold tabular-nums text-night">{{ C::megabytes($totals['allocated']) }}</p>@if ($totals['unlimited'])<p class="text-xs text-amber-700">{{ trans_choice('{1} + 1 compte sans limite|[2,*] + :count comptes sans limite', $totals['unlimited']) }}</p>@endif</div>
        </div>

        <div class="overflow-x-auto rounded-2xl border border-line bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase">
                    <tr><th class="px-5 py-3">{{ __('Compte') }}</th><th class="px-5 py-3">{{ __('Client') }}</th><th class="px-5 py-3">{{ __('Formule') }}</th><th class="px-5 py-3 w-64">{{ __('Espace disque') }}</th><th class="px-5 py-3">{{ __('État') }}</th><th class="px-5 py-3 text-right"><span class="sr-only">{{ __('Actions') }}</span></th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($accounts as $user => $account)
                    @php($service = $services[$user] ?? null)
                    @php($percent = C::percent($account))
                    <tr class="align-top">
                        <td class="px-5 py-3">
                            <span class="block font-semibold text-night">{{ $account['domain'] ?: $user }}</span>
                            <span class="block font-mono text-xs text-slate-500">{{ $user }}</span>
                        </td>
                        <td class="px-5 py-3">
                            @if ($service?->customer)
                                <a href="{{ route('console.customers.show', $service->customer) }}" class="font-medium text-night hover:text-brand-700">{{ $service->customer->name }}</a>
                                @if ($service->expires_at)<span class="block text-xs text-slate-500">{{ __('Échéance : :date', ['date' => $service->expires_at->isoFormat('ll')]) }}</span>@endif
                            @else
                                <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600">{{ __('Hors plateforme') }}</span>
                            @endif
                        </td>
                        <td class="px-5 py-3">
                            @if ($packages)
                                <form method="POST" action="{{ route('console.cpanel.package', $user) }}" class="flex items-center gap-1">@csrf @method('PUT')
                                    <select name="package" aria-label="{{ __('Formule du compte') }}" class="max-w-[11rem] rounded-lg border border-slate-300 px-2 py-1 text-xs" onchange="if (confirm(@js(__('Changer la formule de ce compte ?')))) this.form.submit(); else this.value = @js($account['package'])">
                                        @foreach (array_unique(array_merge($packages, [$account['package']])) as $package)
                                            <option value="{{ $package }}" @selected($package === $account['package'])>{{ $package }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            @else
                                <span class="text-slate-600">{{ $account['package'] ?: '—' }}</span>
                            @endif
                        </td>
                        <td class="px-5 py-3">
                            <div class="flex items-baseline justify-between gap-2 text-xs tabular-nums">
                                <span class="font-semibold text-night">{{ C::megabytes($account['used']) }}</span>
                                <span class="text-slate-500">{{ __('sur :limit', ['limit' => C::megabytes($account['limit'])]) }}@if ($percent !== null) · {{ $percent }} %@endif</span>
                            </div>
                            @if ($percent !== null)
                                <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-slate-100"><div @class(['h-full rounded-full', 'bg-emerald-500' => $percent < C::WARN, 'bg-amber-500' => $percent >= C::WARN && $percent < C::ALERT, 'bg-red-500' => $percent >= C::ALERT]) style="width: {{ min(100, $percent) }}%"></div></div>
                            @endif
                        </td>
                        <td class="px-5 py-3">
                            <span @class(['inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold', 'bg-emerald-50 text-emerald-700' => ! $account['suspended'], 'bg-red-50 text-red-700' => $account['suspended']])><span class="h-1.5 w-1.5 rounded-full bg-current"></span>{{ $account['suspended'] ? __('Suspendu') : __('Actif') }}</span>
                        </td>
                        <td class="px-5 py-3">
                            <div class="flex items-center justify-end gap-1">
                                <a href="{{ route('console.cpanel.open', $user) }}" target="_blank" rel="noopener" class="grid h-8 w-8 place-items-center rounded-lg text-slate-600 hover:bg-cream hover:text-night" title="{{ __('Ouvrir cPanel') }}" aria-label="{{ __('Ouvrir cPanel') }}"><x-icon name="log-in" class="h-4 w-4" /></a>
                                <a href="{{ route('console.cpanel.open', [$user, 'vers' => 'webmail']) }}" target="_blank" rel="noopener" class="grid h-8 w-8 place-items-center rounded-lg text-slate-600 hover:bg-cream hover:text-night" title="{{ __('Ouvrir le webmail') }}" aria-label="{{ __('Ouvrir le webmail') }}"><x-icon name="mail" class="h-4 w-4" /></a>
                                <form method="POST" action="{{ route('console.cpanel.suspend', $user) }}">@csrf @method('PUT')
                                    <input type="hidden" name="suspended" value="{{ $account['suspended'] ? 0 : 1 }}">
                                    @if ($account['suspended'])
                                        <button class="grid h-8 w-8 place-items-center rounded-lg text-emerald-700 hover:bg-emerald-50" title="{{ __('Réactiver le compte') }}" aria-label="{{ __('Réactiver le compte') }}"><x-icon name="circle-play" class="h-4 w-4" /></button>
                                    @else
                                        <button class="grid h-8 w-8 place-items-center rounded-lg text-red-700 hover:bg-red-50" title="{{ __('Suspendre le compte') }}" aria-label="{{ __('Suspendre le compte') }}" onclick="return confirm(@js(__('Suspendre ce compte ? Son site et ses e-mails ne fonctionneront plus.')))"><x-icon name="circle-pause" class="h-4 w-4" /></button>
                                    @endif
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-12 text-center text-slate-500">{{ __('Aucun compte sur le serveur pour l’instant.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    @endif
@endsection
