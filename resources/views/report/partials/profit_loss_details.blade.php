{{-- Profit / Loss figures (loaded by updateProfitLoss in public/js/app.js): summary strip,
     then Costs and Income ledgers side by side, then the Result. kk-admin.css "Report pages". --}}
@php
    $kk_cogs = ($data['opening_stock'] + $data['total_purchase']) - $data['closing_stock'];
@endphp
<div class="col-xs-12">
    <div class="kk-c-strip">
        <x-kk.stat size="compact" icon="cart" :label="__('home.total_sell')" :money="$data['total_sell']" />
        <x-kk.stat size="compact" icon="box" tone="neutral" :label="__('lang_v1.cogs')" :money="$kk_cogs" />
        <x-kk.stat size="compact" icon="wallet" tone="neutral" :label="__('report.total_expense')" :money="$data['total_expense']" />
        <x-kk.stat size="compact" icon="chart" lead :tone="$data['net_profit'] < 0 ? 'red' : 'brand'" :label="__('report.net_profit')" :money="$data['net_profit']" />
    </div>
</div>

<div class="col-md-6 kk-c-pl-col">
    @include('report.partials.opening_stock_report_table')
</div>

<div class="col-md-6 kk-c-pl-col">
    @include('report.partials.clossing_stock_report_table')
</div>

<div class="col-xs-12 kk-c-pl-result">
    @include('report.partials.net_gross_profit_report_details')
</div>
