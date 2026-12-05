{{--
    One product card, as in the Kingdom Key prototype. Used by product_list and
    featured_products. pos.js adds the product on click of div.product_box using
    data-variation_id; keep both. Out-of-stock cards keep product_out_of_stock.

    The photo fills the top; without one, the product's initials sit on a soft
    tint of its category colour. Stock and SKU share one quiet line under the name.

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
    // "NPK 50KGs" -> "N5", "Ndola Lime" -> "NL"
    $kk_words = preg_split('/[^\pL\pN]+/u', (string) $kk_name, -1, PREG_SPLIT_NO_EMPTY);
    $kk_initials = mb_strtoupper(mb_substr($kk_words[0] ?? '?', 0, 1) . (isset($kk_words[1]) ? mb_substr($kk_words[1], 0, 1) : mb_substr($kk_words[0] ?? '', 1, 1)));
@endphp
<div class="col-md-3 col-xs-4 no-print kk-card-col">
    <div class="product_box kk-card kk-tone-{{ $kk_tone }} @if ($kk_is_out) product_out_of_stock is-out @endif @if ($kk_is_low) is-low @endif"
        data-variation_id="{{ $kk_variation_id }}" role="button" tabindex="0" title="{{ $kk_title }}">
        <span class="kk-card-media @if (!empty($kk_image)) has-image @endif">
            @if (!empty($kk_image))
                <img src="{{ $kk_image }}" alt="" loading="lazy" decoding="async" onerror="this.parentNode.classList.remove('has-image');this.remove();">
            @endif
            <span class="kk-card-initials" aria-hidden="true">{{ $kk_initials }}</span>
            @if ($kk_is_out)
                <span class="kk-card-flag">@lang('lang_v1.pos_out_of_stock')</span>
            @endif
        </span>
        <span class="kk-card-body">
            <span class="kk-card-name">{{ $kk_name }}</span>
            <span class="kk-card-meta">
                @if ($kk_enable_stock && !$kk_is_out)
                    <span class="kk-stock @if ($kk_is_low) is-low @endif">
                        {{ $kk_is_low ? __('lang_v1.pos_left_in_stock', ['qty' => $kk_qty_text]) : __('lang_v1.pos_in_stock', ['qty' => $kk_qty_text]) }}
                    </span>
                @endif
                @if (!empty($kk_sku))
                    <span class="kk-card-code">{{ $kk_sku }}</span>
                @endif
            </span>
            <span class="kk-card-foot">
                @if (!is_null($kk_price))
                    <span class="kk-card-price product_price">@format_currency($kk_price)@if (!empty($kk_unit))<small>@lang('lang_v1.pos_per_unit', ['unit' => $kk_unit])</small>@endif</span>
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
