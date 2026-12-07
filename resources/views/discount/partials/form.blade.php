{{--
    Add / edit an offer or discount (DiscountController). $discount is null when adding.
    Types: offer_price (the price the customer pays; products only), percentage, fixed (amount off).
    Behaviour (type switch, quick days): discount/index.blade.php.
--}}
@php
    $editing = !empty($discount);
    $type = $editing ? $discount->discount_type : 'offer_price';
    $currency = session('currency')['symbol'] ?? '';
    $single_location = count($locations) == 1 ? array_key_first($locations->toArray()) : null;
@endphp
<div class="modal-dialog modal-lg kk-disc-modal" role="document">
    <div class="modal-content">
        {!! Form::open([
            'url' => $editing
                ? action([\App\Http\Controllers\DiscountController::class, 'update'], [$discount->id])
                : action([\App\Http\Controllers\DiscountController::class, 'store']),
            'method' => $editing ? 'put' : 'post',
            'id' => 'discount_form',
        ]) !!}

        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="@lang('messages.close')"><span aria-hidden="true">&times;</span></button>
            <h4 class="modal-title">{{ $editing ? __('lang_v1.kk_disc_edit_title') : __('lang_v1.kk_disc_add_title') }}</h4>
        </div>

        <div class="modal-body" data-kk-disc-form data-type="{{ $type }}">
            <div class="row">
                <div class="col-sm-12">
                    <div class="form-group">
                        {!! Form::label('name', __('lang_v1.kk_disc_name') . ':*') !!}
                        {!! Form::text('name', $editing ? $discount->name : null, ['class' => 'form-control', 'required', 'placeholder' => __('lang_v1.kk_disc_name_placeholder')]) !!}
                    </div>
                </div>

                <div class="col-sm-12">
                    <div class="form-group">
                        <span class="control-label kk-disc-label" id="kk_disc_type_label">@lang('lang_v1.kk_disc_type'):*</span>
                        <div class="kk-disc-types" role="radiogroup" aria-labelledby="kk_disc_type_label">
                            @foreach (['offer_price' => 'kk_disc_type_offer_price', 'percentage' => 'kk_disc_type_percentage', 'fixed' => 'kk_disc_type_fixed'] as $value => $label)
                                <label class="kk-disc-type">
                                    <input type="radio" name="discount_type" value="{{ $value }}" @checked($type == $value)>
                                    <span>@lang('lang_v1.' . $label)</span>
                                </label>
                            @endforeach
                        </div>
                        <p class="help-block" data-kk-disc-help="offer_price">@lang('lang_v1.kk_disc_help_offer_price')</p>
                        <p class="help-block" data-kk-disc-help="percentage">@lang('lang_v1.kk_disc_help_percentage')</p>
                        <p class="help-block" data-kk-disc-help="fixed">@lang('lang_v1.kk_disc_help_fixed')</p>
                    </div>
                </div>

                <div class="col-sm-12">
                    <div class="form-group">
                        <label for="variation_ids">@lang('report.products'):<span data-kk-disc-help="offer_price">*</span></label>
                        {!! Form::select('variation_ids[]', $variations ?? [], $editing ? array_keys($variations) : null, ['id' => 'variation_ids', 'class' => 'form-control', 'multiple', 'style' => 'width: 100%;']) !!}
                        <p class="help-block" data-kk-disc-help="offer_price">@lang('lang_v1.kk_disc_products_help_offer')</p>
                        <p class="help-block" data-kk-disc-help-not="offer_price">@lang('lang_v1.kk_disc_products_help')</p>
                    </div>
                </div>

                <div class="col-sm-6" id="brand_input" data-kk-disc-not="offer_price">
                    <div class="form-group">
                        {!! Form::label('brand_id', __('product.brand') . ':') !!}
                        {!! Form::select('brand_id', $brands, $editing ? $discount->brand_id : null, ['placeholder' => __('messages.please_select'), 'class' => 'form-control select2', 'style' => 'width: 100%;']) !!}
                    </div>
                </div>
                <div class="col-sm-6" id="category_input" data-kk-disc-not="offer_price">
                    <div class="form-group">
                        {!! Form::label('category_id', __('product.category') . ':') !!}
                        {!! Form::select('category_id', $categories, $editing ? $discount->category_id : null, ['placeholder' => __('messages.please_select'), 'class' => 'form-control select2', 'style' => 'width: 100%;']) !!}
                    </div>
                </div>

                <div class="clearfix"></div>
                <div class="col-sm-6">
                    <div class="form-group">
                        <label for="discount_amount">
                            <span data-kk-disc-help="offer_price">@lang('lang_v1.kk_disc_amount_offer_price'):*</span>
                            <span data-kk-disc-help="percentage">@lang('lang_v1.kk_disc_amount_percentage'):*</span>
                            <span data-kk-disc-help="fixed">@lang('lang_v1.kk_disc_amount_fixed'):*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-addon" data-kk-disc-help-not="percentage">{{ $currency }}</span>
                            {!! Form::text('discount_amount', $editing ? app(\App\Utils\Util::class)->num_f($discount->discount_amount) : null, ['class' => 'form-control input_number', 'id' => 'discount_amount', 'required', 'inputmode' => 'decimal']) !!}
                            <span class="input-group-addon" data-kk-disc-help="percentage">%</span>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="form-group">
                        @if ($editing)
                            {!! Form::label('location_id', __('lang_v1.kk_disc_shop') . ':*') !!}
                            {!! Form::select('location_id', $locations, $discount->location_id, ['class' => 'form-control select2', 'required', 'style' => 'width: 100%;']) !!}
                        @else
                            {!! Form::label('location_ids', __('lang_v1.kk_disc_shops') . ':*') !!}
                            {!! Form::select('location_ids[]', $locations, $single_location, ['id' => 'location_ids', 'class' => 'form-control select2', 'multiple', 'required', 'style' => 'width: 100%;']) !!}
                            <p class="help-block">@lang('lang_v1.kk_disc_shops_help')</p>
                        @endif
                    </div>
                </div>

                <div class="clearfix"></div>
                <div class="col-sm-12">
                    <div class="form-group kk-disc-when-group">
                        <span class="control-label kk-disc-label">@lang('lang_v1.kk_disc_when'):*</span>
                        <div class="kk-disc-days">
                            <button type="button" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline" data-kk-disc-day="0">@lang('lang_v1.kk_disc_today')</button>
                            <button type="button" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline" data-kk-disc-day="1">@lang('lang_v1.kk_disc_tomorrow')</button>
                            <span class="help-block">@lang('lang_v1.kk_disc_days_help')</span>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="form-group">
                        {!! Form::label('starts_at', __('lang_v1.starts_at') . ':*') !!}
                        {!! Form::text('starts_at', $editing ? $starts_at : null, ['class' => 'form-control discount_date', 'id' => 'starts_at', 'required', 'readonly']) !!}
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="form-group">
                        {!! Form::label('ends_at', __('lang_v1.ends_at') . ':*') !!}
                        {!! Form::text('ends_at', $editing ? $ends_at : null, ['class' => 'form-control discount_date', 'id' => 'ends_at', 'required', 'readonly']) !!}
                    </div>
                </div>

                <div class="col-sm-12">
                    <details class="kk-disc-more" @if ($editing && (!empty($discount->priority) || !empty($discount->spg) || $discount->applicable_in_cg || !$discount->is_active)) open @endif>
                        <summary>@lang('lang_v1.kk_disc_more_options')</summary>
                        <div class="row">
                            <div class="col-sm-6">
                                <div class="form-group">
                                    {!! Form::label('priority', __('lang_v1.priority') . ':') !!}
                                    {!! Form::text('priority', $editing ? $discount->priority : null, ['class' => 'form-control input_number', 'placeholder' => '0']) !!}
                                    <p class="help-block">@lang('lang_v1.discount_priority_help')</p>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="form-group">
                                    {!! Form::label('spg', __('lang_v1.selling_price_group') . ':') !!}
                                    <select name="spg" id="spg" class="form-control">
                                        <option value="">@lang('lang_v1.all')</option>
                                        @foreach ($price_groups as $k => $v)
                                            <option value="{{ $k }}" @selected($editing && (string) $discount->spg === (string) $k)>{{ $v }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="clearfix"></div>
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label>
                                        {!! Form::checkbox('applicable_in_cg', 1, $editing ? $discount->applicable_in_cg : false, ['class' => 'input-icheck']) !!} <strong>@lang('lang_v1.applicable_in_cg')</strong>
                                    </label>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label>
                                        {!! Form::checkbox('is_active', 1, $editing ? $discount->is_active : true, ['class' => 'input-icheck']) !!} <strong>@lang('lang_v1.is_active')</strong>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </details>
                </div>
            </div>
        </div>

        <div class="modal-footer">
            <button type="button" class="tw-dw-btn tw-dw-btn-outline" data-dismiss="modal">@lang('messages.cancel')</button>
            <button type="submit" class="tw-dw-btn tw-dw-btn-primary tw-text-white">@lang('messages.save')</button>
        </div>

        {!! Form::close() !!}
    </div>
</div>
