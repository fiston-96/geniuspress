{{-- Contrat à lire jusqu'au bout avant de pouvoir cocher la case, puis nom et acceptation. --}}
<div id="gp-contract" tabindex="0" role="region" aria-label="{{ __('Texte du contrat') }}" class="h-96 overflow-y-auto rounded-lg border border-slate-300 bg-slate-50 px-5 py-4 text-sm leading-relaxed text-slate-700 outline-none focus:border-brand-500 [&_h1]:text-lg [&_h1]:font-semibold [&_h1]:text-night [&_h2]:mt-5 [&_h2]:font-semibold [&_h2]:text-night [&_li]:mt-1 [&_p]:mt-2 [&_ul]:mt-2 [&_ul]:list-disc [&_ul]:pl-5">
    {{ \App\Platform\Merchants\Contract::html($contract) }}
</div>
<input type="hidden" name="contract_hash" value="{{ $contractHash }}">
<div class="mt-4 grid gap-4 sm:grid-cols-2">
    <x-field name="contract_name" :label="__('Votre nom et prénom')" :value="$merchant->representative" maxlength="120" required />
    <label class="flex items-start gap-2 text-sm sm:mt-8"><input id="gp-accept" type="checkbox" name="accept" value="1" required class="mt-0.5">
        <span>{{ __('J’ai lu le contrat d’encaissement et je l’accepte.') }}<span id="gp-accept-hint" class="hidden text-slate-500"> {{ __('Faites défiler le texte jusqu’à la fin pour cocher la case.') }}</span></span></label>
</div>
<script>
    (function () {
        var box = document.getElementById('gp-contract'), accept = document.getElementById('gp-accept'), hint = document.getElementById('gp-accept-hint');
        function read() {
            // Cadre replié : pas encore affiché, donc pas encore lu.
            if (box.clientHeight && box.scrollTop + box.clientHeight >= box.scrollHeight - 24) {
                accept.disabled = false; hint.classList.add('hidden'); box.removeEventListener('scroll', read);
            }
        }
        accept.disabled = true; hint.classList.remove('hidden');
        box.addEventListener('scroll', read);
    })();
</script>
