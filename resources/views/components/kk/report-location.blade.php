{{--
    Location select for a report header: select2 at control height with a store icon.
    <x-kk.report-location id="profit_loss_location_filter" :locations="$business_locations" />
    name: the field name (defaults to the id). Other attributes go on the select.
--}}
@props(['id', 'locations' => [], 'name' => null, 'selected' => null])
<div class="kk-c-loc" data-kk-report-loc>
    <x-kk.icon name="store" class="kk-c-loc-icon" />
    <label for="{{ $id }}" class="sr-only">@lang('purchase.business_location')</label>
    <select id="{{ $id }}" name="{{ $name ?? $id }}" {{ $attributes->class(['form-control', 'select2']) }} style="width:100%">
        @foreach ($locations as $key => $value)
            <option value="{{ $key }}" @if ((string) $selected === (string) $key) selected @endif>{{ $value }}</option>
        @endforeach
    </select>
</div>
