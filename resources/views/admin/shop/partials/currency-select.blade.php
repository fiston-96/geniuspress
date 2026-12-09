{{-- Option « double devise » : règlement reçu dans la seconde devise, converti au taux du jour. --}}
@php($second = \App\Commerce\Commerce::secondCurrency())
@if ($second)
    @php($main = \App\Commerce\Commerce::currency())
    <select name="currency" aria-label="{{ __('Devise du règlement') }}" title="{{ __('1 :main = :rate :second', ['main' => $main, 'rate' => \App\Commerce\Commerce::exchangeRate(), 'second' => $second]) }}" class="{{ $class ?? 'min-w-0 rounded-lg border border-line px-3 py-2 text-sm' }}">
        <option value="{{ $main }}">{{ $main }}</option>
        <option value="{{ $second }}" @selected(old('currency') === $second)>{{ $second }} · {{ __('1 :main = :rate :second', ['main' => $main, 'rate' => \App\Commerce\Commerce::exchangeRate(), 'second' => $second]) }}</option>
    </select>
@endif
