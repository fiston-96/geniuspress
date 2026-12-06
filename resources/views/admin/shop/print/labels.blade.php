@extends('admin.shop.print.layout')
@section('title', __('Étiquettes code-barres'))
@php([$cols, $rowsPerPage, $w, $h] = $size)
@section('style')
    .labels { display: grid; grid-template-columns: repeat({{ $cols }}, {{ $w }}mm); grid-auto-rows: {{ $h }}mm; }
    .label { overflow: hidden; display: flex; flex-direction: column; justify-content: center; align-items: center; padding: 2mm 3mm; text-align: center; gap: .6mm; }
    .label .name { font-size: {{ $w < 60 ? 8 : 9 }}pt; font-weight: 600; line-height: 1.15; max-height: 2.3em; overflow: hidden; width: 100%; }
    .label svg { width: 100%; height: {{ round($h * 0.38, 1) }}mm; }
    .label .code { font: 8pt ui-monospace, monospace; letter-spacing: .08em; }
    .label .price { font-size: 10pt; font-weight: 800; }
    .sheet.labels-sheet { padding: 0; width: {{ $format === 'roll' ? $w.'mm' : '210mm' }}; min-height: 0; }
    .labels-sheet .labels { {{ $format === 'roll' ? '' : 'padding: '.round((297 - $rowsPerPage * $h) / 2, 1).'mm 0; justify-content: center;' }} }
    .missing { max-width: 210mm; margin: 16px auto 0; padding: 10px 14px; border-radius: 8px; background: #fef3c7; color: #92400e; }
    @if ($format === 'roll') @page { size: {{ $w }}mm {{ $h }}mm; margin: 0; } @endif
    @media print { .missing { display: none; } }
@endsection
@section('content')
    @if ($missing)
        <div class="missing">{{ __('Sans code-barres ni référence, non imprimés : :list.', ['list' => implode(', ', $missing)]) }}</div>
    @endif
    @foreach (array_chunk($labels, $cols * $rowsPerPage) as $page)
        <div class="sheet labels-sheet"><div class="labels">
            @foreach ($page as $label)
                <div class="label">
                    <div class="name">{{ $label['name'] }}</div>
                    {!! $label['svg'] !!}
                    <div class="code">{{ $label['code'] }}</div>
                    @if ($label['price'])<div class="price">{{ $label['price'] }}</div>@endif
                </div>
            @endforeach
        </div></div>
    @endforeach
@endsection
