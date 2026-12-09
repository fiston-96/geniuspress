@extends('layouts.admin')
@section('title', $customer->name)
@section('content')
    @php($types = \App\Commerce\Models\Sale::typeLabels())
    @php($methods = \App\Commerce\Models\Payment::methodLabels())
    @php($btn = 'grid h-10 w-10 place-items-center rounded-lg border border-line bg-white text-slate-600 hover:bg-paper hover:text-night')
    <a href="{{ route('admin.shop.customers.index') }}" class="text-sm text-slate-500 hover:text-night">← {{ __('Clients') }}</a>
    <div class="mt-2 flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <h1 class="text-2xl font-semibold tracking-tight text-night">{{ $customer->name }}@unless ($customer->is_active)<span class="ml-2 align-middle text-sm font-normal text-slate-500">{{ __('inactif') }}</span>@endunless</h1>
            <p class="mt-1 text-sm text-slate-500">{{ collect([$customer->phone, $customer->email, $customer->address, $customer->tax_id])->filter()->join(' · ') ?: __('Aucune coordonnée.') }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.shop.customers.edit', $customer) }}" class="{{ $btn }}" title="{{ __('Modifier') }}" aria-label="{{ __('Modifier') }}"><x-icon name="pencil" class="h-4 w-4" /></a>
            <a href="{{ route('admin.shop.customers.statement', $customer) }}" target="_blank" class="{{ $btn }}" title="{{ __('Relevé de compte') }}" aria-label="{{ __('Relevé de compte') }}"><x-icon name="scroll-text" class="h-4 w-4" /></a>
            @if ($customer->email && $balance > 0)
                <form method="POST" action="{{ route('admin.shop.customers.remind', $customer) }}" onsubmit="return confirm(@js(__('Envoyer une relance à :email ?', ['email' => $customer->email])))">@csrf
                    <button class="{{ $btn }}" title="{{ __('Relancer par e-mail') }}" aria-label="{{ __('Relancer par e-mail') }}"><x-icon name="send" class="h-4 w-4" /></button>
                </form>
            @endif
            <a href="{{ route('admin.shop.sales.create', ['type' => 'quote', 'client' => $customer->id]) }}" class="{{ $btn }}" title="{{ __('Nouveau devis') }}" aria-label="{{ __('Nouveau devis') }}"><x-icon name="file-text" class="h-4 w-4" /></a>
            <a href="{{ route('admin.shop.sales.create', ['client' => $customer->id]) }}" class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700"><x-icon name="file-plus" class="h-4 w-4" />{{ __('Nouvelle facture') }}</a>
        </div>
    </div>
    <div class="mt-6">@include('admin.shop.partials.errors')</div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_24rem]">
        <div class="min-w-0 space-y-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="rounded-2xl border border-line bg-white p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $balance < 0 ? __('Avance du client') : __('Reste dû') }}</p>
                    <p @class(['mt-1 text-2xl font-semibold tabular-nums', 'text-red-700' => $balance > 0, 'text-emerald-700' => $balance < 0, 'text-night' => $balance == 0])>{{ \App\Commerce\Money::format(abs($balance)) }}</p>
                    @if ($stats['overdue'] > 0)<p class="mt-1 text-xs text-red-700">{{ __('dont :amount échu', ['amount' => \App\Commerce\Money::format($stats['overdue'])]) }}</p>@endif
                </div>
                <div class="rounded-2xl border border-line bg-white p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ __('Achats du client') }}</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums text-night">{{ \App\Commerce\Money::format($stats['total']) }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ trans_choice(':count vente|:count ventes', $stats['count'], ['count' => $stats['count']]) }}</p>
                </div>
                <div class="rounded-2xl border border-line bg-white p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ __('Plafond de crédit') }}</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums text-night">{{ $customer->credit_limit === null ? __('Sans plafond') : ((float) $customer->credit_limit > 0 ? \App\Commerce\Money::format($customer->credit_limit) : __('Pas de crédit')) }}</p>
                </div>
            </div>

            @if ($open->isNotEmpty())
                <section class="overflow-x-auto rounded-2xl border border-line bg-white">
                    <h2 class="border-b border-line px-4 py-3 text-sm font-semibold text-night">{{ __('À régler') }}</h2>
                    <table class="w-full text-left text-sm">
                        <tbody class="divide-y divide-line">
                            @foreach ($open as $sale)
                                <tr>
                                    <td class="px-4 py-3"><a href="{{ route('admin.shop.sales.show', $sale) }}" class="font-medium text-night hover:underline">{{ $sale->number }}</a> <span class="text-xs text-slate-500">{{ $types[$sale->type] }} · {{ $sale->issued_at?->format('d/m/Y') }}</span></td>
                                    <td class="px-4 py-3 text-slate-600">@if ($sale->due_at){{ __('Échéance') }} {{ $sale->due_at->format('d/m/Y') }}@endif</td>
                                    <td class="px-4 py-3">@include('admin.shop.partials.payment-state', ['sale' => $sale])</td>
                                    <td class="px-4 py-3 text-right font-medium tabular-nums text-night">{{ \App\Commerce\Money::format($sale->due()) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </section>
            @endif

            <section class="overflow-x-auto rounded-2xl border border-line bg-white">
                <h2 class="border-b border-line px-4 py-3 text-sm font-semibold text-night">{{ __('Documents') }}</h2>
                <table class="w-full text-left text-sm">
                    <tbody class="divide-y divide-line">
                        @forelse ($sales as $sale)
                            <tr class="hover:bg-paper/60">
                                <td class="px-4 py-3"><a href="{{ route('admin.shop.sales.show', $sale) }}" class="font-medium text-night hover:underline">{{ $sale->number ?? __('Brouillon') }}</a> <span class="text-xs text-slate-500">{{ $types[$sale->type] }}</span></td>
                                <td class="px-4 py-3 text-slate-600">{{ ($sale->issued_at ?? $sale->created_at)?->format('d/m/Y') }}</td>
                                <td class="px-4 py-3">@if ($sale->status === 'validated')@include('admin.shop.partials.payment-state', ['sale' => $sale])@else<span class="text-xs text-slate-500">{{ \App\Commerce\Models\Sale::statusLabels()[$sale->status] }}</span>@endif</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $sale->type === 'credit_note' ? '−' : '' }}{{ \App\Commerce\Money::format($sale->total) }}</td>
                            </tr>
                        @empty
                            <tr><td class="px-4 py-8 text-center text-slate-500">{{ __('Aucun document.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        </div>

        <aside class="min-w-0 space-y-6">
            @if ($loyalty)@include('admin.shop.customers.loyalty')@endif
            <form method="POST" action="{{ route('admin.shop.customers.pay', $customer) }}" class="space-y-3 rounded-2xl border border-line bg-white p-6">
                @csrf
                <h2 class="flex items-center gap-2 text-sm font-semibold text-night"><x-icon name="hand-coins" class="h-4 w-4" />{{ __('Encaisser un règlement') }}</h2>
                <p class="text-xs text-slate-500">{{ __('Imputé sur les documents les plus anciens ; le surplus devient une avance.') }}</p>
                <label class="block text-sm font-medium text-night">{{ __('Montant') }}
                    <input type="number" name="amount" value="{{ old('amount', $balance > 0 ? $balance : '') }}" min="0.01" step="0.01" required class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                </label>
                @include('admin.shop.partials.currency-select', ['class' => 'block w-full rounded-lg border border-line px-3 py-2 text-sm'])
                <label class="block text-sm font-medium text-night">{{ __('Mode de règlement') }}
                    <select name="method" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                        @foreach ($methods as $key => $label)<option value="{{ $key }}" @selected(old('method') === $key)>{{ $label }}</option>@endforeach
                    </select>
                </label>
                <label class="block text-sm font-medium text-night">{{ __('Référence') }}
                    <input name="reference" value="{{ old('reference') }}" maxlength="80" placeholder="{{ __('N° de transaction, de chèque…') }}" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                </label>
                @include('admin.shop.partials.account-select', ['class' => 'block w-full rounded-lg border border-line px-3 py-2 text-sm'])
                @unless ($session)<p class="text-xs text-amber-700">{{ __('Aucune caisse ouverte : un règlement en espèces ne sera compté dans aucune caisse.') }}</p>@endunless
                <button class="w-full rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">{{ __('Enregistrer le règlement') }}</button>
            </form>
            {{-- Avance du client (paiement après annulation, en double, acompte) : rendue, jamais oubliée. --}}
            @if ($refundableAdvance > 0 && auth()->user()->can('shop.refunds'))
                <form method="POST" action="{{ route('admin.shop.customers.refund', $customer) }}" class="space-y-3 rounded-2xl border border-line bg-white p-6" onsubmit="return confirm(@js(__('Rembourser ce montant au client ?')))">
                    @csrf
                    <h2 class="flex items-center gap-2 text-sm font-semibold text-night"><x-icon name="rotate-ccw" class="h-4 w-4" />{{ __('Rembourser l’avance') }}</h2>
                    <p class="text-xs text-slate-500">{{ __('Argent reçu sans dette en face : :amount au plus.', ['amount' => \App\Commerce\Money::format($refundableAdvance)]) }}</p>
                    <label class="block text-sm font-medium text-night">{{ __('Montant') }}
                        <input type="number" name="amount" value="{{ $refundableAdvance }}" min="0.01" max="{{ $refundableAdvance }}" step="0.01" required class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                    </label>
                    <label class="block text-sm font-medium text-night">{{ __('Mode de règlement') }}
                        <select name="method" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                            @foreach ($methods as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                        </select>
                    </label>
                    <label class="block text-sm font-medium text-night">{{ __('Référence') }}
                        <input name="reference" maxlength="80" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                    </label>
                    <button class="w-full rounded-lg border border-line px-4 py-2.5 text-sm font-semibold text-night hover:bg-paper">{{ __('Rembourser') }}</button>
                </form>
            @endif

            <section class="rounded-2xl border border-line bg-white p-6">
                <h2 class="text-sm font-semibold text-night">{{ __('Règlements') }}</h2>
                @forelse ($payments as $payment)
                    <div @class(['mt-3 flex items-start justify-between gap-3 text-sm', 'opacity-50 line-through' => $payment->isCancelled()])>
                        <div class="min-w-0">
                            <p class="text-night">{{ $payment->direction === 'out' ? __('Remboursement') : __('Règlement') }} · {{ $methods[$payment->method] ?? $payment->method }}</p>
                            <p class="truncate text-xs text-slate-500">{{ $payment->paid_at?->format('d/m/Y H:i') }}@if ($payment->sale) · {{ $payment->sale->number }}@else · {{ __('avance') }}@endif @if ($payment->reference) · {{ $payment->reference }}@endif</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-1">
                            <span class="tabular-nums {{ $payment->direction === 'out' ? 'text-red-700' : 'text-night' }}">{{ $payment->direction === 'out' ? '−' : '' }}{{ \App\Commerce\Money::format($payment->amount) }}</span>
                            @if (! $payment->isCancelled() && auth()->user()->can('shop.manage'))
                                <form method="POST" action="{{ route('admin.shop.payments.cancel', $payment) }}" onsubmit="return confirm(@js(__('Annuler ce règlement ? Le reste à payer sera recalculé.')))">@csrf
                                    <button class="grid h-7 w-7 place-items-center rounded-md text-slate-400 hover:bg-red-50 hover:text-red-700" title="{{ __('Annuler ce règlement') }}" aria-label="{{ __('Annuler ce règlement') }}"><x-icon name="x" class="h-3.5 w-3.5" /></button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="mt-2 text-sm text-slate-500">{{ __('Aucun règlement.') }}</p>
                @endforelse
            </section>
            @if ($customer->note)
                <section class="rounded-2xl border border-line bg-white p-6 text-sm text-slate-700"><h2 class="mb-1 text-sm font-semibold text-night">{{ __('Note') }}</h2>{{ $customer->note }}</section>
            @endif
        </aside>
    </div>
@endsection
