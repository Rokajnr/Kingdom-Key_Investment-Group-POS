@extends('layouts.app')
@section('title', __('report.trending_products'))

@section('content')

@php
    // Summary strip (Sprint 4). Units are only added up when every product shown uses the same unit.
    $kk_list = collect($kk_rows)->sortByDesc('value')->values();
    $kk_best = $kk_list->first();
    $kk_one_unit = $kk_list->count() > 0 && $kk_list->pluck('unit')->unique()->count() === 1;
    $kk_units = $kk_list->sum('value');
    $kk_dec = session('currency')['decimal_separator'] ?? '.';
    $kk_qty = fn ($v) => rtrim(rtrim(number_format($v, session('business.quantity_precision', 2), $kk_dec, session('currency')['thousand_separator'] ?? ','), '0'), $kk_dec);
    $kk_fmt_date = fn ($d) => \Carbon::parse($d)->format(session('business.date_format') ?: 'Y-m-d');
    $kk_sub = !empty($kk_range['from'])
        ? __('lang_v1.kk_chart_sub_trending', ['from' => $kk_fmt_date($kk_range['from']), 'to' => $kk_fmt_date($kk_range['to'])])
        : __('lang_v1.kk_chart_sub_trending_all');
@endphp

<x-kk.report-header :title="__('report.trending_products')" :subtitle="$kk_sub" filters />

<!-- Main content -->
<section class="content">
    <div class="row no-print">
        <div class="col-md-12">
            @component('components.filters', ['title' => __('report.filters')])
              {!! Form::open(['url' => action([\App\Http\Controllers\ReportController::class, 'getTrendingProducts']), 'method' => 'get' ]) !!}
                <div class="col-md-3">
                    <div class="form-group">
                        {!! Form::label('location_id',  __('purchase.business_location') . ':') !!}
                        {!! Form::select('location_id', $business_locations, null, ['class' => 'form-control select2', 'style' => 'width:100%']); !!}
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        {!! Form::label('category_id', __('product.category') . ':') !!}
                        {!! Form::select('category', $categories, null, ['placeholder' => __('messages.all'), 'class' => 'form-control select2', 'style' => 'width:100%', 'id' => 'category_id']); !!}
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        {!! Form::label('sub_category_id', __('product.sub_category') . ':') !!}
                        {!! Form::select('sub_category', array(), null, ['placeholder' => __('messages.all'), 'class' => 'form-control select2', 'style' => 'width:100%', 'id' => 'sub_category_id']); !!}
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        {!! Form::label('brand', __('product.brand') . ':') !!}
                        {!! Form::select('brand', $brands, null, ['placeholder' => __('messages.all'), 'class' => 'form-control select2', 'style' => 'width:100%']); !!}
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        {!! Form::label('unit', __('product.unit') . ':') !!}
                        {!! Form::select('unit', $units, null, ['placeholder' => __('messages.all'), 'class' => 'form-control select2', 'style' => 'width:100%']); !!}
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        {!! Form::label('trending_product_date_range',__('report.date_range') .  ':') !!}
                        {!! Form::text('date_range', null, ['placeholder' => __('lang_v1.select_a_date_range'), 'class' => 'form-control', 'id' => 'trending_product_date_range', 'readonly']); !!}
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        {!! Form::label('limit', __('lang_v1.no_of_products') . ':') !!} @show_tooltip(__('tooltip.no_of_products_for_trending_products'))
                        {!! Form::number('limit', 5, ['placeholder' => __('lang_v1.no_of_products'), 'class' => 'form-control', 'min' => 1, 'data-kk-default' => 5]); !!}
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        {!! Form::label('product_type', __('product.product_type') . ':') !!}
                        {!! Form::select('product_type', ['single' => __('lang_v1.single'), 'variable' => __('lang_v1.variable'), 'combo' => __('lang_v1.combo')], request()->input('product_type'), ['placeholder' => __('messages.all'), 'class' => 'form-control select2', 'style' => 'width:100%']); !!}
                    </div>
                </div>
                <div class="col-sm-12">
                  <button type="submit" class="tw-dw-btn tw-dw-btn-primary tw-text-white pull-right">@lang('report.apply_filters')</button>
                </div> 
                {!! Form::close() !!}
            @endcomponent
        </div>
    </div>
    <div class="kk-c-strip">
        <x-kk.stat size="compact" lead icon="trend-up" :label="__('lang_v1.kk_rep_best_seller')"
            :value="$kk_best ? $kk_best['label'] : '–'"
            :hint="$kk_best ? $kk_qty($kk_best['value']) . ' ' . $kk_best['unit'] : null" />
        @if ($kk_one_unit)
            <x-kk.stat size="compact" icon="box" tone="neutral" :label="__('lang_v1.kk_rep_units_shown')"
                :value="$kk_qty($kk_units) . ' ' . $kk_best['unit']" :hint="__('lang_v1.kk_rep_across_products')" />
            <x-kk.stat size="compact" icon="percent" tone="neutral" :label="__('lang_v1.kk_rep_top_share')"
                :value="$kk_units != 0 ? number_format(($kk_best['value'] / $kk_units) * 100, 0, $kk_dec, '') . '%' : '–'"
                :hint="__('lang_v1.kk_rep_of_units_shown')" />
        @endif
        <x-kk.stat size="compact" icon="inbox" tone="neutral" :label="__('lang_v1.kk_rep_products_shown')" :value="(string) $kk_list->count()" />
    </div>

    @include('report.partials.kk-rank-chart', [
        'kind' => 'quantity',
        'rows' => $kk_rows,
        'title' => __('report.top_trending_products'),
        'subtitle' => trim(preg_replace('/\s+/', ' ', strip_tags(__('tooltip.top_trending_products')))),
        'aria' => __('lang_v1.kk_chart_aria_trending'),
        'empty' => __('lang_v1.kk_chart_empty_trending'),
        'emptyText' => __('lang_v1.kk_chart_empty_trending_text'),
        'showTable' => true,
    ])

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