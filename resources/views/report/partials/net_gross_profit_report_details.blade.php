{{-- P&L: the result. Cost of goods sold, gross profit and net profit, each with its formula;
     then the tax summary (for information only: the P&L uses figures before tax). --}}
@php
    $kk_cogs = ($data['opening_stock'] + $data['total_purchase']) - $data['closing_stock'];
    $kk_has_sales = !empty($data['total_sell']) && $data['total_sell'] != 0;
    $kk_pct = function ($v) use ($data) {
        return __('lang_v1.kk_rep_pct_of_sales', ['pct' => number_format(($v / $data['total_sell']) * 100, 1, session('currency')['decimal_separator'] ?? '.', '')]);
    };
    $kk_gross_help = '(' . __('lang_v1.total_sell_price') . ' - ' . __('lang_v1.total_purchase_price') . ')';
    foreach ($data['gross_profit_label'] as $val) {
        $kk_gross_help .= ' + ' . $val;
    }
    $kk_plus = [__('lang_v1.total_sell_shipping_charge'), __('lang_v1.sell_additional_expense'), __('report.total_stock_recovered'),
        __('lang_v1.total_purchase_discount'), __('lang_v1.total_sell_round_off'), __('lang_v1.total_sell_return_discount')];
    foreach ($data['right_side_module_data'] as $module_data) {
        if (!empty($module_data['add_to_net_profit'])) $kk_plus[] = $module_data['label'];
    }
    $kk_minus = [__('report.total_stock_adjustment'), __('report.total_expense'), __('lang_v1.total_purchase_shipping_charge'),
        __('lang_v1.total_transfer_shipping_charge'), __('lang_v1.purchase_additional_expense'), __('lang_v1.total_sell_discount'), __('lang_v1.total_reward_amount')];
    foreach ($data['left_side_module_data'] as $module_data) {
        if (!empty($module_data['add_to_net_profit'])) $kk_minus[] = $module_data['label'];
    }
    $kk_net_help = __('lang_v1.gross_profit') . ' + (' . implode(' + ', $kk_plus) . ') - (' . implode(' + ', $kk_minus) . ')';
@endphp
<x-kk.card :title="__('lang_v1.kk_rep_result')" icon="chart" class="kk-c-ledger-card">
    <x-kk.ledger class="kk-c-ledger--result">
        <x-kk.ledger-row variant="total" :label="__('lang_v1.cogs')" :amount="$kk_cogs" :signed="false" :help="__('lang_v1.cogs_help_text')" />
        <x-kk.ledger-row variant="brand" :label="__('lang_v1.gross_profit')" :amount="$data['gross_profit']"
            :badge="$kk_has_sales ? $kk_pct($data['gross_profit']) : null" :help="$kk_gross_help" />
        <x-kk.ledger-row variant="grand" :label="__('report.net_profit')" :amount="$data['net_profit']"
            :badge="$kk_has_sales ? $kk_pct($data['net_profit']) : null" :help="$kk_net_help" />
    </x-kk.ledger>

    @if (!empty($data['total_sell_tax']) || !empty($data['total_purchase_tax']))
        <h3 class="kk-c-ledger-heading">@lang('lang_v1.tax_summary')</h3>
        <x-kk.ledger>
            <x-kk.ledger-row :label="__('lang_v1.tax_collected_on_sales')" :amount="$data['total_sell_tax']" />
            <x-kk.ledger-row :label="__('lang_v1.tax_paid_on_purchases')" :amount="$data['total_purchase_tax']" />
            <x-kk.ledger-row variant="total" :signed="false" :label="__('lang_v1.net_tax_liability')"
                :amount="$data['total_sell_tax'] - $data['total_purchase_tax']" :help="__('lang_v1.tax_summary_help')" />
        </x-kk.ledger>
    @endif
</x-kk.card>
