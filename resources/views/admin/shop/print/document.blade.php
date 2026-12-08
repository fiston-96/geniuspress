@extends('admin.shop.print.layout')
@php($types = \App\Commerce\Models\Sale::typeLabels())
@php($title = $delivery ? __('Bon de livraison') : ($sale->type === 'ticket' ? __('Ticket') : $types[$sale->type]))
@section('title', $title.' '.($sale->number ?? ''))
@section('content')
<div class="sheet">
    @if ($sale->isDraft())<div class="stamp">{{ __('BROUILLON') }}</div>@elseif ($sale->status === 'cancelled')<div class="stamp">{{ __('ANNULÉ') }}</div>@endif
    @include('admin.shop.print.header', ['location' => $sale->location, 'meta' => array_filter([
        $sale->number ? __('N° :number', ['number' => $sale->number]) : __('Brouillon (sans valeur)'),
        __('Date : :date', ['date' => ($sale->issued_at ?? $sale->created_at)->format('d/m/Y')]),
        $sale->due_at && ! $delivery && $sale->type === 'invoice' ? __('Échéance : :date', ['date' => $sale->due_at->format('d/m/Y')]) : null,
        $sale->due_at && $sale->type === 'quote' ? __('Valable jusqu’au :date', ['date' => $sale->due_at->format('d/m/Y')]) : null,
        $sale->parent ? __('Réf. : :number', ['number' => $sale->parent->number]) : null,
    ])])

    <div class="grid" style="margin-top: 24px">
        <div class="box" style="min-width: 45%">
            <h2>{{ $sale->type === 'quote' ? __('Devis pour') : __('Client') }}</h2>
            @if ($sale->customer)
                <div class="strong">{{ $sale->customer->name }}</div>
                <div class="small" style="white-space: pre-line">{{ collect([$sale->customer->address, $sale->customer->phone, $sale->customer->email, $sale->customer->tax_id ? __('N° fiscal : :id', ['id' => $sale->customer->tax_id]) : null])->filter()->join("\n") }}</div>
            @else
                <div>{{ $sale->customer_name ?? __('Client de passage') }}</div>
            @endif
        </div>
        <div class="small muted r">{{ __('Établi par :name', ['name' => $sale->user?->name]) }}</div>
    </div>

    <table style="margin-top: 20px">
        <thead>
            <tr>
                <th>{{ __('Désignation') }}</th><th class="r">{{ __('Quantité') }}</th>
                @unless ($delivery)<th class="r">{{ __('Prix unitaire') }}</th><th class="r">{{ __('Remise') }}</th><th class="r">{{ __('Taxe') }}</th><th class="r">{{ __('Total') }}</th>@endunless
                @if ($delivery)<th class="r" style="width: 30%">{{ __('Reçu (signature)') }}</th>@endif
            </tr>
        </thead>
        <tbody>
            @foreach ($sale->lines as $line)
                <tr>
                    <td>{{ $line->label }}</td>
                    <td class="r num">{{ \App\Commerce\Money::quantity($line->quantity) }} {{ $line->packaging_id ? '' : $line->product?->unit?->symbol }}</td>
                    @unless ($delivery)
                        <td class="r num">{{ \App\Commerce\Money::format($line->unit_price) }}</td>
                        <td class="r num">{{ (float) $line->discount > 0 ? \App\Commerce\Money::format($line->discount) : '' }}</td>
                        <td class="r num">{{ rtrim(rtrim(number_format((float) $line->tax_rate, 2, ',', ''), '0'), ',') }} %</td>
                        <td class="r num">{{ \App\Commerce\Money::format($line->total) }}</td>
                    @endunless
                    @if ($delivery)<td></td>@endif
                </tr>
            @endforeach
        </tbody>
    </table>

    @unless ($delivery)
        <table class="totals">
            <tr><td class="muted">{{ __('Total HT') }}</td><td class="r num">{{ \App\Commerce\Money::format($sale->subtotal) }}</td></tr>
            @if ((float) $sale->discount_total > 0)<tr><td class="muted">{{ __('Dont remises') }}</td><td class="r num">{{ \App\Commerce\Money::format($sale->discount_total) }}</td></tr>@endif
            <tr><td class="muted">{{ __('Taxes') }}</td><td class="r num">{{ \App\Commerce\Money::format($sale->tax_total) }}</td></tr>
            <tr class="total"><td>{{ $sale->type === 'credit_note' ? __('Total de l’avoir') : __('Total TTC') }}</td><td class="r num">{{ \App\Commerce\Money::format($sale->total) }}</td></tr>
            @if ($sale->isSale())
                <tr><td class="muted">{{ __('Payé') }}</td><td class="r num">{{ \App\Commerce\Money::format($sale->paid_total) }}</td></tr>
                @if ((float) $sale->credited_total > 0)<tr><td class="muted">{{ __('Avoirs') }}</td><td class="r num">{{ \App\Commerce\Money::format($sale->credited_total) }}</td></tr>@endif
                <tr><td class="strong">{{ __('Reste dû') }}</td><td class="r num strong">{{ \App\Commerce\Money::format($sale->due()) }}</td></tr>
            @endif
        </table>
        @if (($loyalty ?? null) && $sale->isSale())
            <p class="small muted" style="margin-top: 12px">{{ __('Fidélité') }} : @if ($loyalty['used'] > 0){{ __(':points points utilisés', ['points' => \App\Commerce\Money::quantity($loyalty['used'])]) }} · @endif{{ __(':points points gagnés', ['points' => \App\Commerce\Money::quantity($loyalty['earned'])]) }} · {{ __('solde :points', ['points' => \App\Commerce\Money::quantity($loyalty['balance'])]) }}</p>
        @endif
        @if ($sale->payments->isNotEmpty())
            @php($methods = \App\Commerce\Models\Payment::methodLabels())
            <p class="small muted" style="margin-top: 12px">{{ __('Règlements') }} : {{ $sale->payments->map(fn ($p) => ($p->paid_at?->format('d/m/Y')).' '.($methods[$p->method] ?? $p->method).' '.\App\Commerce\Money::format($p->amount))->join(' · ') }}</p>
        @endif
    @else
        <div class="grid" style="margin-top: 48px"><div class="small">{{ __('Livré par') }} :<br><br>________________________</div><div class="small">{{ __('Reçu par (nom, date, signature)') }} :<br><br>________________________</div></div>
    @endunless
    @if ($sale->note)<p style="margin-top: 16px">{{ $sale->note }}</p>@endif
    @if ($shop['footer'])<div class="footer">{{ $shop['footer'] }}</div>@endif
</div>
@endsection
