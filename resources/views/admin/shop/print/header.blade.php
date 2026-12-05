{{-- En-tête d'un document A4 : identité de la boutique (et du magasin), titre à droite. $shop, $location, $title, $meta (lignes) --}}
<div class="grid">
    <div>
        <h1>{{ $shop['name'] }}</h1>
        <div class="muted small" style="white-space: pre-line">{{ collect([$location?->name !== $shop['name'] ? $location?->name : null, $location?->address ?: $shop['address'], $location?->phone ?: $shop['phone'], $shop['tax_id'] ? __('N° fiscal : :id', ['id' => $shop['tax_id']]) : null])->filter()->join("\n") }}</div>
    </div>
    <div class="r">
        <h1>{{ $title }}</h1>
        <div class="small">@foreach ($meta as $line){{ $line }}<br>@endforeach</div>
    </div>
</div>
