{{-- Traductions reliées à la main : pour chaque autre langue, la page (ou l'article) qui traduit celle-ci. --}}
@if ($choices)
    <fieldset class="space-y-4 border-t border-slate-100 pt-5">
        <legend class="text-sm font-semibold text-slate-900">{{ __('Traductions') }}</legend>
        <p class="text-xs text-slate-500">{{ __('Le visiteur passe d’une langue à l’autre par ces liens. L’assistant IA les relie lui-même quand il traduit.') }}</p>
        @foreach ($choices as $code => $choice)
            <div>
                <label for="translation-{{ $code }}" class="mb-1.5 block text-sm font-medium text-slate-700">{{ \App\Http\Controllers\Admin\SettingController::AVAILABLE_LOCALES[$code] ?? strtoupper($code) }}</label>
                <select id="translation-{{ $code }}" name="translations[{{ $code }}]" class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">{{ __('Aucune traduction') }}</option>
                    @foreach ($choice['options'] as $id => $title)
                        <option value="{{ $id }}" @selected((string) old('translations.'.$code, $choice['current']) === (string) $id)>{{ $title }}</option>
                    @endforeach
                </select>
            </div>
        @endforeach
    </fieldset>
@endif
