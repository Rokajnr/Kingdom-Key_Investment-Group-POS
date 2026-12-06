{{--
    Dashboard sales chart: one card, two views (last 30 days / this financial year).
    Needs $sells_chart_1, $sells_chart_2, $kk_chart_dates, $kk_chart_months, $kk_fy from HomeController.
    Page must load css/kk-charts.css, then apexcharts.min.js and js/kk-charts.js (see KKCharts).
--}}
@if (isset($sells_chart_1) && isset($sells_chart_2))
    @php
        $kkSeries = function ($chart) {
            // ConsoleTVs datasets are objects (DatasetClass: ->name, ->values), not arrays
            return collect($chart->datasets)->map(function ($d) {
                return ['name' => (string) $d->name, 'values' => array_map('floatval', (array) $d->values)];
            })->values()->all();
        };
        $kkPayload = [
            'days' => [
                'dates' => array_values($kk_chart_dates ?? []),
                'labels' => array_values($sells_chart_1->labels ?? []),
                'series' => $kkSeries($sells_chart_1),
            ],
            'months' => [
                'dates' => array_values($kk_chart_months ?? []),
                'labels' => array_values($sells_chart_2->labels ?? []),
                'series' => $kkSeries($sells_chart_2),
            ],
            'fy' => $kk_fy ?? null,
            'text' => [
                'sales' => __('lang_v1.kk_chart_sales'),
                'other' => __('lang_v1.kk_chart_other'),
                'total' => __('lang_v1.kk_chart_total'),
                'date' => __('lang_v1.kk_chart_date'),
                'month' => __('lang_v1.kk_chart_month'),
                'sub_days' => __('lang_v1.kk_chart_sub_30'),
                'sub_months' => __('lang_v1.kk_chart_sub_fy'),
                'empty_days' => __('lang_v1.kk_chart_empty_30'),
                'empty_months' => __('lang_v1.kk_chart_empty_fy'),
                'empty_text' => __('lang_v1.kk_chart_empty_text'),
                'k' => __('lang_v1.kk_chart_k'),
                'm' => __('lang_v1.kk_chart_m'),
                'aria' => __('lang_v1.kk_chart_aria'),
            ],
        ];
    @endphp

    <x-kk.card class="kk-ch" :title="__('lang_v1.kk_chart_title')" data-kk-sales-chart>
        <x-slot:actions>
            <div class="kk-ch-switch" role="group" aria-label="{{ __('lang_v1.kk_chart_switch') }}">
                <button type="button" class="kk-ch-switch-btn is-on" data-kk-view="days" aria-pressed="true">{{ __('lang_v1.kk_chart_30') }}</button>
                <button type="button" class="kk-ch-switch-btn" data-kk-view="months" aria-pressed="false">{{ __('lang_v1.kk_chart_fy') }}</button>
            </div>
        </x-slot:actions>

        <p class="kk-ch-sub" data-kk-sub></p>
        <div class="kk-ch-plot" data-kk-plot></div>
        <div class="kk-ch-empty" data-kk-empty hidden></div>

        <details class="kk-ch-details" data-kk-details>
            <summary>{{ __('lang_v1.kk_chart_show_table') }}</summary>
            <div class="kk-ch-tablewrap" tabindex="0" data-kk-table></div>
        </details>

        <script type="application/json" data-kk-chart-data>@json($kkPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</script>
    </x-kk.card>
@endif
