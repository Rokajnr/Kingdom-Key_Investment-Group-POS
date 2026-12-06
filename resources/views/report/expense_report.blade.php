@extends('layouts.app')
@section('title', __('report.expense_report'))

@section('content')
@php
    // Summary strip (Sprint 4). Money stays raw here; display_currency formats it with the business settings.
    $kk_total = collect($expenses)->sum(fn ($e) => (float) $e['total_expense']);
    $kk_top = collect($expenses)->sortByDesc(fn ($e) => (float) $e['total_expense'])->first();
    $kk_with_spend = collect($expenses)->filter(fn ($e) => (float) $e['total_expense'] != 0)->count();
    $kk_daily = $kk_range['days'] > 0 ? $kk_total / $kk_range['days'] : 0;
    $kk_prev = $kk_range['prev_total'];
    $kk_change = $kk_prev != 0 ? (($kk_total - $kk_prev) / abs($kk_prev)) * 100 : null;
    $kk_dec = session('currency')['decimal_separator'] ?? '.';
    $kk_fmt_date = fn ($d) => \Carbon::parse($d)->format(session('business.date_format') ?: 'Y-m-d');
@endphp

<x-kk.report-header :title="__('report.expense_report')"
    :subtitle="$kk_fmt_date($kk_range['from']) . ' – ' . $kk_fmt_date($kk_range['to'])" filters />

<!-- Main content -->
<section class="content">
    <div class="row no-print">
        <div class="col-md-12">
            @component('components.filters', ['title' => __('report.filters')])
              {!! Form::open(['url' => action([\App\Http\Controllers\ReportController::class, 'getExpenseReport']), 'method' => 'get' ]) !!}
                <div class="col-md-4">
                    <div class="form-group">
                        {!! Form::label('location_id',  __('purchase.business_location') . ':') !!}
                        {!! Form::select('location_id', $business_locations, null, ['class' => 'form-control select2', 'style' => 'width:100%']); !!}
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        {!! Form::label('category_id', __('category.category').':') !!}
                        {!! Form::select('category', $categories, null, ['placeholder' =>
                        __('report.all'), 'class' => 'form-control select2', 'style' => 'width:100%', 'id' => 'category_id']); !!}
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        {!! Form::label('trending_product_date_range', __('report.date_range') . ':') !!}
                        {!! Form::text('date_range', null , ['placeholder' => __('lang_v1.select_a_date_range'), 'class' => 'form-control', 'id' => 'trending_product_date_range', 'readonly']); !!}
                    </div>
                </div>
                <div class="col-sm-12">
                  <button type="submit" class="tw-dw-btn tw-dw-btn-primary tw-dw-btn-sm tw-text-white pull-right">@lang('report.apply_filters')</button>
                </div>
                {!! Form::close() !!}
            @endcomponent
        </div>
    </div>

    <div class="kk-c-strip">
        <x-kk.stat size="compact" lead icon="wallet" :label="__('lang_v1.kk_rep_expense_total')" :money="$kk_total"
            :delta="$kk_change === null ? null : (($kk_change > 0 ? '+' : '') . number_format($kk_change, 1, $kk_dec, '') . '%')"
            :trend="$kk_change === null ? null : ($kk_change > 0 ? 'up' : ($kk_change < 0 ? 'down' : 'flat'))" inverse
            :hint="$kk_change === null ? null : __('lang_v1.kk_rep_vs_previous')" />
        <x-kk.stat size="compact" icon="tag" tone="neutral" :label="__('lang_v1.kk_rep_expense_top')"
            :value="$kk_top ? ($kk_top['category'] ?? __('report.others')) : '–'"
            :hint="$kk_top && $kk_total != 0 ? __('lang_v1.kk_rep_of_total', ['pct' => number_format(((float) $kk_top['total_expense'] / $kk_total) * 100, 0, $kk_dec, '')]) : null" />
        <x-kk.stat size="compact" icon="inbox" tone="neutral" :label="__('lang_v1.kk_rep_expense_count')" :value="(string) $kk_with_spend" />
        <x-kk.stat size="compact" icon="calendar" tone="neutral" :label="__('lang_v1.kk_rep_expense_daily')" :money="$kk_daily"
            :hint="trans_choice('lang_v1.kk_rep_over_days', $kk_range['days'], ['count' => $kk_range['days']])" />
    </div>

    @include('report.partials.kk-rank-chart', [
        'kind' => 'money',
        'rows' => $kk_rows,
        'title' => __('lang_v1.kk_chart_title_expense'),
        'subtitle' => __('lang_v1.kk_chart_sub_expense'),
        'aria' => __('lang_v1.kk_chart_aria_expense'),
        'empty' => __('lang_v1.kk_chart_empty_expense'),
        'emptyText' => __('lang_v1.kk_chart_empty_expense_text'),
        'describedBy' => 'expense_report_table',
        'showTable' => false,
    ])

    <x-kk.card :title="__('expense.expense_categories')" icon="receipt">
        <table class="table" id="expense_report_table">
            <thead>
                <tr>
                    <th>@lang( 'expense.expense_categories' )</th>
                    <th class="text-right">@lang( 'report.total_expense' )</th>
                </tr>
            </thead>
            <tbody>
                @foreach($expenses as $expense)
                    <tr>
                        <td>{{$expense['category'] ?? __('report.others')}}</td>
                        <td class="text-right"><span class="display_currency" data-currency_symbol="true">{{$expense['total_expense']}}</span></td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td>@lang('sale.total')</td>
                    <td class="text-right"><span class="display_currency" data-currency_symbol="true">{{$kk_total}}</span></td>
                </tr>
            </tfoot>
        </table>
    </x-kk.card>

</section>
<!-- /.content -->

@endsection

@section('css')
    <link rel="stylesheet" href="{{ asset('css/kk-charts.css?v=' . $asset_v) }}">
@endsection

@section('javascript')
    <script src="{{ asset('js/report.js?v=' . $asset_v) }}"></script>
    <script src="{{ asset('js/vendor/apexcharts/apexcharts.min.js?v=' . $asset_v) }}"></script>
    <script src="{{ asset('js/kk-charts.js?v=' . $asset_v) }}"></script>
@endsection
