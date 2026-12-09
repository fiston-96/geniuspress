{{-- Aucun serveur d'envoi : rien ne part, on le dit au lieu de laisser croire « envoyé ». --}}
@unless (\App\Support\SiteMail::canSend())
    <div {{ $attributes->merge(['class' => 'flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800']) }} role="status">
        <x-icon name="triangle-alert" class="mt-0.5 h-4 w-4 shrink-0" />
        <p>{{ __('Les e-mails du site ne partent pas encore : aucun serveur d’envoi n’est réglé.') }}
            @can('admin')<a href="{{ route('admin.settings.edit') }}#emails" class="font-semibold underline">{{ __('Régler l’envoi des e-mails') }}</a>@endcan
        </p>
    </div>
@endunless
