{{--
    Checkout buttons at the foot of the Current sale card.

    pos.js hooks kept as they were: button.pos-finalize (payment dialog),
    button.pos-express-finalize[data-pay_method] (cash, card, credit_sale,
    suspend), #pos-draft, #pos-quotation, .js-pos-delete, input#is_credit_sale.
    pos.js disables every button inside div.pos-form-actions while a sale is
    being saved, so they all stay inside it. The permission and setting checks
    are the ones UltimatePOS used; a button switched off in POS settings is
    still rendered with .hide, as before, so keyboard shortcuts keep their target.
    Cancel moved to the Clear button in the card's header.
--}}
@php
    $kk_is_admin = auth()->user()->can('superadmin') || auth()->user()->can('admin');
    $kk_pay_allowed = !Gate::check('disable_pay_checkout') || $kk_is_admin;
    $kk_pay_shown = $kk_pay_allowed && $pos_settings['disable_pay_checkout'] == 0;
    $kk_cash_allowed = !Gate::check('disable_express_checkout') || $kk_is_admin;
    $kk_cash_shown = $kk_cash_allowed && $pos_settings['disable_express_checkout'] == 0 && array_key_exists('cash', $payment_types);
    // The big button: the payment dialog when it is on, otherwise express cash
    $kk_primary = $kk_pay_shown ? 'pay' : ($kk_cash_shown ? 'cash' : null);
@endphp
<div class="pos-form-actions kk-actions no-print">
    @if ($kk_primary === 'pay')
        <button type="button" class="pos-finalize kk-btn kk-btn--primary kk-btn-pay" data-kk-primary-pay
            title="@lang('lang_v1.tooltip_checkout_multi_pay')">
            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2.5" y="6" width="19" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 9.5v5"/><path d="M18 9.5v5"/></svg>
            <span data-kk-pay-label data-label-empty="@lang('lang_v1.pos_add_items_to_pay')" data-label="@lang('lang_v1.pos_pay')">@lang('lang_v1.pos_add_items_to_pay')</span>
        </button>
    @elseif ($kk_primary === 'cash')
        <button type="button" class="pos-express-finalize kk-btn kk-btn--primary kk-btn-pay" data-pay_method="cash" data-kk-primary-pay
            title="@lang('tooltip.express_checkout')">
            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2.5" y="6" width="19" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 9.5v5"/><path d="M18 9.5v5"/></svg>
            <span data-kk-pay-label data-label-empty="@lang('lang_v1.pos_add_items_to_pay')" data-label="@lang('lang_v1.express_checkout_cash')">@lang('lang_v1.pos_add_items_to_pay')</span>
        </button>
    @endif

    <div class="kk-actions-grid">
        {{-- Payment dialog, when it is not the big button --}}
        @if ($kk_pay_allowed && $kk_primary !== 'pay')
            <button type="button" class="pos-finalize kk-action hide" title="@lang('lang_v1.tooltip_checkout_multi_pay')">
                <i class="fas fa-money-check-alt" aria-hidden="true"></i> @lang('lang_v1.checkout_multi_pay')
            </button>
        @endif

        {{-- Express cash, when it is not the big button --}}
        @if ($kk_cash_allowed && $kk_primary !== 'cash')
            <button type="button" class="pos-express-finalize kk-action @if (!$kk_cash_shown) hide @endif"
                data-pay_method="cash" title="@lang('tooltip.express_checkout')">
                <i class="fas fa-money-bill-alt" aria-hidden="true"></i> @lang('lang_v1.express_checkout_cash')
            </button>
        @endif

        @if (!Gate::check('disable_card') || $kk_is_admin)
            <button type="button" class="pos-express-finalize kk-action @if (!array_key_exists('card', $payment_types)) hide @endif"
                data-pay_method="card" title="@lang('lang_v1.tooltip_express_checkout_card')">
                <i class="fas fa-credit-card" aria-hidden="true"></i> @lang('lang_v1.express_checkout_card')
            </button>
        @endif

        @if (!Gate::check('disable_credit_sale') || $kk_is_admin)
            @if (empty($pos_settings['disable_credit_sale_button']))
                <input type="hidden" name="is_credit_sale" value="0" id="is_credit_sale">
                <button type="button" class="pos-express-finalize kk-action" data-pay_method="credit_sale"
                    title="@lang('lang_v1.tooltip_credit_sale')" @if (!empty($only_payment)) disabled @endif>
                    <i class="fas fa-check" aria-hidden="true"></i> @lang('lang_v1.credit_sale')
                </button>
            @endif
        @endif

        @if (!Gate::check('disable_suspend_sale') || $kk_is_admin)
            @if (empty($pos_settings['disable_suspend']))
                <button type="button" class="pos-express-finalize kk-action" data-pay_method="suspend"
                    title="@lang('lang_v1.tooltip_suspend')" @if (!empty($only_payment)) disabled @endif>
                    <i class="fas fa-pause" aria-hidden="true"></i> @lang('lang_v1.suspend')
                </button>
            @endif
        @endif

        @if (!Gate::check('disable_quotation') || $kk_is_admin)
            <button type="button" class="kk-action" id="pos-quotation" @if (!empty($only_payment)) disabled @endif>
                <i class="fas fa-file-alt" aria-hidden="true"></i> @lang('lang_v1.quotation')
            </button>
        @endif

        @if (!Gate::check('disable_draft') || $kk_is_admin)
            <button type="button" class="kk-action @if ($pos_settings['disable_draft'] != 0) hide @endif" id="pos-draft"
                @if (!empty($only_payment)) disabled @endif>
                <i class="fas fa-edit" aria-hidden="true"></i> @lang('sale.draft')
            </button>
        @endif

        @if (!empty($edit))
            <button type="button" class="kk-action kk-action--danger hide js-pos-delete" id="pos-delete"
                @if (!empty($only_payment)) disabled @endif>
                <i class="fas fa-trash-alt" aria-hidden="true"></i> @lang('messages.delete')
            </button>
        @endif
    </div>
</div>
