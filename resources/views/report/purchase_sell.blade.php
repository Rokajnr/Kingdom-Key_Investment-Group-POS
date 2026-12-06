@extends('layouts.app')
@section('title', __( 'report.purchase_sell' ))

@section('content')

<x-kk.report-header :title="__('report.purchase_sell')">
    <x-slot:controls>
        <x-kk.report-location id="purchase_sell_location_filter" :locations="$business_locations" />
        <x-kk.range-button id="purchase_sell_date_filter" />
    </x-slot:controls>
</x-kk.report-header>

<!-- Main content: figures filled by updatePurchaseSell (public/js/report.js) -->
<section class="content">
    <div class="kk-c-strip">
        <x-kk.stat size="compact" lead icon="cart" :label="__('report.total_sell')" value-class="total_sell" />
        <x-kk.stat size="compact" icon="truck" tone="neutral" :label="__('report.total_purchase')" value-class="total_purchase" />
        <x-kk.stat size="compact" icon="clock" tone="amber" :label="__('report.sell_due')" value-class="sell_due" />
        <x-kk.stat size="compact" icon="clock" tone="amber" :label="__('report.purchase_due')" value-class="purchase_due" />
        <x-kk.stat size="compact" icon="chart" tone="neutral" :label="__('report.sell_minus_purchase')" value-class="sell_minus_purchase" />
    </div>

    <div class="row kk-c-row-eq">
        <div class="col-md-6">
            <x-kk.card :title="__('sale.sells')" icon="trend-up">
                <x-kk.ledger>
                    <x-kk.ledger-row :label="__('report.total_sell')"><span class="total_sell"><span class="kk-skel kk-skel--val"></span></span></x-kk.ledger-row>
                    <x-kk.ledger-row :label="__('report.sell_inc_tax')"><span class="sell_inc_tax"><span class="kk-skel kk-skel--val"></span></span></x-kk.ledger-row>
                    <x-kk.ledger-row :label="__('lang_v1.total_sell_return_inc_tax')"><span class="total_sell_return"><span class="kk-skel kk-skel--val"></span></span></x-kk.ledger-row>
                    <x-kk.ledger-row variant="total" :label="__('report.sell_due')" :help="__('tooltip.sell_due')"><span class="sell_due"><span class="kk-skel kk-skel--val"></span></span></x-kk.ledger-row>
                </x-kk.ledger>
            </x-kk.card>
        </div>
        <div class="col-md-6">
            <x-kk.card :title="__('purchase.purchases')" icon="trend-down">
                <x-kk.ledger>
                    <x-kk.ledger-row :label="__('report.total_purchase')"><span class="total_purchase"><span class="kk-skel kk-skel--val"></span></span></x-kk.ledger-row>
                    <x-kk.ledger-row :label="__('report.purchase_inc_tax')"><span class="purchase_inc_tax"><span class="kk-skel kk-skel--val"></span></span></x-kk.ledger-row>
                    <x-kk.ledger-row :label="__('lang_v1.total_purchase_return_inc_tax')"><span class="purchase_return_inc_tax"><span class="kk-skel kk-skel--val"></span></span></x-kk.ledger-row>
                    <x-kk.ledger-row variant="total" :label="__('report.purchase_due')" :help="__('tooltip.purchase_due')"><span class="purchase_due"><span class="kk-skel kk-skel--val"></span></span></x-kk.ledger-row>
                </x-kk.ledger>
            </x-kk.card>
        </div>
    </div>

    <x-kk.card :title="__('lang_v1.overall')" :subtitle="trim(strip_tags(preg_replace('/<br\s*\/?>/i', ' · ', __('tooltip.over_all_sell_purchase'))))" icon="chart">
        <x-kk.ledger class="kk-c-ledger--result">
            <x-kk.ledger-row variant="brand" :label="__('report.sell_minus_purchase')"
                :help="'(' . __('business.sale') . ' - ' . __('lang_v1.sell_return') . ') - (' . __('lang_v1.purchase') . ' - ' . __('lang_v1.purchase_return') . ')'">
                <span class="sell_minus_purchase"><span class="kk-skel kk-skel--val"></span></span>
            </x-kk.ledger-row>
            <x-kk.ledger-row variant="total" :label="__('report.difference_due')"><span class="difference_due"><span class="kk-skel kk-skel--val"></span></span></x-kk.ledger-row>
        </x-kk.ledger>
    </x-kk.card>
</section>
<!-- /.content -->
@stop
@section('javascript')
<script src="{{ asset('js/report.js?v=' . $asset_v) }}"></script>

@endsection
