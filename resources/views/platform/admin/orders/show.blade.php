@extends('platform.layouts.console')
@section('title', __('Commande :number', ['number' => $order->number]))
@section('content')
@php use App\Platform\Labels; use App\Platform\Money; @endphp
    <x-console.header :title="__('Commande :number', ['number' => $order->number])" icon="receipt" :eyebrow="__('Pilotage')">
    <p class="mt-2 text-sm text-slate-500">
            <a href="{{ route('console.customers.show', $order->customer) }}" class="hover:text-brand-600">{{ $order->customer->name }} · {{ $order->customer->email }}</a>
            · {{ Labels::order($order->status) }}@if ($order->cancel_reason) ({{ $order->cancel_reason }})@endif @if ($order->paid_at)· {{ __('payée le :date', ['date' => $order->paid_at->isoFormat('lll')]) }}@endif
            @if ($order->wasPaid())· <a href="{{ route('console.orders.invoice', $order) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 align-middle font-medium text-brand-700 hover:underline"><x-icon name="download" class="h-4 w-4" />{{ __('Facture ou reçu') }}</a>@endif
        </p>
    </x-console.header>

    <div class="mt-6 overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr><th class="px-5 py-3">{{ __('Type') }}</th><th class="px-5 py-3">{{ __('Libellé') }}</th><th class="px-5 py-3">{{ __('Montant') }}</th><th class="px-5 py-3">{{ __('Livraison') }}</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
            @foreach ($order->items as $item)
                <tr>
                    <td class="px-5 py-2">{{ Labels::kind($item->kind) }}</td>
                    <td class="px-5 py-2">{{ $item->description }}</td>
                    <td class="px-5 py-2 whitespace-nowrap">{{ Money::format($item->amount, $order->currency) }}</td>
                    <td class="px-5 py-2">
                        @if ($item->fulfilled_at){{ __('Livrée le :date', ['date' => $item->fulfilled_at->isoFormat('lll')]) }}
                        @elseif ($item->error)<span class="text-red-600">{{ $item->error }}</span>
                        @else —@endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @if ($order->isPaid() && $order->items->whereNull('fulfilled_at')->isNotEmpty())
        <form method="POST" action="{{ route('console.orders.deliver', $order) }}" class="mt-4">@csrf
            <button class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-500">{{ __('Relancer la livraison') }}</button>
        </form>
    @endif

    <h2 class="mt-8 font-semibold">{{ __('Paiements') }}</h2>
    <div class="mt-3 overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr><th class="px-5 py-3">{{ __('Référence') }}</th><th class="px-5 py-3">{{ __('Prestataire') }}</th><th class="px-5 py-3">{{ __('Moyen') }}</th><th class="px-5 py-3">{{ __('Montant') }}</th><th class="px-5 py-3">{{ __('État') }}</th><th class="px-5 py-3">{{ __('Date') }}</th><th class="px-5 py-3"><span class="sr-only">{{ __('Actions') }}</span></th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($order->payments as $payment)
                <tr>
                    <td class="px-5 py-2 font-mono text-xs">{{ $payment->reference }}@if ($payment->gateway === 'manual')<span class="block font-sans text-slate-500">{{ $payment->gateway_reference }}</span>@endif</td>
                    <td class="px-5 py-2">{{ $payment->gateway === 'manual' ? '—' : $payment->gateway }}</td>
                    <td class="px-5 py-2">{{ Labels::method($payment->method) }} {{ $payment->operator }} {{ $payment->phone }}</td>
                    <td class="whitespace-nowrap px-5 py-2">{{ Money::format($payment->amount, $payment->currency) }}</td>
                    <td class="px-5 py-2">{{ Labels::status($payment->status) }} @if ($payment->failure)<span class="text-xs text-slate-500">({{ $payment->failure }})</span>@endif
                        @if ($payment->review)<span @class(['ml-1 rounded-full px-2 py-0.5 text-xs font-semibold', 'bg-red-50 text-red-700' => $payment->needsReview(), 'bg-slate-100 text-slate-600' => ! $payment->needsReview()])>{{ Labels::review($payment->review) }}</span>@endif</td>
                    <td class="px-5 py-2 text-slate-500">{{ $payment->created_at->isoFormat('lll') }}</td>
                    <td class="px-5 py-2 text-right">
                        @if ($payment->status !== 'succeeded' && ! $payment->review)
                            <form method="POST" action="{{ route('console.orders.payments.verify', [$order, $payment]) }}">@csrf
                                <button title="{{ __('Vérifier auprès du prestataire') }}" aria-label="{{ __('Vérifier auprès du prestataire') }}" class="rounded-lg border border-slate-300 p-2 text-night hover:bg-paper"><x-icon name="refresh-cw" class="h-4 w-4" /></button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-5 py-6 text-center text-slate-500">{{ __('Aucun paiement.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    {{-- Argent reçu qui ne règle pas la commande : à accepter ou à rendre. --}}
    @foreach ($order->payments->filter->needsReview() as $payment)
        <section class="mt-6 rounded-xl border border-red-200 bg-red-50 p-5 text-sm">
            <h2 class="font-semibold text-red-900">{{ __('Paiement à examiner : :amount', ['amount' => Money::format($payment->amount, $payment->currency)]) }} · {{ Labels::review($payment->review) }}</h2>
            <p class="mt-1 text-red-900">{{ match ($payment->review) {
                'duplicate' => __('La commande était déjà payée. Rendez cet argent au client, puis notez la référence de votre envoi.'),
                'canceled' => __('Le client a payé après l’annulation. Acceptez ce paiement pour livrer la commande, ou rendez l’argent.'),
                default => __('Le montant encaissé n’est pas celui demandé : contrôlez-le chez le prestataire, puis acceptez ce paiement ou rendez l’argent.'),
            } }}</p>
            <div class="mt-3 flex flex-wrap items-end gap-3">
                @if ($payment->review !== 'duplicate' && ! $order->wasPaid())
                    <form method="POST" action="{{ route('console.orders.payments.accept', [$order, $payment]) }}">@csrf
                        <button class="rounded-lg bg-brand-600 px-4 py-2 font-semibold text-white hover:bg-brand-500">{{ __('Accepter et livrer') }}</button>
                    </form>
                @endif
                <form method="POST" action="{{ route('console.orders.payments.refund', [$order, $payment]) }}" class="flex flex-wrap items-end gap-2">@csrf
                    @if ($payment->review === 'mismatch')
                        <label class="font-medium text-slate-700">{{ __('Montant encaissé (:currency)', ['currency' => $payment->currency]) }}
                            <input name="amount" type="number" step="any" min="0" required class="mt-1 block w-36 rounded-lg border border-slate-300 bg-white px-3 py-2 font-normal">
                        </label>
                    @endif
                    <label class="font-medium text-slate-700">{{ __('Référence de votre envoi') }}
                        <input name="reference" required maxlength="120" class="mt-1 block w-64 max-w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-normal">
                    </label>
                    <button class="rounded-lg border border-slate-300 bg-white px-4 py-2 font-semibold hover:bg-paper">{{ __('Argent rendu au client') }}</button>
                </form>
            </div>
        </section>
    @endforeach

    @if ($order->refunds->isNotEmpty())
        <h2 class="mt-8 font-semibold">{{ __('Remboursements') }}</h2>
        <ul class="mt-3 divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white text-sm">
            @foreach ($order->refunds as $refund)
                <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
                    <span><strong>{{ Money::format($refund->amount, $refund->currency) }}</strong> · {{ $refund->reason }} · <span class="font-mono text-xs">{{ $refund->reference }}</span></span>
                    <span class="flex items-center gap-2 text-slate-500">{{ $refund->operator?->name }} · {{ $refund->created_at->isoFormat('lll') }}
                        @if ($refund->number)<a href="{{ route('console.orders.credit-note', [$order, $refund]) }}" target="_blank" rel="noopener" title="{{ __('Avoir :number', ['number' => $refund->number]) }}" aria-label="{{ __('Avoir :number', ['number' => $refund->number]) }}" class="rounded-lg border border-slate-300 p-2 text-night hover:bg-paper"><x-icon name="download" class="h-4 w-4" /></a>@endif</span>
                </li>
            @endforeach
        </ul>
    @endif

    @if ($refundable > 0)
        <details class="mt-6 rounded-xl border border-slate-200 bg-white p-5 text-sm" @if ($errors->has('order') || $errors->has('amount') || $errors->has('reason')) open @endif>
            <summary class="cursor-pointer font-semibold">{{ __('Enregistrer un remboursement') }}</summary>
            <p class="mt-2 max-w-2xl text-slate-600">{{ $settledBy?->gateway === 'wallet'
                ? __('Cette commande a été payée avec le solde d’affiliation : le montant y est rendu tout de suite.')
                : __('Envoyez d’abord l’argent au client (tableau de bord du prestataire ou Mobile Money), puis notez-en la référence. Aucun argent ne part d’ici.') }}</p>
            <form method="POST" action="{{ route('console.orders.refund', $order) }}" class="mt-4 grid max-w-2xl gap-4 sm:grid-cols-2">@csrf
                <x-field name="amount" type="number" step="any" min="0" :label="__('Montant (:currency)', ['currency' => $order->currency])" :value="$refundable / 10 ** Money::decimals($order->currency)" required />
                @if ($settledBy?->gateway !== 'wallet')<x-field name="reference" :label="__('Référence de votre envoi')" required maxlength="120" />@endif
                <div class="sm:col-span-2"><x-field name="reason" :label="__('Motif (visible par le client)')" required maxlength="255" /></div>
                <label class="flex items-start gap-2 sm:col-span-2"><input type="checkbox" name="stop" value="1" class="mt-1" checked>
                    <span>{{ __('Reprendre aussi ce qui a été livré') }}<span class="block text-xs text-slate-500">{{ __('Abonnement raccourci d’une période, crédits IA retirés, modèle retiré, compte cPanel suspendu. Les données sont gardées. Un nom de domaine enregistré reste au client ; un service acheté chez un autre fournisseur est à arrêter chez lui.') }}</span></span></label>
                <div class="sm:col-span-2"><button class="rounded-lg bg-brand-600 px-4 py-2 font-semibold text-white hover:bg-brand-500">{{ __('Enregistrer le remboursement') }}</button></div>
            </form>
        </details>
    @endif

    @if (in_array($order->status, ['pending', 'canceled'], true))
        <div class="mt-6 grid gap-4 text-sm lg:grid-cols-2">
            <details class="rounded-xl border border-slate-200 bg-white p-5">
                <summary class="cursor-pointer font-semibold">{{ __('Règlement reçu hors du site') }}</summary>
                <p class="mt-2 text-slate-600">{{ __('Virement, espèces, dépôt Mobile Money : la commande est marquée payée et livrée tout de suite.') }}</p>
                <form method="POST" action="{{ route('console.orders.paid', $order) }}" class="mt-3 space-y-3">@csrf
                    <x-field name="reference" :label="__('Référence du règlement')" required maxlength="100" />
                    <button class="rounded-lg bg-brand-600 px-4 py-2 font-semibold text-white hover:bg-brand-500">{{ __('Marquer comme payée') }}</button>
                </form>
            </details>
            @if ($order->status === 'pending')
                <details class="rounded-xl border border-slate-200 bg-white p-5">
                    <summary class="cursor-pointer font-semibold">{{ __('Annuler la commande') }}</summary>
                    <p class="mt-2 text-slate-600">{{ __('Les paiements en cours sont vérifiés avant. Une commande jamais payée est annulée d’elle-même après :days jours.', ['days' => \App\Platform\Checkout::ORDER_DAYS]) }}</p>
                    <form method="POST" action="{{ route('console.orders.cancel', $order) }}" class="mt-3 space-y-3">@csrf
                        <x-field name="reason" :label="__('Motif')" required maxlength="255" />
                        <button class="rounded-lg border border-red-300 px-4 py-2 font-semibold text-red-700 hover:bg-red-50">{{ __('Annuler la commande') }}</button>
                    </form>
                </details>
            @endif
        </div>
    @endif
@endsection
