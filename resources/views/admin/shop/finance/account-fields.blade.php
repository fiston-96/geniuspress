{{-- Champs communs à la création et à la modification d'un compte. --}}
@php($methods = old('methods', $account?->methods ?? []))
<label class="block text-sm font-medium text-night">{{ __('Nom') }}
    <input name="name" value="{{ old('name', $account?->name) }}" required maxlength="100" placeholder="{{ __('Banque, coffre, caisse du dépôt…') }}" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
</label>
<div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
    <label class="block min-w-0 text-sm font-medium text-night">{{ __('Type') }}
        <select name="type" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
            @foreach (\App\Commerce\Models\Account::typeLabels() as $key => $label)<option value="{{ $key }}" @selected(old('type', $account?->type) === $key)>{{ $label }}</option>@endforeach
        </select>
    </label>
    <label class="block min-w-0 text-sm font-medium text-night">{{ __('Magasin') }}
        <select name="location_id" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
            <option value="">{{ __('Compte commun') }}</option>
            @foreach ($locations as $id => $name)<option value="{{ $id }}" @selected((int) old('location_id', $account?->location_id) === (int) $id)>{{ $name }}</option>@endforeach
        </select>
    </label>
</div>
<label class="block text-sm font-medium text-night">{{ __('Numéro de compte ou de téléphone') }}
    <input name="number" value="{{ old('number', $account?->number) }}" maxlength="80" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
</label>
<fieldset>
    <legend class="text-sm font-medium text-night">{{ __('Reçoit d’office les règlements en') }}</legend>
    <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1.5">
        @foreach (\App\Commerce\Models\Payment::methodLabels() as $key => $label)
            <label class="flex items-center gap-1.5 text-sm text-slate-700"><input type="checkbox" name="methods[]" value="{{ $key }}" @checked(in_array($key, (array) $methods, true))>{{ $label }}</label>
        @endforeach
    </div>
    <p class="mt-1.5 text-xs text-slate-500">{{ __('Le compte d’un magasin passe avant le compte commun pour les ventes de ce magasin.') }}</p>
</fieldset>
