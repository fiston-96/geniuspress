{{-- Ventes TTC par jour ou par mois : une seule série, colonnes fines, détail au survol ou aux flèches du clavier. --}}
@php
    $scale = \App\Commerce\Reports::scale(array_column($points, 'value'));
    $span = $scale['max'] - $scale['min'];
    $y = fn (float $v) => round(($v - $scale['min']) / $span * 100, 3);
    $zero = $y(0);
    $every = max(1, (int) ceil(count($points) / 7));
    $short = fn (float $v) => \Illuminate\Support\Number::abbreviate($v, maxPrecision: 1);
@endphp
<figure class="rounded-2xl border border-line bg-white p-5 sm:p-6">
    <figcaption class="flex flex-wrap items-center justify-between gap-2">
        <span class="text-sm font-semibold text-night">{{ __('Ventes TTC') }} <span class="font-normal text-slate-500">({{ \App\Commerce\Commerce::currency() }})</span></span>
        <a href="{{ route('admin.shop.reports.show', ['report' => 'ventes', 'par' => $period->days() > 92 ? 'mois' : 'jour', 'magasin' => $location] + $period->query()) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-paper hover:text-night print:hidden" title="{{ __('Voir le tableau') }}" aria-label="{{ __('Voir le tableau') }}"><x-icon name="table" class="h-4 w-4" /></a>
    </figcaption>
    <div class="relative mt-5 h-56 pl-12" data-chart tabindex="0" role="img" aria-label="{{ __('Ventes TTC du :period. Le tableau donne chaque valeur.', ['period' => $period->label()]) }}">
        @foreach ($scale['ticks'] as $tick)
            <span class="absolute left-0 w-10 translate-y-1/2 text-right text-[11px] tabular-nums text-slate-500" style="bottom: {{ $y($tick) }}%">{{ $short($tick) }}</span>
            <span class="absolute left-12 right-0 border-t {{ (float) $tick === 0.0 ? 'border-slate-300' : 'border-line' }}" style="bottom: {{ $y($tick) }}%"></span>
        @endforeach
        <div class="relative flex h-full items-stretch">
            @foreach ($points as $i => $point)
                @php($top = $y(max(0, $point['value'])))
                @php($low = $y(min(0, $point['value'])))
                <div class="group relative flex min-w-0 flex-1 justify-center" data-point data-title="{{ $point['full'] }}" data-value="{{ \App\Commerce\Money::format($point['value']) }}" data-count="{{ trans_choice(':count vente|:count ventes', $point['documents'], ['count' => $point['documents']]) }}">
                    <span class="absolute inset-0 rounded bg-paper opacity-0 group-data-[on]:opacity-70"></span>
                    @if (abs($point['value']) > 0)
                        <span class="absolute w-[calc(100%-2px)] max-w-6 bg-brand-600 group-data-[on]:bg-brand-700 {{ $point['value'] > 0 ? 'rounded-t' : 'rounded-b' }}" style="bottom: {{ $low }}%; height: max(2px, {{ round($top - $low, 3) }}%)"></span>
                    @endif
                </div>
            @endforeach
        </div>
        <div class="pointer-events-none absolute top-0 z-10 hidden whitespace-nowrap rounded-lg bg-night px-3 py-2 text-xs text-white" data-tip></div>
    </div>
    <div class="mt-2 flex pl-12 text-[11px] text-slate-500" aria-hidden="true">
        @foreach ($points as $i => $point)<span class="relative h-4 min-w-0 flex-1">@if ($i % $every === 0)<span class="absolute left-1/2 -translate-x-1/2 whitespace-nowrap">{{ $point['label'] }}</span>@endif</span>@endforeach
    </div>
</figure>
<script>
    document.querySelectorAll('[data-chart]').forEach((chart) => {
        const tip = chart.querySelector('[data-tip]');
        const points = [...chart.querySelectorAll('[data-point]')];
        let current = -1;
        const show = (i) => {
            points[current]?.removeAttribute('data-on');
            current = i;
            const p = points[i];
            tip.classList.toggle('hidden', !p);
            if (!p) return;
            p.setAttribute('data-on', '');
            const value = document.createElement('strong');
            value.textContent = p.dataset.value;
            const more = document.createElement('span');
            more.className = 'block opacity-80';
            more.textContent = `${p.dataset.title} · ${p.dataset.count}`;
            tip.replaceChildren(value, more);
            const box = chart.getBoundingClientRect();
            const at = p.getBoundingClientRect();
            const x = at.left - box.left + at.width / 2 - tip.offsetWidth / 2;
            tip.style.left = `${Math.max(0, Math.min(x, box.width - tip.offsetWidth))}px`;
        };
        chart.addEventListener('pointermove', (e) => show(points.indexOf(e.target.closest('[data-point]'))));
        chart.addEventListener('pointerleave', () => show(-1));
        chart.addEventListener('blur', () => show(-1));
        chart.addEventListener('keydown', (e) => {
            const step = { ArrowRight: 1, ArrowLeft: -1 }[e.key];
            if (!step) return;
            e.preventDefault();
            show(Math.max(0, Math.min(points.length - 1, current < 0 && step < 0 ? points.length - 1 : current + step)));
        });
    });
</script>
