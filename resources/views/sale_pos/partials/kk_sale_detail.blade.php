{{--
    One sale's breakdown, opened from POS > Recent transactions (as the
    prototype's order detail): customer and total, payment facts, each line,
    totals and payments, then Print / Edit. Loaded into #kk_sale_detail_modal by
    recent_transactions_modal. Data: SellPosController@getRecentTransactionDetail.
--}}
@php
    $kk_lines = $sale->sell_lines;
    $kk_count = $kk_lines->count();
    $kk_due = max(0, (float) $sale->final_total - (float) $total_paid);
    $kk_status_label = $sale->status == 'draft'
        ? ($sale->sub_status == 'quotation' ? __('lang_v1.quotation') : __('sale.draft'))
        : null;
    $kk_payment_label = !empty($sale->payment_status) ? __('lang_v1.' . $sale->payment_status) : null;
@endphp
<div class="modal-dialog kk-sale-detail" role="document">
    <div class="modal-content">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="@lang('messages.close')"><span aria-hidden="true">&times;</span></button>
            <h4 class="modal-title" id="kk_sale_detail_title">@lang('lang_v1.kk_sale_title', ['invoice' => $sale->invoice_no])</h4>
            <p class="modal-sub">{{ @format_datetime($sale->transaction_date) }} · {{ $sale->contact?->name }}</p>
        </div>

        <div class="modal-body">
            <div class="kk-sd">
                <div class="kk-sd-head">
                    <div class="kk-sd-who">
                        <strong>{{ $sale->contact?->name }}</strong>
                        <span>
                            {{ trans_choice('lang_v1.kk_sale_items', $kk_count, ['count' => $kk_count]) }}
                            @if ($kk_payment_label) · {{ $kk_payment_label }}@endif
                            @if ($kk_status_label) · {{ $kk_status_label }}@endif
                        </span>
                    </div>
                    <span class="kk-sd-total display_currency" data-currency_symbol="true">{{ $sale->final_total }}</span>
                </div>

                <div class="kk-sd-meta">
                    @if ($kk_payment_label)
                        <div><span>@lang('sale.payment_status')</span><strong>{{ $kk_payment_label }}</strong></div>
                    @endif
                    <div><span>@lang('sale.total_paid')</span><strong class="display_currency" data-currency_symbol="true">{{ $total_paid }}</strong></div>
                    @if ($kk_due > 0)
                        <div class="is-due"><span>@lang('lang_v1.balance_due')</span><strong class="display_currency" data-currency_symbol="true">{{ $kk_due }}</strong></div>
                    @endif
                    @if ($sale->sales_person)
                        <div><span>@lang('lang_v1.kk_sale_served_by')</span><strong>{{ $sale->sales_person->user_full_name }}</strong></div>
                    @endif
                </div>

                <div class="kk-sd-items" role="list">
                    @foreach ($kk_lines as $line)
                        @php
                            $kk_name = $line->product?->name ?? '';
                            if ($line->product && $line->product->type == 'variable' && $line->variations) {
                                $kk_name .= ' - ' . ($line->variations->product_variation->name ?? '') . ' ' . $line->variations->name;
                            }
                            $kk_unit = $line->sub_unit->short_name ?? ($line->product->unit->short_name ?? '');
                            $kk_line_total = (float) $line->quantity * (float) $line->unit_price_inc_tax;
                        @endphp
                        <div class="kk-sd-item" role="listitem">
                            <div class="kk-sd-item-copy">
                                <strong>{{ trim($kk_name) }}</strong>
                                <span>{{ @num_format($line->quantity) }} {{ $kk_unit }} × <span class="display_currency" data-currency_symbol="true">{{ $line->unit_price_inc_tax }}</span></span>
                            </div>
                            <span class="kk-sd-money display_currency" data-currency_symbol="true">{{ $kk_line_total }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="kk-sd-sums">
                    <div><span>@lang('sale.subtotal')</span><span class="display_currency" data-currency_symbol="true">{{ $sale->total_before_tax }}</span></div>
                    @if ($discount > 0)
                        <div><span>@lang('sale.discount')@if ($sale->discount_type == 'percentage') ({{ @num_format($sale->discount_amount) }}%)@endif</span><span>- <span class="display_currency" data-currency_symbol="true">{{ $discount }}</span></span></div>
                    @endif
                    @if ((float) $sale->tax_amount > 0)
                        <div><span>@lang('sale.order_tax')</span><span class="display_currency" data-currency_symbol="true">{{ $sale->tax_amount }}</span></div>
                    @endif
                    @if ((float) $sale->shipping_charges > 0)
                        <div><span>@lang('sale.shipping_charges')</span><span class="display_currency" data-currency_symbol="true">{{ $sale->shipping_charges }}</span></div>
                    @endif
                </div>
                <div class="kk-sd-grand"><span>@lang('sale.total')</span><span class="display_currency" data-currency_symbol="true">{{ $sale->final_total }}</span></div>

                @if ($sale->payment_lines->count())
                    <div class="kk-sd-payments">
                        <h5>@lang('lang_v1.kk_sale_payments')</h5>
                        @foreach ($sale->payment_lines as $payment)
                            <div class="kk-sd-pay">
                                <span>
                                    {{ $payment_types[$payment->method] ?? __('lang_v1.other') }}@if ($payment->is_return) ({{ __('lang_v1.change_return') }})@endif
                                    <small>{{ @format_datetime($payment->paid_on) }}</small>
                                </span>
                                <span>@if ($payment->is_return)- @endif<span class="display_currency" data-currency_symbol="true">{{ $payment->amount }}</span></span>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if ($kk_due > 0)
                    <p class="kk-sd-notice">@lang('lang_v1.kk_sale_due_notice', ['name' => $sale->contact?->name])</p>
                @endif
            </div>
        </div>

        <div class="modal-footer">
            <button type="button" class="tw-dw-btn tw-dw-btn-neutral" data-dismiss="modal">@lang('messages.close')</button>
            @if ($can_edit)
                <a href="{{ action([\App\Http\Controllers\SellPosController::class, 'edit'], [$sale->id]) }}" class="tw-dw-btn tw-dw-btn-neutral">@lang('messages.edit')</a>
            @endif
            <a href="{{ action([\App\Http\Controllers\SellPosController::class, 'printInvoice'], [$sale->id]) }}" class="print-invoice-link tw-dw-btn tw-dw-btn-primary tw-text-white">@lang('messages.print')</a>
        </div>
    </div>
</div>
