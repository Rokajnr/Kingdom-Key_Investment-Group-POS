{{-- Featured product cards; same card as product_list (kk_product_card) --}}
@foreach($featured_products as $variation)
	@php
		$product = $variation->product;
		$tile_image = null;
		if (count($variation->media) > 0) {
			$tile_image = $variation->media->first()->display_url;
		} elseif (!empty($product) && !empty($product->image)) {
			$tile_image = $product->image_url;
		}
	@endphp
	@include('sale_pos.partials.kk_product_card', [
		'kk_variation_id' => $variation->id,
		'kk_name' => (!empty($product) ? $product->name : '') . (!empty($product) && $product->type == 'variable' ? ' - ' . $variation->name : ''),
		'kk_title' => $variation->full_name,
		'kk_sku' => $variation->sub_sku,
		'kk_category_id' => $product->category_id ?? null,
		'kk_enable_stock' => !empty($product) ? $product->enable_stock : 0,
		'kk_qty' => $variation->qty_available,
		'kk_alert_qty' => $product->alert_quantity ?? null,
		'kk_unit' => (!empty($product) && !empty($product->unit)) ? $product->unit->short_name : '',
		'kk_image' => $tile_image,
		'kk_price' => $variation->sell_price_inc_tax,
	])
@endforeach
