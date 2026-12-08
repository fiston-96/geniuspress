@extends('platform.layouts.customer')
@section('title', __('Encaissements'))
@section('content')
@php
    use App\Platform\Countries;
    use App\Platform\Merchants\Contract;
    use App\Platform\Merchants\Merchants;
    use App\Platform\Models\Merchant;
    $input = 'block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20';
    $percent = $rate !== null ? Contract::percent($rate, app()->getLocale() === 'en') : null;
    $types = Merchants::documentTypes();
@endphp
    <h1 class="text-2xl font-semibold tracking-tight">{{ __('Encaissements') }}</h1>
    <p class="mt-1 max-w-2xl text-sm text-slate-600">{{ __('Faites payer les commandes de vos boutiques par CinetPay, sans ouvrir de compte chez ce prestataire. Vos ventes arrivent sur votre solde GeniusPress, puis nous vous les reversons.') }}</p>

    @if (! $merchant)
        <section class="mt-6 rounded-xl border border-line bg-white p-6">
            @if ($open)
                <dl class="grid gap-4 text-sm sm:grid-cols-3">
                    <div><dt class="text-slate-500">{{ __('Commission par vente') }}</dt><dd class="mt-0.5 text-lg font-semibold text-night">{{ $percent }} %</dd></div>
                    <div><dt class="text-slate-500">{{ __('Argent disponible après') }}</dt><dd class="mt-0.5 text-lg font-semibold text-night">{{ __(':days jour(s)', ['days' => $holdDays]) }}</dd></div>
                    <div><dt class="text-slate-500">{{ __('Pays d’encaissement') }}</dt><dd class="mt-0.5 font-semibold text-night">{{ implode(', ', $countries) }}</dd></div>
                </dl>
                <h2 class="mt-6 font-semibold">{{ __('Préparez ces pièces') }}</h2>
                <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-slate-700">
                    <li>{{ $types['identity'] }}</li>
                    <li>{{ $types['address'] }}</li>
                    <li>{{ $types['registration'] }} ({{ __('entreprises et associations') }})</li>
                </ul>
                <form method="POST" action="{{ route('platform.customer.merchant.start') }}" class="mt-6">@csrf
                    <button class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">{{ __('Commencer ma demande') }}</button></form>
            @else
                <p class="text-sm text-slate-600">{{ __('Les demandes d’encaissement ne sont pas ouvertes pour le moment.') }}</p>
            @endif
        </section>
    @elseif ($merchant->status === Merchant::SUBMITTED)
        <section class="mt-6 flex items-start gap-4 rounded-xl border border-line bg-white p-6">
            <x-icon name="clock" class="mt-0.5 h-6 w-6 text-brand-600" />
            <div><h2 class="font-semibold">{{ __('Votre demande est en examen') }}</h2>
                <p class="mt-1 text-sm text-slate-600">{{ __('Envoyée le :date. Nous vérifions vos informations et vos pièces ; vous recevrez une notification et un e-mail.', ['date' => $merchant->submitted_at->isoFormat('LL')]) }}</p></div>
        </section>
    @elseif ($merchant->status === Merchant::REFUSED)
        <section class="mt-6 rounded-xl border border-red-200 bg-white p-6">
            <h2 class="font-semibold">{{ __('Votre demande est refusée') }}</h2>
            <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $merchant->review_note }}</p>
            @if ($open)<form method="POST" action="{{ route('platform.customer.merchant.start') }}" class="mt-4">@csrf
                <button class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium hover:bg-slate-50">{{ __('Préparer une nouvelle demande') }}</button></form>@endif
        </section>
    @else
        @if ($merchant->status === Merchant::CHANGES)
            <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900"><p class="font-semibold">{{ __('Complément demandé') }}</p><p class="mt-1 whitespace-pre-line">{{ $merchant->review_note }}</p></div>
        @endif

        <form id="infos" method="POST" action="{{ route('platform.customer.merchant.update') }}" class="mt-6 rounded-xl border border-line bg-white p-6">@csrf @method('PUT')
            <h2 class="font-semibold">1. {{ __('Votre activité') }}</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div><label for="kind" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('Vous êtes') }}</label>
                    <select id="kind" name="kind" class="{{ $input }}">@foreach (Merchants::kinds() as $key => $label)<option value="{{ $key }}" @selected(old('kind', $merchant->kind) === $key)>{{ $label }}</option>@endforeach</select></div>
                <x-field name="legal_name" :label="__('Nom légal (personne ou entreprise)')" :value="$merchant->legal_name" maxlength="160" required />
                <x-field name="trade_name" :label="__('Nom commercial (facultatif)')" :value="$merchant->trade_name" maxlength="120" />
                <x-field name="representative" :label="__('Nom du responsable')" :value="$merchant->representative" maxlength="120" required />
                <x-field name="registration_number" :label="__('Numéro d’enregistrement')" :value="$merchant->registration_number" :hint="__('Obligatoire pour une entreprise ou une association.')" maxlength="80" />
                <x-field name="tax_number" :label="__('Numéro d’impôt (facultatif)')" :value="$merchant->tax_number" maxlength="80" />
                <x-field name="address" :label="__('Adresse')" :value="$merchant->address" maxlength="255" required />
                <x-field name="city" :label="__('Ville')" :value="$merchant->city" maxlength="120" required />
                <div><label for="country" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('Pays') }}</label>
                    <select id="country" name="country" class="{{ $input }}" required><option value=""></option>@foreach (Countries::all() as $code => $name)<option value="{{ $code }}" @selected(old('country', $merchant->country) === $code)>{{ $name }}</option>@endforeach</select></div>
                <x-field name="phone" type="tel" :label="__('Téléphone')" :value="$merchant->phone" required />
                <div><label for="activity" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('Activité') }}</label>
                    <select id="activity" name="activity" class="{{ $input }}">@foreach (Merchants::activities() as $key => $label)<option value="{{ $key }}" @selected(old('activity', $merchant->activity) === $key)>{{ $label }}</option>@endforeach</select></div>
                <div><label for="monthly_volume" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('Ventes en ligne prévues') }}</label>
                    <select id="monthly_volume" name="monthly_volume" class="{{ $input }}">@foreach (Merchants::volumes() as $key => $label)<option value="{{ $key }}" @selected(old('monthly_volume', $merchant->monthly_volume) === $key)>{{ $label }}</option>@endforeach</select></div>
                <div class="sm:col-span-2"><label for="activity_description" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('Que vendez-vous, et à qui ?') }}</label>
                    <textarea id="activity_description" name="activity_description" rows="3" minlength="20" maxlength="2000" required class="{{ $input }}">{{ old('activity_description', $merchant->activity_description) }}</textarea>
                    @error('activity_description')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
                <x-field name="website" type="url" :label="__('Site ou page de l’activité (facultatif)')" :value="$merchant->website" placeholder="https://" maxlength="255" />
                <div><label for="collect_country" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('Pays d’encaissement') }}</label>
                    <select id="collect_country" name="collect_country" class="{{ $input }}">@foreach ($countries as $code => $name)<option value="{{ $code }}" @selected(old('collect_country', $merchant->collect_country) === $code)>{{ $name }} ({{ \App\Platform\Payments\CinetPayClient::COUNTRIES[$code] }})</option>@endforeach</select>
                    <p class="mt-1 text-xs text-slate-500">{{ __('Vos clients paient dans la devise de ce pays.') }}</p></div>
            </div>
            <h3 class="mb-3 mt-6 text-sm font-semibold">{{ __('Compte de reversement') }}</h3>
            @include('platform.customer.merchant.payout-fields', ['payout' => $merchant->payout ?? [], 'country' => null])
            <button class="mt-5 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">{{ __('Enregistrer') }}</button>
        </form>

        <section id="pieces" class="mt-6 scroll-mt-20 rounded-xl border border-line bg-white p-6">
            <h2 class="font-semibold">2. {{ __('Vos pièces') }}</h2>
            <p class="mt-1 text-sm text-slate-600">{{ __('PDF ou photo nette, 8 Mo au plus. Vos pièces sont chiffrées et lues seulement par les personnes qui examinent votre demande.') }}</p>
            @if ($merchant->documents->isNotEmpty())
                <ul class="mt-4 divide-y divide-slate-100 rounded-lg border border-slate-200 text-sm">
                    @foreach ($merchant->documents as $document)
                        <li class="flex items-center gap-3 px-4 py-2.5">
                            <x-icon name="file-text" class="h-4 w-4 text-slate-400" />
                            <span class="min-w-0 flex-1"><span class="block">{{ $types[$document->type] ?? $document->type }}</span>
                                <a href="{{ route('platform.customer.merchant.documents.show', $document) }}" target="_blank" rel="noopener" class="block truncate text-xs text-brand-700 hover:underline">{{ $document->name }}</a></span>
                            <form method="POST" action="{{ route('platform.customer.merchant.documents.destroy', $document) }}" onsubmit="return confirm(@js(__('Retirer cette pièce ?')))">@csrf @method('DELETE')
                                <button class="grid h-8 w-8 place-items-center rounded-lg text-red-600 hover:bg-red-50" title="{{ __('Retirer cette pièce') }}" aria-label="{{ __('Retirer cette pièce') }}"><x-icon name="trash-2" class="h-4 w-4" /></button></form>
                        </li>
                    @endforeach
                </ul>
            @endif
            <form method="POST" action="{{ route('platform.customer.merchant.documents.store') }}" enctype="multipart/form-data" class="mt-4 grid items-end gap-3 sm:grid-cols-[1fr_1fr_auto]">@csrf
                <div class="min-w-0"><label for="type" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('Type de pièce') }}</label>
                    <select id="type" name="type" class="{{ $input }}">@foreach ($types as $key => $label)<option value="{{ $key }}" @selected(old('type') === $key)>{{ $label }}</option>@endforeach</select></div>
                <div class="min-w-0"><label for="file" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('Fichier') }}</label>
                    <input id="file" type="file" name="file" accept=".pdf,.jpg,.jpeg,.png,.webp" required class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium"></div>
                <button class="justify-self-start rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium hover:bg-slate-50">{{ __('Ajouter') }}</button>
            </form>
        </section>

        <form id="contrat" method="POST" action="{{ route('platform.customer.merchant.submit') }}" class="mt-6 scroll-mt-20 rounded-xl border border-line bg-white p-6">@csrf
            <h2 class="mb-4 font-semibold">3. {{ __('Le contrat') }}</h2>
            @if ($accepted)
                <p class="flex items-center gap-2 text-sm text-emerald-800"><x-icon name="circle-check" class="h-4 w-4" />{{ __('Contrat déjà accepté.') }}</p>
            @else
                @include('platform.customer.merchant.contract')
            @endif
            @if ($missing)
                <div class="mt-5 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900"><p class="font-medium">{{ __('Avant d’envoyer votre demande :') }}</p><ul class="mt-1 list-disc pl-5">@foreach ($missing as $line)<li>{{ $line }}</li>@endforeach</ul></div>
            @endif
            <button @disabled($missing) class="mt-5 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-50">{{ $accepted ? __('Envoyer ma demande') : __('Accepter et envoyer ma demande') }}</button>
        </form>
    @endif
@endsection
