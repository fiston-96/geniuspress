@extends('platform.layouts.console')
@section('title', __('Fournisseurs'))
@section('content')
@php use App\Platform\Labels; use App\Platform\Money; @endphp
@php($providerLabels = ['lws' => 'LWS', 'whm' => __('Serveur cPanel'), 'manual' => __('Manuel')])
    <x-console.header :title="__('Fournisseurs')" icon="truck" :eyebrow="__('Réglages')" :subtitle="__('Domaines, hébergement web, mail pro et stockage achetés chez LWS pour les clients, au prix LWS, revendus avec votre marge. Le nom du fournisseur n’apparaît jamais dans l’espace client.')" />

    {{-- File de livraison : travail à faire à la main chez le fournisseur. --}}
    <section id="livraisons" class="mt-6 rounded-xl border border-slate-200 bg-white p-6">
        <h2 class="font-semibold">{{ __('À livrer') }} @if ($queue->isNotEmpty())<span class="ml-1 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">{{ $queue->count() }}</span>@endif</h2>
        <p class="mt-1 text-sm text-slate-500">{{ __('Services payés que l’API ne sait pas créer (mail pro, stockage, offres manuelles) et renouvellements : faites-les dans l’espace LWS, puis marquez-les comme livrés. N’écrivez jamais de mot de passe dans le message au client.') }}</p>
        <div class="mt-4 space-y-4">
            @forelse ($queue as $service)
                <div class="rounded-lg border border-amber-200 bg-amber-50/40 p-4 text-sm">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <p class="font-medium">{{ $service->pending_action === 'renew' ? __('Renouveler') : __('Créer') }} · {{ $service->label() }}</p>
                        <p class="text-xs text-slate-500">{{ $providerLabels[$service->provider] ?? $service->provider }} @if ($service->provider_ref)· {{ $service->provider_ref }}@endif · {{ __('payé le :date', ['date' => $service->order?->paid_at?->isoFormat('LL') ?? '—']) }}</p>
                    </div>
                    <p class="mt-1 text-slate-600"><a href="{{ route('console.customers.show', $service->customer) }}" class="font-medium hover:text-brand-600">{{ $service->customer->name }}</a> · {{ $service->customer->email }} @if ($service->customer->phone)· {{ $service->customer->phone }}@endif</p>
                    @if ($service->request)<p class="mt-2 whitespace-pre-line rounded bg-white px-3 py-2 text-slate-700">{{ $service->request }}</p>@endif
                    @if ($service->error)<p class="mt-2 text-xs text-red-700">{{ $service->error }}</p>@endif
                    @if ($service->provider === 'whm' && ! $service->account && $whm->configured())
                        <form method="POST" action="{{ route('console.suppliers.services.provision', $service) }}" class="mt-3">@csrf
                            <button class="inline-flex items-center gap-1.5 rounded-lg bg-night px-3 py-2 font-semibold text-white hover:bg-night-soft"><x-icon name="server" class="h-4 w-4" />{{ __('Créer le compte cPanel maintenant') }}</button>
                        </form>
                    @endif
                    <div class="mt-3 grid gap-3 lg:grid-cols-[1fr_auto]">
                        <form method="POST" action="{{ route('console.suppliers.services.done', $service) }}" class="flex flex-wrap items-end gap-2">@csrf
                            <input name="note" placeholder="{{ __('Message au client (facultatif)') }}" aria-label="{{ __('Message au client') }}" class="min-w-64 flex-1 rounded-lg border border-slate-300 px-3 py-2">
                            <label class="text-xs text-slate-500">{{ __('Fin chez le fournisseur') }}<input type="date" name="expires_at" value="{{ $service->expires_at?->format('Y-m-d') }}" class="mt-1 block rounded-lg border border-slate-300 px-3 py-1.5 text-sm"></label>
                            <button class="rounded-lg bg-emerald-600 px-3 py-2 font-semibold text-white hover:bg-emerald-500">{{ __('Marquer comme livré') }}</button>
                        </form>
                        <form method="POST" action="{{ route('console.suppliers.services.fail', $service) }}" class="flex items-end gap-2">@csrf
                            <input name="reason" required placeholder="{{ __('Raison de l’échec') }}" aria-label="{{ __('Raison de l’échec') }}" class="rounded-lg border border-slate-300 px-3 py-2">
                            <button class="rounded-lg border border-red-200 px-3 py-2 font-medium text-red-700 hover:bg-red-50">{{ __('Échec') }}</button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-500">{{ __('Rien à livrer pour le moment.') }}</p>
            @endforelse
        </div>
        @if ($recent->isNotEmpty())
            <details class="mt-4 text-sm"><summary class="cursor-pointer text-slate-600">{{ __('Services récents') }}</summary>
                <ul class="mt-2 divide-y divide-slate-100">
                    @foreach ($recent as $service)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-1.5"><span>{{ $service->label() }} · {{ $service->customer->name }}@if ($service->account) <span class="font-mono text-xs text-slate-500">cPanel : {{ $service->account }}</span>@endif</span>
                            <span class="flex items-center gap-2 text-slate-500">{{ $service->suspended_at ? __('Suspendu') : Labels::status($service->status) }} @if ($service->expires_at)· {{ __('jusqu’au :date', ['date' => $service->expires_at->isoFormat('LL')]) }}@endif
                                @if ($service->provider === 'whm' && $service->account && $whm->configured())
                                    <form method="POST" action="{{ route('console.suppliers.services.suspend', $service) }}">@csrf @method('PUT')<input type="hidden" name="suspended" value="{{ $service->suspended_at ? 0 : 1 }}">
                                        <button class="rounded-lg border border-slate-300 px-2 py-1 text-xs font-medium hover:bg-slate-50" onclick="return confirm(@js($service->suspended_at ? __('Réactiver ce compte cPanel ?') : __('Suspendre ce compte cPanel ? Le site et les e-mails du client seront coupés.')))">{{ $service->suspended_at ? __('Réactiver') : __('Suspendre') }}</button>
                                    </form>
                                @endif
                            </span></li>
                    @endforeach
                </ul>
            </details>
        @endif
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="rounded-xl border border-slate-200 bg-white p-6">
            <h2 class="font-semibold">{{ __('Connexion à LWS') }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ __('Clé API de l’onglet « Api LWS » de votre espace client LWS. Autorisez-y l’adresse IP du serveur. La clé est chiffrée et jamais réaffichée.') }}</p>
            <p class="mt-3 text-sm">
                @if ($client->configured())
                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-800">{{ __('Configurée') }}</span>
                    @if ($client->testMode())<span class="ml-1 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">{{ __('Mode test : rien n’est acheté') }}</span>@endif
                @else
                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600">{{ __('Non configurée') }}</span>
                @endif
            </p>
            <form method="POST" action="{{ route('console.suppliers.settings') }}" class="mt-4 space-y-4">@csrf @method('PUT')
                <div class="grid gap-4 md:grid-cols-2">
                    <x-field name="lws_login" :label="__('Identifiant LWS (le nombre seul)')" :value="$client->login()" inputmode="numeric" autocomplete="off" />
                    <x-field name="lws_key" type="password" :label="__('Clé API')" :hint="$keyHint ? __('Clé enregistrée : :hint. Laissez vide pour la garder.', ['hint' => $keyHint]) : null" autocomplete="new-password" />
                </div>
                @if ($keyHint)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="lws_key_remove" value="1"> {{ __('Supprimer la clé enregistrée') }}</label>@endif
                <div>
                    <label for="registrar" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('Vente des noms de domaine') }}</label>
                    <select id="registrar" name="registrar" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="lws" @selected($registrar === 'lws')>{{ __('LWS (achat réel au nom du client)') }}</option>
                        <option value="sandbox" @selected($registrar !== 'lws')>{{ __('Test (aucun achat, refusé en production)') }}</option>
                    </select>
                    <p class="mt-1 text-xs {{ $registrarOpen ? 'text-amber-700' : 'text-emerald-700' }}">{{ $registrarOpen ?? __('Ouverte aux clients.') }}</p>
                </div>
                <label class="flex items-start gap-2 text-sm"><input type="hidden" name="lws_test" value="0"><input type="checkbox" name="lws_test" value="1" @checked($client->testMode()) class="mt-0.5"> <span>{{ __('Mode test (X-Test-Mode) : les demandes sont simulées par LWS, rien n’est créé ni facturé. Décochez seulement pour vendre réellement.') }}</span></label>
                <div class="grid gap-4 md:grid-cols-2">
                    <x-field name="low_balance" :label="__('Alerte sous ce solde, en €')" :value="$lowBalance" required />
                    <x-field name="markup" :label="__('Marge conseillée, en %')" :value="$pricing->markup()" required />
                </div>
                @php($fxAuto = \App\Platform\Suppliers\ExchangeRates::auto())
                @php($fxLast = \App\Platform\Suppliers\ExchangeRates::lastUpdate())
                @php($fxOfficial = \App\Platform\Suppliers\ExchangeRates::official())
                <fieldset class="space-y-3">
                    <legend class="mb-1.5 text-sm font-medium text-slate-700">{{ __('Taux de change : valeur de 1 € dans chaque devise (prix conseillés, et paiement Mobile Money d’une offre dans la devise du client)') }}</legend>
                    {{-- Taux automatiques : cours officiels du jour (banques centrales) + marge de change. --}}
                    <div class="rounded-xl border border-line bg-cream p-4">
                        <label class="flex items-start gap-2 text-sm"><input type="hidden" name="fx_auto" value="0"><input type="checkbox" name="fx_auto" value="1" @checked($fxAuto) class="mt-0.5">
                            <span><span class="font-semibold text-night">{{ __('Taux officiels automatiques') }}</span><br><span class="text-xs text-slate-500">{{ __('Cours du jour des banques centrales (BCE, Banque centrale du Congo, BCEAO…), mis à jour chaque matin à 6 h 30, plus la marge ci-dessous sur les devises de paiement des clients.') }}</span></span>
                        </label>
                        <div class="mt-3 flex flex-wrap items-end gap-3">
                            <label class="text-xs text-slate-500">{{ __('Marge de change, en %') }}<input name="fx_margin" value="{{ old('fx_margin', \App\Platform\Suppliers\ExchangeRates::margin()) }}" inputmode="decimal" class="mt-1 block w-24 rounded-lg border border-slate-300 px-2 py-1.5 text-sm text-slate-900"></label>
                            @if ($fxLast)<p class="text-xs text-slate-500">{{ __('Cours du :date, mis à jour :when.', ['date' => $fxLast['date'] ? \Illuminate\Support\Carbon::parse($fxLast['date'])->isoFormat('LL') : '—', 'when' => $fxLast['at']->diffForHumans()]) }}</p>@endif
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                        @foreach ($currencies as $currency)
                            <label class="text-xs text-slate-500">{{ $currency }}
                                <input name="rates[{{ $currency }}]" value="{{ old('rates.'.$currency, $pricing->rates()[$currency] ?? '') }}" inputmode="decimal" @readonly($fxAuto) @class(['mt-1 block w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm text-slate-900', 'bg-cream text-slate-600' => $fxAuto])>
                                @if ($fxAuto && isset($fxOfficial[$currency]))<span class="mt-0.5 block text-[11px] text-slate-400">{{ __('officiel : :rate', ['rate' => $fxOfficial[$currency]]) }}</span>@endif
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <button class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-500">{{ __('Enregistrer') }}</button>
            </form>
            @if ($fxAuto)
                <form method="POST" action="{{ route('console.suppliers.rates') }}" class="mt-3">@csrf<button class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50">{{ __('Mettre à jour les taux maintenant') }}</button></form>
            @endif
            @if ($client->configured())
                <div class="mt-4 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                    <form method="POST" action="{{ route('console.suppliers.test') }}">@csrf<button class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50">{{ __('Tester la connexion et lire le solde') }}</button></form>
                    <form method="POST" action="{{ route('console.suppliers.sync') }}">@csrf<button class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50">{{ __('Mettre à jour les coûts LWS') }}</button></form>
                    <form method="POST" action="{{ route('console.suppliers.domains.sync') }}">@csrf<button class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50">{{ __('Synchroniser les domaines et hébergements') }}</button></form>
                </div>
                <form method="POST" action="{{ route('console.suppliers.domain.check') }}" class="mt-3 flex flex-wrap items-end gap-2">@csrf
                    <x-field name="domain" :label="__('Vérifier un domaine chez LWS')" placeholder="monassociation.org" />
                    <button class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50">{{ __('Vérifier') }}</button>
                </form>
            @endif
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-6">
            <h2 class="font-semibold">{{ __('Offres partenaires') }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ __('Hébergement web, mail pro et stockage : créez-les dans Offres (type et fournisseur), elles apparaissent dans l’espace client et sur la vitrine.') }}</p>
            <div class="mt-3 divide-y divide-slate-100 text-sm">
                @forelse ($plans as $plan)
                    @php($margin = $pricing->margin($plan->price, $plan->currency, $plan->cost, $plan->cost_currency))
                    <div class="flex flex-wrap items-center justify-between gap-2 py-2">
                        <span><a href="{{ route('console.plans.edit', $plan) }}" class="font-medium hover:text-brand-600">{{ $plan->label() }}</a> <span class="text-xs text-slate-500">{{ Labels::kind($plan->kind) }} · {{ $providerLabels[$plan->provider] ?? $plan->provider }}@if (! $plan->active) · {{ __('hors vente') }}@endif</span></span>
                        <span class="text-right">{{ Money::format($plan->price, $plan->currency) }} <span class="text-xs text-slate-500">{{ Labels::period($plan->period) }}</span>
                            <span class="block text-xs {{ $margin !== null && $margin < 0 ? 'text-red-600' : 'text-slate-500' }}">{{ $plan->cost !== null ? __('coût :cost', ['cost' => Money::format($plan->cost, $plan->cost_currency)]) : __('coût inconnu') }}@if ($margin !== null) · {{ __('marge :margin', ['margin' => Money::format($margin, $plan->currency)]) }}@endif</span></span>
                    </div>
                @empty
                    <p class="py-2 text-slate-500">{{ __('Aucune offre partenaire.') }}</p>
                @endforelse
            </div>
            <form method="POST" action="{{ route('console.suppliers.offers.import') }}" class="mt-4 space-y-2 border-t border-slate-100 pt-4 text-sm">@csrf
                <p class="text-slate-600">{{ __('Créer ou mettre à jour les offres conseillées (3 hébergements web, 3 mail pro, 4 stockages), décrites en français et en anglais, sous le nom GeniusPress. Prix conseillé : coût + marge, dans la devise des offres si son taux est réglé, sinon en euros.') }}</p>
                <label class="flex items-center gap-2"><input type="checkbox" name="reprice" value="1"> {{ __('Recalculer aussi les prix de vente des offres existantes') }}</label>
                <button class="rounded-lg border border-slate-300 px-3 py-2 font-medium hover:bg-slate-50">{{ __('Importer les offres conseillées') }}</button>
            </form>
            <a href="{{ route('console.plans.create') }}" class="mt-3 inline-block text-sm font-medium text-brand-600 hover:underline">{{ __('Nouvelle offre') }} →</a>
        </section>
    </div>

    {{-- Serveur revendeur cPanel (WHM) : comptes cPanel créés après paiement, ouverts en un clic depuis l'espace client. --}}
    <section id="cpanel" class="mt-6 rounded-xl border border-slate-200 bg-white p-6">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="font-semibold">{{ __('Serveur cPanel (WHM)') }}</h2>
            @if ($whm->configured())
                <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-800">{{ __('Configuré') }}</span>
            @else
                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600">{{ __('Non configuré : les offres cPanel attendent dans « À livrer »') }}</span>
            @endif
        </div>
        <p class="mt-1 text-sm text-slate-500">{{ __('Offres « Serveur cPanel » : après paiement, un compte cPanel est créé sur ce serveur avec la formule de l’offre. Le client ouvre cPanel et son webmail en un clic depuis son espace, sans mot de passe ; le compte est suspendu à l’échéance et réactivé au renouvellement.') }}</p>
        @error('whm')<p class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{{ $message }}</p>@enderror
        <div class="mt-4 grid gap-6 lg:grid-cols-[1fr_18rem]">
            <form method="POST" action="{{ route('console.suppliers.whm') }}" class="space-y-4">@csrf @method('PUT')
                <div class="grid gap-4 md:grid-cols-[1fr_7rem]">
                    <x-field name="whm_host" :label="__('Adresse du serveur WHM')" :value="$whm->host()" placeholder="serveur.exemple.com" autocomplete="off" :hint="__('Le nom seul, sans https:// : celui de l’adresse de connexion à WHM.')" />
                    <x-field name="whm_port" type="number" :label="__('Port')" :value="$whm->port()" min="1" max="65535" />
                </div>
                <div class="grid gap-4 md:grid-cols-2">
                    <x-field name="whm_user" :label="__('Identifiant revendeur')" :value="$whm->user()" autocomplete="off" />
                    <x-field name="whm_token" type="password" :label="__('Jeton d’API')" :hint="$whmTokenHint ? __('Jeton enregistré : :hint. Laissez vide pour le garder.', ['hint' => $whmTokenHint]) : __('WHM → Développement → Gérer les jetons d’API.')" autocomplete="new-password" />
                </div>
                @if ($whmTokenHint)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="whm_token_remove" value="1"> {{ __('Supprimer le jeton enregistré') }}</label>@endif
                <button class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-500">{{ __('Enregistrer') }}</button>
            </form>
            <div class="rounded-xl border border-line bg-cream p-4 text-sm">
                <p class="font-medium text-night">{{ __('Brancher le serveur') }}</p>
                <ol class="mt-2 list-decimal space-y-1 pl-4 text-slate-600">
                    <li>{{ __('Dans WHM, créez un jeton d’API pour le compte revendeur.') }}</li>
                    <li>{{ __('Enregistrez ici l’adresse, l’identifiant et le jeton.') }}</li>
                    <li>{{ __('Testez la connexion : les formules (packages) s’affichent.') }}</li>
                    <li>{{ __('Dans Offres, choisissez « Serveur cPanel » et la formule.') }}</li>
                </ol>
                @if ($whm->configured())
                    <form method="POST" action="{{ route('console.suppliers.whm.test') }}" class="mt-3">@csrf<button class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-medium hover:bg-slate-50">{{ __('Tester la connexion') }}</button></form>
                    @php($packages = \Illuminate\Support\Facades\Cache::get('whm-packages'))
                    @if ($packages)
                        <p class="mt-3 text-xs font-medium uppercase tracking-wide text-slate-500">{{ __('Formules du serveur') }}</p>
                        <ul class="mt-1 flex flex-wrap gap-1">@foreach ($packages as $package)<li class="rounded-full bg-white px-2 py-0.5 font-mono text-xs text-slate-700">{{ $package }}</li>@endforeach</ul>
                    @endif
                @endif
            </div>
        </div>
    </section>

    <section class="mt-6 rounded-xl border border-slate-200 bg-white p-6">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="font-semibold">{{ __('Extensions de domaine : coûts et marges') }}</h2>
            <form method="POST" action="{{ route('console.suppliers.tlds.apply') }}">@csrf<button class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium hover:bg-slate-50">{{ __('Appliquer les prix conseillés') }}</button></form>
        </div>
        <p class="mt-1 text-sm text-slate-500">{{ __('Ajoutez ou retirez des extensions dans Tarifs ; leurs coûts viennent de LWS (euros HT).') }}</p>
        <div class="mt-3 overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500">
                    <tr><th class="py-2 pr-4">{{ __('Extension') }}</th><th class="py-2 pr-4">{{ __('Coût achat / renouvellement') }}</th><th class="py-2 pr-4">{{ __('Prix de vente') }}</th><th class="py-2 pr-4">{{ __('Prix conseillé') }}</th><th class="py-2">{{ __('Marge à l’achat') }}</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($tlds as $tld)
                        @php($margin = $pricing->margin($tld->register_price, $tld->currency, $tld->cost_register, $tld->cost_currency))
                        @php($suggested = $pricing->suggested($tld->cost_register, $tld->cost_currency, $tld->currency))
                        <tr>
                            <td class="py-2 pr-4 font-medium">.{{ $tld->tld }}</td>
                            <td class="py-2 pr-4 text-slate-600">{{ $tld->cost_register !== null ? Money::format($tld->cost_register, $tld->cost_currency).' / '.Money::format((int) $tld->cost_renew, $tld->cost_currency) : '—' }}</td>
                            <td class="py-2 pr-4">{{ Money::format($tld->register_price, $tld->currency) }} / {{ Money::format($tld->renew_price, $tld->currency) }}</td>
                            <td class="py-2 pr-4 text-slate-600">{{ $suggested !== null ? Money::format($suggested, $tld->currency) : '—' }}</td>
                            <td class="py-2 {{ $margin !== null && $margin < 0 ? 'font-semibold text-red-600' : '' }}">{{ $margin !== null ? Money::format($margin, $tld->currency) : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-4 text-slate-500">{{ __('Aucune extension en vente.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
