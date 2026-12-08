{{-- Compte d'un règlement (droit « finances ») : vide, il dépend du mode de règlement. --}}
@php($choices = \App\Commerce\Models\Account::choices(auth()->user()))
@if ($choices->count() > 1)
    <select name="account_id" aria-label="{{ __('Compte') }}" title="{{ __('Compte') }}" class="{{ $class ?? 'min-w-0 rounded-lg border border-line px-3 py-2 text-sm' }}">
        <option value="">{{ __('Compte selon le mode de règlement') }}</option>
        @foreach ($choices as $choice)<option value="{{ $choice->id }}" @selected((int) old('account_id') === $choice->id)>{{ $choice->name }}</option>@endforeach
    </select>
@endif
