{{--
    Phones and tablets: pay bar under the product grid, as in the prototype. The
    summary opens the Current sale card as a sheet; Pay presses the card's main
    pay button. pos_layout_script shows it below 1024px when the product grid is
    on the page.
--}}
<div class="kk-sheet-backdrop" data-kk-cart-close hidden></div>
<div class="kk-paybar no-print" id="kk_cart_bar"
    data-label-empty="@lang('lang_v1.pos_no_items_yet')"
    data-label-one="@lang('lang_v1.pos_cart_item_one')"
    data-label-many="@lang('lang_v1.pos_cart_item_many')"
    data-label-review="@lang('lang_v1.pos_review_sale')">
    <button type="button" class="kk-paybar-summary" data-kk-cart-open aria-controls="kk_cart_panel" aria-expanded="false">
        <span data-kk-bar-label>@lang('lang_v1.pos_no_items_yet')</span>
        <strong data-kk-bar-total></strong>
    </button>
    <button type="button" class="kk-btn kk-btn--primary kk-paybar-pay" data-kk-bar-pay>
        @lang('lang_v1.pos_pay')
        <svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
    </button>
</div>
