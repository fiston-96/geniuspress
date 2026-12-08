{{-- Choix de la période (et du magasin) : formulaire GET. $keep : autres paramètres à garder. --}}
@php($locations = $locations ?? collect())
<form method="GET" class="flex flex-wrap items-end gap-2 print:hidden" data-period>
    @foreach (array_filter($keep ?? [], fn ($v) => $v !== null && $v !== '') as $name => $value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach
    @unless ($withoutPeriod ?? false)
        <select name="periode" aria-label="{{ __('Période') }}" class="rounded-lg border border-line bg-white px-3 py-2 text-sm" data-period-preset>
            @foreach (\App\Commerce\Period::labels() as $key => $label)<option value="{{ $key }}" @selected($period->preset === $key)>{{ $label }}</option>@endforeach
        </select>
        <span @class(['flex flex-wrap items-center gap-2', 'hidden' => $period->preset !== 'dates']) data-period-dates>
            <input type="date" name="du" value="{{ $period->from->toDateString() }}" aria-label="{{ __('Du') }}" class="rounded-lg border border-line bg-white px-3 py-2 text-sm">
            <input type="date" name="au" value="{{ $period->to->toDateString() }}" aria-label="{{ __('Au') }}" class="rounded-lg border border-line bg-white px-3 py-2 text-sm">
            <button class="grid h-[38px] w-[38px] place-items-center rounded-lg border border-line bg-white text-slate-600 hover:bg-paper hover:text-night" title="{{ __('Afficher') }}" aria-label="{{ __('Afficher') }}"><x-icon name="refresh-cw" class="h-4 w-4" /></button>
        </span>
    @endunless
    @if ($locations->isNotEmpty())
        <select name="magasin" aria-label="{{ __('Magasin') }}" class="rounded-lg border border-line bg-white px-3 py-2 text-sm" data-period-submit>
            <option value="">{{ __('Tous les magasins') }}</option>
            @foreach ($locations as $id => $name)<option value="{{ $id }}" @selected((int) ($location ?? 0) === (int) $id)>{{ $name }}</option>@endforeach
        </select>
    @endif
</form>
@once
    <script>
        document.addEventListener('change', (e) => {
            const form = e.target.closest('[data-period]');
            if (!form) return;
            if (e.target.matches('[data-period-preset]')) {
                const custom = e.target.value === 'dates';
                form.querySelector('[data-period-dates]').classList.toggle('hidden', !custom);
                if (!custom) form.submit();
            } else if (e.target.matches('[data-period-submit]')) form.submit();
        });
    </script>
@endonce
