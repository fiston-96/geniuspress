@extends('platform.layouts.console')
@section('title', __('Marchands'))
@section('content')
@php
    use App\Platform\Countries;
    use App\Platform\Merchants\Contract;
    use App\Platform\Merchants\Merchants;
    use App\Platform\Models\Merchant;
    use App\Platform\Money;
    $input = 'mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20';
    $tones = ['submitted' => 'bg-amber-100 text-amber-800', 'changes' => 'bg-amber-50 text-amber-800', 'approved' => 'bg-emerald-100 text-emerald-800', 'refused' => 'bg-red-100 text-red-700', 'suspended' => 'bg-red-100 text-red-700'];
    $needs = array_filter([
        $conditions['accounts'] ? null : __('un compte CinetPay utilisable'),
        $conditions['rate'] !== null ? null : __('votre commission'),
        $conditions['company'] ? null : __('le nom de votre société'),
        $conditions['law'] ? null : __('le droit applicable'),
    ]);
@endphp
    <x-console.header :title="__('Marchands')" icon="store" :eyebrow="__('Pilotage')" :subtitle="__('Clients dont les boutiques encaissent sur votre compte CinetPay : demandes à examiner, argent à leur reverser et remboursements.')">
        <x-slot:actions><a href="#conditions" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium hover:bg-slate-50">{{ $conditions['open'] ? __('Conditions et contrat') : __('Ouvrir les demandes') }}</a></x-slot:actions>
    </x-console.header>

    @if ($owed)
        <dl class="mb-8 flex flex-wrap gap-8">
            @foreach ($owed as $currency => $total)
                <div><dt class="text-sm text-slate-500">{{ __('Dû aux marchands') }}</dt><dd class="text-2xl font-semibold tabular-nums text-night">{{ Money::format($total, $currency) }}</dd></div>
            @endforeach
        </dl>
    @endif

    @if ($pending->isNotEmpty())
        <section id="envois" class="mb-10 scroll-mt-24">
            <h2 class="text-lg font-semibold">{{ __('Envois à faire') }}</h2>
            <ul class="mt-3 divide-y divide-slate-100 rounded-2xl border border-line bg-white text-sm">
                @foreach ($pending as $t)
                    @php($byApi = $transfers->sendable($t))
                    <li class="space-y-3 px-5 py-4">
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                            <span class="min-w-0 flex-1"><span class="font-medium">{{ $t->typeLabel() }}</span> · <a class="text-brand-700 hover:underline" href="{{ route('console.merchants.show', $t->merchant) }}">{{ $t->merchant->displayName() }}</a>@if ($t->payment) · {{ $t->payment->order_number }}@endif
                                <span class="block select-all text-slate-600">{{ Merchants::describePayout($t->destination, $t->merchant->collect_country) }}</span>
                                @if ($t->reason)<span class="block text-xs text-slate-500">{{ __('Motif : :note', ['note' => $t->reason]) }}</span>@endif
                                @if ($t->note)<span class="block text-xs text-red-700">{{ $t->note }}</span>@endif</span>
                            <span class="text-base font-semibold tabular-nums">{{ Money::format($t->amount, $t->currency) }}</span>
                        </div>
                        @if ($t->status === 'sending')
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">{{ $t->statusLabel() }}</span><code class="text-xs text-slate-500">{{ $t->gateway_reference }}</code>
                                <form method="POST" action="{{ route('console.merchants.transfer', [$t, 'verifier']) }}">@csrf<button class="rounded-lg border border-slate-300 px-3 py-1.5 font-medium hover:bg-slate-50">{{ __('Vérifier') }}</button></form>
                                <form method="POST" action="{{ route('console.merchants.transfer', [$t, 'remettre']) }}" onsubmit="return confirm(@js(__('Avez-vous vérifié dans votre panneau CinetPay que cet envoi n’existe pas ? Le remettre à traiter peut sinon payer deux fois.')))">@csrf<button class="rounded-lg px-3 py-1.5 text-red-600 hover:bg-red-50">{{ __('Remettre à traiter') }}</button></form>
                            </div>
                        @else
                            <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
                                @if ($byApi)
                                    <form method="POST" action="{{ route('console.merchants.transfer', [$t, 'cinetpay']) }}" onsubmit="return confirm(@js(__('Envoyer :amount par CinetPay ?', ['amount' => Money::format($t->amount, $t->currency)])))">@csrf<button class="rounded-lg bg-brand-600 px-3 py-1.5 font-semibold text-white hover:bg-brand-500">{{ __('Envoyer par CinetPay') }}</button></form>
                                @endif
                                <form method="POST" action="{{ route('console.merchants.transfer', [$t, 'envoye']) }}" class="flex gap-2">@csrf
                                    <input name="reference" required maxlength="120" aria-label="{{ __('Référence du transfert') }}" placeholder="{{ __('Référence du transfert') }}" class="w-48 rounded-lg border border-slate-300 px-3 py-1.5"><button class="rounded-lg border border-slate-300 px-3 py-1.5 font-medium hover:bg-slate-50">{{ __('Envoyé à la main') }}</button></form>
                                <form method="POST" action="{{ route('console.merchants.transfer', [$t, 'refuser']) }}" class="flex gap-2">@csrf
                                    <input name="note" required maxlength="255" aria-label="{{ __('Motif du refus') }}" placeholder="{{ __('Motif du refus') }}" class="w-40 rounded-lg border border-slate-300 px-3 py-1.5"><button class="rounded-lg px-3 py-1.5 text-red-600 hover:bg-red-50">{{ __('Refuser') }}</button></form>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="flex flex-wrap items-end justify-between gap-3">
        <h2 class="text-lg font-semibold">{{ __('Dossiers') }}</h2>
        <nav class="flex flex-wrap gap-1 text-sm">
            @foreach (['' => __('Tous')] + Merchant::statusLabels() as $key => $label)
                <a href="{{ route('console.merchants.index', $key ? ['statut' => $key] : []) }}" @class(['rounded-lg px-3 py-1.5', 'bg-night font-medium text-white' => (string) $status === $key, 'text-slate-600 hover:bg-slate-100' => (string) $status !== $key])>{{ $label }}</a>
            @endforeach
        </nav>
    </div>
    @if ($merchants->isEmpty())
        <p class="mt-3 rounded-2xl border border-line bg-white px-5 py-10 text-center text-sm text-slate-500">{{ $conditions['open'] ? __('Aucun dossier.') : __('Aucun dossier. Les clients pourront envoyer une demande quand vous l’aurez ouverte ci-dessous.') }}</p>
    @else
        <ul class="mt-3 divide-y divide-slate-100 rounded-2xl border border-line bg-white text-sm">
            @foreach ($merchants as $m)
                <li><a href="{{ route('console.merchants.show', $m) }}" class="flex flex-wrap items-center gap-x-4 gap-y-1 px-5 py-3 hover:bg-cream">
                    <span class="min-w-48 flex-1"><span class="block font-semibold text-night">{{ $m->displayName() }}</span><span class="block truncate text-xs text-slate-500">{{ $m->customer?->name }} · {{ $m->customer?->email }}</span></span>
                    @if ($m->payout_pending)<span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">{{ __('Compte à vérifier') }}</span>@endif
                    <span class="text-slate-500">{{ Countries::name($m->collect_country) }}</span>
                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $tones[$m->status] ?? 'bg-slate-100 text-slate-600' }}">{{ $m->statusLabel() }}</span>
                </a></li>
            @endforeach
        </ul>
        <div class="mt-4">{{ $merchants->links() }}</div>
    @endif

    <div id="conditions" class="mt-10 grid grid-cols-1 scroll-mt-24 items-start gap-6 lg:grid-cols-2">
        <form method="POST" action="{{ route('console.merchants.settings') }}" class="space-y-4 rounded-2xl border border-line bg-white p-6 text-sm">@csrf @method('PUT')
            <h2 class="text-lg font-semibold">{{ __('Conditions') }}</h2>
            @if ($needs && ! $conditions['open'])<p class="rounded-lg bg-amber-50 px-3 py-2 text-amber-900">{{ __('Pour ouvrir les demandes, il manque : :list.', ['list' => implode(', ', $needs)]) }}</p>@endif
            <div class="grid gap-4 sm:grid-cols-2">
                <label>{{ __('Commission par vente (%)') }}<input name="rate" inputmode="decimal" value="{{ old('rate', $conditions['rate'] !== null ? Contract::percent($conditions['rate']) : '') }}" class="{{ $input }}"><span class="mt-1 block text-xs text-slate-500">{{ __('Elle doit couvrir les frais que CinetPay vous prend.') }}</span></label>
                <label>{{ __('Argent disponible après (jours)') }}<input name="hold" type="number" min="0" max="90" required value="{{ old('hold', $conditions['hold']) }}" class="{{ $input }}"><span class="mt-1 block text-xs text-slate-500">{{ __('Ce délai laisse le temps de traiter un litige.') }}</span></label>
            </div>
            <label class="block">{{ __('Société qui signe le contrat') }}<input name="company" maxlength="255" value="{{ old('company', $conditions['company']) }}" class="{{ $input }}"><span class="mt-1 block text-xs text-slate-500">{{ __('Nom légal, adresse et numéro d’enregistrement.') }}</span></label>
            <label class="block">{{ __('Droit applicable') }}<input name="law" maxlength="120" value="{{ old('law', $conditions['law']) }}" placeholder="{{ __('ex. droit de votre pays') }}" class="{{ $input }}"></label>
            <label class="flex items-start gap-2 border-t border-line pt-4"><input type="hidden" name="open" value="0"><input type="checkbox" name="open" value="1" class="mt-0.5" @checked(old('open', $conditions['open']))> <span class="font-medium">{{ __('Les clients peuvent envoyer une demande') }}</span></label>
            @if (! $conditions['open'])
                <label class="flex items-start gap-2"><input type="checkbox" name="confirmed" value="1" class="mt-0.5"> <span>{{ __('CinetPay m’a donné son accord écrit pour encaisser au nom d’autres vendeurs, et j’ai fait valider le contrat.') }}</span></label>
            @endif
            <button class="rounded-lg bg-brand-600 px-4 py-2 font-semibold text-white hover:bg-brand-500">{{ __('Enregistrer') }}</button>
        </form>

        <form method="POST" action="{{ route('console.merchants.contract') }}" class="space-y-4 rounded-2xl border border-line bg-white p-6 text-sm">@csrf @method('PUT')
            <h2 class="text-lg font-semibold">{{ __('Contrat') }}</h2>
            <p class="text-slate-600">{{ __('Le texte fourni est un projet : faites-le relire par un juriste avant d’ouvrir les demandes. Laissez ces repères, ils sont remplis avec vos conditions :') }} <code class="text-xs">@{{societe}} @{{droit}} @{{commission}} @{{delai}}</code></p>
            @foreach (['fr' => __('Français'), 'en' => __('Anglais')] as $locale => $label)
                <label class="block">{{ $label }}<textarea name="{{ $locale }}" rows="9" maxlength="60000" class="{{ $input }} font-mono text-xs leading-relaxed">{{ old($locale, $templates[$locale]) }}</textarea></label>
            @endforeach
            <p class="text-xs text-slate-500">{{ __('Un texte vidé reprend le projet fourni.') }}</p>
            <button class="rounded-lg border border-slate-300 px-4 py-2 font-medium hover:bg-slate-50">{{ __('Enregistrer le contrat') }}</button>
        </form>
    </div>
@endsection
