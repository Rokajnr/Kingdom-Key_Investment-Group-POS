{{--
    Header of the Current sale card. The trash button is UltimatePOS's Cancel
    (button.js-pos-cancel asks before clearing the sale); on edit it is not shown,
    as before. The close button is used when the card opens as a sheet.
--}}
<div class="kk-cart-head">
    <span class="kk-sheet-grip" aria-hidden="true"></span>
    <div class="kk-cart-title">
        <h3 id="kk_cart_title">@lang('lang_v1.pos_current_sale')</h3>
        <p data-kk-cart-count data-label-empty="@lang('lang_v1.pos_no_items_yet')">@lang('lang_v1.pos_no_items_yet')</p>
    </div>
    <div class="kk-cart-head-actions">
        @if (empty($edit))
            <button type="button" class="kk-icon-btn js-pos-cancel" title="@lang('lang_v1.pos_clear_sale')" aria-label="@lang('lang_v1.pos_clear_sale')">
                <svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2l1-12"/><path d="M9 7V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v3"/></svg>
            </button>
        @endif
        <button type="button" class="kk-icon-btn kk-cart-close" data-kk-cart-close aria-label="@lang('lang_v1.pos_close_cart')">
            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
        </button>
    </div>
</div>
