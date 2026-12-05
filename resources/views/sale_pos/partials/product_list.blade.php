{{--
	Product tiles for the POS product grid (styled in public/css/kk-pos.css).
	pos.js adds a product to the cart on click of div.product_box, using
	data-variation_id; keep both.
--}}
@forelse($products as $product)
	@php
		$tile_name = $product->name . ($product->type == 'variable' ? ' - ' . $product->variation : '');
		$is_out = $product->enable_stock && $product->qty_available <= 0;
		$is_low = $product->enable_stock && !$is_out && !empty($product->alert_quantity) && $product->qty_available <= $product->alert_quantity;
		$tile_image = null;
		if (count($product->media) > 0) {
			$tile_image = $product->media->first()->display_url;
		} elseif (!empty($product->product_image)) {
			$tile_image = asset('/uploads/img/' . rawurlencode($product->product_image));
		}
	@endphp
	<div class="col-md-3 col-xs-4 no-print kk-tile-col">
		<div class="product_box kk-tile @if($is_out) product_out_of_stock is-out @endif @if($is_low) is-low @endif"
			data-variation_id="{{$product->id}}" role="button" tabindex="0"
			title="{{$tile_name}} {{ '(' . $product->sub_sku . ')'}} @if(!empty($show_prices)) @lang('lang_v1.default') - @format_currency($product->selling_price) @foreach($product->group_prices as $group_price) @if(array_key_exists($group_price->price_group_id, $allowed_group_prices)) {{$allowed_group_prices[$group_price->price_group_id]}} - @format_currency($group_price->price_inc_tax) @endif @endforeach @endif">

			<div class="kk-tile-thumb @if(empty($tile_image)) is-placeholder @endif" @if(!empty($tile_image)) style="background-image: url('{{$tile_image}}');" @endif>
				@if(empty($tile_image))
					<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3"/><path d="M12 12l8-4.5"/><path d="M12 12v9"/><path d="M12 12L4 7.5"/></svg>
				@endif
				@if($product->enable_stock)
					<span class="kk-stock-tag @if($is_out) is-out @elseif($is_low) is-low @endif">
						@if($is_out)
							@lang('lang_v1.pos_out_of_stock')
						@else
							{{ __('lang_v1.pos_stock_left', ['qty' => @num_format($product->qty_available), 'unit' => $product->unit]) }}
						@endif
					</span>
				@endif
			</div>

			<div class="kk-tile-body">
				<span class="kk-tile-name">{{$tile_name}}</span>
				<span class="kk-tile-sku">{{$product->sub_sku}}</span>
				@if(!empty($show_prices))
					<span class="kk-tile-price product_price">@format_currency($product->selling_price)</span>
				@endif
			</div>
		</div>
	</div>
@empty
	<input type="hidden" id="no_products_found">
	<div class="col-md-12 kk-tile-empty">
		<h4 class="text-center">
			@lang('lang_v1.no_products_to_display')
		</h4>
	</div>
@endforelse
