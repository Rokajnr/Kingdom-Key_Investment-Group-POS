{{--
    "Choose customer", as in the Kingdom Key prototype. Opened from the customer
    card in the Current sale and from the payment dialog (kk_pay_script).

    Picking someone sets UltimatePOS's #customer_id the way its own search does
    (option, change, select2:select), so pos.js still updates pay terms, price
    group, advance balance and dues. New customer and Receive payment press
    UltimatePOS's own buttons, which stay in the cart markup, out of sight.
--}}
<div class="modal fade kk-pay-modal kk-cust-modal no-print" id="kk_customer_modal" tabindex="-1" role="dialog" aria-labelledby="kk_cust_title">
    <div class="modal-dialog" role="document">
        <div class="modal-content kk-pay-dialog">
            <div class="kk-pay-head kk-cust-head">
                <div class="kk-pay-head-top">
                    <div class="kk-pay-titles">
                        <h2 id="kk_cust_title">@lang('lang_v1.pos_choose_customer')</h2>
                        <p class="kk-pay-sub">@lang('lang_v1.pos_choose_customer_hint')</p>
                    </div>
                    <button type="button" class="kk-icon-btn kk-pay-close" data-dismiss="modal" aria-label="@lang('lang_v1.pos_close')">
                        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    </button>
                </div>
                <label class="kk-cust-search" for="kk_cust_search">
                    <svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    <input id="kk_cust_search" type="search" autocomplete="off" placeholder="@lang('lang_v1.pos_find_customer')"
                        aria-controls="kk_cust_list" aria-label="@lang('lang_v1.pos_find_customer')">
                </label>
            </div>

            <div class="kk-pay-body kk-cust-body">
                <div class="kk-cust-list" id="kk_cust_list" role="listbox" aria-labelledby="kk_cust_title"></div>
                <p class="kk-cust-status" data-kk-cust-status aria-live="polite"
                    data-searching="@lang('lang_v1.pos_searching')"
                    data-none="@lang('lang_v1.pos_no_customers_found')"
                    data-hint="@lang('lang_v1.pos_type_to_search')"></p>
            </div>

            <div class="kk-pay-foot kk-cust-foot">
                @can('customer.create')
                    <button type="button" class="kk-btn kk-btn--secondary" data-kk-cust-new>
                        <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
                        @lang('lang_v1.pos_new_customer')
                    </button>
                @endcan
                @can('sell.payments')
                    <button type="button" class="kk-btn kk-btn--secondary" data-kk-cust-receive hidden>
                        <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 15.5h3l3.5 2.5h6.5a1.5 1.5 0 0 0 0-3H12"/><path d="M5.5 15.5 9 12h4.5a1.5 1.5 0 0 1 0 3"/><circle cx="16.5" cy="6.5" r="3.5"/></svg>
                        @lang('lang_v1.receive_payment')
                    </button>
                @endcan
            </div>
        </div>
    </div>
</div>
