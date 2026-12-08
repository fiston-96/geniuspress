@extends('admin.shop.print.layout')
@section('title', __('Ticket :number', ['number' => $sale->number]))
@section('style') @page { size: 80mm auto; margin: 0; } @endsection
@section('content')
<div class="sheet ticket">
    <div class="c">
        <h1>{{ $shop['name'] }}</h1>
        <div class="small">{{ collect([$sale->location?->address ?: $shop['address'], $sale->location?->phone ?: $shop['phone']])->filter()->join(' · ') }}</div>
        @if ($shop['tax_id'])<div class="small">{{ __('N° fiscal : :id', ['id' => $shop['tax_id']]) }}</div>@endif
    </div>
    <div class="sep"></div>
    <div class="small">{{ \App\Commerce\Models\Sale::typeLabels()[$sale->type] }} {{ $sale->number }}<br>{{ $sale->issued_at?->format('d/m/Y H:i') }} · {{ $sale->user?->name }}
        @if ($sale->offline_ref)<br>{{ __('Ticket provisoire : :ref', ['ref' => $sale->offline_ref]) }}@endif
        @if ($sale->customer)<br>{{ __('Client') }} : {{ $sale->customer->name }}@endif</div>
    <div class="sep"></div>
    <table>
        @foreach ($sale->lines as $line)
            <tr><td colspan="2">{{ $line->label }}</td></tr>
            <tr><td class="small muted">{{ \App\Commerce\Money::quantity($line->quantity) }} × {{ \App\Commerce\Money::format($line->unit_price) }}@if ((float) $line->discount > 0) − {{ \App\Commerce\Money::format($line->discount) }}@endif</td><td class="r num">{{ \App\Commerce\Money::format($line->total) }}</td></tr>
        @endforeach
    </table>
    <div class="sep"></div>
    <table>
        @if ((float) $sale->discount_total > 0)<tr><td>{{ __('Dont remises') }}</td><td class="r num">{{ \App\Commerce\Money::format($sale->discount_total) }}</td></tr>@endif
        <tr><td>{{ __('Dont taxes') }}</td><td class="r num">{{ \App\Commerce\Money::format($sale->tax_total) }}</td></tr>
        <tr><td class="strong" style="font-size: 15px">{{ __('TOTAL') }}</td><td class="r num strong" style="font-size: 15px">{{ \App\Commerce\Money::format($sale->total) }}</td></tr>
        @php($methods = \App\Commerce\Models\Payment::methodLabels())
        {{-- Montant remis en espèces = encaissé + monnaie rendue (ajoutée au premier règlement en espèces). --}}
        @php($dual = ($changeCurrency ?? null) || $sale->payments->contains(fn ($p) => $p->currency))
        @php($cashIndex = $dual ? false : $sale->payments->search(fn ($p) => $p->method === 'cash'))
        @foreach ($sale->payments as $i => $payment)
            @if ($payment->currency)
                {{-- Reçu dans la seconde devise : montant remis et taux appliqué. --}}
                <tr><td>{{ $methods[$payment->method] ?? $payment->method }} ({{ $payment->currency }})</td><td class="r num">{{ \App\Commerce\Money::format($payment->foreign_amount, $payment->currency) }}</td></tr>
                <tr><td class="small muted" colspan="2">{{ __('Taux : 1 :main = :rate :foreign', ['main' => \App\Commerce\Commerce::currency(), 'rate' => rtrim(rtrim(number_format((float) $payment->rate, 4, ',', ' '), '0'), ','), 'foreign' => $payment->currency]) }}</td></tr>
            @elseif ((float) $payment->amount > 0)
                <tr><td>{{ $methods[$payment->method] ?? $payment->method }}</td><td class="r num">{{ \App\Commerce\Money::format((float) $payment->amount + ($i === $cashIndex ? $change : 0)) }}</td></tr>
            @endif
        @endforeach
        @if ($change > 0)<tr><td>{{ __('Rendu') }}</td><td class="r num">{{ \App\Commerce\Money::format($change, $changeCurrency ?? null) }}</td></tr>@endif
        @if ($sale->isSale() && $sale->due() > 0)<tr><td class="strong">{{ __('Reste dû') }}</td><td class="r num strong">{{ \App\Commerce\Money::format($sale->due()) }}</td></tr>@endif
    </table>
    @if ($loyalty ?? null)
        <div class="sep"></div>
        <table class="small">
            @if ($loyalty['used'] > 0)<tr><td>{{ __('Points utilisés') }}@if ($loyalty['discount'] > 0) ({{ __('remise :amount', ['amount' => \App\Commerce\Money::format($loyalty['discount'])]) }})@endif</td><td class="r num">−{{ \App\Commerce\Money::quantity($loyalty['used']) }}</td></tr>@endif
            @if ($loyalty['earned'] > 0)<tr><td>{{ __('Points gagnés') }}</td><td class="r num">+{{ \App\Commerce\Money::quantity($loyalty['earned']) }}</td></tr>@endif
            <tr><td class="strong">{{ __('Solde de points') }}</td><td class="r num strong">{{ \App\Commerce\Money::quantity($loyalty['balance']) }}</td></tr>
        </table>
    @endif
    <div class="sep"></div>
    <div class="c small">{{ $shop['footer'] ?: __('Merci de votre visite !') }}</div>
</div>
@endsection
