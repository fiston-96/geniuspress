@extends('platform.layouts.console')
@section('title', __('Exploitants et réglages'))
@section('content')
    <x-console.header :title="__('Exploitants et réglages')" icon="user-cog" :eyebrow="__('Réglages')"
        :subtitle="__('Les personnes qui ont accès à cette console, et les réglages généraux de la plateforme. Un exploitant invité reçoit un lien pour choisir lui-même son mot de passe.')" />
    @error('operator')<p class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</p>@enderror

    <div class="grid gap-6 lg:grid-cols-[1.5fr_1fr]">
        <section class="rounded-2xl border border-line bg-white">
            <h2 class="border-b border-line px-6 py-4 font-semibold">{{ __('Exploitants') }}</h2>
            <ul class="divide-y divide-slate-100">
                @foreach ($operators as $operator)
                    <li class="flex flex-wrap items-center gap-3 px-6 py-3">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-night text-xs font-bold text-gold-light">{{ collect(preg_split('/\s+/', trim($operator->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') }}</span>
                        <span class="min-w-0 flex-1 leading-tight">
                            <span class="block truncate font-semibold text-night">{{ $operator->name }}@if ($operator->is(auth('operator')->user())) <span class="text-xs font-normal text-slate-500">({{ __('vous') }})</span>@endif</span>
                            <span class="block truncate text-xs text-slate-500">{{ $operator->email }} · {{ $operator->last_login_at ? __('dernière connexion :date', ['date' => $operator->last_login_at->diffForHumans()]) : __('jamais connecté') }}</span>
                        </span>
                        <span @class(['inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold', 'bg-emerald-50 text-emerald-700' => $operator->isActive(), 'bg-slate-100 text-slate-500' => ! $operator->isActive()])><span class="h-1.5 w-1.5 rounded-full bg-current"></span>{{ $operator->isActive() ? __('Actif') : __('Désactivé') }}</span>
                        <span @class(['grid h-6 w-6 place-items-center rounded-full', 'bg-emerald-50 text-emerald-700' => $operator->hasTwoFactor(), 'bg-amber-50 text-amber-700' => ! $operator->hasTwoFactor()]) title="{{ $operator->hasTwoFactor() ? __('Double authentification activée') : __('Double authentification pas encore configurée') }}" aria-label="{{ $operator->hasTwoFactor() ? __('Double authentification activée') : __('Double authentification pas encore configurée') }}"><x-icon :name="$operator->hasTwoFactor() ? 'shield-check' : 'lock-open'" class="h-3.5 w-3.5" /></span>
                        <div class="flex items-center gap-1">
                            @if ($operator->isActive())
                                <form method="POST" action="{{ route('console.operators.resend', $operator) }}">@csrf
                                    <button class="grid h-8 w-8 place-items-center rounded-lg text-slate-600 hover:bg-cream hover:text-night" title="{{ __('Envoyer un lien pour choisir un mot de passe') }}" aria-label="{{ __('Envoyer un lien pour choisir un mot de passe') }}"><x-icon name="send" class="h-4 w-4" /></button>
                                </form>
                            @endif
                            @if ($operator->hasTwoFactor() && ! $operator->is(auth('operator')->user()))
                                <form method="POST" action="{{ route('console.operators.two-factor', $operator) }}">@csrf @method('PUT')
                                    <button class="grid h-8 w-8 place-items-center rounded-lg text-slate-600 hover:bg-cream hover:text-night" title="{{ __('Réinitialiser la double authentification (téléphone perdu)') }}" aria-label="{{ __('Réinitialiser la double authentification (téléphone perdu)') }}" onclick="return confirm(@js(__('Réinitialiser la double authentification de cet exploitant ? Il devra la configurer de nouveau.')))"><x-icon name="rotate-ccw" class="h-4 w-4" /></button>
                                </form>
                            @endif
                            @unless ($operator->is(auth('operator')->user()))
                                <form method="POST" action="{{ route('console.operators.status', $operator) }}">@csrf @method('PUT')
                                    <input type="hidden" name="active" value="{{ $operator->isActive() ? 0 : 1 }}">
                                    @if ($operator->isActive())
                                        <button class="grid h-8 w-8 place-items-center rounded-lg text-red-700 hover:bg-red-50" title="{{ __('Désactiver') }}" aria-label="{{ __('Désactiver') }}" onclick="return confirm(@js(__('Désactiver cet exploitant ? Il sera déconnecté de la console.')))"><x-icon name="user-x" class="h-4 w-4" /></button>
                                    @else
                                        <button class="grid h-8 w-8 place-items-center rounded-lg text-emerald-700 hover:bg-emerald-50" title="{{ __('Réactiver') }}" aria-label="{{ __('Réactiver') }}"><x-icon name="user-check" class="h-4 w-4" /></button>
                                    @endif
                                </form>
                            @endunless
                        </div>
                    </li>
                @endforeach
            </ul>
            <form method="POST" action="{{ route('console.operators.store') }}" class="grid gap-2 border-t border-line px-6 py-4 sm:grid-cols-[1fr_1fr_auto]">@csrf
                <input name="name" required maxlength="120" value="{{ old('name') }}" placeholder="{{ __('Nom') }}" aria-label="{{ __('Nom') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <input name="email" type="email" required maxlength="190" value="{{ old('email') }}" placeholder="{{ __('Adresse e-mail') }}" aria-label="{{ __('Adresse e-mail') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <button class="inline-flex items-center justify-center gap-2 rounded-lg bg-night px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700"><x-icon name="user-plus" class="h-4 w-4" />{{ __('Inviter') }}</button>
            </form>
        </section>

        <section class="rounded-2xl border border-line bg-white">
            <h2 class="border-b border-line px-6 py-4 font-semibold">{{ __('Plateforme') }}</h2>
            <form method="POST" action="{{ route('console.operators.settings') }}" class="space-y-4 px-6 py-5">@csrf @method('PUT')
                <x-field name="hosting_max_sites" type="number" min="0" :label="__('Sites hébergés au plus')" :value="$settings['hosting_max_sites']" :hint="__('Au-delà, plus aucun nouvel essai n’est ouvert. Réglez-le d’après la place du serveur.')" />
                <x-field name="hosting_sites_per_account" type="number" min="0" :label="__('Sites par client au plus')" :value="$settings['hosting_sites_per_account']" :hint="__('0 : selon l’offre du client seulement.')" />
                <x-field name="hosting_trial_grace_days" type="number" min="0" max="365" :label="__('Jours gardés après la fin d’un essai')" :value="$settings['hosting_trial_grace_days']" :hint="__('Ensuite, le site d’essai non payé est supprimé.')" />
                <x-field name="low_credit" :label="__('Alerte de crédits IA bas (en $)')" :value="$settings['low_credit']" :hint="__('Le client est prévenu quand son solde passe sous ce montant.')" />
                <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="require_verified" value="1" @checked($settings['require_verified']) class="mt-0.5"> <span>{{ __('Demander une adresse e-mail confirmée avant de créer un site gratuit') }}</span></label>
                <button class="w-full rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-500">{{ __('Enregistrer') }}</button>
            </form>
        </section>

        {{-- Identité du vendeur : sans elle, les clients reçoivent un reçu au lieu d'une facture. --}}
        <section class="rounded-2xl border border-line bg-white lg:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-6 py-4">
                <h2 class="font-semibold">{{ __('Factures') }}</h2>
                <span @class(['inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold', 'bg-emerald-50 text-emerald-700' => $invoicing, 'bg-amber-50 text-amber-800' => ! $invoicing])><span class="h-1.5 w-1.5 rounded-full bg-current"></span>{{ $invoicing ? __('Factures numérotées') : __('Reçus seulement : identité à compléter') }}</span>
            </div>
            <form method="POST" action="{{ route('console.invoices.settings') }}" class="space-y-4 px-6 py-5">@csrf @method('PUT')
                @if ($errors->invoice->any())<ul class="list-disc rounded-xl border border-red-200 bg-red-50 py-3 pl-8 pr-4 text-sm text-red-700">@foreach ($errors->invoice->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
                @php($field = 'mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal')
                <div class="grid gap-4 md:grid-cols-2">
                    <label class="block text-sm font-medium">{{ __('Raison sociale') }}<input name="invoice_name" required maxlength="120" value="{{ old('invoice_name', $issuer['name']) }}" class="{{ $field }}"></label>
                    <label class="block text-sm font-medium">{{ __('E-mail de facturation') }}<input name="invoice_email" type="email" maxlength="190" value="{{ old('invoice_email', $issuer['email']) }}" class="{{ $field }}"></label>
                    <label class="block text-sm font-medium">{{ __('Adresse complète') }}<textarea name="invoice_address" required rows="3" maxlength="300" class="{{ $field }}">{{ old('invoice_address', $issuer['address']) }}</textarea></label>
                    <label class="block text-sm font-medium">{{ __('Immatriculation et numéros fiscaux') }}<textarea name="invoice_registration" required rows="3" maxlength="200" class="{{ $field }}">{{ old('invoice_registration', $issuer['registration']) }}</textarea></label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="block text-sm font-medium">{{ __('Nom de la taxe') }}<input name="invoice_tax_name" maxlength="20" value="{{ old('invoice_tax_name', $issuer['tax_name']) }}" class="{{ $field }}"></label>
                        <label class="block text-sm font-medium">{{ __('Taux (%)') }}<input name="invoice_tax_rate" inputmode="decimal" maxlength="5" value="{{ old('invoice_tax_rate', str_replace('.', ',', (string) $issuer['tax_rate'])) }}" class="{{ $field }}"></label>
                        <p class="col-span-2 text-xs text-slate-500">{{ __('Taxe comprise dans vos prix. 0 : aucune taxe sur la facture.') }}</p>
                    </div>
                    <label class="block text-sm font-medium">{{ __('Mention en bas de facture') }}<textarea name="invoice_note" rows="3" maxlength="300" class="{{ $field }}">{{ old('invoice_note', $issuer['note']) }}</textarea></label>
                </div>
                <button class="rounded-lg bg-brand-600 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-500">{{ __('Enregistrer') }}</button>
            </form>
        </section>
    </div>
@endsection
