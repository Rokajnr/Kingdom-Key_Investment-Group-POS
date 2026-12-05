{{-- Cart sheet header: shown only on phones and tablets, where the cart opens as a sheet --}}
<div class="kk-sheet-head">
    <span class="kk-sheet-grip" aria-hidden="true"></span>
    <h2 class="kk-sheet-title" id="kk_cart_sheet_title">
        @lang('lang_v1.pos_cart')
        <span class="kk-sheet-count" data-kk-cart-count></span>
    </h2>
    <button type="button" class="kk-sheet-close" data-kk-cart-close aria-label="@lang('lang_v1.pos_close_cart')">
        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
    </button>
</div>
