@extends('platform.layouts.customer')
@section('title', $domain->name)
@section('content')
@php
    use App\Platform\Labels;
    $input = 'block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm';
    $ttlLabel = fn (int $s) => $s >= 3600 ? trans_choice(':count heure|:count heures', intdiv($s, 3600)) : trans_choice(':count minute|:count minutes', intdiv($s, 60));
    // Enregistrements posés par GeniusPress pour afficher le site du client à cette adresse.
    $isSite = fn (array $r) => $domain->site_slug && $r['type'] === 'A' && in_array($r['name'], ['@', 'www'], true) && $serverIp !== '' && $r['value'] === $serverIp;
    $help = [
        'A' => __('Adresse IPv4 d’un serveur (site web).'),
        'AAAA' => __('Adresse IPv6 d’un serveur.'),
        'CNAME' => __('Alias vers un autre nom (ex. www → site.exemple.com).'),
        'MX' => __('Serveur de messagerie : priorité puis serveur (ex. 10 mail.exemple.com).'),
        'TXT' => __('Texte : vérification Google, SPF, DKIM…'),
        'SRV' => __('Service : priorité, poids, port, cible.'),
        'CAA' => __('Autorités autorisées à délivrer des certificats.'),
    ];
@endphp
    <a href="{{ route('platform.customer.domains') }}" class="inline-flex items-center gap-1 text-sm text-slate-500 hover:text-night"><x-icon name="arrow-right" class="h-4 w-4 rotate-180" />{{ __('Mes domaines') }}</a>
    <div class="mt-3 flex flex-wrap items-end justify-between gap-4">
        <div class="flex items-center gap-4">
            <span class="grid h-12 w-12 place-items-center rounded-2xl bg-night text-gold-light"><x-icon name="globe" class="h-6 w-6" /></span>
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-night">{{ $domain->name }}</h1>
                <p class="text-sm text-slate-500">{{ Labels::status($domain->status) }}@if ($domain->expires_at) · {{ __('expire le :date', ['date' => $domain->expires_at->isoFormat('LL')]) }}@endif @if ($domain->site_slug) · <span class="font-medium text-emerald-700">{{ __('branché sur votre site') }}</span>@endif</p>
            </div>
        </div>
    </div>

    @if ($error)
        <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">{{ $error }}</div>
    @endif
    @error('domain')<div class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>@enderror

    <div class="mt-8 grid gap-6 xl:grid-cols-3">
        {{-- Zone DNS --}}
        <section class="min-w-0 rounded-2xl border border-line bg-white p-6 xl:col-span-2">
            <h2 class="flex items-center gap-2 font-semibold"><x-icon name="list" class="h-5 w-5 text-brand-600" />{{ __('Zone DNS') }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ __('Les enregistrements qui disent où vont votre site, vos e-mails et vos services. Un changement peut mettre jusqu’à quelques heures à être visible partout.') }}</p>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line text-xs uppercase text-slate-500"><tr><th class="py-2 pr-3">{{ __('Type') }}</th><th class="py-2 pr-3">{{ __('Nom') }}</th><th class="py-2 pr-3">{{ __('Valeur') }}</th><th class="py-2 pr-3">{{ __('Durée') }}</th><th class="py-2"><span class="sr-only">{{ __('Actions') }}</span></th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                    @forelse ($records as $record)
                        <tr class="align-top">
                            <td class="py-2.5 pr-3"><span class="rounded-md bg-paper px-2 py-0.5 font-mono text-xs font-semibold text-night">{{ $record['type'] }}</span></td>
                            <td class="py-2.5 pr-3 font-mono text-xs text-night">{{ $record['name'] }}</td>
                            <td class="max-w-xs break-all py-2.5 pr-3 font-mono text-xs text-slate-700">{{ $record['value'] }}@if ($isSite($record))<span class="mt-1 block font-sans text-[11px] font-semibold text-emerald-700">{{ __('Votre site GeniusPress') }}</span>@endif</td>
                            <td class="whitespace-nowrap py-2.5 pr-3 text-xs text-slate-500">{{ $ttlLabel($record['ttl']) }}</td>
                            <td class="py-2.5">
                                <div class="flex items-center justify-end gap-1">
                                    @if (in_array($record['type'], $types, true))
                                        <button type="button" onclick="this.nextElementSibling.showModal()" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-paper hover:text-night" title="{{ __('Modifier') }}" aria-label="{{ __('Modifier') }}"><x-icon name="pencil" class="h-4 w-4" /></button>
                                        <dialog class="m-auto w-[min(24rem,calc(100vw-2rem))] rounded-2xl border border-line p-0 backdrop:bg-night/40">
                                            <form method="POST" action="{{ route('platform.customer.domains.records.update', [$domain, $record['id']]) }}" class="space-y-3 bg-white p-5 text-sm">@csrf @method('PUT')
                                                <div class="flex items-center justify-between gap-3"><p class="font-semibold text-night">{{ __('Modifier l’enregistrement :type', ['type' => $record['type']]) }}</p><button type="button" onclick="this.closest('dialog').close()" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-paper" title="{{ __('Fermer') }}" aria-label="{{ __('Fermer') }}"><x-icon name="x" class="h-4 w-4" /></button></div>
                                                <input type="hidden" name="type" value="{{ $record['type'] }}">
                                                <label class="block text-xs font-medium text-slate-600">{{ __('Nom') }}<input name="name" value="{{ $record['name'] }}" required class="{{ $input }} mt-1 font-mono"></label>
                                                <label class="block text-xs font-medium text-slate-600">{{ __('Valeur') }}<input name="value" value="{{ $record['value'] }}" required class="{{ $input }} mt-1 font-mono"></label>
                                                <label class="block text-xs font-medium text-slate-600">{{ __('Durée') }}
                                                    <select name="ttl" class="{{ $input }} mt-1">@foreach ($ttls as $ttl)<option value="{{ $ttl }}" @selected($record['ttl'] === $ttl)>{{ $ttlLabel($ttl) }}</option>@endforeach</select>
                                                </label>
                                                <button class="w-full rounded-lg bg-brand-600 px-3 py-2 font-semibold text-white hover:bg-brand-700">{{ __('Enregistrer') }}</button>
                                            </form>
                                        </dialog>
                                        <form method="POST" action="{{ route('platform.customer.domains.records.destroy', [$domain, $record['id']]) }}" onsubmit="return confirm(@js($isSite($record) ? __('Cet enregistrement affiche votre site GeniusPress à cette adresse. Le supprimer ?') : __('Supprimer cet enregistrement ?')))">@csrf @method('DELETE')
                                            <button class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-red-50 hover:text-red-700" title="{{ __('Supprimer') }}" aria-label="{{ __('Supprimer') }}"><x-icon name="trash-2" class="h-4 w-4" /></button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-center text-slate-500">{{ $error ? '—' : __('Aucun enregistrement.') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Ajout d'un enregistrement --}}
            @unless ($error)
                <form method="POST" action="{{ route('platform.customer.domains.records.store', $domain) }}" class="mt-5 rounded-xl border border-line bg-cream p-4">@csrf
                    <p class="text-sm font-semibold text-night">{{ __('Ajouter un enregistrement') }}</p>
                    <div class="mt-3 grid gap-3 sm:grid-cols-[7rem_9rem_1fr_8rem_auto] sm:items-end">
                        <label class="block text-xs font-medium text-slate-600">{{ __('Type') }}
                            <select name="type" class="{{ $input }} mt-1" onchange="document.getElementById('gp-dns-help').textContent = this.selectedOptions[0].dataset.help">
                                @foreach ($types as $type)<option value="{{ $type }}" data-help="{{ $help[$type] ?? '' }}" @selected(old('type', 'A') === $type)>{{ $type }}</option>@endforeach
                            </select>
                        </label>
                        <label class="block text-xs font-medium text-slate-600">{{ __('Nom') }}<input name="name" value="{{ old('name', '@') }}" required placeholder="@" class="{{ $input }} mt-1 font-mono"></label>
                        <label class="block text-xs font-medium text-slate-600">{{ __('Valeur') }}<input name="value" value="{{ old('value') }}" required class="{{ $input }} mt-1 font-mono"></label>
                        <label class="block text-xs font-medium text-slate-600">{{ __('Durée') }}
                            <select name="ttl" class="{{ $input }} mt-1">@foreach ($ttls as $ttl)<option value="{{ $ttl }}" @selected((int) old('ttl', 3600) === $ttl)>{{ $ttlLabel($ttl) }}</option>@endforeach</select>
                        </label>
                        <button class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">{{ __('Ajouter') }}</button>
                    </div>
                    <p id="gp-dns-help" class="mt-2 text-xs text-slate-500">{{ $help[old('type', 'A')] ?? '' }}</p>
                    @foreach (['type', 'name', 'value', 'ttl'] as $field)@error($field)<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror @endforeach
                </form>
            @endunless
        </section>

        <div class="space-y-6">
            {{-- Redirection --}}
            <section class="rounded-2xl border border-line bg-white p-6">
                <h2 class="flex items-center gap-2 font-semibold"><x-icon name="arrow-right" class="h-5 w-5 text-brand-600" />{{ __('Redirection') }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ __('Envoyer les visiteurs de :domain vers une autre adresse.', ['domain' => $domain->name]) }}</p>
                @if ($domain->redirect_url)
                    <p class="mt-3 break-all rounded-lg bg-cream px-3 py-2 text-sm"><span class="font-semibold">{{ $domain->redirect_type === 301 ? __('Permanente') : __('Temporaire') }}</span> → {{ $domain->redirect_url }}</p>
                @endif
                <form method="POST" action="{{ route('platform.customer.domains.redirect', $domain) }}" class="mt-3 space-y-3">@csrf @method('PUT')
                    <input name="url" type="url" value="{{ old('url', $domain->redirect_url) }}" required placeholder="https://…" aria-label="{{ __('Adresse de destination') }}" class="{{ $input }}">
                    <div class="flex flex-wrap gap-4 text-sm">
                        <label class="flex items-center gap-2"><input type="radio" name="type" value="301" @checked((int) old('type', $domain->redirect_type ?? 301) === 301)> {{ __('Permanente (301)') }}</label>
                        <label class="flex items-center gap-2"><input type="radio" name="type" value="302" @checked((int) old('type', $domain->redirect_type) === 302)> {{ __('Temporaire (302)') }}</label>
                    </div>
                    @error('url')<p class="text-xs text-red-700">{{ $message }}</p>@enderror
                    <button class="w-full rounded-lg bg-brand-600 px-3 py-2 text-sm font-semibold text-white hover:bg-brand-700" @disabled($error)>{{ __('Enregistrer la redirection') }}</button>
                </form>
                @if ($domain->redirect_url)
                    <form method="POST" action="{{ route('platform.customer.domains.redirect', $domain) }}" class="mt-2">@csrf @method('DELETE')<button class="text-xs text-slate-500 hover:text-red-700 hover:underline">{{ __('Retirer la redirection') }}</button></form>
                @endif
            </section>

            {{-- Serveurs de noms --}}
            <section class="rounded-2xl border border-line bg-white p-6">
                <h2 class="flex items-center gap-2 font-semibold"><x-icon name="server" class="h-5 w-5 text-brand-600" />{{ __('Serveurs de noms') }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ __('À changer seulement pour gérer la zone DNS ailleurs (Cloudflare, un autre hébergeur…).') }}</p>
                <form method="POST" action="{{ route('platform.customer.domains.nameservers', $domain) }}" class="mt-3 space-y-2">@csrf @method('PUT')
                    @for ($i = 0; $i < 4; $i++)
                        <input name="ns[]" value="{{ old('ns.'.$i, $details['nameservers'][$i] ?? '') }}" @if ($i < 2) required @endif placeholder="ns{{ $i + 1 }}.exemple.com" aria-label="{{ __('Serveur de noms :n', ['n' => $i + 1]) }}" class="{{ $input }} font-mono">
                    @endfor
                    @error('ns')<p class="text-xs text-red-700">{{ $message }}</p>@enderror
                    @error('ns.*')<p class="text-xs text-red-700">{{ $message }}</p>@enderror
                    <button class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-night hover:bg-paper" @disabled($error) onclick="return confirm(@js(__('Changer les serveurs de noms ? Votre site et vos e-mails dépendront alors de la zone DNS de ces serveurs.')))">{{ __('Changer les serveurs de noms') }}</button>
                </form>
                @if ($defaults && ($details['nameservers'] ?? []) !== $defaults)
                    <form method="POST" action="{{ route('platform.customer.domains.nameservers', $domain) }}" class="mt-2">@csrf @method('PUT')<input type="hidden" name="defaults" value="1">
                        <button class="text-xs font-semibold text-brand-700 hover:underline">{{ __('Revenir aux serveurs par défaut') }}</button>
                    </form>
                @endif
            </section>

            {{-- Sécurité --}}
            <section class="rounded-2xl border border-line bg-white p-6">
                <h2 class="flex items-center gap-2 font-semibold"><x-icon name="shield-check" class="h-5 w-5 text-brand-600" />{{ __('Sécurité du domaine') }}</h2>
                @php($locked = (bool) ($details['transfer_lock'] ?? false))
                <p class="mt-2 text-sm">{{ $locked ? __('Verrou de transfert activé : personne ne peut transférer ce domaine ailleurs.') : __('Verrou de transfert désactivé : le domaine peut être transféré avec son code.') }}</p>
                <form method="POST" action="{{ route('platform.customer.domains.lock', $domain) }}" class="mt-3">@csrf @method('PUT')<input type="hidden" name="locked" value="{{ $locked ? 0 : 1 }}">
                    <button class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-night hover:bg-paper" @disabled($error)>{{ $locked ? __('Retirer le verrou (pour un transfert)') : __('Activer le verrou') }}</button>
                </form>
                <form method="POST" action="{{ route('platform.customer.domains.authcode', $domain) }}" class="mt-2">@csrf
                    <button class="text-xs text-slate-500 hover:text-night hover:underline" title="{{ __('Pour transférer ce domaine ailleurs : il vous appartient.') }}">{{ __('Recevoir le code de transfert par e-mail') }}</button>
                </form>
            </section>
        </div>
    </div>
@endsection
