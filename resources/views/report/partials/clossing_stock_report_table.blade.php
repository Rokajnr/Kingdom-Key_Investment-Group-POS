{{-- P&L: revenue and income (a ledger card). --}}
<x-kk.card :title="__('lang_v1.revenue_and_income')" icon="trend-up" class="kk-c-ledger-card">
    <x-kk.ledger>
        <x-kk.ledger-row :label="__('report.closing_stock')" :note="__('lang_v1.by_purchase_price')" :amount="$data['closing_stock']" />
        <x-kk.ledger-row :label="__('report.closing_stock')" :note="__('lang_v1.by_sale_price')">
            @if (isset($stocks['closing_stock_by_sp']))
                <span class="display_currency" data-currency_symbol="true">{{ $stocks['closing_stock_by_sp'] }}</span>
            @else
                <span id="closing_stock_by_sp"><span class="kk-skel kk-skel--val" aria-hidden="true"></span><span class="sr-only">@lang('lang_v1.kk_rep_loading')</span></span>
            @endif
        </x-kk.ledger-row>
        <x-kk.ledger-row variant="total" :label="__('home.total_sell')" :note="__('product.exc_of_tax') . ', ' . __('sale.discount')" :amount="$data['total_sell']" />
        @if (count($data['total_sell_by_subtype']) > 1)
            @foreach ($data['total_sell_by_subtype'] as $sell)
                <x-kk.ledger-row variant="sub" :label="!empty($sell->sub_type) ? ucfirst($sell->sub_type) : __('home.total_sell')" :amount="$sell->total_before_tax" />
            @endforeach
        @endif
        <x-kk.ledger-row :label="__('lang_v1.total_sell_shipping_charge')" :amount="$data['total_sell_shipping_charge']" />
        <x-kk.ledger-row :label="__('lang_v1.sell_additional_expense')" :amount="$data['total_sell_additional_expense']" />
        <x-kk.ledger-row :label="__('report.total_stock_recovered')" :amount="$data['total_recovered']" />
        <x-kk.ledger-row :label="__('lang_v1.total_purchase_return')" :amount="$data['total_purchase_return']" />
        <x-kk.ledger-row :label="__('lang_v1.total_purchase_discount')" :amount="$data['total_purchase_discount']" />
        <x-kk.ledger-row :label="__('lang_v1.total_sell_round_off')" :amount="$data['total_sell_round_off']" />
        <x-kk.ledger-row :label="__('lang_v1.total_sell_return_discount')" :amount="$data['total_sell_return_discount']" />
        @foreach ($data['right_side_module_data'] as $module_data)
            <x-kk.ledger-row :label="$module_data['label']" :amount="$module_data['value']" />
        @endforeach
    </x-kk.ledger>
</x-kk.card>
