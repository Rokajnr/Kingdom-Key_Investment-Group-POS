{{--
    Payment dialog from the Kingdom Key prototype: 1 method and customer,
    2 the payment (cash received, mobile money or card reference, or credit),
    3 sale complete.

    It holds no form fields of its own (nothing here has a name): on Complete
    sale, pos_layout_script fills UltimatePOS's first payment row in
    #modal_payment (method, amount, reference) or sets #is_credit_sale, then
    submits the POS form, so pos.js still validates, saves, prints and resets.
    Splitting a payment or other methods (cheque, bank transfer, advance) still
    use UltimatePOS's payment dialog through "Split the payment".

    Included outside the POS form by create.blade.php and edit.blade.php.
--}}
@php
    $kk_is_admin = auth()->user()->can('superadmin') || auth()->user()->can('admin');
    $kk_currency_symbol = session('currency')['symbol'] ?? '';

    $kk_methods = [];
    if (array_key_exists('cash', $payment_types)) {
        $kk_methods['cash'] = ['label' => __('lang_v1.pos_method_cash'), 'desc' => __('lang_v1.pos_method_cash_desc')];
    }

    // Mobile money: the custom payment methods the business has named (Airtel Money, TNM Mpamba...)
    $kk_providers = [];
    for ($i = 1; $i <= 7; $i++) {
        $key = 'custom_pay_' . $i;
        if (array_key_exists($key, $payment_types) && $payment_types[$key] !== __('lang_v1.custom_payment', ['number' => $i])) {
            $kk_providers[$key] = $payment_types[$key];
        }
    }
    if (!empty($kk_providers)) {
        $kk_methods['mobile'] = ['label' => __('lang_v1.pos_method_mobile'), 'desc' => implode(' · ', $kk_providers)];
    }

    if (array_key_exists('card', $payment_types) && (!Gate::check('disable_card') || $kk_is_admin)) {
        $kk_methods['card'] = ['label' => __('lang_v1.pos_method_card'), 'desc' => __('lang_v1.pos_method_card_desc')];
    }

    if ((!Gate::check('disable_credit_sale') || $kk_is_admin) && empty($pos_settings['disable_credit_sale_button']) && empty($only_payment)) {
        $kk_methods['credit'] = ['label' => __('lang_v1.pos_method_credit'), 'desc' => __('lang_v1.pos_method_credit_desc')];
    }

    // UltimatePOS's own payment dialog, for split payments and other methods
    $kk_split_allowed = !Gate::check('disable_pay_checkout') || $kk_is_admin;

    $kk_icons = [
        'cash' => '<rect x="2.5" y="6" width="19" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 9.5v5"/><path d="M18 9.5v5"/>',
        'mobile' => '<rect x="6.5" y="2.5" width="11" height="19" rx="2.5"/><path d="M11 18h2"/>',
        'card' => '<rect x="2.5" y="5" width="19" height="14" rx="2"/><path d="M2.5 10h19"/><path d="M6.5 15h4"/>',
        'credit' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7"/><path d="M18 14.2a6.5 6.5 0 0 1 3.5 5.8"/>',
    ];
