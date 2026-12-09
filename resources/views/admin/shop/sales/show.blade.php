@extends('layouts.admin')
@php($types = \App\Commerce\Models\Sale::typeLabels())
@php($statuses = \App\Commerce\Models\Sale::statusLabels())
@php($methods = \App\Commerce\Models\Payment::methodLabels())
@php($title = $sale->number ?? __('Brouillon — :type', ['type' => $types[$sale->type]]))
@section('title', $title)
@section('content')
    @php($btn = 'grid h-10 w-10 place-items-center rounded-lg border border-line bg-white text-slate-600 hover:bg-paper hover:text-night')
    @php($user = auth()->user())
    @php($credit = $sale->type === 'credit_note')
    <a href="{{ route('admin.shop.sales.index') }}" class="text-sm text-slate-500 hover:text-night">← {{ __('Ventes') }}</a>
    <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-semibold tracking-tight text-night">{{ $title }}</h1>
            <span class="rounded-full bg-paper px-2 py-0.5 text-xs font-medium text-slate-700">{{ $types[$sale->type] }}</span>
            @if ($sale->offline_ref)<span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-800" title="{{ __('Ticket provisoire : :ref', ['ref' => $sale->offline_ref]) }}">{{ __('Hors ligne') }}</span>@endif
            @if ($sale->isSale())@include('admin.shop.partials.payment-state', ['sale' => $sale])
            @else @include('admin.shop.partials.status', ['status' => $sale->status === 'validated' ? 'done' : ($sale->status === 'converted' ? 'received' : $sale->status), 'label' => $statuses[$sale->status]])@endif
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.shop.sales.print', $sale) }}" target="_blank" class="{{ $btn }}" title="{{ __('Imprimer (A4)') }}" aria-label="{{ __('Imprimer (A4)') }}"><x-icon name="printer" class="h-4 w-4" /></a>
            @if ($sale->number && in_array($sale->status, ['validated', 'converted'], true))
                {{-- Envoi au client par e-mail : lien signé vers le document. --}}
                <details class="relative">
                    <summary class="{{ $btn }} cursor-pointer list-none" title="{{ __('Envoyer par e-mail') }}" aria-label="{{ __('Envoyer par e-mail') }}"><x-icon name="mail" class="h-4 w-4" /></summary>
                    <form method="POST" action="{{ route('admin.shop.sales.send', $sale) }}" class="absolute right-0 z-20 mt-2 w-72 space-y-2 rounded-xl border border-line bg-white p-3 shadow-lg">
                        @csrf
                        <input type="email" name="email" value="{{ old('email', $sale->customer?->email) }}" required maxlength="190" placeholder="{{ __('Adresse e-mail du client') }}" aria-label="{{ __('Adresse e-mail du client') }}" class="block w-full rounded-lg border border-line px-3 py-2 text-sm">
                        <textarea name="message" rows="2" maxlength="1000" placeholder="{{ __('Message (facultatif)') }}" aria-label="{{ __('Message (facultatif)') }}" class="block w-full rounded-lg border border-line px-3 py-2 text-sm"></textarea>
                        <button class="flex w-full items-center justify-center gap-2 rounded-lg bg-night px-3 py-2 text-sm font-semibold text-white hover:bg-night/90"><x-icon name="send" class="h-4 w-4" />{{ __('Envoyer') }}</button>
                    </form>
                </details>
            @endif
            @if ($sale->type === 'ticket' && ! $sale->isDraft())
                <a href="{{ route('admin.shop.sales.print', [$sale, 'format' => 'ticket']) }}" target="_blank" class="{{ $btn }}" title="{{ __('Ticket de caisse (80 mm)') }}" aria-label="{{ __('Ticket de caisse (80 mm)') }}"><x-icon name="receipt" class="h-4 w-4" /></a>
            @endif
            @if (in_array($sale->type, ['ticket', 'invoice'], true))
                <a href="{{ route('admin.shop.sales.print', [$sale, 'format' => 'livraison']) }}" target="_blank" class="{{ $btn }}" title="{{ __('Bon de livraison') }}" aria-label="{{ __('Bon de livraison') }}"><x-icon name="truck" class="h-4 w-4" /></a>
            @endif
            @if ($sale->isDraft())
                <a href="{{ route('admin.shop.sales.edit', $sale) }}" class="{{ $btn }}" title="{{ __('Modifier') }}" aria-label="{{ __('Modifier') }}"><x-icon name="pencil" class="h-4 w-4" /></a>
            @endif
            @if ($sale->isSale() && $user->can('shop.refunds'))
                <a href="{{ route('admin.shop.sales.credit', $sale) }}" class="{{ $btn }}" title="{{ __('Faire un avoir (retour)') }}" aria-label="{{ __('Faire un avoir (retour)') }}"><x-icon name="rotate-ccw" class="h-4 w-4" /></a>
            @endif
            @if (($sale->isDraft() || ($sale->type === 'quote' && $sale->status === 'validated')) || ($sale->isSale() && $user->can('shop.refunds') && $sale->paymentState() !== 'credited'))
                <form method="POST" action="{{ route('admin.shop.sales.cancel', $sale) }}" data-cancel-form
                      data-confirm="{{ $sale->isSale() ? __('Annuler cette vente ? Un avoir total sera émis et la marchandise remise en stock.') : __('Annuler ce document ?') }}">
                    @csrf<input type="hidden" name="note">
                    <button class="{{ $btn }} hover:!text-red-700" title="{{ __('Annuler') }}" aria-label="{{ __('Annuler') }}"><x-icon name="ban" class="h-4 w-4" /></button>
                </form>
            @endif
            @if ($sale->type === 'quote' && in_array($sale->status, ['draft', 'validated'], true))
                <form method="POST" action="{{ route('admin.shop.sales.convert', $sale) }}">@csrf
                    <button class="inline-flex items-center gap-2 rounded-lg border border-line bg-white px-4 py-2 text-sm font-medium text-night hover:bg-paper"><x-icon name="file-plus" class="h-4 w-4" />{{ __('Transformer en facture') }}</button>
                </form>
            @endif
            @if ($sale->isDraft())
                <form method="POST" action="{{ route('admin.shop.sales.validate', $sale) }}" class="flex items-center gap-2">@csrf
                    @if ($sale->type !== 'quote' && $user->can('shop.manage'))
                        <label class="flex items-center gap-1.5 text-xs text-slate-600" title="{{ __('Accepter même au-delà du plafond de crédit') }}"><input type="checkbox" name="force_credit" value="1">{{ __('Forcer le crédit') }}</label>
                    @endif
                    <button class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">{{ __('Valider') }}</button>
                </form>
            @endif
        </div>
    </div>
    <div class="mt-6">@include('admin.shop.partials.errors')</div>

    <dl class="grid grid-cols-1 gap-4 rounded-2xl border border-line bg-white p-6 text-sm sm:grid-cols-2 lg:grid-cols-4">
        <div class="min-w-0"><dt class="text-xs uppercase tracking-wide text-slate-500">{{ __('Client') }}</dt>
            <dd class="mt-1 font-medium text-night">@if ($sale->customer)<a href="{{ route('admin.shop.customers.show', $sale->customer) }}" class="hover:underline">{{ $sale->customer->name }}</a>
                @if ($balance > 0)<span class="block text-xs font-normal text-red-700">{{ __('Doit au total :amount', ['amount' => \App\Commerce\Money::format($balance)]) }}</span>@endif
                @else{{ $sale->customer_name ?? __('Client de passage') }}@endif</dd></div>
        <div><dt class="text-xs uppercase tracking-wide text-slate-500">{{ __('Date') }}</dt><dd class="mt-1">{{ ($sale->issued_at ?? $sale->created_at)?->format('d/m/Y H:i') }}</dd></div>
        <div><dt class="text-xs uppercase tracking-wide text-slate-500">{{ $sale->type === 'quote' ? __('Valable jusqu’au') : __('Échéance') }}</dt><dd @class(['mt-1', 'font-medium text-red-700' => $sale->isOverdue()])>{{ $sale->due_at?->format('d/m/Y') ?? '—' }}</dd></div>
        <div><dt class="text-xs uppercase tracking-wide text-slate-500">{{ __('Magasin') }}</dt><dd class="mt-1">{{ $sale->location?->name }}<span class="block text-xs text-slate-500">{{ $sale->user?->name }}@if ($sale->session) · <a href="{{ route('admin.shop.registers.session', $sale->session) }}" class="hover:underline">{{ $sale->session->register?->name }}</a>@endif</span></dd></div>
        @if ($sale->parent || $sale->children->isNotEmpty())
            <div class="sm:col-span-2 lg:col-span-4"><dt class="text-xs uppercase tracking-wide text-slate-500">{{ __('Documents liés') }}</dt>
                <dd class="mt-1 flex flex-wrap gap-3">
                    @if ($sale->parent)<a href="{{ route('admin.shop.sales.show', $sale->parent) }}" class="text-night hover:underline">{{ $types[$sale->parent->type] }} {{ $sale->parent->number ?? __('Brouillon') }}</a>@endif
                    @foreach ($sale->children as $child)<a href="{{ route('admin.shop.sales.show', $child) }}" class="text-night hover:underline">{{ $types[$child->type] }} {{ $child->number ?? __('Brouillon') }}</a>@endforeach
                </dd></div>
        @endif
        @if ($points = \App\Commerce\Loyalty::summary($sale))
            <div class="sm:col-span-2 lg:col-span-4"><dt class="text-xs uppercase tracking-wide text-slate-500">{{ __('Fidélité') }}</dt>
                <dd class="mt-1 text-slate-700">{{ collect([
                    $points['used'] != 0 ? ($points['used'] > 0 ? __(':points points utilisés', ['points' => \App\Commerce\Money::quantity($points['used'])]) : __(':points points rendus', ['points' => \App\Commerce\Money::quantity(-$points['used'])])) : null,
                    $points['earned'] != 0 ? ($points['earned'] > 0 ? __(':points points gagnés', ['points' => \App\Commerce\Money::quantity($points['earned'])]) : __(':points points repris', ['points' => \App\Commerce\Money::quantity(-$points['earned'])])) : null,
                ])->filter()->join(' · ') }}</dd></div>
        @endif
        @if ($sale->note)<div class="sm:col-span-2 lg:col-span-4"><dt class="text-xs uppercase tracking-wide text-slate-500">{{ __('Note') }}</dt><dd class="mt-1 text-slate-700">{{ $sale->note }}</dd></div>@endif
    </dl>

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
        <div class="min-w-0 overflow-x-auto rounded-2xl border border-line bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-slate-500">
                    <tr><th class="px-4 py-3">{{ __('Désignation') }}</th><th class="px-4 py-3 text-right">{{ __('Quantité') }}</th><th class="px-4 py-3 text-right">{{ __('Prix unitaire') }}</th><th class="px-4 py-3 text-right">{{ __('Remise') }}</th><th class="px-4 py-3 text-right">{{ __('Taxe') }}</th><th class="px-4 py-3 text-right">{{ __('Total') }}</th></tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($sale->lines as $line)
                        <tr>
                            <td class="px-4 py-3">{{ $line->label }}@if ($line->returned_quantity > 0)<span class="block text-xs text-amber-700">{{ __(':qty repris par avoir', ['qty' => \App\Commerce\Money::quantity($line->returned_quantity)]) }}</span>@endif</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ \App\Commerce\Money::quantity($line->quantity) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ \App\Commerce\Money::format($line->unit_price) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-600">{{ (float) $line->discount > 0 ? \App\Commerce\Money::format($line->discount) : '—' }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-600">{{ rtrim(rtrim(number_format((float) $line->tax_rate, 2, ',', ''), '0'), ',') }} %</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ \App\Commerce\Money::format($line->total) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="border-t border-line text-sm">
                    <tr><td colspan="5" class="px-4 pt-3 text-right text-slate-500">{{ __('Total HT') }}</td><td class="px-4 pt-3 text-right tabular-nums">{{ \App\Commerce\Money::format($sale->subtotal) }}</td></tr>
                    @if ((float) $sale->discount_total > 0)<tr><td colspan="5" class="px-4 text-right text-slate-500">{{ __('Dont remises') }}</td><td class="px-4 text-right tabular-nums">{{ \App\Commerce\Money::format($sale->discount_total) }}</td></tr>@endif
                    <tr><td colspan="5" class="px-4 text-right text-slate-500">{{ __('Taxes') }}</td><td class="px-4 text-right tabular-nums">{{ \App\Commerce\Money::format($sale->tax_total) }}</td></tr>
                    <tr><td colspan="5" class="px-4 pb-3 text-right font-semibold text-night">{{ __('Total TTC') }}</td><td class="px-4 pb-3 text-right font-semibold tabular-nums text-night">{{ \App\Commerce\Money::format($sale->total) }}</td></tr>
                </tfoot>
            </table>
        </div>

        <aside class="min-w-0 space-y-6">
            @if ($sale->isSale())
                <section class="rounded-2xl border border-line bg-white p-6 text-sm">
                    <dl class="space-y-1.5">
                        <div class="flex justify-between"><dt class="text-slate-500">{{ __('Total') }}</dt><dd class="tabular-nums">{{ \App\Commerce\Money::format($sale->total) }}</dd></div>
                        <div class="flex justify-between"><dt class="text-slate-500">{{ __('Payé') }}</dt><dd class="tabular-nums">{{ \App\Commerce\Money::format($sale->paid_total) }}</dd></div>
                        @if ((float) $sale->credited_total > 0)<div class="flex justify-between"><dt class="text-slate-500">{{ __('Avoirs') }}</dt><dd class="tabular-nums">{{ \App\Commerce\Money::format($sale->credited_total) }}</dd></div>@endif
                        <div class="flex justify-between border-t border-line pt-1.5 font-semibold text-night"><dt>{{ __('Reste dû') }}</dt><dd class="tabular-nums">{{ \App\Commerce\Money::format($sale->due()) }}</dd></div>
                        @if ($refundable > 0)<div class="flex justify-between text-emerald-700"><dt>{{ __('Trop-perçu à rendre') }}</dt><dd class="tabular-nums">{{ \App\Commerce\Money::format($refundable) }}</dd></div>@endif
                    </dl>
                    @if ($sale->due() > 0)
                        <form method="POST" action="{{ route('admin.shop.sales.pay', $sale) }}" class="mt-5 space-y-3 border-t border-line pt-5">
                            @csrf
                            <h2 class="flex items-center gap-2 font-semibold text-night"><x-icon name="hand-coins" class="h-4 w-4" />{{ __('Encaisser') }}</h2>
                            <div class="grid grid-cols-2 gap-2">
                                <input type="number" name="amount" value="{{ old('amount', $sale->due()) }}" min="0.01" @unless (\App\Commerce\Commerce::secondCurrency()) max="{{ $sale->due() }}" @endunless step="0.01" required aria-label="{{ __('Montant') }}" class="min-w-0 rounded-lg border border-line px-3 py-2 text-sm">
                                @include('admin.shop.partials.currency-select', ['class' => 'col-span-2 min-w-0 rounded-lg border border-line px-3 py-2 text-sm'])
                                <select name="method" aria-label="{{ __('Mode de règlement') }}" class="min-w-0 rounded-lg border border-line px-3 py-2 text-sm">
                                    @foreach ($methods as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                                </select>
                                <input name="reference" maxlength="80" placeholder="{{ __('Référence') }}" aria-label="{{ __('Référence') }}" class="min-w-0 rounded-lg border border-line px-3 py-2 text-sm">
                                <input type="date" name="paid_at" value="{{ now()->format('Y-m-d') }}" max="{{ now()->format('Y-m-d') }}" aria-label="{{ __('Date du règlement') }}" class="min-w-0 rounded-lg border border-line px-3 py-2 text-sm">
                                @include('admin.shop.partials.account-select', ['class' => 'col-span-2 min-w-0 rounded-lg border border-line px-3 py-2 text-sm'])
                            </div>
                            <button class="w-full rounded-lg bg-brand-600 px-4 py-2.5 font-semibold text-white hover:bg-brand-700">{{ __('Enregistrer le règlement') }}</button>
                        </form>
                    @endif
                    {{-- Trop-perçu après un avoir ou une annulation : rendu au client (droit « avoirs »). --}}
                    @if ($refundable > 0 && auth()->user()->can('shop.refunds') && $sale->children->contains(fn ($c) => $c->type === 'credit_note' && $c->status === 'validated'))
                        <form method="POST" action="{{ route('admin.shop.sales.refund', $sale) }}" class="mt-5 space-y-3 border-t border-line pt-5" onsubmit="return confirm(@js(__('Rembourser ce montant au client ?')))">
                            @csrf
                            <h2 class="flex items-center gap-2 font-semibold text-night"><x-icon name="rotate-ccw" class="h-4 w-4" />{{ __('Rembourser le client') }}</h2>
                            <div class="grid grid-cols-2 gap-2">
                                <input type="number" name="amount" value="{{ $refundable }}" min="0.01" max="{{ $refundable }}" step="0.01" required aria-label="{{ __('Montant') }}" class="min-w-0 rounded-lg border border-line px-3 py-2 text-sm">
                                <select name="method" aria-label="{{ __('Mode de règlement') }}" class="min-w-0 rounded-lg border border-line px-3 py-2 text-sm">
                                    @foreach ($methods as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                                </select>
                                <input name="reference" maxlength="80" placeholder="{{ __('Référence') }}" aria-label="{{ __('Référence') }}" class="col-span-2 min-w-0 rounded-lg border border-line px-3 py-2 text-sm">
                            </div>
                            <button class="w-full rounded-lg border border-line px-4 py-2.5 font-semibold text-night hover:bg-paper">{{ __('Rembourser') }}</button>
                        </form>
                    @endif
                </section>
            @endif

            @if ($sale->payments->isNotEmpty())
                <section class="rounded-2xl border border-line bg-white p-6">
                    <h2 class="text-sm font-semibold text-night">{{ __('Règlements') }}</h2>
                    @foreach ($sale->payments as $payment)
                        <div @class(['mt-3 flex items-start justify-between gap-3 text-sm', 'opacity-50 line-through' => $payment->isCancelled()])>
                            <div class="min-w-0">
                                <p class="text-night">{{ $payment->direction === 'out' ? __('Remboursement') : __('Règlement') }} · {{ $methods[$payment->method] ?? $payment->method }}</p>
                                <p class="truncate text-xs text-slate-500">{{ $payment->paid_at?->format('d/m/Y H:i') }} · {{ $payment->user?->name }}@if ($payment->reference) · {{ $payment->reference }}@endif</p>
                            </div>
                            <div class="flex shrink-0 items-center gap-1">
                                <span class="tabular-nums">{{ \App\Commerce\Money::format($payment->amount) }}</span>
                                @if (! $payment->isCancelled() && $user->can('shop.manage'))
                                    <form method="POST" action="{{ route('admin.shop.payments.cancel', $payment) }}" onsubmit="return confirm(@js(__('Annuler ce règlement ? Le reste à payer sera recalculé.')))">@csrf
                                        <button class="grid h-7 w-7 place-items-center rounded-md text-slate-400 hover:bg-red-50 hover:text-red-700" title="{{ __('Annuler ce règlement') }}" aria-label="{{ __('Annuler ce règlement') }}"><x-icon name="x" class="h-3.5 w-3.5" /></button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </section>
            @endif

            @if ($logs->isNotEmpty())
                @php($actions = \App\Commerce\Models\ShopLog::actionLabels())
                <section class="rounded-2xl border border-line bg-white p-6">
                    <h2 class="text-sm font-semibold text-night">{{ __('Historique') }}</h2>
                    <ul class="mt-2 space-y-2 text-sm">
                        @foreach ($logs as $log)
                            <li><span class="text-night">{{ $actions[$log->action] ?? $log->action }}</span><span class="block text-xs text-slate-500">{{ $log->created_at?->format('d/m/Y H:i') }} · {{ $log->user?->name ?? '—' }}@if (! empty($log->data['credit_note'])) · {{ $log->data['credit_note'] }}@endif
                                @if ($log->action === 'sale.offline') · {{ __('Ticket provisoire : :ref', ['ref' => $log->data['ref'] ?? '']) }}
                                @elseif ($log->action === 'sale.offline_stock') · {{ __(':product : :sold vendu(s), :available en stock', ['product' => $log->data['product'], 'sold' => \App\Commerce\Money::quantity($log->data['sold']), 'available' => \App\Commerce\Money::quantity($log->data['available'])]) }}
                                @elseif ($log->action === 'sale.offline_total') · {{ __('encaissé :charged, enregistré :total', ['charged' => \App\Commerce\Money::format($log->data['charged']), 'total' => \App\Commerce\Money::format($log->data['total'])]) }}
                                @elseif ($log->action === 'sale.price_changed') · {{ __(':product : :price au lieu de :catalog', ['product' => $log->data['product'], 'price' => \App\Commerce\Money::format($log->data['price']), 'catalog' => \App\Commerce\Money::format($log->data['catalog'])]) }}@endif</span></li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </aside>
    </div>
    <script>
        // Annulation : demande le motif (gardé dans la note de l'avoir et dans l'historique).
        document.querySelectorAll('[data-cancel-form]').forEach((form) => form.addEventListener('submit', (e) => {
            if (!window.confirm(form.dataset.confirm)) { e.preventDefault(); return; }
            form.querySelector('[name="note"]').value = window.prompt(@js(__('Motif (facultatif)')), '') || '';
        }));
    </script>
@endsection
