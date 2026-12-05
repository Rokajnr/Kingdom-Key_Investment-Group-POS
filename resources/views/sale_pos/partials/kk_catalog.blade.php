{{--
    Product side of the POS, laid out like the Kingdom Key prototype: heading,
    search, category chips, then the product grid.

    pos.js still loads the tiles: get_product_suggestion_list() fills
    #product_list_items, scrolling #product_list_body loads the next page, and
    get_featured_products() fills #featured_products_box. The chips set pos.js's
    global_p_category_id / global_brand_id (pos_layout_script).
--}}
@php
    $kk_show_grid = empty($pos_settings['hide_product_suggestion']) && empty($only_payment);
    $featured_products_count = !empty($featured_products) ? count($featured_products) : 0;
@endphp
<div class="kk-catalog-head">
    <div>
        <h2>@lang('lang_v1.pos_build_sale')</h2>
        <p class="kk-sub">@lang('lang_v1.pos_build_sale_hint')</p>
    </div>
    <button type="button" class="kk-btn kk-btn--secondary kk-btn--sm kk-review-btn" data-kk-cart-open>
        <svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2.5 3.5h2.6l2.4 11.2a1.5 1.5 0 0 0 1.5 1.2h8.6a1.5 1.5 0 0 0 1.5-1.1l1.6-6.8H6.1"/></svg>
        <span>@lang('lang_v1.pos_review_sale')</span>
    </button>
</div>

