{{-- Featured product tiles; same markup and hooks as product_list.blade.php --}}
@foreach($featured_products as $variation)
	@php
		$product = $variation->product;
		$enable_stock = !empty($product) ? $product->enable_stock : 0;
		$unit_short_name = (!empty($product) && !empty($product->unit)) ? $product->unit->short_name : '';
		$tile_name = (!empty($product) ? $product->name : '') . (!empty($product) && $product->type == 'variable' ? ' - ' . $variation->name : '');
		$is_out = $enable_stock && $variation->qty_available <= 0;
		$is_low = $enable_stock && !$is_out && !empty($product->alert_quantity) && $variation->qty_available <= $product->alert_quantity;
		$tile_image = null;
		if (count($variation->media) > 0) {
			$tile_image = $variation->media->first()->display_url;
		} elseif (!empty($product) && !empty($product->image)) {
			$tile_image = $product->image_url;
		}
	@endphp
	<div class="col-md-3 col-xs-4 no-print kk-tile-col">
		<div class="product_box kk-tile is-featured @if($is_out) product_out_of_stock is-out @endif @if($is_low) is-low @endif"
			data-variation_id="{{$variation->id}}" role="button" tabindex="0" title="{{$variation->full_name}}">

			<div class="kk-tile-thumb @if(empty($tile_image)) is-placeholder @endif" @if(!empty($tile_image)) style="background-image: url('{{$tile_image}}');" @endif>
				@if(empty($tile_image))
					<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3"/><path d="M12 12l8-4.5"/><path d="M12 12v9"/><path d="M12 12L4 7.5"/></svg>
				@endif
				@if($enable_stock)
					<span class="kk-stock-tag @if($is_out) is-out @elseif($is_low) is-low @endif">
						@if($is_out)
							@lang('lang_v1.pos_out_of_stock')
						@else
							{{ __('lang_v1.pos_stock_left', ['qty' => @num_format($variation->qty_available), 'unit' => $unit_short_name]) }}
						@endif
					</span>
				@endif
			</div>

			<div class="kk-tile-body">
				<span class="kk-tile-name">{{$tile_name}}</span>
				<span class="kk-tile-sku">{{$variation->sub_sku}}</span>
				<span class="kk-tile-price product_price">@format_currency($variation->sell_price_inc_tax)</span>
			</div>
		</div>
	</div>
@endforeach