@endphp
<div class="modal fade kk-pay-modal no-print" id="kk_pay_modal" tabindex="-1" role="dialog" aria-labelledby="kk_pay_title"
    data-currency="{{ $kk_currency_symbol }}">
    <div class="modal-dialog" role="document">
        <div class="modal-content kk-pay-dialog">
            <div class="kk-pay-head">
                <div class="kk-pay-head-top">
                    <button type="button" class="kk-icon-btn" data-kk-pay-back hidden aria-label="@lang('lang_v1.pos_back')">
                        <svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><path d="m11 18-6-6 6-6"/></svg>
                    </button>
                    <div class="kk-pay-titles">
                        <h2 id="kk_pay_title" data-kk-pay-title>@lang('lang_v1.pos_take_payment')</h2>
                        <p class="kk-pay-sub" data-kk-pay-sub>@lang('lang_v1.pos_step_method')</p>
                    </div>
                    <button type="button" class="kk-icon-btn kk-pay-close" data-dismiss="modal" aria-label="@lang('lang_v1.pos_close')">
                        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    </button>
                </div>
                <div class="kk-pay-progress" aria-hidden="true"><span></span><span></span><span></span></div>
            </div>

            <div class="kk-pay-body">
                {{-- Total, on steps 1 and 2 --}}
                <div class="kk-pay-amount" data-kk-pay-amount>
                    <span>@lang('lang_v1.pos_total_to_pay')</span>
                    <strong data-kk-pay-total>0</strong>
                    <small data-kk-pay-items data-template="@lang('lang_v1.pos_items_tax_included')"></small>
                </div>

                {{-- Step 1: method and customer --}}
                <div data-kk-step="1">
                    <div class="kk-pay-section">
                        <div class="kk-pay-section-head">
                            <h3>@lang('lang_v1.pos_customer')</h3>
                        </div>
                        <button type="button" class="kk-customer-choice" data-kk-customer-toggle aria-expanded="false" aria-controls="kk_pay_customer_picker">
                            <span class="kk-avatar" data-kk-cust-avatar aria-hidden="true"></span>
                            <span class="kk-copy">
                                <strong data-kk-cust-name></strong>
                                <span data-kk-cust-hint data-walk-in="@lang('lang_v1.pos_walk_in_sale')" data-account="@lang('lang_v1.pos_customer_account')"></span>
                            </span>
                            <span class="kk-change" data-kk-cust-action data-add="@lang('lang_v1.pos_add')" data-change="@lang('lang_v1.pos_change')"></span>
                            <svg aria-hidden="true" class="kk-chevron" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 6 6 6-6 6"/></svg>
                        </button>
                        <div class="kk-customer-picker" id="kk_pay_customer_picker" hidden>
                            <select id="kk_pay_customer" style="width: 100%;" aria-label="@lang('lang_v1.pos_find_customer')"></select>
                            @if (auth()->user()->can('customer.create'))
                                <button type="button" class="kk-link add_new_customer" data-name="">
                                    <svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
                                    @lang('lang_v1.pos_new_customer')
                                </button>
                            @endif
                        </div>
                    </div>

                    <div class="kk-pay-section">
                        <div class="kk-pay-section-head">
                            <h3>@lang('lang_v1.pos_payment_method')</h3>
                        </div>
                        <div class="kk-method-grid" role="radiogroup" aria-label="@lang('lang_v1.pos_payment_method')">
                            @foreach ($kk_methods as $kk_key => $kk_method)
                                <button type="button" class="kk-method-card" role="radio" aria-checked="false" data-kk-method="{{ $kk_key }}"
                                    data-note="@lang('lang_v1.pos_note_' . $kk_key)">
                                    <span class="kk-method-icon"><svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">{!! $kk_icons[$kk_key] !!}</svg></span>
                                    <span class="kk-method-copy"><strong>{{ $kk_method['label'] }}</strong><span>{{ $kk_method['desc'] }}</span></span>
                                    <span class="kk-method-check" aria-hidden="true"></span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <p class="kk-pay-note" data-kk-method-note></p>

                    @if ($kk_split_allowed)
                        <button type="button" class="kk-link kk-pay-split" data-kk-pay-split>@lang('lang_v1.pos_other_payment')</button>
                    @endif
                </div>

                {{-- Step 2: the payment --}}
                <div data-kk-step="2" hidden>
                    <div data-kk-tender="cash" hidden>
                        <div class="kk-pay-section kk-pay-section--first">
                            <div class="kk-pay-section-head">
                                <h3><label for="kk_cash_input">@lang('lang_v1.pos_cash_received')</label></h3>
                                <button type="button" class="kk-link" data-kk-cash-exact>@lang('lang_v1.pos_use_exact')</button>
                            </div>
                            <div class="kk-cash-box">
                                <span>{{ $kk_currency_symbol }}</span>
                                <input id="kk_cash_input" type="text" inputmode="decimal" autocomplete="off" placeholder="0">
                            </div>
                            <div class="kk-quick-cash" data-kk-quick-cash data-exact="@lang('lang_v1.pos_exact')"></div>
                            <div class="kk-change-box is-neutral" data-kk-change-box aria-live="polite"
                                data-due="@lang('lang_v1.pos_change_due')" data-short="@lang('lang_v1.pos_still_to_collect')" data-none="@lang('lang_v1.pos_amount_to_collect')">
                                <span data-kk-change-label>@lang('lang_v1.pos_amount_to_collect')</span>
                                <strong data-kk-change-value>0</strong>
                            </div>
                        </div>
                        <p class="kk-pay-note">@lang('lang_v1.pos_cash_receipt_note')</p>
                    </div>

                    <div data-kk-tender="mobile" hidden>
                        <div class="kk-pay-section kk-pay-section--first">
                            <div class="kk-pay-section-head"><h3>@lang('lang_v1.pos_provider')</h3></div>
                            <div class="kk-provider-grid" role="radiogroup" aria-label="@lang('lang_v1.pos_provider')">
                                @foreach ($kk_providers as $kk_key => $kk_label)
                                    <button type="button" class="kk-provider-card" role="radio" aria-checked="false" data-kk-provider="{{ $kk_key }}">
                                        <span class="kk-provider-dot kk-provider-dot--{{ $loop->index % 4 }}" aria-hidden="true"></span>
                                        <strong>{{ $kk_label }}</strong>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                        <div class="kk-pay-section">
                            <div class="kk-pay-section-head">
                                <h3><label for="kk_pay_phone">@lang('lang_v1.pos_customer_number')</label></h3>
                                <span class="kk-muted">@lang('lang_v1.pos_optional')</span>
                            </div>
                            <input class="kk-input" id="kk_pay_phone" type="tel" autocomplete="off" placeholder="+265 99 000 0000">
                        </div>
                        <div class="kk-pay-section">
                            <div class="kk-pay-section-head">
                                <h3><label for="kk_pay_ref_mobile">@lang('lang_v1.pos_payment_reference')</label></h3>
                                <span class="kk-muted">@lang('lang_v1.pos_optional')</span>
                            </div>
                            <input class="kk-input" id="kk_pay_ref_mobile" type="text" autocomplete="off" placeholder="e.g. MP241204.1042.A4521">
                        </div>
                        <p class="kk-pay-note">@lang('lang_v1.pos_note_mobile')</p>
                    </div>

                    <div data-kk-tender="card" hidden>
                        <div class="kk-pay-section kk-pay-section--first">
                            <div class="kk-pay-section-head"><h3>@lang('lang_v1.pos_card_terminal')</h3></div>
                            <p class="kk-pay-note kk-pay-note--flush">@lang('lang_v1.pos_card_terminal_note')</p>
                        </div>
                        <div class="kk-pay-section">
                            <div class="kk-pay-section-head">
                                <h3><label for="kk_pay_ref_card">@lang('lang_v1.pos_terminal_reference')</label></h3>
                                <span class="kk-muted">@lang('lang_v1.pos_optional')</span>
                            </div>
                            <input class="kk-input" id="kk_pay_ref_card" type="text" autocomplete="off" placeholder="e.g. TXN-884120">
                        </div>
                        <p class="kk-pay-note">@lang('lang_v1.pos_reference_note')</p>
                    </div>

                    <div data-kk-tender="credit" hidden>
                        <div class="kk-pay-section kk-pay-section--first">
                            <div class="kk-pay-section-head"><h3>@lang('lang_v1.pos_charge_to')</h3></div>
                            <div class="kk-customer-choice kk-customer-choice--static">
                                <span class="kk-avatar" data-kk-cust-avatar aria-hidden="true"></span>
                                <span class="kk-copy">
                                    <strong data-kk-cust-name></strong>
                                    <span data-kk-cust-hint data-walk-in="@lang('lang_v1.pos_walk_in_sale')" data-account="@lang('lang_v1.pos_customer_account')"></span>
                                </span>
                            </div>
                            <p class="kk-notice kk-notice--warn" data-kk-credit-warning hidden>@lang('lang_v1.pos_credit_needs_customer')</p>
                        </div>
                        <p class="kk-pay-note">@lang('lang_v1.pos_note_credit')</p>
                    </div>

                    <p class="kk-notice kk-notice--danger" role="alert" data-kk-pay-error hidden></p>
                </div>

                {{-- Step 3: sale complete --}}
                <div data-kk-step="3" hidden>
                    <div class="kk-receipt-success">
                        <span class="kk-success-orb" aria-hidden="true">
                            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
                        </span>
                        <h3 data-kk-done-title data-paid="@lang('lang_v1.pos_payment_received')" data-credit="@lang('lang_v1.pos_sale_on_account')">@lang('lang_v1.pos_payment_received')</h3>
                        <p data-kk-done-meta></p>
                        <div class="kk-receipt-amount" data-kk-done-amount></div>
                        <div class="kk-receipt-chips" data-kk-done-chips
                            data-paid="@lang('lang_v1.pos_paid')" data-credit="@lang('lang_v1.pos_on_account')" data-change="@lang('lang_v1.pos_change_given')"></div>
                        <div class="kk-receipt-actions">
                            <button type="button" class="kk-btn kk-btn--secondary kk-btn--sm" data-kk-print hidden>
                                <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V3h12v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M6 14h12v7H6z"/></svg>
                                @lang('lang_v1.pos_print_receipt')
                            </button>
                        </div>
                    </div>
                    <div class="kk-receipt-preview" data-kk-receipt-preview hidden></div>
                </div>
            </div>

            <div class="kk-pay-foot">
                {{-- Step 1 --}}
                <button type="button" class="kk-btn kk-btn--secondary kk-pay-foot-side" data-kk-foot="1" data-dismiss="modal">@lang('lang_v1.pos_cancel')</button>
                <button type="button" class="kk-btn kk-btn--primary" data-kk-foot="1" data-kk-pay-next disabled>
                    @lang('lang_v1.pos_continue')
                    <svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                </button>
                {{-- Step 2 --}}
                <button type="button" class="kk-btn kk-btn--secondary kk-pay-foot-side" data-kk-foot="2" data-kk-pay-back hidden>
                    <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><path d="m11 18-6-6 6-6"/></svg>
                    @lang('lang_v1.pos_back')
                </button>
                <button type="button" class="kk-btn kk-btn--primary" data-kk-foot="2" data-kk-pay-complete hidden
                    data-label="@lang('lang_v1.pos_complete_sale')" data-busy="@lang('lang_v1.pos_recording_sale')">
                    <svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
                    <span data-kk-complete-label>@lang('lang_v1.pos_complete_sale')</span>
                </button>
                {{-- Step 3 --}}
                <button type="button" class="kk-btn kk-btn--secondary kk-pay-foot-side" data-kk-foot="3" data-dismiss="modal" hidden>@lang('lang_v1.pos_close')</button>
                <button type="button" class="kk-btn kk-btn--primary" data-kk-foot="3" data-kk-new-sale hidden>
                    <svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
                    @lang('lang_v1.pos_new_sale')
                </button>
            </div>
        </div>
    </div>
</div>
<div hidden id="kk_pay_strings"
    data-check-details="@lang('lang_v1.pos_check_sale_details')"
    data-not-saved="@lang('lang_v1.pos_sale_not_saved')"
    data-cash-title="@lang('lang_v1.pos_cash_payment')"
    data-mobile-title="@lang('lang_v1.pos_method_mobile')"
    data-card-title="@lang('lang_v1.pos_card_payment')"
    data-credit-title="@lang('lang_v1.pos_method_credit')"
    data-take-title="@lang('lang_v1.pos_take_payment')"
    data-done-title="@lang('lang_v1.pos_sale_complete')"
    data-step1="@lang('lang_v1.pos_step_method')"
    data-step2="@lang('lang_v1.pos_step_confirm')"
    data-step2-credit="@lang('lang_v1.pos_step_account')"
    data-step3="@lang('lang_v1.pos_step_receipt')"
    data-phone-note="@lang('lang_v1.pos_receipt_reference_note', ['number' => ':number'])"
    data-find-customer="@lang('lang_v1.pos_find_customer')"
    data-walk-in-hint="@lang('lang_v1.pos_walk_in_hint')"
    data-add="@lang('lang_v1.pos_add')"
    data-change="@lang('lang_v1.pos_change')"></div>
