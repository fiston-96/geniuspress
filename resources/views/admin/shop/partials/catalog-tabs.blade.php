@include('admin.shop.partials.tabs', ['tabs' => [
    ['admin.shop.products.index', __('Produits'), 'shop.catalog'],
    ['admin.shop.categories.index', __('Catégories et unités'), 'shop.catalog'],
    \App\Commerce\Commerce::feature('price_lists') ? ['admin.shop.price-lists.index', __('Tarifs'), 'shop.manage'] : null,
    ['admin.shop.labels.index', __('Étiquettes'), 'shop.catalog'],
    ['admin.shop.products.import', __('Import et export'), 'shop.catalog'],
]])
