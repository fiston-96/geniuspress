@include('admin.shop.partials.tabs', ['tabs' => [
    ['admin.shop.sales.index', __('Ventes'), 'shop.sales'],
    ['admin.shop.customers.index', __('Clients'), 'shop.sales'],
    ['admin.shop.registers.sessions', __('Sessions de caisse'), 'shop.sales'],
]])
