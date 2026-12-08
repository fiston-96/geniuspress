@extends('platform.layouts.console')
@section('title', $merchant->displayName())
@section('content')
@php
    use App\Platform\Countries;
    use App\Platform\Merchants\Contract;
    use App\Platform\Merchants\Merchants;
    use App\Platform\Models\Merchant;
    use App\Platform\Money;
    $input = 'mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm';
    $types = Merchants::documentTypes();
    $facts = [
        __('Type de marchand') => Merchants::kinds()[$merchant->kind] ?? null, __('Nom légal') => $merchant->legal_name, __('Nom commercial') => $merchant->trade_name,
        __('Numéro d’enregistrement') => $merchant->registration_number, __('Numéro d’impôt') => $merchant->tax_number, __('Responsable') => $merchant->representative,
        __('Adresse') => implode(', ', array_filter([$merchant->address, $merchant->city, Countries::name($merchant->country)])), __('Téléphone') => $merchant->phone, __('Site web') => $merchant->website,
        __('Activité') => Merchants::activities()[$merchant->activity] ?? null, __('Ventes en ligne prévues') => Merchants::volumes()[$merchant->monthly_volume] ?? null,
        __('Pays d’encaissement') => $merchant->collect_country ? Countries::name($merchant->collect_country).' ('.$merchant->currency().')' : null,
        __('Compte de reversement') => Merchants::describePayout($merchant->payout, $merchant->collect_country),
    ];
    $states = ['pending' => __('En attente'), 'succeeded' => __('Payé'), 'failed' => __('Échoué')];
