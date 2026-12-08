{{-- Compte de reversement : Mobile Money ou banque. $payout (valeurs), $country (pays d'encaissement ou null), $countries (choix possibles). --}}
@php
    use App\Platform\Merchants\Merchants;
    $method = old('payout_method', $payout['method'] ?? 'mobile_money');
    $operator = old('payout_operator', $payout['operator'] ?? '');
    $input = 'block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20';
@endphp
<div data-payout class="grid gap-4 sm:grid-cols-2">
    <fieldset class="sm:col-span-2">
        <legend class="mb-1.5 text-sm font-medium text-slate-700">{{ __('Recevoir mes reversements par') }}</legend>
        <div class="flex flex-wrap gap-4 text-sm">
            <label class="flex items-center gap-2"><input type="radio" name="payout_method" value="mobile_money" @checked($method !== 'bank')> {{ __('Mobile Money') }}</label>
            <label class="flex items-center gap-2"><input type="radio" name="payout_method" value="bank" @checked($method === 'bank')> {{ __('Compte bancaire') }}</label>
        </div>
    </fieldset>
    <div data-for="mobile_money">
        <label for="payout_operator" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('Opérateur') }}</label>
        <select id="payout_operator" name="payout_operator" class="{{ $input }}">
            @foreach (array_unique(array_filter([$country, ...array_keys($countries)])) as $code)
                <optgroup label="{{ \App\Platform\Countries::name($code) }}" data-country="{{ $code }}">
                    @foreach (Merchants::payoutOperators($code) as $key => $name)<option value="{{ $key }}" @selected($operator === $key)>{{ $name }}</option>@endforeach
                </optgroup>
            @endforeach
        </select>
        @error('payout_operator')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <div data-for="mobile_money"><x-field name="payout_phone" type="tel" :label="__('Numéro avec l’indicatif du pays')" :value="$payout['phone'] ?? null" inputmode="tel" placeholder="+…" /></div>
    <div data-for="bank"><x-field name="payout_bank" :label="__('Banque')" :value="$payout['bank'] ?? null" maxlength="120" /></div>
    <div data-for="bank"><x-field name="payout_account" :label="__('Numéro de compte ou IBAN')" :value="$payout['account'] ?? null" maxlength="60" autocomplete="off" /></div>
    <div class="sm:col-span-2"><x-field name="payout_holder" :label="__('Titulaire du compte')" :value="$payout['holder'] ?? null" :hint="__('Vous-même ou votre entreprise : un compte au nom d’une autre personne est refusé.')" maxlength="120" required /></div>
</div>
@once
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-payout]').forEach(function (box) {
            var form = box.closest('form'), country = form.querySelector('[name=collect_country]'), select = box.querySelector('[name=payout_operator]');
            function refresh() {
                var method = box.querySelector('[name=payout_method]:checked').value;
                box.querySelectorAll('[data-for]').forEach(function (el) {
                    var on = el.dataset.for === method;
                    el.classList.toggle('hidden', !on);
                    el.querySelectorAll('input,select').forEach(function (f) { f.disabled = !on; f.required = on; });
                });
                if (!country) { return; }
                // Seuls les opérateurs du pays d'encaissement choisi.
                select.querySelectorAll('optgroup').forEach(function (g) { var on = g.dataset.country === country.value; g.hidden = !on; g.disabled = !on; });
                var chosen = select.selectedOptions[0], first = select.querySelector('optgroup:not([disabled]) option');
                if (first && (!chosen || chosen.parentNode.disabled)) { first.selected = true; }
            }
            form.addEventListener('change', refresh);
            refresh();
        });
    });
</script>
@endonce
