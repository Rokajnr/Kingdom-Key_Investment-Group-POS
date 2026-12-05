{{--
    Phones and tablets: the product grid fills the screen and this bar opens the
    cart as a sheet. pos_layout_script turns it on below 1024px when the product
    grid is on the page; on larger screens it stays hidden.
--}}
<div class="kk-sheet-backdrop" data-kk-cart-close hidden></div>
<button type="button" class="kk-cart-bar no-print" id="kk_cart_bar"
    aria-controls="kk_cart_panel" aria-expanded="false"
    data-label-empty="@lang('lang_v1.pos_cart_empty_bar')"
    data-label-one="@lang('lang_v1.pos_cart_item_one')"
    data-label-many="@lang('lang_v1.pos_cart_item_many')">
    <span class="kk-cart-bar-icon" aria-hidden="true">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2.5 3.5h2.6l2.4 11.2a1.5 1.5 0 0 0 1.5 1.2h8.6a1.5 1.5 0 0 0 1.5-1.1l1.6-6.8H6.1"/></svg>
        <span class="kk-cart-bar-badge" data-kk-cart-badge>0</span>
    </span>
    <span class="kk-cart-bar-text">
        <span class="kk-cart-bar-count" data-kk-cart-label>@lang('lang_v1.pos_cart_empty_bar')</span>
        <span class="kk-cart-bar-total" data-kk-cart-total></span>
    </span>
    <span class="kk-cart-bar-cta">
        @lang('lang_v1.pos_view_cart')
        <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m9 6 6 6-6 6"/></svg>
    </span>
</button>
