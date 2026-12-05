{{--
    One product card, as in the Kingdom Key prototype. Used by product_list and
    featured_products. pos.js adds the product on click of div.product_box using
    data-variation_id; keep both. Out-of-stock cards keep product_out_of_stock.

    Expects: $kk_variation_id, $kk_name, $kk_title, $kk_sku, $kk_category_id,
    $kk_enable_stock, $kk_qty, $kk_alert_qty, $kk_unit, $kk_image, $kk_price (null to hide)
--}}
@php
    $kk_is_out = $kk_enable_stock && $kk_qty <= 0;
    $kk_is_low = $kk_enable_stock && !$kk_is_out && !empty($kk_alert_qty) && $kk_qty <= $kk_alert_qty;
    // Colour by category; products without one still get a steady colour of their own
    $kk_tone = ((int) (!empty($kk_category_id) ? $kk_category_id : $kk_variation_id) % 6) + 1;
    // Stock as "59 in stock", keeping decimals only when the quantity has them
    $kk_qty_text = '';
    if ($kk_enable_stock) {
        $kk_qty_text = ((float) $kk_qty == floor((float) $kk_qty))
            ? number_format((float) $kk_qty, 0, '', session('currency')['thousand_separator'] ?? ',')
            : app(\App\Utils\Util::class)->num_f($kk_qty, false, null, true);
    }
@endphp
<div class="col-md-3 col-xs-4 no-print kk-card-col">
    <div class="product_box kk-card kk-tone-{{ $kk_tone }} @if ($kk_is_out) product_out_of_stock is-out @endif @if ($kk_is_low) is-low @endif"
        data-variation_id="{{ $kk_variation_id }}" role="button" tabindex="0" title="{{ $kk_title }}">
        <span class="kk-card-thumb @if (!empty($kk_image)) has-image @endif">
            @if (!empty($kk_image))
                <img src="{{ $kk_image }}" alt="" loading="lazy" decoding="async">
            @else
                <svg class="kk-card-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3"/><path d="M12 12l8-4.5"/><path d="M12 12v9"/><path d="M12 12L4 7.5"/></svg>
            @endif
            @if (!empty($kk_sku))
                <span class="kk-card-code">{{ $kk_sku }}</span>
            @endif
            @if ($kk_enable_stock)
                <span class="kk-stock-tag @if ($kk_is_out) is-out @elseif ($kk_is_low) is-low @endif">
                    @if ($kk_is_out)
                        @lang('lang_v1.pos_out_of_stock')
                    @elseif ($kk_is_low)
                        {{ __('lang_v1.pos_left_in_stock', ['qty' => $kk_qty_text]) }}
                    @else
                        {{ __('lang_v1.pos_in_stock', ['qty' => $kk_qty_text]) }}
                    @endif
                </span>
            @endif
        </span>
        <span class="kk-card-body">
            <span class="kk-card-name">{{ $kk_name }}</span>
            <span class="kk-card-foot">
                @if (!is_null($kk_price))
                    <span class="kk-card-price product_price">@format_currency($kk_price)@if (!empty($kk_unit))<small> / {{ $kk_unit }}</small>@endif</span>
                @elseif (!empty($kk_unit))
                    <span class="kk-card-unit">{{ $kk_unit }}</span>
                @endif
                <span class="kk-card-add" aria-hidden="true">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
                </span>
            </span>
        </span>
    </div>
</div>
