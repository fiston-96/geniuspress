{{-- Espèces prises ou ajoutées dans le tiroir hors vente : l'attendu de la clôture en tient compte. --}}
<form method="POST" enctype="multipart/form-data" action="{{ route('admin.shop.registers.move', $session) }}" class="space-y-3 rounded-2xl border border-line bg-white p-6" data-drawer>
    @csrf
    <h2 class="flex items-center gap-2 text-sm font-semibold text-night"><x-icon name="hand-coins" class="h-4 w-4" />{{ __('Entrée ou sortie d’espèces') }}</h2>
    <select name="kind" aria-label="{{ __('Type') }}" class="block w-full rounded-lg border border-line px-3 py-2 text-sm">
        <option value="expense" @selected(old('kind') === 'expense')>{{ __('Dépense payée avec la caisse') }}</option>
        @if ($accounts->isNotEmpty())
            <option value="out" @selected(old('kind') === 'out')>{{ __('Remise vers un compte (banque, coffre…)') }}</option>
            <option value="in" @selected(old('kind') === 'in')>{{ __('Ajout de monnaie depuis un compte') }}</option>
        @endif
    </select>
    <div class="flex gap-2">
        <input type="number" name="amount" value="{{ old('amount') }}" min="0.01" step="0.01" required placeholder="{{ __('Montant') }}" aria-label="{{ __('Montant') }}" class="min-w-0 flex-1 rounded-lg border border-line px-3 py-2 text-sm">
        @if ($session->foreign_currency)
            <select name="currency" aria-label="{{ __('Devise') }}" class="rounded-lg border border-line px-3 py-2 text-sm">
                @foreach ([\App\Commerce\Commerce::currency(), $session->foreign_currency] as $code)<option value="{{ $code }}" @selected(old('currency') === $code)>{{ $code }}</option>@endforeach
            </select>
        @endif
    </div>
    <div data-for="expense" class="space-y-3">
        <select name="expense_category_id" aria-label="{{ __('Catégorie') }}" class="block w-full rounded-lg border border-line px-3 py-2 text-sm">
            <option value="">{{ __('Catégorie…') }}</option>
            @foreach ($categories as $id => $name)<option value="{{ $id }}" @selected((int) old('expense_category_id') === (int) $id)>{{ $name }}</option>@endforeach
        </select>
    </div>
    <div data-for="transfer">
        <select name="account_id" aria-label="{{ __('Compte') }}" class="block w-full rounded-lg border border-line px-3 py-2 text-sm">
            @foreach ($accounts as $account)<option value="{{ $account->id }}" @selected((int) old('account_id') === $account->id)>{{ $account->name }} ({{ $account->currencyCode() }})</option>@endforeach
        </select>
    </div>
    <input name="label" value="{{ old('label') }}" maxlength="190" placeholder="{{ __('Libellé') }}" aria-label="{{ __('Libellé') }}" class="block w-full rounded-lg border border-line px-3 py-2 text-sm">
    <label data-for="expense" class="block text-xs text-slate-500">{{ __('Reçu (facultatif)') }}
        <input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png,.webp" class="mt-1 block w-full rounded-lg border border-line px-3 py-1.5 text-sm">
    </label>
    <button class="w-full rounded-lg border border-line bg-white px-4 py-2.5 text-sm font-medium text-night hover:bg-paper">{{ __('Enregistrer') }}</button>
</form>
<script>
    (() => {
        const form = document.querySelector('[data-drawer]');
        const update = () => {
            const expense = form.kind.value === 'expense';
            form.querySelectorAll('[data-for]').forEach((el) => {
                const on = (el.dataset.for === 'expense') === expense;
                el.hidden = !on;
                el.querySelectorAll('select, input').forEach((f) => { f.disabled = !on; });
            });
            form.label.required = expense;
            form.expense_category_id.required = expense;
        };
        form.kind.addEventListener('change', update);
        update();
    })();
</script>
