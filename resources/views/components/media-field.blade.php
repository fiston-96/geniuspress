{{--
    Champ « adresse d'une image » avec aperçu et choix dans la médiathèque (envoi possible depuis la fenêtre).
    L'adresse reste modifiable à la main (image hébergée ailleurs).
--}}
@props(['name', 'label', 'value' => null, 'hint' => null])
@php($current = old($name, $value))
<div data-media-field>
    <label for="{{ $name }}" class="mb-1.5 block text-sm font-medium text-slate-700">{{ $label }}</label>
    <div class="flex items-center gap-3">
        <div class="grid h-14 w-14 shrink-0 place-items-center overflow-hidden rounded-lg border border-slate-200 bg-slate-50" data-media-preview>
            @if ($current)<img src="{{ $current }}" alt="" class="max-h-full max-w-full object-contain">@else<x-icon name="image" class="h-5 w-5 text-slate-400" />@endif
        </div>
        <input id="{{ $name }}" name="{{ $name }}" type="text" value="{{ $current }}" data-media-input
            class="block min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm outline-none transition focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20">
        <button type="button" data-media-open class="inline-flex shrink-0 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            <x-icon name="image" class="h-4 w-4" />{{ __('Choisir dans la médiathèque') }}
        </button>
        <button type="button" data-media-clear title="{{ __('Retirer l’image') }}" aria-label="{{ __('Retirer l’image') }}" @class(['shrink-0 rounded-lg p-2 text-slate-500 hover:bg-slate-100', 'hidden' => ! $current])>
            <x-icon name="x" class="h-4 w-4" />
        </button>
    </div>
    @if ($hint)<p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>@endif
    @error($name)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
</div>

@once
<dialog id="gp-media-dialog" class="w-full max-w-3xl rounded-2xl p-0 shadow-2xl backdrop:bg-slate-900/50">
    <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-3">
        <h2 class="font-semibold">{{ __('Médiathèque') }}</h2>
        <button type="button" data-media-close title="{{ __('Fermer') }}" aria-label="{{ __('Fermer') }}" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100"><x-icon name="x" class="h-5 w-5" /></button>
    </div>
    <div class="flex flex-wrap items-center gap-2 px-5 py-3">
        <div class="relative min-w-0 flex-1">
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input type="search" data-media-search placeholder="{{ __('Rechercher une image…') }}" class="block w-full rounded-lg border border-slate-300 py-2 pl-9 pr-3 text-sm">
        </div>
        <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-brand-600 px-3 py-2 text-sm font-semibold text-white hover:bg-brand-500">
            <x-icon name="upload" class="h-4 w-4" />{{ __('Envoyer une image') }}
            <input type="file" accept="image/*" data-media-upload class="sr-only">
        </label>
    </div>
    <p data-media-status class="hidden px-5 text-sm text-slate-500"></p>
    <div data-media-grid class="grid max-h-[55vh] grid-cols-3 gap-3 overflow-y-auto px-5 pb-3 sm:grid-cols-5"></div>
    <div class="px-5 pb-5 text-center"><button type="button" data-media-more class="hidden rounded-lg px-3 py-1.5 text-sm font-medium text-brand-700 hover:bg-brand-50">{{ __('Afficher plus d’images') }}</button></div>
</dialog>
<script>
    // Choix d'une image de la médiathèque pour un champ [data-media-field] (liste et envoi par l'API JSON des médias).
    (function () {
        var dialog = document.getElementById('gp-media-dialog'), grid = dialog.querySelector('[data-media-grid]'),
            more = dialog.querySelector('[data-media-more]'), status = dialog.querySelector('[data-media-status]'),
            search = dialog.querySelector('[data-media-search]'), upload = dialog.querySelector('[data-media-upload]'),
            endpoint = @js(route('admin.media.index')), token = @js(csrf_token()),
            texts = { loading: @js(__('Chargement…')), empty: @js(__('Aucune image pour le moment : envoyez-en une.')), sending: @js(__('Envoi en cours…')), failed: @js(__('L’envoi a échoué.')) },
            field = null, page = 1, timer = null;

        function say(text) { status.textContent = text || ''; status.classList.toggle('hidden', !text); }
        function pick(media) {
            var input = field.querySelector('[data-media-input]');
            input.value = media.url;
            input.dispatchEvent(new Event('input', { bubbles: true }));
            dialog.close();
        }
        function tile(media) {
            var b = document.createElement('button');
            b.type = 'button';
            b.title = media.original_name || '';
            b.className = 'group aspect-square overflow-hidden rounded-lg border border-slate-200 bg-slate-50 hover:ring-2 hover:ring-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500';
            var img = document.createElement('img');
            img.src = media.url; img.alt = media.alt || ''; img.loading = 'lazy';
            img.className = 'h-full w-full object-contain';
            b.appendChild(img);
            b.addEventListener('click', function () { pick(media); });
            return b;
        }
        function load(reset) {
            if (reset) { page = 1; grid.innerHTML = ''; }
            say(texts.loading);
            var url = endpoint + '?' + new URLSearchParams({ kind: 'image', q: search.value.trim(), page: page });
            fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    (data.data || []).forEach(function (m) { grid.appendChild(tile(m)); });
                    say(grid.children.length ? '' : texts.empty);
                    more.classList.toggle('hidden', data.current_page >= data.last_page);
                })
                .catch(function () { say(texts.failed); });
        }

        document.addEventListener('click', function (e) {
            var open = e.target.closest('[data-media-open]'), clear = e.target.closest('[data-media-clear]');
            if (open) { field = open.closest('[data-media-field]'); search.value = ''; load(true); dialog.showModal(); }
            if (clear) { var input = clear.closest('[data-media-field]').querySelector('[data-media-input]'); input.value = ''; input.dispatchEvent(new Event('input', { bubbles: true })); }
        });
        // Aperçu et bouton « retirer » suivent la valeur du champ.
        document.addEventListener('input', function (e) {
            if (!e.target.matches('[data-media-input]')) return;
            var box = e.target.closest('[data-media-field]'), preview = box.querySelector('[data-media-preview]'), url = e.target.value.trim();
            box.querySelector('[data-media-clear]').classList.toggle('hidden', !url);
            if (url) { preview.innerHTML = ''; var img = document.createElement('img'); img.src = url; img.alt = ''; img.className = 'max-h-full max-w-full object-contain'; preview.appendChild(img); }
        });
        dialog.querySelector('[data-media-close]').addEventListener('click', function () { dialog.close(); });
        more.addEventListener('click', function () { page++; load(false); });
        search.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(function () { load(true); }, 300); });
        upload.addEventListener('change', function () {
            if (!upload.files[0]) return;
            var form = new FormData(); form.append('file', upload.files[0]);
            say(texts.sending);
            fetch(endpoint, { method: 'POST', body: form, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token } })
                .then(function (r) { return r.ok ? r.json() : r.json().then(function (j) { throw new Error(j.message || texts.failed); }, function () { throw new Error(texts.failed); }); })
                .then(function (media) { upload.value = ''; pick(media); })
                .catch(function (err) { upload.value = ''; say(err.message || texts.failed); });
        });
    })();
</script>
@endonce
