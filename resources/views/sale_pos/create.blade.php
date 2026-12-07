@extends('layouts.app')

@section('title', __('sale.pos_sale'))

@section('content')
    <section class="content no-print">
        <input type="hidden" id="amount_rounding_method" value="{{ $pos_settings['amount_rounding_method'] ?? '' }}">
        @if (!empty($pos_settings['allow_overselling']))
            <input type="hidden" id="is_overselling_allowed">
        @endif
        @if (session('business.enable_rp') == 1)
            <input type="hidden" id="reward_point_enabled">
        @endif
        @php
            $is_discount_enabled = $pos_settings['disable_discount'] != 1 ? true : false;
            $is_rp_enabled = session('business.enable_rp') == 1 ? true : false;
        @endphp
        {!! Form::open([
            'url' => action([\App\Http\Controllers\SellPosController::class, 'store']),
            'method' => 'post',
            'id' => 'add_pos_sell_form',
        ]) !!}
        {{--
            Kingdom Key layout: products on the left, the Current sale card on the
            right; on phones and tablets the card opens as a sheet from the pay bar.
            Every field, id and class pos.js uses is unchanged, so UltimatePOS still
            does pricing, stock, payments, the register and printing.
        --}}
        <div class="kk-pos @if (!empty($pos_settings['hide_product_suggestion'])) kk-pos--no-grid @endif">
            <div class="kk-catalog" id="kk_catalog">
                @include('sale_pos.partials.kk_catalog')
            </div>

            <aside class="kk-cart" id="kk_cart_panel" aria-labelledby="kk_cart_title">
                @include('sale_pos.partials.kk_cart_head')
                <div class="kk-cart-body">
                    {!! Form::hidden('location_id', $default_location->id ?? null, [
                        'id' => 'location_id',
                        'data-receipt_printer_type' => !empty($default_location->receipt_printer_type)
                            ? $default_location->receipt_printer_type
                            : 'browser',
                        'data-default_payment_accounts' => $default_location->default_payment_accounts ?? '',
                    ]) !!}
                    <!-- sub_type -->
                    {!! Form::hidden('sub_type', isset($sub_type) ? $sub_type : null) !!}
                    <input type="hidden" id="item_addition_method"
                        value="{{ $business_details->item_addition_method }}">
                    @include('sale_pos.partials.pos_form')
                </div>
                <div class="kk-cart-foot">
                    @include('sale_pos.partials.pos_form_totals')
                    @include('sale_pos.partials.pos_form_actions')
                </div>
            </aside>
        </div>

        @include('sale_pos.partials.payment_modal')

        @if (empty($pos_settings['disable_suspend']))
            @include('sale_pos.partials.suspend_note_modal')
        @endif

        @if (empty($pos_settings['disable_recurring_invoice']))
            @include('sale_pos.partials.recurring_invoice_modal')
        @endif

        @include('sale_pos.partials.kk_pos_modals')
        @include('sale_pos.partials.kk_cart_bar')
        {!! Form::close() !!}
        @include('sale_pos.partials.kk_pay_dialog')
        @include('sale_pos.partials.kk_customer_dialog')
        @include('sale_pos.partials.kk_approval')
    </section>

    <!-- This will be printed -->
    <section class="invoice print_section" id="receipt_section">
    </section>
    <div class="modal fade contact_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
        @include('contact.create', ['quick_add' => true])
    </div>
    <!-- /.content -->
    <div class="modal fade register_details_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
    </div>
    <div class="modal fade close_register_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
    </div>
    <!-- quick product modal -->
    <div class="modal fade quick_add_product_modal" tabindex="-1" role="dialog" aria-labelledby="modalTitle"></div>

    <div class="modal fade" id="expense_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
    </div>
    <div class="modal fade" id="pos_pay_contact_due_modal" tabindex="-1" role="dialog">
    </div>

    @include('sale_pos.partials.configure_search_modal')

    @include('sale_pos.partials.recent_transactions_modal')

    @include('sale_pos.partials.weighing_scale_modal')

@stop
@section('css')
    <!-- include module css -->
    @if (!empty($pos_module_data))
        @foreach ($pos_module_data as $key => $value)
            @if (!empty($value['module_css_path']))
                @includeIf($value['module_css_path'])
            @endif
        @endforeach
    @endif
@stop
@section('javascript')
    <script src="{{ asset('js/pos.js?v=' . $asset_v) }}"></script>
    <script src="{{ asset('js/printer.js?v=' . $asset_v) }}"></script>
    <script src="{{ asset('js/product.js?v=' . $asset_v) }}"></script>
    <script src="{{ asset('js/opening_stock.js?v=' . $asset_v) }}"></script>
    @include('sale_pos.partials.keyboard_shortcuts')

    <!-- Call restaurant module if defined -->
    @if (in_array('tables', $enabled_modules) ||
            in_array('modifiers', $enabled_modules) ||
            in_array('service_staff', $enabled_modules))
        <script src="{{ asset('js/restaurant.js?v=' . $asset_v) }}"></script>
    @endif
    <!-- include module js -->
    @if (!empty($pos_module_data))
        @foreach ($pos_module_data as $key => $value)
            @if (!empty($value['module_js_path']))
                @includeIf($value['module_js_path'], ['view_data' => $value['view_data']])
            @endif
        @endforeach
    @endif
    @include('sale_pos.partials.pos_layout_script', ['form_id' => 'add_pos_sell_form'])
    @include('sale_pos.partials.kk_approval', ['part' => 'script'])
@endsection
