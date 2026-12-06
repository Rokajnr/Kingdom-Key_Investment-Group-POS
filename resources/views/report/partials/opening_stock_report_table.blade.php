{{-- P&L: costs and deductions (a ledger card). --}}
@php
    $kk_exp_cats = $data['expenses_by_category'] ?? [];
    $kk_has_exp_cats = !empty($kk_exp_cats) && count($kk_exp_cats) > 0;
@endphp
<x-kk.card :title="__('lang_v1.costs_and_deductions')" icon="trend-down" class="kk-c-ledger-card">
    <x-kk.ledger>
        <x-kk.ledger-row :label="__('report.opening_stock')" :note="__('lang_v1.by_purchase_price')" :amount="$data['opening_stock']" />
        <x-kk.ledger-row :label="__('report.opening_stock')" :note="__('lang_v1.by_sale_price')">
            @if (isset($stocks['opening_stock_by_sp']))
                <span class="display_currency" data-currency_symbol="true">{{ $stocks['opening_stock_by_sp'] }}</span>
            @else
                <span id="opening_stock_by_sp"><span class="kk-skel kk-skel--val" aria-hidden="true"></span><span class="sr-only">@lang('lang_v1.kk_rep_loading')</span></span>
            @endif
        </x-kk.ledger-row>
        <x-kk.ledger-row variant="total" :label="__('home.total_purchase')" :note="__('product.exc_of_tax') . ', ' . __('sale.discount')" :amount="$data['total_purchase']" />
        <x-kk.ledger-row :label="__('report.total_stock_adjustment')" :amount="$data['total_adjustment']" />
        <x-kk.ledger-row :label="__('report.total_expense')" :amount="$data['total_expense']">
            @if ($kk_has_exp_cats)
                <x-slot:extra>
                    <button type="button" class="kk-link kk-c-ledger-toggle" aria-expanded="false" data-kk-ledger-toggle="kk_pl_expense_cats">
                        @lang('lang_v1.details')
                        <x-kk.icon name="chevron-down" size="14" />
                    </button>
                </x-slot:extra>
            @endif
        </x-kk.ledger-row>
        @if ($kk_has_exp_cats)
            @foreach ($kk_exp_cats as $expense_cat)
                <x-kk.ledger-row variant="sub" group="kk_pl_expense_cats" :label="$expense_cat->category_name ?: __('report.others')" :amount="$expense_cat->category_total" />
            @endforeach
        @endif
        <x-kk.ledger-row :label="__('lang_v1.total_purchase_shipping_charge')" :amount="$data['total_purchase_shipping_charge']" />
        <x-kk.ledger-row :label="__('lang_v1.purchase_additional_expense')" :amount="$data['total_purchase_additional_expense']" />
        <x-kk.ledger-row :label="__('lang_v1.total_transfer_shipping_charge')" :amount="$data['total_transfer_shipping_charges']" />
        <x-kk.ledger-row :label="__('lang_v1.total_sell_discount')" :amount="$data['total_sell_discount']" />
        <x-kk.ledger-row :label="__('lang_v1.total_reward_amount')" :amount="$data['total_reward_amount']" />
        <x-kk.ledger-row :label="__('lang_v1.total_sell_return')" :amount="$data['total_sell_return']" />
        @foreach ($data['left_side_module_data'] as $module_data)
            <x-kk.ledger-row :label="$module_data['label']" :amount="$module_data['value']" />
        @endforeach
    </x-kk.ledger>
</x-kk.card>
