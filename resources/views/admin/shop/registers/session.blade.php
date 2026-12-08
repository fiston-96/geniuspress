@extends('layouts.admin')
@section('title', __('Session de caisse'))
@section('content')
    @php($methods = \App\Commerce\Models\Payment::methodLabels())
    @php($types = \App\Commerce\Models\Sale::typeLabels())
    <a href="{{ route('admin.shop.registers.sessions') }}" class="text-sm text-slate-500 hover:text-night">← {{ __('Sessions de caisse') }}</a>
    <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-night">{{ $session->register?->name }} · {{ $session->register?->location?->name }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ __('Ouverte le :date par :name', ['date' => $session->opened_at->format('d/m/Y H:i'), 'name' => $session->user?->name]) }}@if ($session->closed_at) · {{ __('clôturée le :date par :name', ['date' => $session->closed_at->format('d/m/Y H:i'), 'name' => $session->closer?->name]) }}@endif</p>
        </div>
        <div class="flex gap-2">
            @if ($session->isOpen() && $session->user_id === auth()->id())
                <a href="{{ route('admin.shop.pos') }}" class="inline-flex items-center gap-2 rounded-lg border border-line bg-white px-4 py-2 text-sm font-medium text-night hover:bg-paper"><x-icon name="shopping-cart" class="h-4 w-4" />{{ __('Reprendre la caisse') }}</a>
            @endif
            <a href="{{ route('admin.shop.registers.session', [$session, 'imprimer' => 1]) }}" target="_blank" class="grid h-10 w-10 place-items-center rounded-lg border border-line bg-white text-slate-600 hover:bg-paper hover:text-night" title="{{ $session->isOpen() ? __('Imprimer le rapport X') : __('Imprimer le rapport Z') }}" aria-label="{{ $session->isOpen() ? __('Imprimer le rapport X') : __('Imprimer le rapport Z') }}"><x-icon name="printer" class="h-4 w-4" /></a>
        </div>
    </div>
    <div class="mt-6">@include('admin.shop.partials.errors')</div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
        <div class="min-w-0 space-y-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="rounded-2xl border border-line bg-white p-5"><p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ __('Ventes') }}</p><p class="mt-1 text-2xl font-semibold tabular-nums text-night">{{ \App\Commerce\Money::format($summary['sales_total']) }}</p><p class="text-xs text-slate-500">{{ trans_choice(':count vente|:count ventes', $summary['sales_count'], ['count' => $summary['sales_count']]) }}</p></div>
                <div class="rounded-2xl border border-line bg-white p-5"><p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ __('Vendu à crédit (non payé)') }}</p><p class="mt-1 text-2xl font-semibold tabular-nums text-night">{{ \App\Commerce\Money::format($summary['unpaid_total']) }}</p></div>
                <div class="rounded-2xl border border-line bg-white p-5"><p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ __('Espèces attendues') }}</p><p class="mt-1 text-2xl font-semibold tabular-nums text-night">{{ \App\Commerce\Money::format($summary['expected_cash']) }}</p><p class="text-xs text-slate-500">{{ __('dont fond de caisse :amount', ['amount' => \App\Commerce\Money::format($session->opening_cash)]) }}</p></div>
            </div>
            <section class="overflow-x-auto rounded-2xl border border-line bg-white">
                <h2 class="border-b border-line px-4 py-3 text-sm font-semibold text-night">{{ __('Encaissements par mode') }}</h2>
                <table class="w-full text-left text-sm"><tbody class="divide-y divide-line">
                    @forelse ($summary['methods'] as $method => $row)
                        <tr><td class="px-4 py-3">{{ $methods[$method] ?? $method }}</td><td class="px-4 py-3 text-right tabular-nums">{{ \App\Commerce\Money::format($row['received']) }}</td><td class="px-4 py-3 text-right tabular-nums text-red-700">{{ $row['paid_out'] > 0 ? '−'.\App\Commerce\Money::format($row['paid_out']) : '' }}</td></tr>
                    @empty
                        <tr><td class="px-4 py-6 text-center text-slate-500">{{ __('Aucun encaissement.') }}</td></tr>
                    @endforelse
                </tbody></table>
            </section>
            @if ($summary['movements']->isNotEmpty())
                @php($kinds = \App\Commerce\Models\Transaction::kindLabels())
                <section class="overflow-x-auto rounded-2xl border border-line bg-white">
                    <h2 class="border-b border-line px-4 py-3 text-sm font-semibold text-night">{{ __('Entrées et sorties d’espèces') }}</h2>
                    <table class="w-full text-left text-sm"><tbody class="divide-y divide-line">
                        @foreach ($summary['movements'] as $move)
                            <tr>
                                <td class="px-4 py-3">@if ($move->expense && auth()->user()->can('shop.finance'))<a href="{{ route('admin.shop.expenses.edit', $move->expense) }}" class="font-medium text-night hover:underline">{{ $move->label ?: $kinds[$move->kind] }}</a>@else<span class="text-night">{{ $move->label ?: $kinds[$move->kind] }}</span>@endif
                                    <span class="block text-xs text-slate-500">{{ $move->expense?->category?->name ?? $kinds[$move->kind] }} · {{ $move->created_at?->format('H:i') }} · {{ $move->user?->name }}</span></td>
                                <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums {{ (float) $move->amount < 0 ? 'text-red-700' : 'text-emerald-700' }}">{{ (float) $move->amount < 0 ? '−' : '+' }}{{ \App\Commerce\Money::format(abs((float) $move->amount), $move->account->currencyCode()) }}</td>
                            </tr>
                        @endforeach
                    </tbody></table>
                </section>
            @endif
            <section class="overflow-x-auto rounded-2xl border border-line bg-white">
                <h2 class="border-b border-line px-4 py-3 text-sm font-semibold text-night">{{ __('Documents de la session') }}</h2>
                <table class="w-full text-left text-sm"><tbody class="divide-y divide-line">
                    @forelse ($sales as $sale)
                        <tr class="hover:bg-paper/60">
                            <td class="px-4 py-3">@can('shop.sales')<a href="{{ route('admin.shop.sales.show', $sale) }}" class="font-medium text-night hover:underline">{{ $sale->number }}</a>@else{{ $sale->number }}@endcan <span class="text-xs text-slate-500">{{ $types[$sale->type] }}</span></td>
                            <td class="px-4 py-3 text-slate-600">{{ $sale->issued_at?->format('H:i') }} · {{ $sale->customer?->name ?? __('Client de passage') }}</td>
                            <td class="px-4 py-3">@include('admin.shop.partials.payment-state', ['sale' => $sale])</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $sale->type === 'credit_note' ? '−' : '' }}{{ \App\Commerce\Money::format($sale->total) }}</td>
                        </tr>
                    @empty
                        <tr><td class="px-4 py-6 text-center text-slate-500">{{ __('Aucune vente pendant cette session.') }}</td></tr>
                    @endforelse
                </tbody></table>
            </section>
        </div>
        <aside class="min-w-0 space-y-6">
            @if ($canClose)
                @include('admin.shop.registers.move')
                <form method="POST" action="{{ route('admin.shop.registers.close', $session) }}" class="space-y-3 rounded-2xl border border-line bg-white p-6" onsubmit="return confirm(@js(__('Clôturer la caisse ? Les ventes de cette session ne pourront plus y être ajoutées.')))">
                    @if (\App\Commerce\Commerce::feature('offline'))
                        {{-- Ventes faites hors ligne et gardées sur cet appareil (resources/js/pos/offline.js). --}}
                        <p id="offline-pending" hidden class="rounded-lg bg-amber-50 p-3 text-sm text-amber-800">{{ __('Des ventes hors ligne de cette caisse attendent sur cet appareil : reprenez la caisse pour les envoyer avant de clôturer.') }} <a href="{{ route('admin.shop.pos') }}" class="font-semibold underline">{{ __('Reprendre la caisse') }}</a></p>
                        <script>
                            try { document.getElementById('offline-pending').hidden = ! JSON.parse(localStorage.getItem('gp-pos-pending') || '{}')[{{ $session->id }}]; } catch {}
                        </script>
                        <p class="text-xs text-slate-500">{{ __('Si d’autres appareils ont vendu avec cette caisse, vérifiez qu’ils ont tout envoyé.') }}</p>
                    @endif
                    @csrf
                    <h2 class="flex items-center gap-2 text-sm font-semibold text-night"><x-icon name="lock" class="h-4 w-4" />{{ __('Clôturer la caisse') }}</h2>
                    <p class="text-xs text-slate-500">{{ __('Comptez les espèces du tiroir et saisissez le montant : l’écart avec le montant attendu est enregistré.') }}</p>
                    <label class="block text-sm font-medium text-night">{{ __('Espèces comptées') }}
                        <input type="number" name="counted_cash" min="0" step="0.01" required class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                    </label>
                    @if ($session->foreign_currency)
                        <label class="block text-sm font-medium text-night">{{ __('Espèces comptées en :currency', ['currency' => $session->foreign_currency]) }}
                            <input type="number" name="counted_foreign" min="0" step="0.01" required class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                        </label>
                    @endif
                    <label class="block text-sm font-medium text-night">{{ __('Note') }}
                        <input name="note" maxlength="500" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                    </label>
                    <button class="w-full rounded-lg bg-night px-4 py-2.5 text-sm font-semibold text-white hover:bg-night/90">{{ __('Clôturer') }}</button>
                </form>
            @elseif ($session->closed_at)
                <section class="rounded-2xl border border-line bg-white p-6 text-sm">
                    <dl class="space-y-1.5">
                        <div class="flex justify-between"><dt class="text-slate-500">{{ __('Espèces attendues') }}</dt><dd class="tabular-nums">{{ \App\Commerce\Money::format($session->expected_cash) }}</dd></div>
                        <div class="flex justify-between"><dt class="text-slate-500">{{ __('Espèces comptées') }}</dt><dd class="tabular-nums">{{ \App\Commerce\Money::format($session->counted_cash) }}</dd></div>
                        <div class="flex justify-between border-t border-line pt-1.5 font-semibold"><dt>{{ __('Écart') }}</dt><dd @class(['tabular-nums', 'text-red-700' => (float) $session->difference < 0])>{{ \App\Commerce\Money::format($session->difference) }}</dd></div>
                        @if ($session->foreign_currency)
                            <div class="flex justify-between pt-3"><dt class="text-slate-500">{{ __('Attendu en :currency', ['currency' => $session->foreign_currency]) }}</dt><dd class="tabular-nums">{{ \App\Commerce\Money::format($session->expected_foreign, $session->foreign_currency) }}</dd></div>
                            <div class="flex justify-between"><dt class="text-slate-500">{{ __('Compté en :currency', ['currency' => $session->foreign_currency]) }}</dt><dd class="tabular-nums">{{ \App\Commerce\Money::format($session->counted_foreign, $session->foreign_currency) }}</dd></div>
                            <div class="flex justify-between border-t border-line pt-1.5 font-semibold"><dt>{{ __('Écart en :currency', ['currency' => $session->foreign_currency]) }}</dt><dd @class(['tabular-nums', 'text-red-700' => (float) $session->difference_foreign < 0])>{{ \App\Commerce\Money::format($session->difference_foreign, $session->foreign_currency) }}</dd></div>
                        @endif
                    </dl>
                    @if ($session->note)<p class="mt-3 text-slate-600">{{ $session->note }}</p>@endif
                </section>
            @endif
            @if ($payments->isNotEmpty())
                <section class="rounded-2xl border border-line bg-white p-6">
                    <h2 class="text-sm font-semibold text-night">{{ __('Règlements de dettes') }}</h2>
                    @foreach ($payments as $payment)
                        <p class="mt-2 flex justify-between text-sm"><span>{{ $payment->customer?->name }} · {{ $methods[$payment->method] ?? $payment->method }}</span><span class="tabular-nums">{{ \App\Commerce\Money::format($payment->amount) }}</span></p>
                    @endforeach
                </section>
            @endif
        </aside>
    </div>
@endsection
