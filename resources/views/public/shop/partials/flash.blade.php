@if (session('shop_error'))
    <p class="gp-shop-flash is-error" role="alert">{{ session('shop_error') }}</p>
@elseif (session('shop_status'))
    <p class="gp-shop-flash" role="status">{{ session('shop_status') }}</p>
@endif
