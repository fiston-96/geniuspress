@extends('layouts.admin')
@section('title', __('Médias'))
@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-semibold tracking-tight">{{ __('Médiathèque') }}</h1>
        <form method="POST" action="{{ route('admin.media.store') }}" enctype="multipart/form-data" class="flex items-center gap-2">
            @csrf
            <input type="file" name="file" required accept="image/*,.pdf,video/mp4,video/webm" class="text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium">
            <button class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-500">{{ __('Envoyer') }}</button>
        </form>
    </div>
    @error('file')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror

    {{-- Toute la médiathèque : recherche par nom ou texte alternatif, filtre par sorte de fichier. --}}
    <form class="mt-6 flex flex-wrap gap-2">
        <input name="q" value="{{ request('q') }}" placeholder="{{ __('Rechercher un fichier…') }}" class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <select name="kind" class="rounded-lg border border-slate-300 px-3 py-2 text-sm" onchange="this.form.submit()">
            <option value="">{{ __('Tous les fichiers') }}</option>
            @foreach (['image' => __('Images'), 'video' => __('Vidéos'), 'audio' => __('Sons'), 'document' => __('Documents'), 'lottie' => __('Animations')] as $value => $label)
                <option value="{{ $value }}" @selected($kind === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <span class="self-center text-sm text-slate-500">{{ trans_choice(':count fichier|:count fichiers', $media->total(), ['count' => $media->total()]) }}</span>
    </form>

    <div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
        @forelse ($media as $m)
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div class="grid aspect-square place-items-center bg-slate-100">
                    @if (str_starts_with($m->mime_type, 'image/'))
                        <img src="{{ $m->url }}" alt="{{ $m->alt }}" class="h-full w-full object-cover" loading="lazy">
                    @elseif (str_starts_with($m->mime_type, 'video/'))
                        <video src="{{ $m->url }}" muted preload="metadata" class="h-full w-full object-cover"></video>
                    @else
                        <span class="text-sm font-semibold text-slate-500">{{ strtoupper(pathinfo($m->path, PATHINFO_EXTENSION)) }}</span>
                    @endif
                </div>
                <div class="space-y-2 p-3">
                    <div class="flex items-center gap-1">
                        <p class="min-w-0 flex-1 truncate text-xs text-slate-500" title="{{ $m->original_name }}">{{ $m->original_name }}</p>
                        <button type="button" data-copy-url="{{ $m->url }}" title="{{ __('Copier l’adresse') }}" aria-label="{{ __('Copier l’adresse') }}" class="shrink-0 rounded p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-800">
                            <x-icon name="copy" class="h-4 w-4" data-icon-copy /><x-icon name="check" class="hidden h-4 w-4 text-emerald-600" data-icon-done />
                        </button>
                    </div>
                    <form method="POST" action="{{ route('admin.media.update', $m) }}" class="flex gap-1">
                        @csrf @method('PATCH')
                        <input name="alt" value="{{ $m->alt }}" placeholder="{{ __('Texte alternatif') }}" class="min-w-0 flex-1 rounded border border-slate-300 px-2 py-1 text-xs">
                        <button class="rounded bg-slate-100 px-2 text-xs font-medium hover:bg-slate-200">{{ __('OK') }}</button>
                    </form>
                    @if (! auth()->user()->isAuthor() || $m->user_id === auth()->id())
                    <form method="POST" action="{{ route('admin.media.destroy', $m) }}" onsubmit="return confirm(@js(__('Supprimer définitivement ce fichier ?')))">
                        @csrf @method('DELETE')
                        <button class="text-xs text-red-600 hover:text-red-500">{{ __('Supprimer') }}</button>
                    </form>
                    @endif
                </div>
            </div>
        @empty
            <p class="col-span-full py-10 text-center text-sm text-slate-500">{{ __('Aucun fichier. Envoyez votre première image.') }}</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $media->links() }}</div>
    <script>
        // « Copier l'adresse » d'un fichier (à coller dans un réglage, un e-mail…).
        document.addEventListener('click', function (e) {
            var b = e.target.closest('[data-copy-url]');
            if (!b) return;
            var done = function () {
                b.querySelector('[data-icon-copy]').classList.add('hidden'); b.querySelector('[data-icon-done]').classList.remove('hidden');
                b.title = @js(__('Adresse copiée'));
                setTimeout(function () { b.querySelector('[data-icon-copy]').classList.remove('hidden'); b.querySelector('[data-icon-done]').classList.add('hidden'); b.title = @js(__('Copier l’adresse')); }, 1800);
            };
            if (navigator.clipboard) { navigator.clipboard.writeText(b.dataset.copyUrl).then(done, function () { window.prompt(@js(__('Adresse du fichier')), b.dataset.copyUrl); }); }
            else { window.prompt(@js(__('Adresse du fichier')), b.dataset.copyUrl); }
        });
    </script>
@endsection
