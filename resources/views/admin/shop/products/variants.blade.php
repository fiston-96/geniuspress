{{-- Variantes d'un modèle : options (taille, couleur…) puis une ligne par combinaison. --}}
@php
    $options = old('options', collect($product->variant_options ?? [])->map(fn ($o) => ['name' => $o['name'], 'values' => implode(', ', $o['values'])])->all());
    $options = array_values($options);
    while (count($options) < \App\Commerce\Variants::MAX_OPTIONS) { $options[] = ['name' => '', 'values' => '']; }
@endphp
<form method="POST" action="{{ route('admin.shop.products.variants', $product) }}" class="rounded-2xl border border-line bg-white p-6" id="variants">
    @csrf @method('PUT')
    <h2 class="flex items-center gap-2 text-sm font-semibold text-night"><x-icon name="list-tree" class="h-4 w-4" />{{ __('Variantes') }}</h2>
    <p class="mt-1 text-xs text-slate-500">{{ __('Tailles, couleurs, contenances… Chaque combinaison devient un produit avec sa référence, son code-barres, son prix et son stock. Le modèle lui-même n’est ni vendu ni stocké.') }}</p>
    @if (! $product->isModel() && ($product->movements()->exists()))
        <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800">{{ __('Ce produit a déjà des mouvements de stock : pour des variantes, créez un nouveau produit qui servira de modèle.') }}</p>
    @else
        <div class="mt-4 space-y-2">
            @foreach ($options as $i => $option)
                <div class="grid gap-2 sm:grid-cols-[12rem_minmax(0,1fr)]">
                    <input name="options[{{ $i }}][name]" value="{{ $option['name'] }}" maxlength="40" placeholder="{{ $i === 0 ? __('Taille') : ($i === 1 ? __('Couleur') : __('Option')) }}" aria-label="{{ __('Nom de l’option') }}" class="rounded-lg border border-line px-3 py-2 text-sm">
                    <input name="options[{{ $i }}][values]" value="{{ $option['values'] }}" maxlength="2000" placeholder="{{ $i === 0 ? __('S, M, L, XL') : ($i === 1 ? __('Rouge, Bleu') : __('Valeurs séparées par des virgules')) }}" aria-label="{{ __('Valeurs') }}" class="rounded-lg border border-line px-3 py-2 text-sm">
                </div>
            @endforeach
        </div>
        @if ($variants->isNotEmpty())
            <div class="mt-5 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="text-xs uppercase tracking-wide text-slate-500">
                        <tr><th class="py-2 pr-3">{{ __('Variante') }}</th><th class="py-2 pr-3">{{ __('Référence (SKU)') }}</th><th class="py-2 pr-3">{{ __('Code-barres') }}</th><th class="w-28 py-2 pr-3">{{ __('Prix') }}</th><th class="py-2 pr-3 text-right">{{ __('Stock') }}</th><th class="py-2 pr-3 text-center">{{ __('Active') }}</th><th class="w-10"></th></tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($variants as $variant)
                            <tr @class(['opacity-60' => ! $variant->is_active])>
                                <td class="py-2 pr-3 font-medium text-night">{{ implode(' / ', (array) $variant->variant_values) }}</td>
                                <td class="py-2 pr-3"><input name="variants[{{ $variant->id }}][sku]" value="{{ old('variants.'.$variant->id.'.sku', $variant->sku) }}" maxlength="64" aria-label="{{ __('Référence (SKU)') }}" class="w-32 rounded-lg border border-line px-2 py-1.5 text-sm"></td>
                                <td class="py-2 pr-3"><input name="variants[{{ $variant->id }}][barcode]" value="{{ old('variants.'.$variant->id.'.barcode', $variant->barcode) }}" maxlength="64" aria-label="{{ __('Code-barres') }}" class="w-36 rounded-lg border border-line px-2 py-1.5 text-sm"></td>
                                <td class="py-2 pr-3"><input type="number" step="0.01" min="0" name="variants[{{ $variant->id }}][sale_price]" value="{{ old('variants.'.$variant->id.'.sale_price', (float) $variant->sale_price) }}" aria-label="{{ __('Prix') }}" class="w-full rounded-lg border border-line px-2 py-1.5 text-sm"></td>
                                <td class="py-2 pr-3 text-right tabular-nums">{{ $variant->track_stock ? \App\Commerce\Money::quantity($variant->stocks->sum('quantity')) : '—' }}</td>
                                <td class="py-2 pr-3 text-center"><input type="hidden" name="variants[{{ $variant->id }}][is_active]" value="0"><input type="checkbox" name="variants[{{ $variant->id }}][is_active]" value="1" aria-label="{{ __('Active') }}" @checked(old('variants.'.$variant->id.'.is_active', $variant->is_active))></td>
                                <td class="py-2 text-right"><a href="{{ route('admin.shop.products.edit', $variant) }}" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-paper hover:text-night" title="{{ __('Ouvrir la fiche') }}" aria-label="{{ __('Ouvrir la fiche') }}"><x-icon name="pencil" class="h-4 w-4" /></a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        <button class="mt-4 inline-flex items-center gap-2 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700"><x-icon name="list-tree" class="h-4 w-4" />{{ $product->isModel() ? __('Enregistrer les variantes') : __('Créer les variantes') }}</button>
    @endif
</form>
