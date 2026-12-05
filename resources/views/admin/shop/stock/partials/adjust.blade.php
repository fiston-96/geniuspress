{{-- Ajustement du stock d'un produit : $product, $locations --}}
<form method="POST" action="{{ route('admin.shop.stock.adjust', $product) }}" class="grid grid-cols-1 gap-2 text-sm">
    @csrf
    <select name="location_id" aria-label="{{ __('Magasin') }}" class="rounded-lg border border-line px-3 py-2">
        @foreach ($locations as $location)<option value="{{ $location->id }}">{{ $location->name }}</option>@endforeach
    </select>
    <div class="grid grid-cols-3 gap-1 rounded-lg bg-paper p-1 text-xs font-medium">
        @foreach (['set' => __('Fixer à'), 'add' => __('Entrée'), 'remove' => __('Sortie')] as $mode => $label)
            <label class="cursor-pointer rounded-md px-2 py-1.5 text-center text-slate-600 has-[:checked]:bg-white has-[:checked]:text-night has-[:checked]:shadow-sm"><input type="radio" name="mode" value="{{ $mode }}" class="sr-only" @checked($mode === 'set')>{{ $label }}</label>
        @endforeach
    </div>
    <div class="flex gap-2">
        <input name="quantity" type="number" step="any" min="0" required placeholder="{{ __('Quantité') }}" aria-label="{{ __('Quantité') }}" class="min-w-0 flex-1 rounded-lg border border-line px-3 py-2">
        <select name="reason" aria-label="{{ __('Motif') }}" class="rounded-lg border border-line px-2 py-2">
            <option value="adjustment">{{ __('Ajustement') }}</option>
            <option value="loss">{{ __('Perte ou casse') }}</option>
            <option value="return">{{ __('Retour') }}</option>
            <option value="initial">{{ __('Stock initial') }}</option>
        </select>
    </div>
    <input name="note" maxlength="255" placeholder="{{ __('Note (facultatif)') }}" aria-label="{{ __('Note') }}" class="rounded-lg border border-line px-3 py-2">
    <button class="rounded-lg bg-night px-3 py-2 font-semibold text-white hover:bg-night/90">{{ __('Mettre à jour le stock') }}</button>
</form>