@endphp
    <x-console.header :title="$merchant->displayName()" icon="store" :eyebrow="__('Marchands')" :subtitle="$merchant->statusLabel().($merchant->submitted_at ? ' · '.__('demande envoyée le :date', ['date' => $merchant->submitted_at->isoFormat('LL')]) : '')">
        <x-slot:actions>
            <a href="{{ route('console.customers.show', $merchant->customer) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium hover:bg-slate-50">{{ __('Fiche du client') }}</a>
            <a href="{{ route('console.merchants.index') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium hover:bg-slate-50">{{ __('Tous les marchands') }}</a>
        </x-slot:actions>
    </x-console.header>

    @if ($merchant->payout_pending)
        <section class="mb-6 flex flex-wrap items-center gap-4 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
            <p class="min-w-60 flex-1"><span class="font-semibold">{{ __('Nouveau compte de reversement à vérifier') }}</span><br>{{ Merchants::describePayout($merchant->payout_pending, $merchant->collect_country) }}<br><span class="text-xs">{{ __('Appelez le client au numéro du dossier avant de valider : un compte volé commence souvent par ce changement.') }}</span></p>
            @foreach ([1 => __('Valider'), 0 => __('Refuser')] as $accept => $label)
                <form method="POST" action="{{ route('console.merchants.payout', $merchant) }}">@csrf<input type="hidden" name="accept" value="{{ $accept }}"><button @class(['rounded-lg px-4 py-2 font-semibold', 'bg-brand-600 text-white hover:bg-brand-500' => $accept, 'text-red-700 hover:bg-red-50' => ! $accept])>{{ $label }}</button></form>
            @endforeach
        </section>
    @endif

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
        <section class="rounded-2xl border border-line bg-white p-6">
            <h2 class="text-lg font-semibold">{{ __('Informations') }}</h2>
            <dl class="mt-4 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                @foreach (array_filter($facts) as $label => $value)<div class="min-w-0"><dt class="text-slate-500">{{ $label }}</dt><dd class="break-words font-medium">{{ $value }}</dd></div>@endforeach
                @if ($merchant->activity_description)<div class="sm:col-span-2"><dt class="text-slate-500">{{ __('Description de l’activité') }}</dt><dd class="whitespace-pre-line">{{ $merchant->activity_description }}</dd></div>@endif
            </dl>
            <h2 class="mt-8 text-lg font-semibold">{{ __('Pièces') }}</h2>
            @if ($merchant->documents->isEmpty())
                <p class="mt-2 text-sm text-slate-500">{{ __('Aucune pièce.') }}</p>
            @else
                <ul class="mt-3 divide-y divide-slate-100 rounded-lg border border-slate-200 text-sm">
                    @foreach ($merchant->documents as $document)
                        <li class="flex items-center gap-3 px-4 py-2.5"><x-icon name="file-text" class="h-4 w-4 text-slate-400" /><span class="min-w-0 flex-1">{{ $types[$document->type] ?? $document->type }}<span class="block truncate text-xs text-slate-500">{{ $document->name }} · {{ $document->created_at->isoFormat('LL') }}</span></span>
                            <a href="{{ route('console.merchants.document', $document) }}" target="_blank" rel="noopener" class="grid h-8 w-8 place-items-center rounded-lg text-brand-700 hover:bg-brand-50" title="{{ __('Voir la pièce') }}" aria-label="{{ __('Voir la pièce') }}"><x-icon name="eye" class="h-4 w-4" /></a></li>
                    @endforeach
                </ul>
                <p class="mt-2 text-xs text-slate-500">{{ __('Chaque consultation est notée dans le journal du dossier.') }}</p>
            @endif
            @if ($merchant->contracts->isNotEmpty())
                <h2 class="mt-8 text-lg font-semibold">{{ __('Contrats acceptés') }}</h2>
                <ul class="mt-2 space-y-1 text-sm">@foreach ($merchant->contracts as $contract)<li><a class="text-brand-700 hover:underline" href="{{ route('console.merchants.signed', $contract) }}">{{ $contract->created_at->isoFormat('LLL') }}</a> · {{ $contract->name }} · {{ Contract::percent($contract->rate_bps) }} %</li>@endforeach</ul>
            @endif
        </section>

        <div class="space-y-6">
            <form method="POST" action="{{ route('console.merchants.decide', $merchant) }}" class="rounded-2xl border border-line bg-white p-6 text-sm">@csrf
                <h2 class="text-lg font-semibold">{{ __('Décision') }}</h2>
                @if ($merchant->review_note)<p class="mt-2 whitespace-pre-line rounded-lg bg-slate-50 px-3 py-2 text-slate-600">{{ $merchant->review_note }}</p>@endif
                @if ($merchant->status === Merchant::DRAFT || $merchant->status === Merchant::REFUSED)
                    <p class="mt-2 text-slate-600">{{ $merchant->status === Merchant::DRAFT ? __('Le client n’a pas encore envoyé sa demande.') : __('Le client peut préparer une nouvelle demande.') }}</p>
                @else
                    @if ($merchant->status !== Merchant::SUSPENDED)
                        <label class="mt-4 block">{{ __('Message au client') }}<textarea name="note" rows="4" maxlength="2000" class="{{ $input }}">{{ old('note') }}</textarea><span class="mt-1 block text-xs text-slate-500">{{ __('Obligatoire, sauf pour accepter.') }}</span></label>
                    @endif
                    <div class="mt-4 flex flex-wrap gap-2">
                        @if ($merchant->status === Merchant::SUBMITTED)
                            <button name="decision" value="approve" class="rounded-lg bg-brand-600 px-4 py-2 font-semibold text-white hover:bg-brand-500">{{ __('Accepter') }}</button>
                            <button name="decision" value="changes" class="rounded-lg border border-slate-300 px-4 py-2 font-medium hover:bg-slate-50">{{ __('Demander un complément') }}</button>
                        @endif
                        @if (in_array($merchant->status, [Merchant::SUBMITTED, Merchant::CHANGES], true))<button name="decision" value="refuse" class="rounded-lg px-4 py-2 font-medium text-red-600 hover:bg-red-50">{{ __('Refuser') }}</button>@endif
                        @if ($merchant->status === Merchant::APPROVED)<button name="decision" value="suspend" class="rounded-lg border border-red-200 px-4 py-2 font-medium text-red-600 hover:bg-red-50">{{ __('Suspendre l’encaissement') }}</button>@endif
                        @if ($merchant->status === Merchant::SUSPENDED)<button name="decision" value="resume" class="rounded-lg bg-brand-600 px-4 py-2 font-semibold text-white hover:bg-brand-500">{{ __('Rétablir l’encaissement') }}</button>@endif
                    </div>
                @endif
            </form>

            @if ($merchant->hasAccount())
                <section class="rounded-2xl border border-line bg-white p-6 text-sm">
                    <h2 class="text-lg font-semibold">{{ __('Solde') }}</h2>
                    @forelse ($balances as $currency => $balance)
                        <p class="mt-2 text-2xl font-semibold tabular-nums text-night">{{ Money::format($balance['total'], $currency) }}</p><p class="text-slate-500">{{ __('dont :amount disponible', ['amount' => Money::format(min($balance['available'], $balance['total']), $currency)]) }}</p>
                    @empty<p class="mt-2 text-slate-500">{{ __('Aucune vente.') }}</p>@endforelse
                    <details class="mt-4 border-t border-line pt-4"><summary class="cursor-pointer font-medium text-brand-700">{{ __('Corriger le solde') }}</summary>
                        <form method="POST" action="{{ route('console.merchants.adjust', $merchant) }}" class="mt-3 space-y-3">@csrf<input type="hidden" name="key" value="{{ $key }}">
                            <label class="block">{{ __('Montant (:currency)', ['currency' => $merchant->currency()]) }}<input name="amount" required class="{{ $input }}"><span class="mt-1 block text-xs text-slate-500">{{ __('Avec un signe moins pour retirer.') }}</span></label>
                            <label class="block">{{ __('Motif, visible par le client') }}<input name="note" required maxlength="255" class="{{ $input }}"></label>
                            <button class="rounded-lg border border-slate-300 px-4 py-2 font-medium hover:bg-slate-50">{{ __('Enregistrer la correction') }}</button></form></details>
                </section>
            @endif

            <section class="rounded-2xl border border-line bg-white p-6 text-sm">
                <h2 class="text-lg font-semibold">{{ __('Journal du dossier') }}</h2>
                <ul class="mt-3 max-h-96 space-y-3 overflow-y-auto">
                    @forelse ($merchant->events as $event)<li>{{ $event->label() }}@if ($event->note) : <span class="text-slate-600">{{ $event->note }}</span>@endif<span class="block text-xs text-slate-500">{{ $event->created_at->isoFormat('LLL') }} · {{ $event->operator?->name ?? __('Client') }}@if ($event->ip) · {{ $event->ip }}@endif</span></li>
                    @empty<li class="text-slate-500">{{ __('Rien pour le moment.') }}</li>@endforelse
                </ul>
            </section>
        </div>
    </div>

    @if ($payments->isNotEmpty())
        <h2 class="mt-10 text-lg font-semibold">{{ __('Paiements') }}</h2>
        <ul class="mt-3 divide-y divide-slate-100 rounded-2xl border border-line bg-white text-sm">
            @foreach ($payments as $p)
                <li class="px-5 py-3">
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                        <span class="min-w-56 flex-1"><span class="font-medium">{{ $p->order_number }}</span> · {{ $p->buyer_name }}<span class="block text-xs text-slate-500">@if ($p->license){{ $p->license->name }} · @endif{{ $p->created_at->isoFormat('LLL') }} · <span class="font-mono">{{ $p->reference }}</span></span></span>
                        <span @class(['rounded-full px-2 py-0.5 text-xs font-semibold', 'bg-emerald-100 text-emerald-800' => $p->status === 'succeeded', 'bg-slate-100 text-slate-600' => $p->status !== 'succeeded'])>{{ $states[$p->status] ?? $p->status }}</span>
                        <span class="tabular-nums sm:text-right"><span class="font-semibold">{{ Money::format($p->amount, $p->currency) }}</span><span class="block text-xs text-slate-500">{{ __('commission :fee', ['fee' => Money::format($p->fee, $p->currency)]) }}@if ($p->refunded) · {{ __('remboursé :amount', ['amount' => Money::format($p->refunded, $p->currency)]) }}@endif</span></span>
                    </div>
                    @if ($p->refundable() > 0)<details class="mt-1"><summary class="cursor-pointer text-xs font-medium text-brand-700">{{ __('Rembourser (litige)') }}</summary>@include('platform.customer.merchant.refund-form', ['action' => route('console.merchants.refund', $p)])</details>@endif
                </li>
            @endforeach
        </ul>
        <div class="mt-4">{{ $payments->links() }}</div>
    @endif

    @if ($entries->isNotEmpty())
        <h2 class="mt-10 text-lg font-semibold">{{ __('Derniers mouvements du solde') }}</h2>
        <ul class="mt-3 divide-y divide-slate-100 rounded-2xl border border-line bg-white text-sm">
            @foreach ($entries as $e)<li class="flex flex-wrap items-center gap-4 px-5 py-2.5"><span class="min-w-0 flex-1">{{ $e->label() }}@if ($e->payment) · {{ $e->payment->order_number }}@endif<span class="block text-xs text-slate-500">{{ $e->created_at->isoFormat('LLL') }}@if ($e->operator) · {{ $e->operator->name }}@endif @if ($e->note) · {{ $e->note }}@endif</span></span><span @class(['font-medium tabular-nums', 'text-red-700' => $e->amount < 0])>{{ Money::format($e->amount, $e->currency) }}</span></li>@endforeach
        </ul>
    @endif
    @if ($transfers->isNotEmpty())
        <h2 class="mt-10 text-lg font-semibold">{{ __('Reversements et remboursements') }}</h2>
        <ul class="mt-3 divide-y divide-slate-100 rounded-2xl border border-line bg-white text-sm">
            @foreach ($transfers as $t)<li class="flex flex-wrap items-center gap-4 px-5 py-2.5"><span class="min-w-56 flex-1">{{ $t->typeLabel() }}@if ($t->payment) · {{ $t->payment->order_number }}@endif<span class="block text-xs text-slate-500">{{ $t->created_at->isoFormat('LL') }} · {{ Merchants::describePayout($t->destination, $merchant->collect_country) }}@if ($t->transfer_reference) · {{ __('réf. :ref', ['ref' => $t->transfer_reference]) }}@endif @if ($t->note) · {{ $t->note }}@endif @if ($t->operator) · {{ $t->operator->name }}@endif</span></span><span class="text-slate-600">{{ $t->statusLabel() }}</span><span class="font-medium tabular-nums">{{ Money::format($t->amount, $t->currency) }}</span></li>@endforeach
        </ul>
    @endif
@endsection
