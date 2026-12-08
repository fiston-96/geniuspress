@extends('admin.shop.print.layout')
@section('title', __('Cartes de fidélité'))
@section('style')
    {{-- Format carte bancaire (85,6 × 54 mm) : une carte, ou une planche A4 de 10 cartes à découper. --}}
    .card { width: 85.6mm; height: 54mm; display: flex; overflow: hidden; background: #fff; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .card .side { flex: 1; min-width: 0; display: flex; flex-direction: column; justify-content: space-between; padding: 5mm 3mm 5mm 5mm; background: #111827; color: #fff; }
    .card .shop { font-size: 12pt; font-weight: 700; line-height: 1.2; max-height: 2.4em; overflow: hidden; }
    .card .kind { margin-top: 1mm; font-size: 7.5pt; color: #cbd5e1; }
    .card .name { font-size: 10.5pt; font-weight: 600; line-height: 1.2; max-height: 2.4em; overflow: hidden; overflow-wrap: anywhere; }
    .card .phone { margin-top: 1mm; font-size: 7pt; color: #cbd5e1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .card .qr { width: 38mm; display: flex; flex-direction: column; align-items: center; justify-content: center; }
    .card .qr svg { display: block; width: 36mm; height: 36mm; }
    .card .code { font: 5.5pt ui-monospace, Consolas, monospace; letter-spacing: .04em; color: #374151; }
    .sheet.cards { padding: 11mm 0; min-height: 0; display: grid; grid-template-columns: repeat(2, 85.6mm); grid-auto-rows: 54mm; justify-content: center; gap: 0 4mm; }
    .sheet.cards .card { outline: .2mm dashed #9ca3af; }
    .sheet.one { width: 85.6mm; min-height: 0; padding: 0; overflow: hidden; }
    .none { text-align: center; padding: 40px; }
    @if ($single) @page { size: 85.6mm 54mm; margin: 0; } @endif
    @media print { .sheet.cards { break-after: page; } .sheet.cards:last-of-type { break-after: auto; } }
@endsection
@section('content')
    @forelse (array_chunk($cards, $single ? 1 : 10) as $page)
        <div class="sheet {{ $single ? 'one' : 'cards' }}">
            @foreach ($page as $card)
                <div class="card">
                    <div class="side">
                        <div><div class="shop">{{ $shop['name'] }}</div><div class="kind">{{ __('Carte de fidélité') }}</div></div>
                        <div><div class="name">{{ $card['name'] }}</div>@if ($shop['phone'])<div class="phone">{{ $shop['phone'] }}</div>@endif</div>
                    </div>
                    <div class="qr">{!! $card['svg'] !!}<div class="code">{{ $card['code'] }}</div></div>
                </div>
            @endforeach
        </div>
    @empty
        <p class="none">{{ __('Aucun client trouvé.') }}</p>
    @endforelse
@endsection
