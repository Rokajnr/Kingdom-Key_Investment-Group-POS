{{-- Product cards for the POS grid; markup in kk_product_card, styles in public/css/kk-pos.css --}}
@forelse($products as $product)
	@php
		$tile_name = $product->name . ($product->type == 'variable' ? ' - ' . $product->variation : '');
		$tile_image = null;
		if (count($product->media) > 0) {
			$tile_image = $product->media->first()->display_url;
		} elseif (!empty($product->product_image)) {
			$tile_image = asset('/uploads/img/' . rawurlencode($product->product_image));
		}
		// Tooltip: as before, the default price and every price group the user may sell at
		$tile_title = $tile_name . ' (' . $product->sub_sku . ')';
		if (!empty($show_prices)) {
			$kk_util = app(\App\Utils\Util::class);
			$tile_title .= ' ' . __('lang_v1.default') . ' - ' . $kk_util->num_f($product->selling_price, true);
			foreach ($product->group_prices as $group_price) {
				if (array_key_exists($group_price->price_group_id, $allowed_group_prices)) {
					$tile_title .= ' ' . $allowed_group_prices[$group_price->price_group_id] . ' - ' . $kk_util->num_f($group_price->price_inc_tax, true);
				}
			}
		}
	@endphp
	@include('sale_pos.partials.kk_product_card', [
		'kk_variation_id' => $product->id,
		'kk_name' => $tile_name,
		'kk_title' => $tile_title,
		'kk_sku' => $product->sub_sku,
		'kk_category_id' => $product->category_id ?? null,
		'kk_enable_stock' => $product->enable_stock,
		'kk_qty' => $product->qty_available,
		'kk_alert_qty' => $product->alert_quantity ?? null,
		'kk_unit' => $product->unit,
		'kk_image' => $tile_image,
		// Always shown on the card, tax included, as in the prototype
		'kk_price' => $product->sell_price_inc_tax ?? $product->selling_price,
	])
@empty
	<input type="hidden" id="no_products_found">
	<div class="kk-grid-empty">
		<span class="kk-empty-art" aria-hidden="true">
			<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
		</span>
		<strong>@lang('lang_v1.no_products_to_display')</strong>
	</div>
@endforelse