<div class="kk-tools">
    @include('sale_pos.partials.kk_product_search')

    @if ($kk_show_grid)
        <div class="kk-chip-strip-wrap">
            <div class="kk-chip-strip" role="group" aria-label="@lang('category.categories')">
                <button type="button" class="kk-chip is-active" data-kk-cat="all" aria-pressed="true">@lang('lang_v1.pos_all_products')</button>
                <button type="button" class="kk-chip kk-chip--featured" id="show_featured_products" aria-pressed="false">
                    <svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 17.75l-6.172 3.245 1.179-6.873-5-4.867 6.9-1 3.086-6.253 3.086 6.253 6.9 1-5 4.867 1.179 6.873z"/></svg>
                    @lang('lang_v1.featured_products')
                    <span id="featured_products_count" class="kk-chip-count @if ($featured_products_count == 0) tw-hidden @endif">{{ $featured_products_count }}</span>
                </button>
                @if (!empty($categories))
                    {{-- Only categories with products for sale; kk_count comes from SellPosController::withProductCounts --}}
                    @foreach ($categories as $category)
                        @php
                            $kk_subs = collect($category['sub_categories'] ?? [])->filter(fn ($sc) => $sc['parent_id'] != 0 && ($sc['kk_count'] ?? 1) > 0);
                        @endphp
                        @if (($category['kk_count'] ?? 1) > 0 || $kk_subs->isNotEmpty())
                            <button type="button" class="kk-chip" data-kk-cat="{{ $category['id'] }}" aria-pressed="false"
                                @if ($kk_subs->isNotEmpty()) data-kk-has-sub="1" @endif>{{ $category['name'] }}@if (isset($category['kk_count']))<span class="kk-chip-count">{{ $category['kk_count'] }}</span>@endif</button>
                        @endif
                    @endforeach
                @endif
                @if (!empty($brands))
                    <label class="kk-chip kk-chip--select">
                        <span class="sr-only">@lang('brand.brands')</span>
                        <select id="kk_brand_filter">
                            <option value="">@lang('lang_v1.pos_all_brands')</option>
                            @foreach ($brands as $key => $brand)
                                <option value="{{ $key }}">{{ $brand }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
            </div>
        </div>
        @if (!empty($categories))
            {{-- Subcategories of the chosen category; filled by pos_layout_script --}}
            <div class="kk-chip-strip kk-chip-strip--sub" id="kk_subcat_strip" role="group" hidden></div>
            <div id="kk_subcat_source" hidden>
                @foreach ($categories as $category)
                    @if (!empty($category['sub_categories']))
                        <div data-kk-parent="{{ $category['id'] }}">
                            @foreach ($category['sub_categories'] as $sc)
                                @if ($sc['parent_id'] != 0 && ($sc['kk_count'] ?? 1) > 0)
                                    <span data-kk-sub="{{ $sc['id'] }}">{{ $sc['name'] }}</span>
                                @endif
                            @endforeach
                        </div>
                    @endif
                @endforeach
            </div>
        @endif
    @endif
</div>

@if ($kk_show_grid)
    <div class="kk-catalog-meta">
        <strong data-kk-filter-label>@lang('lang_v1.pos_all_products')</strong>
        <span>@lang('lang_v1.pos_prices_inc_tax') · {{ session('currency')['code'] ?? '' }}</span>
    </div>

    <!-- used in repair : filter for service/product -->
    <div class="hide" id="product_service_div">
        {!! Form::select(
            'is_enabled_stock',
            ['' => __('messages.all'), 'product' => __('sale.product'), 'service' => __('lang_v1.service')],
            null,
            ['id' => 'is_enabled_stock', 'class' => 'select2', 'name' => null, 'style' => 'width:100% !important'],
        ) !!}
    </div>

    <input type="hidden" id="suggestion_page" value="1">
    <div id="product_list_body" class="kk-product-scroll">
        <div id="featured_products_box" class="kk-featured-box" style="display: none;">
            @if (!empty($featured_products))
                @include('sale_pos.partials.featured_products')
            @endif
        </div>
        {{-- Empty-state markup for #featured_products_box; pos.js copies it in when there are no featured products --}}
        <div id="featured_empty_state_template" style="display: none;">
            <div class="kk-featured-empty">
                <span>@lang('lang_v1.featured_products_empty_msg')</span>
                <a href="{{ url('business-location') }}" target="_blank">@lang('business.business_location')</a>
            </div>
        </div>
        <div id="product_list_items" class="kk-product-grid"></div>
        {{-- Placeholder cards while the product list loads; shown by kk-pos.css only while #product_list_items is empty --}}
        <div class="kk-grid-skeleton" aria-hidden="true"><span class="kk-skel-card"><span class="kk-skel-thumb"></span><span class="kk-skel-line"></span><span class="kk-skel-line kk-skel-line--short"></span></span><span class="kk-skel-card"><span class="kk-skel-thumb"></span><span class="kk-skel-line"></span><span class="kk-skel-line kk-skel-line--short"></span></span><span class="kk-skel-card"><span class="kk-skel-thumb"></span><span class="kk-skel-line"></span><span class="kk-skel-line kk-skel-line--short"></span></span><span class="kk-skel-card"><span class="kk-skel-thumb"></span><span class="kk-skel-line"></span><span class="kk-skel-line kk-skel-line--short"></span></span><span class="kk-skel-card"><span class="kk-skel-thumb"></span><span class="kk-skel-line"></span><span class="kk-skel-line kk-skel-line--short"></span></span><span class="kk-skel-card"><span class="kk-skel-thumb"></span><span class="kk-skel-line"></span><span class="kk-skel-line kk-skel-line--short"></span></span><span class="kk-skel-card"><span class="kk-skel-thumb"></span><span class="kk-skel-line"></span><span class="kk-skel-line kk-skel-line--short"></span></span><span class="kk-skel-card"><span class="kk-skel-thumb"></span><span class="kk-skel-line"></span><span class="kk-skel-line kk-skel-line--short"></span></span><span class="kk-skel-card"><span class="kk-skel-thumb"></span><span class="kk-skel-line"></span><span class="kk-skel-line kk-skel-line--short"></span></span><span class="kk-skel-card"><span class="kk-skel-thumb"></span><span class="kk-skel-line"></span><span class="kk-skel-line kk-skel-line--short"></span></span><span class="kk-skel-card"><span class="kk-skel-thumb"></span><span class="kk-skel-line"></span><span class="kk-skel-line kk-skel-line--short"></span></span><span class="kk-skel-card"><span class="kk-skel-thumb"></span><span class="kk-skel-line"></span><span class="kk-skel-line kk-skel-line--short"></span></span></div>
        <div class="text-center kk-grid-loader" id="suggestion_page_loader" style="display: none;">
            <i class="fa fa-spinner fa-spin fa-2x"></i>
        </div>
    </div>
@endif
