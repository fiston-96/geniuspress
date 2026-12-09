@extends('platform.layouts.customer')
@section('title', __('Encaissements'))
@section('content')
@php
    use App\Platform\Merchants\Contract;
    use App\Platform\Merchants\Merchants;
    use App\Platform\Money;
    $input = 'block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20';
    $active = $merchant->isApproved();
    $english = app()->getLocale() === 'en';
    $available = max(0, min($balances[$currency]['available'], $balances[$currency]['total']));
    $tone = fn (string $s) => ['paid' => 'bg-emerald-100 text-emerald-800', 'rejected' => 'bg-red-100 text-red-700'][$s] ?? 'bg-amber-100 text-amber-800';
@endphp
    <div class="flex flex-wrap items-center gap-3">
        <h1 class="text-2xl font-semibold tracking-tight">{{ __('Encaissements') }}</h1>
        <span @class(['rounded-full px-2.5 py-0.5 text-xs font-semibold', 'bg-emerald-100 text-emerald-800' => $active, 'bg-red-100 text-red-700' => ! $active])>{{ $merchant->statusLabel() }}</span>
    </div>
    <p class="mt-1 max-w-2xl text-sm text-slate-600">{{ __('Ventes de vos boutiques payées par CinetPay. Commission : :rate %. Argent disponible :days jour(s) après la vente.', ['rate' => Contract::percent((int) $merchant->rate_bps, $english), 'days' => $merchant->hold_days]) }}</p>

    @if (! $active)
        <div class="mt-6 rounded-xl border border-red-200 bg-red-50 p-5 text-sm text-red-800"><p class="font-semibold">{{ __('Votre encaissement est suspendu') }}</p><p class="mt-1 whitespace-pre-line">{{ $merchant->review_note }}</p></div>
    @endif

    @if (! $accepted && $rate !== null)
        <details class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-5" @if ($errors->has('accept') || $errors->has('contract_name')) open @endif>
            <summary class="cursor-pointer text-sm font-semibold text-amber-900">{{ __('Une nouvelle version du contrat est proposée : lisez-la et acceptez-la.') }}</summary>
            <form method="POST" action="{{ route('platform.customer.merchant.submit') }}" class="mt-4">@csrf
                @include('platform.customer.merchant.contract')
                <button class="mt-4 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">{{ __('Accepter le contrat') }}</button>
            </form>
            <p class="mt-3 text-xs text-amber-900">{{ __('D’ici là, les conditions que vous avez déjà acceptées restent en vigueur.') }}</p>
        </details>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="rounded-xl border border-line bg-white p-6">
            <h2 class="font-semibold">{{ __('Solde') }}</h2>
            @foreach ($balances as $code => $balance)
                <dl class="mt-3 grid grid-cols-2 gap-4">
                    <div><dt class="text-sm text-slate-500">{{ __('Disponible') }}</dt><dd class="mt-0.5 text-xl font-semibold tabular-nums text-night sm:text-2xl">{{ Money::format(min($balance['available'], $balance['total']), $code) }}</dd></div>
                    <div><dt class="text-sm text-slate-500">{{ __('Bientôt disponible') }}</dt><dd class="mt-0.5 text-xl font-semibold tabular-nums text-slate-500 sm:text-2xl">{{ Money::format(max(0, $balance['total'] - $balance['available']), $code) }}</dd></div>
                </dl>
            @endforeach
            @if ($active)
                <form method="POST" action="{{ route('platform.customer.merchant.payout') }}" class="mt-5 flex flex-wrap items-end gap-3">@csrf
                    <div class="min-w-40 flex-1"><label for="payout-amount" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('Montant à recevoir (:currency)', ['currency' => $currency]) }}</label>
                        <input id="payout-amount" name="amount" inputmode="decimal" required value="{{ Money::input($available, Money::decimals($currency)) }}" class="{{ $input }}"></div>
                    <button @disabled($available === 0) class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-50">{{ __('Demander le reversement') }}</button>
                </form>
            @endif
        </section>

        <section id="compte" class="scroll-mt-20 rounded-xl border border-line bg-white p-6">
            <h2 class="font-semibold">{{ __('Compte de reversement') }}</h2>
            <p class="mt-2 text-sm">{{ Merchants::describePayout($merchant->payout, $merchant->collect_country) }}</p>
            @if ($merchant->payout_pending)
                <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">{{ __('En cours de vérification : :account', ['account' => Merchants::describePayout($merchant->payout_pending, $merchant->collect_country)]) }}</p>
            @endif
            <details class="mt-4" @if ($errors->has('payout_*') || $errors->has('current_password')) open @endif>
                <summary class="cursor-pointer text-sm font-medium text-brand-700">{{ __('Changer de compte') }}</summary>
                <form method="POST" action="{{ route('platform.customer.merchant.account') }}" class="mt-4 space-y-4">@csrf @method('PUT')
                    @include('platform.customer.merchant.payout-fields', ['payout' => [], 'country' => $merchant->collect_country, 'countries' => []])
                    @if ($merchant->customer->password)<x-field name="current_password" type="password" :label="__('Votre mot de passe')" autocomplete="current-password" required />@endif
                    <button class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium hover:bg-slate-50">{{ __('Enregistrer') }}</button>
                </form>
            </details>
            @if ($signed)
                <details class="mt-4 border-t border-line pt-4"><summary class="cursor-pointer text-sm font-medium text-brand-700">{{ __('Contrat accepté le :date', ['date' => $signed->created_at->isoFormat('LL')]) }}</summary>
                    <div class="mt-3 max-h-80 overflow-y-auto rounded-lg bg-slate-50 p-4 text-sm leading-relaxed [&_h1]:font-semibold [&_h2]:mt-4 [&_h2]:font-semibold [&_p]:mt-2 [&_ul]:mt-2 [&_ul]:list-disc [&_ul]:pl-5">{{ Contract::html($signed->text) }}</div></details>
            @endif
        </section>
    </div>

    <h2 class="mt-10 text-lg font-semibold">{{ __('Ventes') }}</h2>
    @if ($payments->isEmpty())
        <p class="mt-2 text-sm text-slate-600">{{ __('Aucune vente pour le moment. Activez CinetPay dans la boutique de votre site, rubrique Vente en ligne.') }}</p>
    @else
        <ul class="mt-3 divide-y divide-slate-100 rounded-xl border border-line bg-white text-sm">
            @foreach ($payments as $p)
                <li class="px-4 py-3">
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                        <span class="min-w-56 flex-1"><span class="font-medium">{{ $p->order_number }}</span> · {{ $p->buyer_name }}<span class="block break-words text-xs text-slate-500">@if ($p->license){{ $p->license->name }} · @endif{{ $p->paid_at->isoFormat('LLL') }} · <span class="font-mono">{{ $p->reference }}</span></span></span>
                        <span class="tabular-nums sm:text-right"><span class="font-semibold">{{ Money::format($p->amount, $p->currency) }}</span><span class="block text-xs text-slate-500">{{ __('commission :fee', ['fee' => Money::format($p->fee, $p->currency)]) }}@if ($p->refunded) · {{ __('remboursé :amount', ['amount' => Money::format($p->refunded, $p->currency)]) }}@endif</span></span>
                    </div>
                    @if ($p->refundable() > 0)
                        <details class="mt-1"><summary class="cursor-pointer text-xs font-medium text-brand-700">{{ __('Rembourser') }}</summary>
                            @include('platform.customer.merchant.refund-form', ['action' => route('platform.customer.merchant.refund', $p), 'password' => (bool) $merchant->customer->password])
                            <p class="mt-2 text-xs text-slate-500">{{ __('La commission n’est pas rendue. Annulez aussi la commande dans votre boutique.') }}</p></details>
                    @endif
                </li>
            @endforeach
        </ul>
        <div class="mt-4">{{ $payments->links() }}</div>
    @endif

    @if ($transfers->isNotEmpty() || $adjustments->isNotEmpty())
        <h2 id="envois" class="mt-10 scroll-mt-20 text-lg font-semibold">{{ __('Reversements et remboursements') }}</h2>
        <ul class="mt-3 divide-y divide-slate-100 rounded-xl border border-line bg-white text-sm">
            @foreach ($transfers as $t)
                <li class="flex flex-wrap items-center gap-x-4 gap-y-1 px-4 py-3">
                    <span class="min-w-56 flex-1">{{ $t->typeLabel() }}@if ($t->payment) · {{ $t->payment->order_number }}@endif<span class="block text-xs text-slate-500">{{ $t->created_at->isoFormat('LL') }} · {{ Merchants::describePayout($t->destination, $merchant->collect_country) }}@if ($t->transfer_reference) · {{ __('réf. :ref', ['ref' => $t->transfer_reference]) }}@endif
                        @if ($t->status === 'rejected') · {{ $t->note }}@endif</span></span>
                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $tone($t->status) }}">{{ $t->statusLabel() }}</span>
                    <span class="font-semibold tabular-nums">{{ Money::format($t->amount, $t->currency) }}</span>
                </li>
            @endforeach
            @foreach ($adjustments as $a)
                <li class="flex flex-wrap items-center gap-x-4 gap-y-1 px-4 py-3"><span class="min-w-0 flex-1">{{ __('Correction') }}<span class="block text-xs text-slate-500">{{ $a->created_at->isoFormat('LL') }} · {{ $a->note }}</span></span><span class="font-semibold tabular-nums">{{ Money::format($a->amount, $a->currency) }}</span></li>
            @endforeach
        </ul>
    @endif
@endsection
