{{-- Élément à la corbeille : restaurer, ou supprimer définitivement (confirmation). --}}
<div class="flex justify-end gap-1">
    <form method="POST" action="{{ $restore }}">@csrf
        <button class="grid h-8 w-8 place-items-center rounded-lg text-brand-600 hover:bg-brand-50" title="{{ __('Restaurer') }}" aria-label="{{ __('Restaurer') }}"><x-icon name="rotate-ccw" class="h-4 w-4" /></button>
    </form>
    <form method="POST" action="{{ $destroy }}" onsubmit="return confirm(@js(__('Supprimer définitivement « :title » ? Cette action est irréversible.', ['title' => $title])))">@csrf @method('DELETE')
        <button class="grid h-8 w-8 place-items-center rounded-lg text-red-600 hover:bg-red-50" title="{{ __('Supprimer définitivement') }}" aria-label="{{ __('Supprimer définitivement') }}"><x-icon name="trash-2" class="h-4 w-4" /></button>
    </form>
</div>
