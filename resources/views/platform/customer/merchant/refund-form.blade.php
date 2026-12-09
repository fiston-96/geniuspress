{{-- Remboursement d'une vente ($p) vers le Mobile Money de l'acheteur : espace client et console. --}}
@php($cls = 'mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm')
<form method="POST" action="{{ $action }}" class="mt-3 grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-3" onsubmit="return confirm(@js(__('Rembourser ce client ? Le montant est retiré du solde tout de suite.')))">@csrf
    <label>{{ __('Montant (:currency)', ['currency' => $p->currency]) }}<input name="amount" inputmode="decimal" required value="{{ \App\Platform\Money::input($p->refundable(), \App\Platform\Money::decimals($p->currency)) }}" class="{{ $cls }}"></label>
    <label>{{ __('Opérateur du client') }}<select name="refund_operator" class="{{ $cls }}">@foreach (\App\Platform\Merchants\Merchants::payoutOperators($merchant->collect_country) as $key => $name)<option value="{{ $key }}">{{ $name }}</option>@endforeach</select></label>
    <label>{{ __('Numéro avec l’indicatif du pays') }}<input name="refund_phone" type="tel" required placeholder="+…" class="{{ $cls }}"></label>
    <label>{{ __('Nom du client') }}<input name="refund_holder" required maxlength="120" value="{{ $p->buyer_name }}" class="{{ $cls }}"></label>
    <label>{{ __('Motif') }}<input name="reason" required maxlength="255" class="{{ $cls }}"></label>
    @if (! empty($password))<label>{{ __('Votre mot de passe') }}<input name="current_password" type="password" required autocomplete="current-password" class="{{ $cls }}"></label>@endif
    <div class="flex items-end"><button class="rounded-lg border border-slate-300 px-4 py-1.5 font-medium hover:bg-slate-50">{{ __('Rembourser') }}</button></div>
</form>
