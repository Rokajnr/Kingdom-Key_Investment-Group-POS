@extends('layouts.app')
@section('title', __('home.home'))

@php
    // Dashboard (Sprint 3). Spec: docs/design/dashboard.md, styles: "Dashboard (Sprint 3)" in kk-admin.css.
    // Without dashboard.data the controller passes no data, so every block below checks $kk_data first.
    $kk_user = auth()->user();
    $kk_data = $kk_user->can('dashboard.data');
    $kk_locations = $kk_data && !empty($all_locations) ? $all_locations : [];
    $kk_multi_location = count($kk_locations) > 1;
    $kk_settings = !empty($common_settings) ? $common_settings : [];

    $kk_can_sales = $kk_user->can('sell.view') || $kk_user->can('direct_sell.view');
    $kk_show_chart = $kk_data && $kk_can_sales && !empty($kk_locations);
    $kk_show = [
        'sales_due' => $kk_data && $kk_can_sales,
        'stock' => $kk_data && $kk_user->can('stock_report.view'),
        'purchase_due' => $kk_data && $kk_user->can('purchase.view'),
        'expiry' => $kk_data && $kk_user->can('stock_report.view') && session('business.enable_product_expiry') == 1,
        'sales_orders' => $kk_data && ($kk_user->can('so.view_all') || $kk_user->can('so.view_own')),
        'shipments' => $kk_data && ($kk_user->can('access_pending_shipments_only') || $kk_user->can('access_shipping') || $kk_user->can('access_own_shipping')),
        'purchase_orders' => $kk_data && !empty($kk_settings['enable_purchase_order']) && ($kk_user->can('purchase_order.view_all') || $kk_user->can('purchase_order.view_own')),
        'requisitions' => $kk_data && !empty($kk_settings['enable_purchase_requisition']) && ($kk_user->can('purchase_requisition.view_all') || $kk_user->can('purchase_requisition.view_own')),
        'recovered' => $kk_data && $kk_user->can('account.access') && config('constants.show_payments_recovered_today') == true,
    ];
    $kk_show_attention = $kk_show['sales_due'] || $kk_show['stock'] || $kk_show['purchase_due'] || $kk_show['expiry'] || $kk_show['sales_orders'] || $kk_show['shipments'];
    $kk_expiry_days = session('business.stock_expiry_alert_days', 30);

    // New sale: the POS, only where the POS is switched on and the user may sell
    $kk_enabled_modules = !empty(session('business.enabled_modules')) ? session('business.enabled_modules') : [];
    $kk_can_pos = $kk_user->can('sell.create') && in_array('pos_sale', $kk_enabled_modules);
    $kk_pos_url = $kk_can_pos ? action([\App\Http\Controllers\SellPosController::class, 'create']) : null;

    // Greeting by the time of day (the Timezone middleware sets the business timezone)
    $kk_now = \Carbon::now();
    $kk_hour = (int) $kk_now->format('G');
    $kk_greeting_key = $kk_hour < 12 ? 'kk_dash_greeting_morning' : ($kk_hour < 17 ? 'kk_dash_greeting_afternoon' : 'kk_dash_greeting_evening');
    $kk_greeting = __('lang_v1.' . $kk_greeting_key, ['name' => Session::get('user.first_name')]);
    $kk_date = $kk_now->translatedFormat('l') . ' ' . $kk_now->format(session('business.date_format', 'd-m-Y'));
    if (count($kk_locations) == 1) {
        $kk_subtitle = __('lang_v1.kk_dash_sub_location', ['date' => $kk_date, 'location' => reset($kk_locations)]);
    } elseif ($kk_data) {
        $kk_subtitle = __('lang_v1.kk_dash_sub_all', ['date' => $kk_date]);
    } else {
        $kk_subtitle = $kk_date;
    }

    // Tiles: values are filled by update_statistics() in home.js from /home/get-totals.
    // good: which direction of change is good (up | down | none), for the comparison colour.
    $kkHtml = function ($html) {
        return new \Illuminate\Support\HtmlString($html);
    };
    $kkInfo = function ($attrs) {
        return '<button type="button" class="kk-dash-info" data-toggle="popover" data-container="body" data-placement="auto bottom" data-html="true" data-trigger="hover" aria-label="' . e(__('lang_v1.kk_dash_details')) . '" ' . $attrs . '><i class="fa fa-info-circle" aria-hidden="true"></i></button>';
    };
    $kk_tiles_main = [
        ['key' => 'total_sell', 'label' => __('lang_v1.kk_dash_sales'), 'icon' => 'cart', 'tone' => 'brand', 'good' => 'up'],
        ['key' => 'invoice_due', 'label' => __('lang_v1.kk_dash_customers_owe'), 'icon' => 'wallet', 'tone' => 'amber', 'good' => 'down'],
        ['key' => 'total_expense', 'label' => __('lang_v1.kk_dash_expenses'), 'icon' => 'receipt', 'tone' => 'neutral', 'good' => 'none'],
        ['key' => 'net', 'label' => __('lang_v1.kk_dash_net'), 'icon' => 'cash', 'tone' => 'blue', 'good' => 'up',
            'info' => 'data-content="' . e(__('lang_v1.kk_dash_net_help')) . '"'],
    ];
    $kk_tiles_more = [
        ['key' => 'total_purchase', 'label' => __('lang_v1.kk_dash_purchases'), 'icon' => 'box', 'tone' => 'neutral'],
        ['key' => 'purchase_due', 'label' => __('lang_v1.kk_dash_owed_suppliers'), 'icon' => 'wallet', 'tone' => 'amber'],
        ['key' => 'total_sell_return', 'label' => __('lang_v1.kk_dash_sell_returns_due'), 'icon' => 'return', 'tone' => 'red',
            'info' => 'id="total_srp" data-content="" data-label-total="' . e(__('lang_v1.total_sell_return')) . '" data-label-paid="' . e(__('lang_v1.total_sell_return_paid')) . '"'],
        ['key' => 'total_purchase_return', 'label' => __('lang_v1.kk_dash_purchase_returns_due'), 'icon' => 'return', 'tone' => 'violet',
            'info' => 'id="total_prp" data-content="" data-label-total="' . e(__('lang_v1.total_purchase_return')) . '" data-label-paid="' . e(__('lang_v1.total_purchase_return_paid')) . '"'],
    ];
    // The kit's stat tile prints label and value as text; HtmlString lets the label carry its
    // info button and the value carry the class update_statistics() writes into (.total_sell ...).
    foreach ([&$kk_tiles_main, &$kk_tiles_more] as &$kk_group) {
        foreach ($kk_group as &$kk_tile) {
            $kk_tile['label_html'] = $kkHtml(e($kk_tile['label']) . (!empty($kk_tile['info']) ? ' ' . $kkInfo($kk_tile['info']) : ''));
            $kk_tile['value_html'] = $kkHtml('<span class="kk-dash-val ' . $kk_tile['key'] . '" data-kk-val><span class="kk-skel kk-skel--val"></span></span>');
        }
        unset($kk_tile);
    }
    unset($kk_group);
@endphp

@section('content')
<div class="kk-dash">
    <x-kk.page-header class="kk-dash-header" :title="$kk_greeting" :subtitle="$kk_subtitle"
        data-kk-sub-all="{{ __('lang_v1.kk_dash_sub_all', ['date' => $kk_date]) }}"
        data-kk-sub-location="{{ __('lang_v1.kk_dash_sub_location', ['date' => $kk_date, 'location' => '__LOCATION__']) }}">
        @if ($kk_data || $kk_can_pos)
            <x-slot:actions>
                @if ($kk_data)
                    @if ($kk_multi_location)
                        <div class="kk-dash-loc">
                            <label for="dashboard_location" class="sr-only">{{ __('lang_v1.kk_dash_location') }}</label>
                            {!! Form::select('dashboard_location', $kk_locations, null, [
                                'class' => 'form-control select2',
                                'placeholder' => __('report.all_locations'),
                                'id' => 'dashboard_location',
                            ]) !!}
                        </div>
                    @endif
                    <button type="button" id="dashboard_date_filter" class="tw-dw-btn tw-dw-btn-outline kk-btn-page kk-dash-date">
                        <x-kk.icon name="calendar" />
                        <span class="sr-only">{{ __('lang_v1.kk_dash_date_range') }}:</span>
                        <span class="kk-dash-date-label" data-kk-range>{{ __('lang_v1.kk_dash_range_today') }}</span>
                        <svg class="kk-icon kk-dash-chev" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                @endif
                @if ($kk_can_pos)
                    <a href="{{ $kk_pos_url }}" class="tw-dw-btn tw-dw-btn-primary kk-btn-page kk-dash-new-sale">
                        <x-kk.icon name="plus" /> {{ __('lang_v1.kk_dash_new_sale') }}
                    </a>
                @endif
            </x-slot:actions>
        @endif
    </x-kk.page-header>

    <div class="kk-dash-body">
        @if (!$kk_data)
            {{-- No dashboard data (for example a cashier): a few permitted shortcuts instead of an empty page --}}
            @php
                $kk_can_sales_list = $kk_user->can('sell.view') || $kk_user->can('direct_sell.view') || $kk_user->can('view_own_sell_only');
                $kk_can_products = $kk_user->can('product.view');
            @endphp
            @if ($kk_can_pos || $kk_can_sales_list || $kk_can_products)
                <x-kk.card class="kk-dash-quick" :title="__('lang_v1.kk_dash_quick')" :subtitle="__('lang_v1.kk_dash_quick_sub')">
                    <div class="kk-dash-quick-grid">
                        @if ($kk_can_pos)
                            <a class="kk-dash-quick-item" href="{{ $kk_pos_url }}">
                                <span class="kk-dash-quick-icon"><x-kk.icon name="cart" size="20" /></span>
                                <span>{{ __('lang_v1.kk_dash_open_pos') }}</span>
                                <x-kk.icon name="arrow-right" size="16" class="kk-dash-quick-go" />
                            </a>
                        @endif
                        @if ($kk_can_sales_list)
                            <a class="kk-dash-quick-item" href="{{ action([\App\Http\Controllers\SellController::class, 'index']) }}">
                                <span class="kk-dash-quick-icon"><x-kk.icon name="receipt" size="20" /></span>
                                <span>{{ __('lang_v1.kk_dash_quick_sales') }}</span>
                                <x-kk.icon name="arrow-right" size="16" class="kk-dash-quick-go" />
                            </a>
                        @endif
                        @if ($kk_can_products)
                            <a class="kk-dash-quick-item" href="{{ action([\App\Http\Controllers\ProductController::class, 'index']) }}">
                                <span class="kk-dash-quick-icon"><x-kk.icon name="box" size="20" /></span>
                                <span>{{ __('lang_v1.kk_dash_quick_products') }}</span>
                                <x-kk.icon name="arrow-right" size="16" class="kk-dash-quick-go" />
                            </a>
                        @endif
                    </div>
                </x-kk.card>
            @endif
        @else
            {{-- ---------- Figures ---------- --}}
            <section class="kk-dash-figures" aria-label="{{ __('lang_v1.kk_dash_figures') }}"
                data-kk-text-k="{{ __('lang_v1.kk_num_thousand', ['num' => '__N__']) }}"
                data-kk-text-m="{{ __('lang_v1.kk_num_million', ['num' => '__N__']) }}"
                data-kk-text-same-day="{{ __('lang_v1.kk_dash_vs_same_day') }}"
                data-kk-text-so-far="{{ __('lang_v1.kk_dash_so_far_today') }}"
                data-kk-text-previous="{{ __('lang_v1.kk_dash_vs_previous', ['days' => '__N__']) }}"
                data-kk-text-same-span="{{ __('lang_v1.kk_dash_vs_same_span', ['days' => '__N__']) }}"
                data-kk-text-compared="{{ __('lang_v1.kk_dash_compared_with', ['range' => '__R__']) }}"
                data-kk-text-better="{{ __('lang_v1.kk_dash_better') }}"
                data-kk-text-worse="{{ __('lang_v1.kk_dash_worse') }}"
                data-kk-text-new="{{ __('lang_v1.kk_dash_new_this_period') }}"
                data-kk-text-no-sales="{{ __('lang_v1.kk_dash_no_sales_period') }}"
                data-kk-text-loading="{{ __('lang_v1.kk_dash_loading') }}"
                data-kk-text-exact="{{ __('lang_v1.kk_dash_show_exact') }}">
                <p class="sr-only" aria-live="polite" data-kk-live></p>

                <div class="kk-dash-alert" role="alert" data-kk-totals-error hidden>
                    <x-kk.icon name="alert" />
                    <span>{{ __('lang_v1.kk_dash_totals_error') }}</span>
                    <button type="button" class="tw-dw-btn tw-dw-btn-outline tw-dw-btn-sm" data-kk-totals-retry>{{ __('lang_v1.kk_dash_try_again') }}</button>
                </div>

                <div class="kk-dash-stats" data-kk-stats aria-busy="true">
                    @foreach ($kk_tiles_main as $t)
                        <x-kk.stat class="kk-dash-tile" data-kk-tile="{{ $t['key'] }}" data-kk-good="{{ $t['good'] }}"
                            :label="$t['label_html']"
                            :value="$t['value_html']"
                            :icon="$t['icon']" :tone="$t['tone']">
                            <span class="kk-dash-exact" id="kk-exact-{{ $t['key'] }}" hidden></span>
                            <div class="kk-dash-cmp" data-kk-cmp><span class="kk-skel kk-skel--line"></span></div>
                        </x-kk.stat>
                    @endforeach
                </div>

                <button type="button" class="kk-dash-more-btn" aria-expanded="false" aria-controls="kk-dash-more"
                    data-kk-more="{{ __('lang_v1.kk_dash_more_figures') }}" data-kk-fewer="{{ __('lang_v1.kk_dash_fewer_figures') }}">
                    <span data-kk-more-label>{{ __('lang_v1.kk_dash_more_figures') }}</span>
                    <svg class="kk-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="kk-dash-stats kk-dash-stats--more" id="kk-dash-more" data-kk-stats aria-busy="true">
                    @foreach ($kk_tiles_more as $t)
                        <x-kk.stat class="kk-dash-tile kk-dash-tile--compact" data-kk-tile="{{ $t['key'] }}"
                            :label="$t['label_html']"
                            :value="$t['value_html']"
                            :icon="$t['icon']" :tone="$t['tone']">
                            <span class="kk-dash-exact" id="kk-exact-{{ $t['key'] }}" hidden></span>
                        </x-kk.stat>
                    @endforeach
                </div>
            </section>

            @if (!empty($widgets['after_sale_purchase_totals']))
                <div class="kk-dash-widgets">
                    @foreach ($widgets['after_sale_purchase_totals'] as $widget)
                        {!! $widget !!}
                    @endforeach
                </div>
            @endif

            {{-- ---------- Trend and what needs action ---------- --}}
            @if ($kk_show_chart || $kk_show_attention)
                <div class="kk-dash-grid @if (!$kk_show_chart || !$kk_show_attention) kk-dash-grid--single @endif">
                    @if ($kk_show_chart)
                        <div class="kk-dash-col kk-dash-col--chart">
                            @include('home.partials.kk-sales-chart')
                        </div>
                    @endif

                    @if ($kk_show_attention)
                        <div class="kk-dash-col kk-dash-col--attention">
                            <x-kk.card class="kk-dash-attention" icon="alert" :title="__('lang_v1.kk_dash_attention')" :subtitle="__('lang_v1.kk_dash_attention_sub')">
                                <ul class="kk-dash-att-list" data-kk-att-list>
                                    @php
                                        $kk_att_rows = [
                                            ['show' => $kk_show['sales_due'], 'table' => 'sales_payment_dues_table', 'card' => 'kk-dash-sales-due', 'label' => __('lang_v1.kk_dash_att_sales_due'), 'icon' => 'wallet', 'tone' => 'amber', 'badge' => 'warning'],
                                            ['show' => $kk_show['stock'], 'table' => 'stock_alert_table', 'card' => 'kk-dash-low-stock', 'label' => __('lang_v1.kk_dash_att_low_stock'), 'icon' => 'box', 'tone' => 'red', 'badge' => 'danger'],
                                            ['show' => $kk_show['purchase_due'], 'table' => 'purchase_payment_dues_table', 'card' => 'kk-dash-purchase-due', 'label' => __('lang_v1.kk_dash_att_purchase_due'), 'icon' => 'wallet', 'tone' => 'amber', 'badge' => 'warning'],
                                            ['show' => $kk_show['expiry'], 'table' => 'stock_expiry_alert_table', 'card' => 'kk-dash-expiry', 'label' => __('lang_v1.kk_dash_att_expiring'), 'icon' => 'clock', 'tone' => 'amber', 'badge' => 'warning'],
                                            ['show' => $kk_show['sales_orders'], 'table' => 'sales_order_table', 'card' => 'kk-dash-sales-orders', 'label' => __('lang_v1.kk_dash_att_sales_orders'), 'icon' => 'receipt', 'tone' => 'blue', 'badge' => 'info'],
                                            ['show' => $kk_show['shipments'], 'table' => 'shipments_table', 'card' => 'kk-dash-shipments', 'label' => __('lang_v1.kk_dash_att_shipments'), 'icon' => 'truck', 'tone' => 'blue', 'badge' => 'info'],
                                        ];
                                    @endphp
                                    @foreach ($kk_att_rows as $row)
                                        @if ($row['show'])
                                            <li class="kk-dash-att-row" data-kk-att="{{ $row['table'] }}" data-kk-badge="{{ $row['badge'] }}">
                                                <a class="kk-dash-att-item kk-tone-{{ $row['tone'] }}" href="#{{ $row['card'] }}" data-kk-att-target="{{ $row['card'] }}">
                                                    <span class="kk-dash-att-icon"><x-kk.icon :name="$row['icon']" size="17" /></span>
                                                    <span class="kk-dash-att-label">{{ $row['label'] }}</span>
                                                    <x-kk.badge tone="neutral" data-kk-att-count><span class="kk-skel kk-skel--badge"></span></x-kk.badge>
                                                    <x-kk.icon name="arrow-right" size="15" class="kk-dash-att-go" />
                                                </a>
                                            </li>
                                        @endif
                                    @endforeach
                                </ul>
                                <p class="kk-dash-att-none" data-kk-att-none data-kk-template="{{ __('lang_v1.kk_dash_att_none', ['items' => '__ITEMS__']) }}" hidden>
                                    <x-kk.icon name="check" size="15" /><span data-kk-att-none-text></span>
                                </p>
                                <x-kk.empty compact class="kk-dash-att-clear" icon="check" hidden="hidden"
                                    :title="__('lang_v1.kk_dash_att_clear_title')" :text="__('lang_v1.kk_dash_att_clear_text')" />
                            </x-kk.card>
                        </div>
                    @endif
                </div>
            @endif

            @if (!empty($widgets['after_sales_last_30_days']) || !empty($widgets['after_sales_current_fy']))
                <div class="kk-dash-widgets">
                    @foreach ($widgets['after_sales_last_30_days'] ?? [] as $widget)
                        {!! $widget !!}
                    @endforeach
                    @foreach ($widgets['after_sales_current_fy'] ?? [] as $widget)
                        {!! $widget !!}
                    @endforeach
                </div>
            @endif

            {{-- ---------- Lists: 5 rows each, "View all" opens the full page ---------- --}}
            <div class="kk-dash-lists">
                @if ($kk_show['sales_due'])
                    <x-kk.card flush class="kk-dash-list" id="kk-dash-sales-due" tabindex="-1" icon="wallet"
                        :title="__('lang_v1.sales_payment_dues')" :subtitle="__('lang_v1.kk_dash_due_sub')">
                        @if ($kk_multi_location)
                            <x-slot:actions>
                                <div class="kk-dash-list-loc">
                                    <label for="sales_payment_dues_location" class="sr-only">{{ __('lang_v1.kk_dash_location') }}</label>
                                    {!! Form::select('sales_payment_dues_location', $kk_locations, null, [
                                        'class' => 'form-control select2',
                                        'placeholder' => __('report.all_locations'),
                                        'id' => 'sales_payment_dues_location',
                                    ]) !!}
                                </div>
                            </x-slot:actions>
                        @endif
                        <div class="kk-dash-table" data-kk-list-body>
                            <table class="table table-bordered table-striped" id="sales_payment_dues_table" style="width: 100%;">
                                <thead>
                                    <tr>
                                        <th>@lang('contact.customer')</th>
                                        <th>@lang('sale.invoice_no')</th>
                                        <th>@lang('home.due_amount')</th>
                                        <th class="not-export">@lang('messages.action')</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                        <x-kk.empty compact class="kk-dash-list-empty" icon="check" hidden="hidden"
                            :title="__('lang_v1.kk_dash_empty_sales_due')" :text="__('lang_v1.kk_dash_empty_sales_due_text')" />
                        <div class="kk-dash-list-error" role="alert" hidden>
                            <span>{{ __('lang_v1.kk_dash_list_error') }}</span>
                            <button type="button" class="tw-dw-btn tw-dw-btn-outline tw-dw-btn-sm" data-kk-list-retry>{{ __('lang_v1.kk_dash_try_again') }}</button>
                        </div>
                        <x-slot:footer>
                            <a class="kk-link" href="{{ action([\App\Http\Controllers\SellController::class, 'index']) }}">{{ __('lang_v1.kk_dash_view_all') }} <x-kk.icon name="arrow-right" size="14" /></a>
                        </x-slot:footer>
                    </x-kk.card>
                @endif

                @if ($kk_show['stock'])
                    <x-kk.card flush class="kk-dash-list" id="kk-dash-low-stock" tabindex="-1" icon="box"
                        :title="__('home.product_stock_alert')" :subtitle="__('lang_v1.kk_dash_stock_sub')">
                        @if ($kk_multi_location)
                            <x-slot:actions>
                                <div class="kk-dash-list-loc">
                                    <label for="stock_alert_location" class="sr-only">{{ __('lang_v1.kk_dash_location') }}</label>
                                    {!! Form::select('stock_alert_location', $kk_locations, null, [
                                        'class' => 'form-control select2',
                                        'placeholder' => __('report.all_locations'),
                                        'id' => 'stock_alert_location',
                                    ]) !!}
                                </div>
                            </x-slot:actions>
                        @endif
                        <div class="kk-dash-table" data-kk-list-body>
                            <table class="table table-bordered table-striped" id="stock_alert_table" style="width: 100%;">
                                <thead>
                                    <tr>
                                        <th>@lang('sale.product')</th>
                                        <th>@lang('business.location')</th>
                                        <th>@lang('report.current_stock')</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                        <x-kk.empty compact class="kk-dash-list-empty" icon="check" hidden="hidden" :title="__('lang_v1.kk_dash_empty_stock')" />
                        <div class="kk-dash-list-error" role="alert" hidden>
                            <span>{{ __('lang_v1.kk_dash_list_error') }}</span>
                            <button type="button" class="tw-dw-btn tw-dw-btn-outline tw-dw-btn-sm" data-kk-list-retry>{{ __('lang_v1.kk_dash_try_again') }}</button>
                        </div>
                        <x-slot:footer>
                            <a class="kk-link" href="{{ action([\App\Http\Controllers\ReportController::class, 'getStockReport']) }}">{{ __('lang_v1.kk_dash_view_all') }} <x-kk.icon name="arrow-right" size="14" /></a>
                        </x-slot:footer>
                    </x-kk.card>
                @endif

                @if ($kk_show['purchase_due'])
                    <x-kk.card flush class="kk-dash-list" id="kk-dash-purchase-due" tabindex="-1" icon="wallet"
                        :title="__('lang_v1.purchase_payment_dues')" :subtitle="__('lang_v1.kk_dash_due_sub')">
                        @if ($kk_multi_location)
                            <x-slot:actions>
                                <div class="kk-dash-list-loc">
                                    <label for="purchase_payment_dues_location" class="sr-only">{{ __('lang_v1.kk_dash_location') }}</label>
                                    {!! Form::select('purchase_payment_dues_location', $kk_locations, null, [
                                        'class' => 'form-control select2',
                                        'placeholder' => __('report.all_locations'),
                                        'id' => 'purchase_payment_dues_location',
                                    ]) !!}
                                </div>
                            </x-slot:actions>
                        @endif
                        <div class="kk-dash-table" data-kk-list-body>
                            <table class="table table-bordered table-striped" id="purchase_payment_dues_table" style="width: 100%;">
                                <thead>
                                    <tr>
                                        <th>@lang('purchase.supplier')</th>
                                        <th>@lang('purchase.ref_no')</th>
                                        <th>@lang('home.due_amount')</th>
                                        <th class="not-export">@lang('messages.action')</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                        <x-kk.empty compact class="kk-dash-list-empty" icon="check" hidden="hidden"
                            :title="__('lang_v1.kk_dash_empty_purchase_due')" :text="__('lang_v1.kk_dash_empty_purchase_due_text')" />
                        <div class="kk-dash-list-error" role="alert" hidden>
                            <span>{{ __('lang_v1.kk_dash_list_error') }}</span>
                            <button type="button" class="tw-dw-btn tw-dw-btn-outline tw-dw-btn-sm" data-kk-list-retry>{{ __('lang_v1.kk_dash_try_again') }}</button>
                        </div>
                        <x-slot:footer>
                            <a class="kk-link" href="{{ action([\App\Http\Controllers\PurchaseController::class, 'index']) }}">{{ __('lang_v1.kk_dash_view_all') }} <x-kk.icon name="arrow-right" size="14" /></a>
                        </x-slot:footer>
                    </x-kk.card>
                @endif

                @if ($kk_show['expiry'])
                    <x-kk.card flush class="kk-dash-list" id="kk-dash-expiry" tabindex="-1" icon="clock"
                        :title="__('home.stock_expiry_alert')" :subtitle="__('lang_v1.kk_dash_expiry_sub', ['days' => $kk_expiry_days])">
                        <input type="hidden" id="stock_expiry_alert_days"
                            value="{{ \Carbon::now()->addDays($kk_expiry_days)->format('Y-m-d') }}">
                        <div class="kk-dash-table" data-kk-list-body>
                            <table class="table table-bordered table-striped" id="stock_expiry_alert_table" style="width: 100%;">
                                <thead>
                                    <tr>
                                        <th>@lang('business.product')</th>
                                        <th>@lang('business.location')</th>
                                        <th>@lang('report.stock_left')</th>
                                        <th>@lang('product.expires_in')</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                        <x-kk.empty compact class="kk-dash-list-empty" icon="check" hidden="hidden"
                            :title="__('lang_v1.kk_dash_empty_expiry', ['days' => $kk_expiry_days])" />
                        <div class="kk-dash-list-error" role="alert" hidden>
                            <span>{{ __('lang_v1.kk_dash_list_error') }}</span>
                            <button type="button" class="tw-dw-btn tw-dw-btn-outline tw-dw-btn-sm" data-kk-list-retry>{{ __('lang_v1.kk_dash_try_again') }}</button>
                        </div>
                        <x-slot:footer>
                            <a class="kk-link" href="{{ action([\App\Http\Controllers\ReportController::class, 'getStockExpiryReport']) }}">{{ __('lang_v1.kk_dash_view_all') }} <x-kk.icon name="arrow-right" size="14" /></a>
                        </x-slot:footer>
                    </x-kk.card>
                @endif

                @if ($kk_show['sales_orders'])
                    <x-kk.card flush class="kk-dash-list kk-dash-list--wide" id="kk-dash-sales-orders" tabindex="-1" icon="receipt"
                        :title="__('lang_v1.sales_order')">
                        @if ($kk_multi_location)
                            <x-slot:actions>
                                <div class="kk-dash-list-loc">
                                    <label for="so_location" class="sr-only">{{ __('lang_v1.kk_dash_location') }}</label>
                                    {!! Form::select('so_location', $kk_locations, null, [
                                        'class' => 'form-control select2',
                                        'placeholder' => __('report.all_locations'),
                                        'id' => 'so_location',
                                    ]) !!}
                                </div>
                            </x-slot:actions>
                        @endif
                        <div class="kk-dash-table" data-kk-list-body>
                            <table class="table table-bordered table-striped ajax_view" id="sales_order_table" style="width: 100%;">
                                <thead>
                                    <tr>
                                        <th class="not-export">@lang('messages.action')</th>
                                        <th>@lang('messages.date')</th>
                                        <th>@lang('restaurant.order_no')</th>
                                        <th>@lang('sale.customer_name')</th>
                                        <th>@lang('lang_v1.contact_no')</th>
                                        <th>@lang('sale.location')</th>
                                        <th>@lang('sale.status')</th>
                                        <th>@lang('lang_v1.shipping_status')</th>
                                        <th>@lang('lang_v1.quantity_remaining')</th>
                                        <th>@lang('lang_v1.added_by')</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                        <x-kk.empty compact class="kk-dash-list-empty" icon="check" hidden="hidden" :title="__('lang_v1.kk_dash_empty_sales_orders')" />
                        <div class="kk-dash-list-error" role="alert" hidden>
                            <span>{{ __('lang_v1.kk_dash_list_error') }}</span>
                            <button type="button" class="tw-dw-btn tw-dw-btn-outline tw-dw-btn-sm" data-kk-list-retry>{{ __('lang_v1.kk_dash_try_again') }}</button>
                        </div>
                        <x-slot:footer>
                            <a class="kk-link" href="{{ action([\App\Http\Controllers\SalesOrderController::class, 'index']) }}">{{ __('lang_v1.kk_dash_view_all') }} <x-kk.icon name="arrow-right" size="14" /></a>
                        </x-slot:footer>
                    </x-kk.card>
                @endif

                @if ($kk_show['shipments'])
                    <x-kk.card flush class="kk-dash-list kk-dash-list--wide" id="kk-dash-shipments" tabindex="-1" icon="truck"
                        :title="__('lang_v1.pending_shipments')">
                        @if ($kk_multi_location)
                            <x-slot:actions>
                                <div class="kk-dash-list-loc">
                                    <label for="pending_shipments_location" class="sr-only">{{ __('lang_v1.kk_dash_location') }}</label>
                                    {!! Form::select('pending_shipments_location', $kk_locations, null, [
                                        'class' => 'form-control select2',
                                        'placeholder' => __('report.all_locations'),
                                        'id' => 'pending_shipments_location',
                                    ]) !!}
                                </div>
                            </x-slot:actions>
                        @endif
                        <div class="kk-dash-table" data-kk-list-body>
                            <table class="table table-bordered table-striped ajax_view" id="shipments_table" style="width: 100%;">
                                <thead>
                                    <tr>
                                        <th class="not-export">@lang('messages.action')</th>
                                        <th>@lang('messages.date')</th>
                                        <th>@lang('sale.invoice_no')</th>
                                        <th>@lang('sale.customer_name')</th>
                                        <th>@lang('lang_v1.contact_no')</th>
                                        <th>@lang('sale.location')</th>
                                        <th>@lang('lang_v1.shipping_status')</th>
                                        @if (!empty($custom_labels['shipping']['custom_field_1']))
                                            <th>{{ $custom_labels['shipping']['custom_field_1'] }}</th>
                                        @endif
                                        @if (!empty($custom_labels['shipping']['custom_field_2']))
                                            <th>{{ $custom_labels['shipping']['custom_field_2'] }}</th>
                                        @endif
                                        @if (!empty($custom_labels['shipping']['custom_field_3']))
                                            <th>{{ $custom_labels['shipping']['custom_field_3'] }}</th>
                                        @endif
                                        @if (!empty($custom_labels['shipping']['custom_field_4']))
                                            <th>{{ $custom_labels['shipping']['custom_field_4'] }}</th>
                                        @endif
                                        @if (!empty($custom_labels['shipping']['custom_field_5']))
                                            <th>{{ $custom_labels['shipping']['custom_field_5'] }}</th>
                                        @endif
                                        <th>@lang('sale.payment_status')</th>
                                        <th>@lang('restaurant.service_staff')</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                        <x-kk.empty compact class="kk-dash-list-empty" icon="check" hidden="hidden" :title="__('lang_v1.kk_dash_empty_shipments')" />
                        <div class="kk-dash-list-error" role="alert" hidden>
                            <span>{{ __('lang_v1.kk_dash_list_error') }}</span>
                            <button type="button" class="tw-dw-btn tw-dw-btn-outline tw-dw-btn-sm" data-kk-list-retry>{{ __('lang_v1.kk_dash_try_again') }}</button>
                        </div>
                        <x-slot:footer>
                            <a class="kk-link" href="{{ action([\App\Http\Controllers\SellController::class, 'shipments']) }}">{{ __('lang_v1.kk_dash_view_all') }} <x-kk.icon name="arrow-right" size="14" /></a>
                        </x-slot:footer>
                    </x-kk.card>
                @endif

                @if ($kk_show['purchase_orders'])
                    <x-kk.card flush class="kk-dash-list kk-dash-list--wide" id="kk-dash-purchase-orders" tabindex="-1" icon="cart"
                        :title="__('lang_v1.purchase_order')">
                        @if ($kk_multi_location)
                            <x-slot:actions>
                                <div class="kk-dash-list-loc">
                                    <label for="po_location" class="sr-only">{{ __('lang_v1.kk_dash_location') }}</label>
                                    {!! Form::select('po_location', $kk_locations, null, [
                                        'class' => 'form-control select2',
                                        'placeholder' => __('report.all_locations'),
                                        'id' => 'po_location',
                                    ]) !!}
                                </div>
                            </x-slot:actions>
                        @endif
                        <div class="kk-dash-table" data-kk-list-body>
                            <table class="table table-bordered table-striped ajax_view" id="purchase_order_table" style="width: 100%;">
                                <thead>
                                    <tr>
                                        <th class="not-export">@lang('messages.action')</th>
                                        <th>@lang('messages.date')</th>
                                        <th>@lang('purchase.ref_no')</th>
                                        <th>@lang('purchase.location')</th>
                                        <th>@lang('purchase.supplier')</th>
                                        <th>@lang('sale.status')</th>
                                        <th>@lang('lang_v1.quantity_remaining')</th>
                                        <th>@lang('lang_v1.added_by')</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                        <x-kk.empty compact class="kk-dash-list-empty" icon="check" hidden="hidden" :title="__('lang_v1.kk_dash_empty_purchase_orders')" />
                        <div class="kk-dash-list-error" role="alert" hidden>
                            <span>{{ __('lang_v1.kk_dash_list_error') }}</span>
                            <button type="button" class="tw-dw-btn tw-dw-btn-outline tw-dw-btn-sm" data-kk-list-retry>{{ __('lang_v1.kk_dash_try_again') }}</button>
                        </div>
                        <x-slot:footer>
                            <a class="kk-link" href="{{ action([\App\Http\Controllers\PurchaseOrderController::class, 'index']) }}">{{ __('lang_v1.kk_dash_view_all') }} <x-kk.icon name="arrow-right" size="14" /></a>
                        </x-slot:footer>
                    </x-kk.card>
                @endif

                @if ($kk_show['requisitions'])
                    <x-kk.card flush class="kk-dash-list kk-dash-list--wide" id="kk-dash-requisitions" tabindex="-1" icon="inbox"
                        :title="__('lang_v1.purchase_requisition')">
                        @if ($kk_multi_location)
                            <x-slot:actions>
                                <div class="kk-dash-list-loc">
                                    <label for="pr_location" class="sr-only">{{ __('lang_v1.kk_dash_location') }}</label>
                                    {!! Form::select('pr_location', $kk_locations, null, [
                                        'class' => 'form-control select2',
                                        'placeholder' => __('report.all_locations'),
                                        'id' => 'pr_location',
                                    ]) !!}
                                </div>
                            </x-slot:actions>
                        @endif
                        <div class="kk-dash-table" data-kk-list-body>
                            <table class="table table-bordered table-striped ajax_view" id="purchase_requisition_table" style="width: 100%;">
                                <thead>
                                    <tr>
                                        <th class="not-export">@lang('messages.action')</th>
                                        <th>@lang('messages.date')</th>
                                        <th>@lang('purchase.ref_no')</th>
                                        <th>@lang('purchase.location')</th>
                                        <th>@lang('sale.status')</th>
                                        <th>@lang('lang_v1.required_by_date')</th>
                                        <th>@lang('lang_v1.added_by')</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                        <x-kk.empty compact class="kk-dash-list-empty" icon="check" hidden="hidden" :title="__('lang_v1.kk_dash_empty_requisitions')" />
                        <div class="kk-dash-list-error" role="alert" hidden>
                            <span>{{ __('lang_v1.kk_dash_list_error') }}</span>
                            <button type="button" class="tw-dw-btn tw-dw-btn-outline tw-dw-btn-sm" data-kk-list-retry>{{ __('lang_v1.kk_dash_try_again') }}</button>
                        </div>
                        <x-slot:footer>
                            <a class="kk-link" href="{{ action([\App\Http\Controllers\PurchaseRequisitionController::class, 'index']) }}">{{ __('lang_v1.kk_dash_view_all') }} <x-kk.icon name="arrow-right" size="14" /></a>
                        </x-slot:footer>
                    </x-kk.card>
                @endif

                @if ($kk_show['recovered'])
                    <x-kk.card flush class="kk-dash-list kk-dash-list--wide" id="kk-dash-recovered" tabindex="-1" icon="cash"
                        :title="__('lang_v1.payment_recovered_today')">
                        <div class="kk-dash-table" data-kk-list-body>
                            <table class="table table-bordered table-striped" id="cash_flow_table" style="width: 100%;">
                                <thead>
                                    <tr>
                                        <th>@lang('messages.date')</th>
                                        <th>@lang('account.account')</th>
                                        <th>@lang('lang_v1.description')</th>
                                        <th>@lang('lang_v1.payment_method')</th>
                                        <th>@lang('lang_v1.payment_details')</th>
                                        <th>@lang('account.credit')</th>
                                        <th>@lang('lang_v1.account_balance')
                                            @show_tooltip(__('lang_v1.account_balance_tooltip'))</th>
                                        <th>@lang('lang_v1.total_balance')
                                            @show_tooltip(__('lang_v1.total_balance_tooltip'))</th>
                                    </tr>
                                </thead>
                                <tfoot>
                                    <tr class="bg-gray font-17 footer-total text-center">
                                        <td colspan="5"><strong>@lang('sale.total'):</strong></td>
                                        <td class="footer_total_credit"></td>
                                        <td colspan="2"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <x-kk.empty compact class="kk-dash-list-empty" icon="check" hidden="hidden" :title="__('lang_v1.kk_dash_empty_recovered')" />
                        <div class="kk-dash-list-error" role="alert" hidden>
                            <span>{{ __('lang_v1.kk_dash_list_error') }}</span>
                            <button type="button" class="tw-dw-btn tw-dw-btn-outline tw-dw-btn-sm" data-kk-list-retry>{{ __('lang_v1.kk_dash_try_again') }}</button>
                        </div>
                        <x-slot:footer>
                            <a class="kk-link" href="{{ action([\App\Http\Controllers\AccountController::class, 'cashFlow']) }}">{{ __('lang_v1.kk_dash_view_all') }} <x-kk.icon name="arrow-right" size="14" /></a>
                        </x-slot:footer>
                    </x-kk.card>
                @endif
            </div>

            @if (!empty($widgets['after_dashboard_reports']))
                <div class="kk-dash-widgets">
                    @foreach ($widgets['after_dashboard_reports'] as $widget)
                        {!! $widget !!}
                    @endforeach
                </div>
            @endif
        @endif
    </div>
</div>

<div class="modal fade payment_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel"></div>
<div class="modal fade edit_pso_status_modal" tabindex="-1" role="dialog"></div>
<div class="modal fade edit_payment_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel"></div>
@endsection

@section('css')
    @if ($kk_show_chart)
        <link rel="stylesheet" href="{{ asset('css/kk-charts.css?v=' . $asset_v) }}">
    @endif
@endsection

@section('javascript')
    <script src="{{ asset('js/home.js?v=' . $asset_v) }}"></script>
    <script src="{{ asset('js/payment.js?v=' . $asset_v) }}"></script>
    @includeIf('sales_order.common_js')
    @includeIf('purchase_order.common_js')
    @if ($kk_show_chart)
        <script src="{{ asset('js/vendor/apexcharts/apexcharts.min.js?v=' . $asset_v) }}"></script>
        <script src="{{ asset('js/kk-charts.js?v=' . $asset_v) }}"></script>
    @endif
    @if ($kk_data)
    <script type="text/javascript">
        $(document).ready(function() {
            @if ($kk_show['sales_orders'])
            sales_order_table = $('#sales_order_table').DataTable($.extend({}, kkDashList, {
                processing: true,
                serverSide: true,
                aaSorting: [
                    [1, 'desc']
                ],
                "ajax": {
                    "url": '{{ action([\App\Http\Controllers\SellController::class, 'index']) }}?sale_type=sales_order',
                    "data": function(d) {
                        d.for_dashboard_sales_order = true;

                        if ($('#so_location').length > 0) {
                            d.location_id = $('#so_location').val();
                        }
                    }
                },
                columnDefs: [{
                    "targets": 7,
                    "orderable": false,
                    "searchable": false
                }],
                columns: [{
                        data: 'action',
                        name: 'action'
                    },
                    {
                        data: 'transaction_date',
                        name: 'transaction_date'
                    },
                    {
                        data: 'invoice_no',
                        name: 'invoice_no'
                    },
                    {
                        data: 'conatct_name',
                        name: 'conatct_name'
                    },
                    {
                        data: 'mobile',
                        name: 'contacts.mobile'
                    },
                    {
                        data: 'business_location',
                        name: 'bl.name'
                    },
                    {
                        data: 'status',
                        name: 'status'
                    },
                    {
                        data: 'shipping_status',
                        name: 'shipping_status'
                    },
                    {
                        data: 'so_qty_remaining',
                        name: 'so_qty_remaining',
                        "searchable": false
                    },
                    {
                        data: 'added_by',
                        name: 'u.first_name'
                    },
                ]
            }));

            $('#so_location').change(function() {
                sales_order_table.ajax.reload();
            });
            @endif

            @if ($kk_show['recovered'])
                // Cash Flow Table. Keeps its pager: the footer total adds up the rows on the page.
                cash_flow_table = $('#cash_flow_table').DataTable({
                    processing: true,
                    serverSide: true,
                    fixedHeader: false,
                    dom: 'rt<"kk-dt-foot"ip>',
                    "ajax": {
                        "url": "{{ action([\App\Http\Controllers\AccountController::class, 'cashFlow']) }}",
                        "data": function(d) {
                            d.type = 'credit';
                            d.only_payment_recovered = true;
                        }
                    },
                    "ordering": false,
                    "searching": false,
                    columns: [{
                            data: 'operation_date',
                            name: 'operation_date'
                        },
                        {
                            data: 'account_name',
                            name: 'account_name'
                        },
                        {
                            data: 'sub_type',
                            name: 'sub_type'
                        },
                        {
                            data: 'method',
                            name: 'TP.method'
                        },
                        {
                            data: 'payment_details',
                            name: 'payment_details',
                            searchable: false
                        },
                        {
                            data: 'credit',
                            name: 'amount'
                        },
                        {
                            data: 'balance',
                            name: 'balance'
                        },
                        {
                            data: 'total_balance',
                            name: 'total_balance'
                        },
                    ],
                    "fnDrawCallback": function(oSettings) {
                        __currency_convert_recursively($('#cash_flow_table'));
                    },
                    "footerCallback": function(row, data, start, end, display) {
                        var footer_total_credit = 0;

                        for (var r in data) {
                            footer_total_credit += $(data[r].credit).data('orig-value') ? parseFloat($(
                                data[r].credit).data('orig-value')) : 0;
                        }
                        $('.footer_total_credit').html(__currency_trans_from_en(footer_total_credit));
                    }
                });
            @endif

            @if ($kk_show['purchase_orders'])
                //Purchase table
                purchase_order_table = $('#purchase_order_table').DataTable($.extend({}, kkDashList, {
                    processing: true,
                    serverSide: true,
                    aaSorting: [
                        [1, 'desc']
                    ],
                    ajax: {
                        url: '{{ action([\App\Http\Controllers\PurchaseOrderController::class, 'index']) }}',
                        data: function(d) {
                            d.from_dashboard = true;

                            if ($('#po_location').length > 0) {
                                d.location_id = $('#po_location').val();
                            }
                        },
                    },
                    columns: [{
                            data: 'action',
                            name: 'action',
                            orderable: false,
                            searchable: false
                        },
                        {
                            data: 'transaction_date',
                            name: 'transaction_date'
                        },
                        {
                            data: 'ref_no',
                            name: 'ref_no'
                        },
                        {
                            data: 'location_name',
                            name: 'BS.name'
                        },
                        {
                            data: 'name',
                            name: 'contacts.name'
                        },
                        {
                            data: 'status',
                            name: 'transactions.status'
                        },
                        {
                            data: 'po_qty_remaining',
                            name: 'po_qty_remaining',
                            "searchable": false
                        },
                        {
                            data: 'added_by',
                            name: 'u.first_name'
                        }
                    ]
                }));

                $('#po_location').change(function() {
                    purchase_order_table.ajax.reload();
                });
            @endif

            @if ($kk_show['requisitions'])
                //Purchase requisition table
                purchase_requisition_table = $('#purchase_requisition_table').DataTable($.extend({}, kkDashList, {
                    processing: true,
                    serverSide: true,
                    aaSorting: [
                        [1, 'desc']
                    ],
                    ajax: {
                        url: '{{ action([\App\Http\Controllers\PurchaseRequisitionController::class, 'index']) }}',
                        data: function(d) {
                            d.from_dashboard = true;

                            if ($('#pr_location').length > 0) {
                                d.location_id = $('#pr_location').val();
                            }
                        },
                    },
                    columns: [{
                            data: 'action',
                            name: 'action',
                            orderable: false,
                            searchable: false
                        },
                        {
                            data: 'transaction_date',
                            name: 'transaction_date'
                        },
                        {
                            data: 'ref_no',
                            name: 'ref_no'
                        },
                        {
                            data: 'location_name',
                            name: 'BS.name'
                        },
                        {
                            data: 'status',
                            name: 'status'
                        },
                        {
                            data: 'delivery_date',
                            name: 'delivery_date'
                        },
                        {
                            data: 'added_by',
                            name: 'u.first_name'
                        },
                    ]
                }));

                $('#pr_location').change(function() {
                    purchase_requisition_table.ajax.reload();
                });

                $(document).on('click', 'a.delete-purchase-requisition', function(e) {
                    e.preventDefault();
                    swal({
                        title: LANG.sure,
                        icon: 'warning',
                        buttons: true,
                        dangerMode: true,
                    }).then(willDelete => {
                        if (willDelete) {
                            var href = $(this).attr('href');
                            $.ajax({
                                method: 'DELETE',
                                url: href,
                                dataType: 'json',
                                success: function(result) {
                                    if (result.success == true) {
                                        toastr.success(result.msg);
                                        purchase_requisition_table.ajax.reload();
                                    } else {
                                        toastr.error(result.msg);
                                    }
                                },
                            });
                        }
                    });
                });
            @endif

            @if ($kk_show['shipments'])
            sell_table = $('#shipments_table').DataTable($.extend({}, kkDashList, {
                processing: true,
                serverSide: true,
                aaSorting: [
                    [1, 'desc']
                ],
                "ajax": {
                    "url": '{{ action([\App\Http\Controllers\SellController::class, 'index']) }}',
                    "data": function(d) {
                        d.only_pending_shipments = true;
                        if ($('#pending_shipments_location').length > 0) {
                            d.location_id = $('#pending_shipments_location').val();
                        }
                    }
                },
                columns: [{
                        data: 'action',
                        name: 'action',
                        searchable: false,
                        orderable: false
                    },
                    {
                        data: 'transaction_date',
                        name: 'transaction_date'
                    },
                    {
                        data: 'invoice_no',
                        name: 'invoice_no'
                    },
                    {
                        data: 'conatct_name',
                        name: 'conatct_name'
                    },
                    {
                        data: 'mobile',
                        name: 'contacts.mobile'
                    },
                    {
                        data: 'business_location',
                        name: 'bl.name'
                    },
                    {
                        data: 'shipping_status',
                        name: 'shipping_status'
                    },
                    @if (!empty($custom_labels['shipping']['custom_field_1']))
                        {
                            data: 'shipping_custom_field_1',
                            name: 'shipping_custom_field_1'
                        },
                    @endif
                    @if (!empty($custom_labels['shipping']['custom_field_2']))
                        {
                            data: 'shipping_custom_field_2',
                            name: 'shipping_custom_field_2'
                        },
                    @endif
                    @if (!empty($custom_labels['shipping']['custom_field_3']))
                        {
                            data: 'shipping_custom_field_3',
                            name: 'shipping_custom_field_3'
                        },
                    @endif
                    @if (!empty($custom_labels['shipping']['custom_field_4']))
                        {
                            data: 'shipping_custom_field_4',
                            name: 'shipping_custom_field_4'
                        },
                    @endif
                    @if (!empty($custom_labels['shipping']['custom_field_5']))
                        {
                            data: 'shipping_custom_field_5',
                            name: 'shipping_custom_field_5'
                        },
                    @endif {
                        data: 'payment_status',
                        name: 'payment_status'
                    },
                    {
                        data: 'waiter',
                        name: 'ss.first_name',
                        @if (empty($is_service_staff_enabled))
                            visible: false
                        @endif
                    }
                ],
                "fnDrawCallback": function(oSettings) {
                    __currency_convert_recursively($('#shipments_table'));
                },
                createdRow: function(row, data, dataIndex) {
                    $(row).find('td:eq(4)').attr('class', 'clickable_td');
                }
            }));

            $('#pending_shipments_location').change(function() {
                sell_table.ajax.reload();
            });
            @endif
        });
    </script>
    @endif
@endsection
