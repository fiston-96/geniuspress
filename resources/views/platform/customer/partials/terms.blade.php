{{-- Case « J'accepte les conditions » ; rien tant que les pages légales ne sont pas publiées. --}}
@if ($terms = \App\Platform\Legal::url('terms'))
    <label class="flex items-start gap-2 text-sm text-slate-600">
        <input type="checkbox" name="terms" value="1" required class="mt-0.5 rounded border-slate-300">
        <span>{{ __('J’accepte les') }} <a href="{{ $terms }}" target="_blank" rel="noopener" class="font-medium text-brand-700 underline">{{ __('conditions générales') }}</a>@if ($refunds = \App\Platform\Legal::url('refunds')) {{ __('et les') }} <a href="{{ $refunds }}" target="_blank" rel="noopener" class="font-medium text-brand-700 underline">{{ __('règles de remboursement') }}</a>@endif.</span>
    </label>
    @error('terms')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
@endif
