{{--
    Ranked horizontal bars (Expense report, Trending products): KKCharts.rankBars in public/js/kk-charts.js.
    $kind: money | quantity. $rows: [{label, value, sub?, unit?, other?}] (largest first is done in JS).
    $title, $subtitle, $aria, $empty (title), $emptyText. $showTable: a "Show as table" disclosure.
    $describedBy: id of a table on the page that holds the same figures (when there is no disclosure).
    The page loads css/kk-charts.css, apexcharts.min.js and js/kk-charts.js.
--}}
@php
    $kkPayload = [
        'kind' => $kind,
        'rows' => array_values($rows),
        'text' => [
            'aria' => $aria,
            'empty' => $empty,
            'empty_text' => $emptyText,
            'other' => __('lang_v1.kk_chart_other'),
            'total' => __('lang_v1.kk_chart_total'),
            'rank' => __('lang_v1.kk_chart_rank'),
            'share' => __('lang_v1.kk_chart_share'),
            'product' => __('lang_v1.kk_chart_product'),
            'sku' => __('lang_v1.kk_chart_sku'),
            'units' => __('lang_v1.kk_chart_units'),
            'category' => __('lang_v1.kk_chart_category'),
            'k' => __('lang_v1.kk_chart_k'),
            'm' => __('lang_v1.kk_chart_m'),
        ],
    ];
@endphp
<x-kk.card class="kk-ch kk-ch--rank" :title="$title" :subtitle="$subtitle" icon="chart" data-kk-rank-chart>
    <div class="kk-ch-plot" data-kk-plot @if (!empty($describedBy)) aria-describedby="{{ $describedBy }}" @endif></div>
    <div class="kk-ch-empty" data-kk-empty hidden></div>
    @if (!empty($showTable))
        <details class="kk-ch-details" data-kk-details>
            <summary>{{ __('lang_v1.kk_chart_show_table') }}</summary>
            <div class="kk-ch-tablewrap" tabindex="0" data-kk-table></div>
        </details>
    @endif
    <script type="application/json" data-kk-chart-data>@json($kkPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</script>
</x-kk.card>
