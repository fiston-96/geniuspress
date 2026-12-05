@include('admin.shop.partials.tabs', ['tabs' => [
    ['admin.shop.stock.index', __('État du stock'), 'shop.stock'],
    ['admin.shop.stock.movements', __('Mouvements'), 'shop.stock'],
    ['admin.shop.transfers.index', __('Transferts'), 'shop.stock'],
    ['admin.shop.counts.index', __('Inventaires'), 'shop.stock'],
]])
