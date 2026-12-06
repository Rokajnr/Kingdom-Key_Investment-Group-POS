{{--
    Product search above the product grid. pos.js attaches its autocomplete and
    barcode handling to input#search_product; keep the id. The tool buttons are
    the ones UltimatePOS had beside the search box.
--}}
<div class="kk-search-row">
    <label class="kk-search-field" for="search_product">
        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
        <span class="sr-only">@lang('lang_v1.search_product_placeholder')</span>
        {{-- Removed mousetrap class as it was causing issue with barcode scanning --}}
        {!! Form::text('search_product', null, [
            'class' => 'form-control kk-input',
            'id' => 'search_product',
            'placeholder' => __('lang_v1.pos_search_placeholder'),
            // Phones swap in the short wording (pos_layout_script); the full one is cut at 375px
            'data-placeholder-full' => __('lang_v1.pos_search_placeholder'),
            'data-placeholder-short' => __('lang_v1.pos_search_placeholder_short'),
            // Words for the styled result rows (pos_layout_script)
            'data-label-out' => __('lang_v1.pos_out_of_stock'),
            'data-label-none' => __('lang_v1.pos_search_no_match'),
            'data-label-add' => __('lang_v1.pos_search_add_product'),
            'autocomplete' => 'off',
            'disabled' => is_null($default_location ?? null) && empty($transaction) ? true : false,
        ]) !!}
        {{-- No autofocus: on desktop pos.js focuses the field itself; on phones and tablets
             the keyboard waits for a tap (see the guard in layouts/app.blade.php) --}}
    </label>
    <button type="button" class="kk-icon-btn kk-icon-btn--field" data-toggle="modal" data-target="#configure_search_modal"
        title="{{ __('lang_v1.configure_product_search') }}" aria-label="{{ __('lang_v1.configure_product_search') }}">
        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h10"/><path d="M18 6h2"/><circle cx="16" cy="6" r="2"/><path d="M4 12h4"/><path d="M12 12h8"/><circle cx="10" cy="12" r="2"/><path d="M4 18h12"/><path d="M20 18h0"/><circle cx="18" cy="18" r="2"/></svg>
    </button>
    @if (isset($pos_settings['enable_weighing_scale']) && $pos_settings['enable_weighing_scale'] == 1)
        <button type="button" class="kk-icon-btn kk-icon-btn--field" id="weighing_scale_btn" data-toggle="modal"
            data-target="#weighing_scale_modal" title="@lang('lang_v1.weighing_scale')" aria-label="@lang('lang_v1.weighing_scale')">
            <i class="fa fa-digital-tachograph" aria-hidden="true"></i>
        </button>
    @endif
    <button type="button" class="kk-icon-btn kk-icon-btn--field pos_add_quick_product"
        data-href="{{ action([\App\Http\Controllers\ProductController::class, 'quickAdd']) }}"
        data-container=".quick_add_product_modal" title="@lang('product.add_new_product')" aria-label="@lang('product.add_new_product')">
        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
    </button>
</div>
