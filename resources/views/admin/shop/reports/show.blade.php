@extends('layouts.admin')
@section('title', $title)
@section('content')
    @php
        $query = array_filter(['magasin' => $location]) + ($snapshot ? [] : $period->query());
        $groups = \App\Commerce\Reports::groupsOf($report);
        $options = $groups ? ['par' => $by] : ($report === 'stock' && $low ? ['bas' => 1] : []);
        $cell = fn ($value, string $type, ?string $currency = null) => $value === null || $value === '' ? '' : match ($type) {
            'money' => \App\Commerce\Money::format($value, $currency),
            'quantity' => \App\Commerce\Money::quantity($value),
            'percent' => rtrim(rtrim(number_format((float) $value, 2, ',', ''), '0'), ',').' %',
            default => (string) $value,
        };
        $columns = $table['columns'];
    @endphp
    <a href="{{ route('admin.shop.reports.index', $query) }}" class="text-sm text-slate-500 hover:text-night print:hidden">← {{ __('Rapports') }}</a>
    <div class="mt-2 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-night">{{ $title }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $snapshot ? __('Situation au :date', ['date' => now()->format('d/m/Y')]) : $period->label() }}@if ($locationName) · {{ $locationName }}@endif · {{ $help }}</p>
        </div>
        <div class="flex flex-wrap items-end gap-2 print:hidden">
            @if (! $snapshot || $locations->isNotEmpty())@include('admin.shop.partials.period', ['keep' => $options, 'withoutPeriod' => $snapshot])@endif
            <a href="{{ route('admin.shop.reports.show', ['report' => $report, 'format' => 'csv'] + $options + $query) }}" class="grid h-[38px] w-[38px] place-items-center rounded-lg border border-line bg-white text-slate-600 hover:bg-paper hover:text-night" title="{{ __('Exporter en CSV') }}" aria-label="{{ __('Exporter en CSV') }}"><x-icon name="file-spreadsheet" class="h-4 w-4" /></a>
            <button type="button" onclick="window.print()" class="grid h-[38px] w-[38px] place-items-center rounded-lg border border-line bg-white text-slate-600 hover:bg-paper hover:text-night" title="{{ __('Imprimer') }}" aria-label="{{ __('Imprimer') }}"><x-icon name="printer" class="h-4 w-4" /></button>
        </div>
    </div>

    @if ($groups)
        <nav class="mt-6 flex flex-wrap gap-2 print:hidden" aria-label="{{ __('Regrouper par') }}">
            @foreach ($groups as $key => $label)
                <a href="{{ route('admin.shop.reports.show', ['report' => $report, 'par' => $key] + $query) }}" @if ($by === $key) aria-current="true" @endif @class(['rounded-lg px-3 py-1.5 text-sm font-medium', 'bg-night text-white' => $by === $key, 'bg-white text-slate-600 ring-1 ring-line hover:bg-paper' => $by !== $key])>{{ $label }}</a>
            @endforeach
        </nav>
    @elseif ($report === 'stock')
        <nav class="mt-6 flex flex-wrap gap-2 print:hidden" aria-label="{{ __('Filtrer') }}">
            @foreach ([0 => __('Tous les produits'), 1 => __('Sous le seuil')] as $key => $label)
                <a href="{{ route('admin.shop.reports.show', array_filter(['report' => $report, 'bas' => $key]) + $query) }}" @class(['rounded-lg px-3 py-1.5 text-sm font-medium', 'bg-night text-white' => (int) $low === $key, 'bg-white text-slate-600 ring-1 ring-line hover:bg-paper' => (int) $low !== $key])>{{ $label }}</a>
            @endforeach
        </nav>
    @endif

    <div class="relative mt-6 overflow-x-auto rounded-2xl border border-line bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase tracking-wide text-slate-500">
                <tr>@foreach ($columns as [$label, $type])<th @class(['px-4 py-3', 'text-right' => $type !== 'text'])>{{ $label }}</th>@endforeach</tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($table['rows'] as $row)
                    <tr class="hover:bg-paper/60">
                        @foreach ($columns as $key => [$label, $type])
                            <td @class(['px-4 py-3', 'whitespace-nowrap text-right tabular-nums' => $type !== 'text', 'text-slate-600' => $type === 'text' && ! $loop->first, 'text-red-700' => ($type !== 'text' && is_numeric($row[$key] ?? null) && $row[$key] < 0)])>
                                @if ($loop->first)
                                    @if ($row['alert'] ?? false)<x-icon name="triangle-alert" class="mr-1 inline h-4 w-4 text-amber-600" /><span class="sr-only">{{ __('À surveiller') }}</span>@endif
                                    @if ($row['url'] ?? null)<a href="{{ $row['url'] }}" class="font-medium text-night hover:underline">{{ $row[$key] }}</a>@else<span class="font-medium text-night">{{ $row[$key] }}</span>@endif
                                @else{{ $cell($row[$key] ?? null, $type, $row['currency'] ?? null) }}@endif
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($columns) }}" class="px-4 py-10 text-center text-slate-500">{{ $snapshot ? __('Rien à afficher.') : __('Rien à afficher sur cette période.') }}</td></tr>
                @endforelse
            </tbody>
            @if ($table['rows'] !== [])
                <tfoot class="border-t-2 border-line font-semibold text-night">
                    <tr>@foreach ($columns as $key => [$label, $type])<td @class(['px-4 py-3', 'whitespace-nowrap text-right tabular-nums' => $type !== 'text'])>{{ $loop->first ? __('Total') : $cell($table['totals'][$key] ?? null, $type) }}</td>@endforeach</tr>
                </tfoot>
            @endif
        </table>
    </div>
    @if ($table['note'] ?? null)<p class="mt-3 text-xs text-slate-500">{{ $table['note'] }}</p>@endif
@endsection
