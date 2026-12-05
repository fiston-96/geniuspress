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
        @php($cashIndex = $sale->payments->search(fn ($p) => $p->method === 'cash'))
        @foreach ($sale->payments as $i => $payment)
            <tr><td>{{ $methods[$payment->method] ?? $payment->method }}</td><td class="r num">{{ \App\Commerce\Money::format((float) $payment->amount + ($i === $cashIndex ? $change : 0)) }}</td></tr>
        @endforeach
        @if ($change > 0)<tr><td>{{ __('Rendu') }}</td><td class="r num">{{ \App\Commerce\Money::format($change) }}</td></tr>@endif
        @if ($sale->isSale() && $sale->due() > 0)<tr><td class="strong">{{ __('Reste dû') }}</td><td class="r num strong">{{ \App\Commerce\Money::format($sale->due()) }}</td></tr>@endif
    </table>
    <div class="sep"></div>
    <div class="c small">{{ $shop['footer'] ?: __('Merci de votre visite !') }}</div>
</div>
@endsection
