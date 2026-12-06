{{--
    Phones and tablets: pay bar under the product grid, as in the prototype. The
    summary opens the Current sale card as a sheet; Pay presses the card's main
    pay button. pos_layout_script shows it below 1024px when the product grid is
    on the page.
--}}
<div class="kk-sheet-backdrop" data-kk-cart-close hidden></div>
{{-- "Ndola Lime added to the sale." after each add, as in the prototype; filled by pos_layout_script --}}
<div class="kk-toast no-print" id="kk_toast" role="status" aria-live="polite"
    data-label-added="@lang('lang_v1.pos_toast_added')"
    data-label-more="@lang('lang_v1.pos_toast_added_more')">
    <svg class="kk-toast-icon" aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
    <span class="kk-toast-text" data-kk-toast-text></span>
</div>
<div class="kk-paybar no-print" id="kk_cart_bar"
    data-label-empty="@lang('lang_v1.pos_no_items_yet')"
    data-label-one="@lang('lang_v1.pos_cart_item_one')"
    data-label-many="@lang('lang_v1.pos_cart_item_many')"
    data-label-review="@lang('lang_v1.pos_review_sale')">
    <button type="button" class="kk-paybar-summary" data-kk-cart-open aria-controls="kk_cart_panel" aria-expanded="false">
        {{-- Cart tile with the number of lines, as in the design --}}
        <span class="kk-paybar-icon" aria-hidden="true">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 4h2.2l2.1 10.2a1.6 1.6 0 0 0 1.6 1.3h8.4a1.6 1.6 0 0 0 1.6-1.2L20.5 8H6.1"/><circle cx="9.5" cy="19.5" r="1.4"/><circle cx="17" cy="19.5" r="1.4"/></svg>
            <span class="kk-paybar-count" data-kk-bar-count hidden></span>
        </span>
        <span class="kk-paybar-text">
            <span data-kk-bar-label>@lang('lang_v1.pos_no_items_yet')</span>
            <strong data-kk-bar-total></strong>
        </span>
    </button>
    <button type="button" class="kk-btn kk-btn--primary kk-paybar-pay" data-kk-bar-pay>
        @lang('lang_v1.pos_pay')
        <svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
    </button>
</div>
