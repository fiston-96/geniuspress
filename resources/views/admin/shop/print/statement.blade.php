@extends('admin.shop.print.layout')
@section('title', __('Relevé de compte — :name', ['name' => $customer->name]))
@section('content')
<div class="sheet">
    @include('admin.shop.print.header', ['location' => null, 'title' => __('Relevé de compte'), 'meta' => [
        __('Du :from au :to', ['from' => $from->format('d/m/Y'), 'to' => $to->format('d/m/Y')]), __('Édité le :date', ['date' => now()->format('d/m/Y')]),
    ]])
    <div class="box" style="margin-top: 24px; width: 50%">
        <h2>{{ __('Client') }}</h2>
        <div class="strong">{{ $customer->name }}</div>
        <div class="small" style="white-space: pre-line">{{ collect([$customer->address, $customer->phone, $customer->email])->filter()->join("\n") }}</div>
    </div>
    <form method="GET" class="small" style="margin-top: 16px" onsubmit="this.querySelectorAll('input').forEach(i => i.value || i.removeAttribute('name'))">
        <span class="bar-print-hide">{{ __('Période') }} : <input type="date" name="du" value="{{ $from->format('Y-m-d') }}"> → <input type="date" name="au" value="{{ $to->format('Y-m-d') }}"> <button>{{ __('Afficher') }}</button></span>
    </form>
    <table style="margin-top: 12px">
        <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Opération') }}</th><th>{{ __('Document') }}</th><th class="r">{{ __('Débit') }}</th><th class="r">{{ __('Crédit') }}</th><th class="r">{{ __('Solde') }}</th></tr></thead>
        <tbody>
            <tr><td>{{ $from->format('d/m/Y') }}</td><td colspan="4" class="muted">{{ __('Solde au début de la période') }}</td><td class="r num">{{ \App\Commerce\Money::format($opening) }}</td></tr>
            @forelse ($rows as $row)
                <tr>
                    <td class="num">{{ $row['date']->format('d/m/Y') }}</td><td>{{ $row['label'] }}</td><td>{{ $row['number'] }}</td>
                    <td class="r num">{{ $row['debit'] > 0 ? \App\Commerce\Money::format($row['debit']) : '' }}</td>
                    <td class="r num">{{ $row['credit'] > 0 ? \App\Commerce\Money::format($row['credit']) : '' }}</td>
                    <td class="r num">{{ \App\Commerce\Money::format($row['balance']) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted c">{{ __('Aucune opération sur la période.') }}</td></tr>
            @endforelse
        </tbody>
    </table>
    <table class="totals">
        <tr class="total"><td>{{ $closing < 0 ? __('Avance du client') : __('Solde dû') }}</td><td class="r num">{{ \App\Commerce\Money::format(abs($closing)) }}</td></tr>
    </table>
    @if ($shop['footer'])<div class="footer">{{ $shop['footer'] }}</div>@endif
</div>
@endsection
@section('style') @media print { .bar-print-hide { display: none; } } @endsection
