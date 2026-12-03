{{-- En-tête des pages de la console : icône, rubrique, titre (Fraunces), présentation et actions. --}}
@props(['title', 'icon' => null, 'eyebrow' => null, 'subtitle' => null])
<div class="mb-8 flex flex-wrap items-end justify-between gap-6 border-b border-line pb-7">
    <div class="flex min-w-0 items-start gap-4">
        @if ($icon)
            <span class="hidden h-12 w-12 shrink-0 place-items-center rounded-2xl bg-night text-gold-light sm:grid"><x-icon :name="$icon" class="h-6 w-6" /></span>
        @endif
        <div class="min-w-0">
            @if ($eyebrow)<p class="text-[11px] font-bold uppercase tracking-[0.2em] text-gold">{{ $eyebrow }}</p>@endif
            <h1 @class(['mt-1' => $eyebrow])>{{ $title }}</h1>
            @if ($subtitle)<p class="mt-2 max-w-3xl text-[15px] leading-relaxed text-slate-600">{{ $subtitle }}</p>@endif
            {{ $slot }}
        </div>
    </div>
    @isset($actions)<div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>@endisset
</div>
