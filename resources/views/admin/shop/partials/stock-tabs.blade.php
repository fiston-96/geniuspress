@include('admin.shop.partials.tabs', ['tabs' => [
    ['admin.shop.stock.index', __('État du stock'), 'shop.stock'],
    ['admin.shop.stock.movements', __('Mouvements'), 'shop.stock'],
    \App\Commerce\Commerce::feature('lots') ? ['admin.shop.lots.index', __('Lots et péremption'), 'shop.stock'] : null,
    \App\Commerce\Commerce::feature('serials') ? ['admin.shop.serials.index', __('Numéros de série'), 'shop'] : null,
    ['admin.shop.transfers.index', __('Transferts'), 'shop.stock'],
    ['admin.shop.counts.index', __('Inventaires'), 'shop.stock'],
]])
