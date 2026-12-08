@extends('admin.shop.print.layout')
@section('title', __('Rapport de caisse'))
@section('style') @page { size: 80mm auto; margin: 0; } @endsection
@section('content')
@php($methods = \App\Commerce\Models\Payment::methodLabels())
<div class="sheet ticket">
    <div class="c"><h1>{{ $shop['name'] }}</h1>
        <div class="strong">{{ $session->isOpen() ? __('Rapport X (caisse ouverte)') : __('Rapport Z (clôture)') }}</div>
        <div class="small">{{ $session->register?->location?->name }} · {{ $session->register?->name }}</div></div>
    <div class="sep"></div>
    <table class="small">
        <tr><td>{{ __('Ouverture') }}</td><td class="r">{{ $session->opened_at->format('d/m/Y H:i') }} · {{ $session->user?->name }}</td></tr>
        @if ($session->closed_at)<tr><td>{{ __('Clôture') }}</td><td class="r">{{ $session->closed_at->format('d/m/Y H:i') }} · {{ $session->closer?->name }}</td></tr>@endif
    </table>
    <div class="sep"></div>
    <table>
        <tr><td>{{ __('Ventes') }} ({{ $summary['sales_count'] }})</td><td class="r num">{{ \App\Commerce\Money::format($summary['sales_total']) }}</td></tr>
        <tr><td class="small muted">{{ __('Dont remises') }}</td><td class="r num small">{{ \App\Commerce\Money::format($summary['discount_total']) }}</td></tr>
        <tr><td class="small muted">{{ __('Dont taxes') }}</td><td class="r num small">{{ \App\Commerce\Money::format($summary['tax_total']) }}</td></tr>
        <tr><td>{{ __('Avoirs') }}</td><td class="r num">−{{ \App\Commerce\Money::format($summary['credit_total']) }}</td></tr>
        <tr><td>{{ __('Vendu à crédit (non payé)') }}</td><td class="r num">{{ \App\Commerce\Money::format($summary['unpaid_total']) }}</td></tr>
    </table>
    <div class="sep"></div>
    <table>
        @foreach ($summary['methods'] as $method => $row)
            <tr><td>{{ $methods[$method] ?? $method }}</td><td class="r num">{{ \App\Commerce\Money::format($row['received']) }}@if ($row['paid_out'] > 0) / −{{ \App\Commerce\Money::format($row['paid_out']) }}@endif</td></tr>
        @endforeach
    </table>
    <div class="sep"></div>
    <table>
        <tr><td>{{ __('Fond de caisse') }}</td><td class="r num">{{ \App\Commerce\Money::format($session->opening_cash) }}</td></tr>
        @foreach ($summary['movements'] as $move)
            <tr><td class="small">{{ $move->label ?: \App\Commerce\Models\Transaction::kindLabels()[$move->kind] }}</td><td class="r num small">{{ (float) $move->amount < 0 ? '−' : '+' }}{{ \App\Commerce\Money::format(abs((float) $move->amount), $move->account->currencyCode()) }}</td></tr>
        @endforeach
        <tr><td class="strong">{{ __('Espèces attendues') }}</td><td class="r num strong">{{ \App\Commerce\Money::format($summary['expected_cash']) }}</td></tr>
        @if ($session->closed_at)
            <tr><td>{{ __('Espèces comptées') }}</td><td class="r num">{{ \App\Commerce\Money::format($session->counted_cash) }}</td></tr>
            <tr><td class="strong">{{ __('Écart') }}</td><td class="r num strong">{{ \App\Commerce\Money::format($session->difference) }}</td></tr>
        @endif
        @if ($session->foreign_currency)
            <tr><td>{{ __('Fond de caisse en :currency', ['currency' => $session->foreign_currency]) }}</td><td class="r num">{{ \App\Commerce\Money::format($session->opening_foreign, $session->foreign_currency) }}</td></tr>
            <tr><td class="strong">{{ __('Attendu en :currency', ['currency' => $session->foreign_currency]) }}</td><td class="r num strong">{{ \App\Commerce\Money::format($summary['expected_foreign'], $session->foreign_currency) }}</td></tr>
            @if ($session->closed_at)
                <tr><td>{{ __('Compté en :currency', ['currency' => $session->foreign_currency]) }}</td><td class="r num">{{ \App\Commerce\Money::format($session->counted_foreign, $session->foreign_currency) }}</td></tr>
                <tr><td class="strong">{{ __('Écart en :currency', ['currency' => $session->foreign_currency]) }}</td><td class="r num strong">{{ \App\Commerce\Money::format($session->difference_foreign, $session->foreign_currency) }}</td></tr>
            @endif
        @endif
    </table>
    @if ($session->note)<div class="sep"></div><div class="small">{{ $session->note }}</div>@endif
</div>
@endsection
