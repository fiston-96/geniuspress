@extends('platform.layouts.console')
@section('title', __('Essais CinetPay'))
@section('content')
@php
    use App\Platform\Countries;
    $input = 'mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20';
    $label = fn (string $direction, string $means) => match ($direction.':'.$means) {
        'deposit:card' => __('Dépôt par carte'),
        'withdrawal:mobile_money' => __('Retrait Mobile Money'),
        default => __('Dépôt Mobile Money'),
    };
    $required = \App\Platform\Payments\CinetPayTests::REQUIRED;
    $money = fn (int $amount, string $currency) => number_format($amount, 0, '', "\u{202F}")."\u{00A0}".$currency;
@endphp
    <x-console.header :title="__('Essais CinetPay')" icon="activity" :eyebrow="__('Paiements')" :subtitle="__('Faites ici les opérations que CinetPay demande avant de quitter le sandbox : dépôts et retraits avec votre clé de test, sans argent réel.')">
        <x-slot:actions>
            <a href="{{ route('console.payments.index') }}#cinetpay" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium hover:bg-slate-50">{{ __('Comptes CinetPay') }}</a>
        </x-slot:actions>
    </x-console.header>

    @if (! $country)
        <div class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center">
            <p class="font-medium">{{ __('Aucune clé de test enregistrée') }}</p>
            <p class="mx-auto mt-1 max-w-xl text-sm text-slate-600">{{ __('Ajoutez dans Paiements la clé « sk_test_… » et le mot de passe d’API du sandbox, après avoir déclaré l’adresse IP du serveur chez CinetPay.') }}</p>
            <a href="{{ route('console.payments.index') }}#cinetpay" class="mt-4 inline-block rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-500">{{ __('Ajouter le compte') }}</a>
        </div>
    @else
        @if (count($countries) > 1)
            <nav class="mb-6 flex flex-wrap gap-1 text-sm" aria-label="{{ __('Pays du compte') }}">
                @foreach ($countries as $code => $currency)
                    <a href="{{ route('console.payments.tests', ['pays' => $code]) }}" @class(['rounded-lg px-3 py-1.5', 'bg-night font-medium text-white' => $code === $country, 'text-slate-600 hover:bg-slate-100' => $code !== $country])>{{ Countries::name($code) }}</a>
                @endforeach
            </nav>
        @endif

        <section class="rounded-xl border border-slate-200 bg-white p-6">
            <div class="flex flex-wrap items-baseline justify-between gap-3">
                <h2 class="font-semibold">{{ __('Opérations réussies : :done sur :total', ['done' => min($progress['total'], $required), 'total' => $required]) }}</h2>
                <p class="text-sm text-slate-600">{{ Countries::name($country) }} · {{ __('Solde du sandbox : :balance', ['balance' => $balance ?? '—']) }}</p>
            </div>
            <ol class="mt-4 grid gap-2 sm:grid-cols-2 xl:grid-cols-5">
                @foreach ($progress['steps'] as $i => $step)
                    <li @class(['flex items-center gap-2 rounded-lg border px-3 py-2 text-sm', 'border-emerald-200 bg-emerald-50 text-emerald-900' => $step['done'], 'border-slate-200 text-slate-700' => ! $step['done']])>
                        <x-icon :name="$step['done'] ? 'circle-check' : 'circle'" class="h-4 w-4" />
                        <span>{{ $label($step['direction'], $step['means']) }}<span class="sr-only"> : {{ $step['done'] ? __('réussi') : __('à faire') }}</span></span>
                    </li>
                @endforeach
            </ol>
            <p class="mt-4 max-w-3xl text-sm text-slate-600">
                @if ($progress['total'] >= $required)
                    {{ __('Le compte y est. Demandez la mise en production dans votre panneau CinetPay, puis remplacez ici la clé de test par la clé « sk_live_… ».') }}
                @else
                    {{ __('Cette série est une proposition : si la liste de votre panneau CinetPay est différente, suivez la sienne. CinetPay n’a pas de retrait vers une carte.') }}
                @endif
            </p>
        </section>

        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            <section class="rounded-xl border border-slate-200 bg-white p-6">
                <h2 class="font-semibold">{{ __('Dépôt') }}</h2>
                <p class="mt-1 text-sm text-slate-600">{{ __('La page de paiement de CinetPay s’ouvre : payez-y avec un numéro ou une carte de test, puis revenez ici.') }}</p>
                <form method="POST" action="{{ route('console.payments.tests.deposit') }}" class="mt-4 space-y-4">@csrf
                    <input type="hidden" name="country" value="{{ $country }}">
                    <fieldset>
                        <legend class="mb-1 text-sm font-medium text-slate-700">{{ __('Moyen de paiement') }}</legend>
                        <div class="flex flex-wrap gap-4 text-sm">
                            <label class="flex items-center gap-2"><input type="radio" name="means" value="mobile_money" @checked(old('means', 'mobile_money') === 'mobile_money')> {{ __('Mobile Money') }}</label>
                            <label class="flex items-center gap-2"><input type="radio" name="means" value="card" @checked(old('means') === 'card')> {{ __('Carte bancaire') }}</label>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">{{ __('Choisissez le même moyen sur la page de CinetPay. La carte n’y apparaît que si CinetPay l’a ouverte sur votre compte.') }}</p>
                    </fieldset>
                    <label class="block text-sm font-medium text-slate-700">{{ __('Montant (:currency)', ['currency' => $countries[$country]]) }}
                        <input name="amount" type="number" min="100" max="2500000" required value="{{ old('amount', 1000) }}" class="{{ $input }}"></label>
                    <button class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-500">{{ __('Ouvrir la page de paiement') }}</button>
                </form>
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-6">
                <h2 class="font-semibold">{{ __('Retrait') }}</h2>
                @if ($methods)
                    <p class="mt-1 text-sm text-slate-600">{{ __('Transfert du solde du sandbox vers un numéro Mobile Money. Commencez par un dépôt réussi si le solde est vide.') }}</p>
                    <form method="POST" action="{{ route('console.payments.tests.withdraw') }}" class="mt-4 space-y-4">@csrf
                        <input type="hidden" name="country" value="{{ $country }}">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <label class="block text-sm font-medium text-slate-700">{{ __('Opérateur') }}
                                <select name="method" class="{{ $input }}">@foreach ($methods as $code => $name)<option value="{{ $code }}" @selected(old('method') === $code)>{{ $name }}</option>@endforeach</select></label>
                            <label class="block text-sm font-medium text-slate-700">{{ __('Numéro') }}
                                <input name="phone" type="tel" required value="{{ old('phone', $country === 'CI' ? array_key_first($numbers) : '') }}" placeholder="+{{ \App\Platform\Payments\CinetPayClient::CALLING_CODES[$country] }}…" class="{{ $input }}"></label>
                        </div>
                        <label class="block text-sm font-medium text-slate-700">{{ __('Montant (:currency)', ['currency' => $countries[$country]]) }}
                            <input name="withdraw_amount" type="number" min="500" max="1500000" required value="{{ old('withdraw_amount', 500) }}" class="{{ $input }}"></label>
                        <button class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-500">{{ __('Envoyer le retrait de test') }}</button>
                    </form>
                @else
                    <p class="mt-2 text-sm text-slate-600">{{ __('L’API de CinetPay ne fait pas de transfert en :currency pour ce pays. Demandez à CinetPay comment valider cette étape, ou faites les retraits avec un compte d’un autre pays.', ['currency' => $countries[$country]]) }}</p>
                @endif
            </section>
        </div>

        <section class="mt-6 rounded-xl border border-slate-200 bg-white p-6">
            <h2 class="font-semibold">{{ __('Numéros de test publiés par CinetPay (Côte d’Ivoire)') }}</h2>
            <dl class="mt-3 grid gap-x-8 text-sm sm:grid-cols-2">
                @foreach ($numbers as $number => $behaviour)
                    <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5"><dt class="select-all font-mono">{{ $number }}</dt><dd class="text-right text-slate-600">{{ $behaviour }}</dd></div>
                @endforeach
            </dl>
            <p class="mt-3 text-xs text-slate-500">{{ __('Autres pays et cartes : prenez les numéros de test indiqués dans votre panneau CinetPay.') }}</p>
        </section>

        <section id="journal" class="mt-6 rounded-xl border border-slate-200 bg-white p-6">
            <h2 class="font-semibold">{{ __('Journal des essais') }}</h2>
            <div class="relative mt-3 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500">
                        <tr><th class="py-2 pr-4">{{ __('Opération') }}</th><th class="py-2 pr-4">{{ __('Montant') }}</th><th class="py-2 pr-4">{{ __('Référence') }}</th><th class="py-2 pr-4">{{ __('État') }}</th><th class="py-2 pr-4">{{ __('Notification') }}</th><th class="py-2"><span class="sr-only">{{ __('Actions') }}</span></th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($tests as $t)
                            <tr>
                                <td class="py-2 pr-4">{{ $label($t->direction, $t->means) }}<span class="block text-xs text-slate-500">{{ $t->created_at->isoFormat('lll') }}</span></td>
                                <td class="whitespace-nowrap py-2 pr-4">{{ $money($t->amount, $t->currency) }}</td>
                                <td class="py-2 pr-4 font-mono text-xs">{{ $t->reference }}</td>
                                <td class="py-2 pr-4"><span @class(['rounded-full px-2 py-0.5 text-xs font-medium', 'bg-emerald-50 text-emerald-800' => $t->status === 'succeeded', 'bg-red-50 text-red-700' => $t->status === 'failed', 'bg-amber-50 text-amber-800' => $t->status === 'pending'])>{{ \App\Platform\Labels::status($t->status) }}</span></td>
                                <td class="py-2 pr-4 text-slate-500">{{ $t->notified_at ? __('reçue') : '—' }}</td>
                                <td class="py-2 text-right">
                                    @if ($t->status === 'pending')
                                        <span class="inline-flex items-center gap-1">
                                            @if ($t->checkout_url)<a href="{{ $t->checkout_url }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-600 hover:bg-slate-100" title="{{ __('Rouvrir la page de paiement') }}" aria-label="{{ __('Rouvrir la page de paiement') }}"><x-icon name="external-link" class="h-4 w-4" /></a>@endif
                                            <form method="POST" action="{{ route('console.payments.tests.check', $t) }}">@csrf
                                                <button class="grid h-8 w-8 place-items-center rounded-lg text-slate-600 hover:bg-slate-100" title="{{ __('Vérifier l’état') }}" aria-label="{{ __('Vérifier l’état') }}"><x-icon name="refresh-cw" class="h-4 w-4" /></button>
                                            </form>
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-4 text-slate-500">{{ __('Aucun essai pour l’instant.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection
