@extends('layouts.app')
@section('title', __('lang_v1.kk_styleguide'))

{{--
    Component kit reference: every <x-kk.*> component with example content, and a
    sample table showing the shared table skin. Admins only (routes/web.php).
    The numbers here are examples, not business data.
--}}
@section('content')
    @php
        // Example figures shown in the business's own currency and number format.
        $kk_cur = session('currency', []);
        $kk_symbol = $kk_cur['symbol'] ?? '';
        $kk_money = function ($amount, $short = false) use ($kk_cur, $kk_symbol) {
            $dec = $kk_cur['decimal_separator'] ?? '.';
            $sep = $kk_cur['thousand_separator'] ?? ',';
            if ($short && $amount >= 1000000) {
                $num = __('lang_v1.kk_num_million', ['num' => number_format($amount / 1000000, 2, $dec, $sep)]);
            } elseif ($short && $amount >= 1000) {
                $num = __('lang_v1.kk_num_thousand', ['num' => number_format($amount / 1000, 1, $dec, $sep)]);
            } else {
                $num = number_format($amount, session('business.currency_precision', 2), $dec, $sep);
            }
            return session('business.currency_symbol_placement') == 'after' ? $num . ' ' . $kk_symbol : trim($kk_symbol . ' ' . $num);
        };
    @endphp
    <x-kk.page-header :title="__('lang_v1.kk_styleguide')" :subtitle="__('lang_v1.kk_styleguide_sub', ['name' => session('business.name')])">
        <x-slot:actions>
            <button type="button" class="tw-dw-btn tw-dw-btn-outline kk-btn-page"><x-kk.icon name="download" /> @lang('lang_v1.kk_sg_secondary')</button>
            <button type="button" class="tw-dw-btn tw-bg-gradient-to-r"><x-kk.icon name="plus" /> @lang('lang_v1.kk_sg_primary')</button>
        </x-slot:actions>
    </x-kk.page-header>

    <section class="content">
        <x-kk.card :title="__('lang_v1.kk_sg_stats')" :subtitle="__('lang_v1.kk_sg_example_values')" icon="chart">
            <div class="kk-sg-grid kk-sg-grid--stats">
                <x-kk.stat :label="__('lang_v1.kk_sg_collected')" :value="$kk_money(4290000, true)" :full="$kk_money(4290000)" icon="cash" delta="+12.4%" trend="up" :hint="__('lang_v1.kk_sg_vs_last_week')" />
                <x-kk.stat :label="__('lang_v1.kk_sg_orders')" value="128" icon="receipt" tone="blue" delta="+8.2%" trend="up" :hint="__('lang_v1.kk_sg_this_week')" />
                <x-kk.stat :label="__('lang_v1.kk_sg_basket')" :value="$kk_money(33516, true)" :full="$kk_money(33516)" icon="cart" tone="violet" delta="-2.1%" trend="down" :hint="__('lang_v1.kk_sg_per_order')" />
                <x-kk.stat :label="__('lang_v1.kk_sg_credit')" :value="$kk_money(1010000, true)" :full="$kk_money(1010000)" icon="wallet" tone="amber" :delta="__('lang_v1.kk_sg_accounts', ['count' => 4])" :hint="__('lang_v1.kk_sg_follow_up')" />
            </div>
        </x-kk.card>

        <div class="kk-sg-grid kk-sg-grid--two">
            <x-kk.card :title="__('lang_v1.kk_sg_buttons')" icon="check">
                <div class="kk-sg-row">
                    <button type="button" class="tw-dw-btn tw-dw-btn-primary">@lang('lang_v1.kk_sg_primary')</button>
                    <button type="button" class="tw-dw-btn tw-dw-btn-outline">@lang('lang_v1.kk_sg_secondary')</button>
                    <button type="button" class="tw-dw-btn tw-dw-btn-error">@lang('lang_v1.kk_sg_danger')</button>
                    <a href="#" class="kk-link">@lang('lang_v1.kk_sg_link')</a>
                </div>
            </x-kk.card>

            <x-kk.card :title="__('lang_v1.kk_sg_badges')" icon="check">
                <div class="kk-sg-row">
                    <x-kk.badge tone="success">@lang('lang_v1.paid')</x-kk.badge>
                    <x-kk.badge tone="info">@lang('lang_v1.partial')</x-kk.badge>
                    <x-kk.badge tone="warning">@lang('lang_v1.due')</x-kk.badge>
                    <x-kk.badge tone="danger">@lang('lang_v1.overdue')</x-kk.badge>
                    <x-kk.badge tone="brand" dot>@lang('lang_v1.kk_sg_brand')</x-kk.badge>
                    <x-kk.badge>@lang('lang_v1.kk_sg_neutral')</x-kk.badge>
                </div>
            </x-kk.card>
        </div>

        <div class="kk-sg-grid kk-sg-grid--two">
            <x-kk.card :title="__('lang_v1.kk_sg_empty')" icon="inbox">
                <x-kk.empty icon="inbox" :title="__('lang_v1.kk_sg_empty_title')" :text="__('lang_v1.kk_sg_empty_text')" />
            </x-kk.card>

            <x-kk.card :title="__('lang_v1.kk_sg_icons')" icon="store">
                <div class="kk-sg-icons">
                    @foreach (['cart', 'cash', 'receipt', 'users', 'box', 'alert', 'clock', 'wallet', 'truck', 'return', 'chart', 'trend-up', 'trend-down', 'search', 'plus', 'download', 'calendar', 'check', 'inbox', 'arrow-right', 'filter', 'store'] as $icon)
                        <span title="{{ $icon }}"><x-kk.icon :name="$icon" size="20" /><small>{{ $icon }}</small></span>
                    @endforeach
                </div>
            </x-kk.card>
        </div>

        <x-kk.card :title="__('lang_v1.kk_sg_table')" :subtitle="__('lang_v1.kk_sg_table_sub')" icon="receipt">
            <table class="table" id="kk_sg_table">
                <thead>
                    <tr>
                        <th>@lang('messages.action')</th>
                        <th>@lang('messages.date')</th>
                        <th>@lang('sale.invoice_no')</th>
                        <th>@lang('sale.customer_name')</th>
                        <th>@lang('sale.location')</th>
                        <th>@lang('sale.payment_status')</th>
                        <th>@lang('lang_v1.payment_method')</th>
                        <th>@lang('sale.total_amount')</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ([['paid', 'bg-light-green', 47500], ['partial', 'bg-aqua', 201000], ['due', 'bg-yellow', 129000], ['overdue', 'bg-red', 30700]] as $i => [$status, $class, $total])
                        <tr>
                            <td><button type="button" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline tw-dw-btn-info dropdown-toggle">@lang('messages.actions')</button></td>
                            <td>{{ @format_datetime(now()->subDays($i)->setTime(10, 10 + $i)->toDateTimeString()) }}</td>
                            <td>SAMPLE-{{ 1001 + $i }}</td>
                            <td>@lang('lang_v1.kk_sg_customer') {{ $i + 1 }}</td>
                            <td>{{ session('business.name') }}</td>
                            <td><span class="label {{ $class }}">@lang('lang_v1.' . $status)</span></td>
                            <td>@lang('lang_v1.cash')</td>
                            <td><span class="display_currency" data-currency_symbol="true">{{ $total }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-kk.card>
    </section>
@endsection

@section('css')
    <style>
        body.kk-admin .kk-sg-grid { display: grid; gap: 16px; }
        body.kk-admin .kk-sg-grid--stats { grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 12px; }
        body.kk-admin .kk-sg-grid--two { grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); }
        body.kk-admin .kk-sg-row { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
        body.kk-admin .kk-sg-icons { display: grid; grid-template-columns: repeat(auto-fill, minmax(84px, 1fr)); gap: 8px; }
        body.kk-admin .kk-sg-icons span { display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 10px 4px; border-radius: 10px; color: var(--ink-2); }
        body.kk-admin .kk-sg-icons span:hover { background: var(--surface-2); }
        body.kk-admin .kk-sg-icons small { color: var(--ink-3); font-size: 11px; }
    </style>
@endsection

@section('javascript')
    <script>
        $(document).ready(function() {
            $('#kk_sg_table').DataTable({ paging: true, pageLength: 25, ordering: true });
            __currency_convert_recursively($('#kk_sg_table'));
        });
    </script>
@endsection
