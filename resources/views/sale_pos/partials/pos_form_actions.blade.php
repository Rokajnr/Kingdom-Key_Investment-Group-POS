{{--
    Checkout buttons at the foot of the Current sale card, as in the prototype:
    one Pay button, which opens the Kingdom Key payment dialog (kk_pay_dialog),
    and a "more" menu beside it for the other ways to end a sale.

    pos.js hooks kept as they were: button.pos-finalize (UltimatePOS's payment
    dialog, offered as "Split the payment"), button.pos-express-finalize
    [data-pay_method="suspend"], #pos-draft, #pos-quotation, .js-pos-delete and
    input#is_credit_sale (set by the payment dialog for a credit sale). pos.js
    disables every button inside div.pos-form-actions while a sale is being
    saved, so they all stay inside it. The permission and setting checks are the
    ones UltimatePOS used. Cancel is the Clear button in the card's header.
--}}
@php
    $kk_is_admin = auth()->user()->can('superadmin') || auth()->user()->can('admin');
    $kk_split_allowed = !Gate::check('disable_pay_checkout') || $kk_is_admin;
    $kk_credit_allowed = (!Gate::check('disable_credit_sale') || $kk_is_admin) && empty($pos_settings['disable_credit_sale_button']);
    $kk_suspend_shown = (!Gate::check('disable_suspend_sale') || $kk_is_admin) && empty($pos_settings['disable_suspend']);
    $kk_quotation_shown = !Gate::check('disable_quotation') || $kk_is_admin;
    $kk_draft_allowed = !Gate::check('disable_draft') || $kk_is_admin;
    $kk_more_any = $kk_split_allowed || $kk_suspend_shown || $kk_quotation_shown || $kk_draft_allowed || !empty($edit);
    $kk_only_payment = !empty($only_payment);
@endphp
<div class="pos-form-actions kk-actions no-print">
    @if ($kk_credit_allowed)
        <input type="hidden" name="is_credit_sale" value="0" id="is_credit_sale">
    @endif

    <div class="kk-pay-row">
        @if ($kk_more_any)
            <div class="kk-more" data-kk-more>
                <button type="button" class="kk-icon-btn kk-more-toggle" data-kk-more-toggle aria-haspopup="true" aria-expanded="false"
                    aria-controls="kk_more_menu" title="@lang('lang_v1.pos_more_actions')" aria-label="@lang('lang_v1.pos_more_actions')">
                    <svg aria-hidden="true" width="22" height="22" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11.425" cy="13.057" r="5.925"/><circle cx="11.425" cy="25.753" r="2.902"/><circle cx="11.425" cy="37.966" r="2.902"/><path d="M18.922 37.966H42.5M18.922 25.753H42.5M21.803 13.057H42.5m-33.906.234l1.732 1.731l3.929-3.93"/></svg>
                </button>
                <div class="kk-more-menu" id="kk_more_menu" hidden>
                    @if ($kk_suspend_shown)
                        <button type="button" class="pos-express-finalize kk-menu-item" data-pay_method="suspend"
                            title="@lang('lang_v1.tooltip_suspend')" @if ($kk_only_payment) disabled @endif>
                            <i class="fas fa-pause" aria-hidden="true"></i> @lang('lang_v1.suspend')
                        </button>
                    @endif

                    @if ($kk_quotation_shown)
                        <button type="button" class="kk-menu-item" id="pos-quotation" @if ($kk_only_payment) disabled @endif>
                            <i class="fas fa-file-alt" aria-hidden="true"></i> @lang('lang_v1.quotation')
                        </button>
                    @endif

                    @if ($kk_draft_allowed)
                        <button type="button" class="kk-menu-item @if ($pos_settings['disable_draft'] != 0) hide @endif" id="pos-draft"
                            @if ($kk_only_payment) disabled @endif>
                            <i class="fas fa-edit" aria-hidden="true"></i> @lang('sale.draft')
                        </button>
                    @endif

                    @if ($kk_split_allowed)
                        <button type="button" class="pos-finalize kk-menu-item" title="@lang('lang_v1.tooltip_checkout_multi_pay')">
                            <i class="fas fa-money-check-alt" aria-hidden="true"></i> @lang('lang_v1.pos_other_payment')
                        </button>
                    @endif

                    @if (!empty($edit))
                        <button type="button" class="kk-menu-item kk-menu-item--danger hide js-pos-delete" id="pos-delete"
                            @if ($kk_only_payment) disabled @endif>
                            <i class="fas fa-trash-alt" aria-hidden="true"></i> @lang('messages.delete')
                        </button>
                    @endif
                </div>
            </div>
        @endif

        <button type="button" class="kk-btn kk-btn--primary kk-btn-pay" data-kk-primary-pay data-kk-pay-open>
            {{-- "Pay" on the left, the amount large on the right; pos_layout_script fills both --}}
            <span class="kk-btn-pay-word" data-kk-pay-label data-label-empty="@lang('lang_v1.pos_add_items_to_pay')" data-label="@lang('lang_v1.pos_pay')">@lang('lang_v1.pos_add_items_to_pay')</span>
            <span class="kk-btn-pay-amount" data-kk-btn-amount></span>
            <svg class="kk-btn-pay-arrow" aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
        </button>
    </div>
</div>
