{{-- Recherche du site : pages trouvées (App\Site\PageSearch), avant les articles. --}}
@if ($site->pageResults?->isNotEmpty())
    <section class="gp-search-pages" aria-label="{{ __('Pages', [], $site->locale) }}">
        <h2 class="gp-search-pages__title">{{ __('Pages', [], $site->locale) }}</h2>
        <ul class="gp-search-pages__list">
            @foreach ($site->pageResults as $result)
                <li class="gp-search-pages__item">
                    <a href="{{ $result['page']->url() }}" class="gp-search-pages__link">{{ $result['page']->title }}</a>
                    @if ($result['excerpt'] !== '')<p class="gp-search-pages__excerpt">{{ $result['excerpt'] }}</p>@endif
                </li>
            @endforeach
        </ul>
    </section>
@endif
