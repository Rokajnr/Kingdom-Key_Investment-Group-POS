{{--
    Date-range pill: shows the chosen range itself. daterangepicker is attached to
    the button by id in the page's script, which writes the range into the first
    span (data-kk-range), so keep the label as the first span.
    <x-kk.range-button id="profit_loss_date_filter" :label="__('messages.filter_by_date')" />
--}}
@props(['id', 'label' => null])
<button type="button" id="{{ $id }}" {{ $attributes->class(['tw-dw-btn', 'tw-dw-btn-outline', 'kk-btn-page', 'kk-c-range']) }}>
    <span class="kk-c-range-label" data-kk-range>{{ $label ?? __('messages.filter_by_date') }}</span>
    <x-kk.icon name="calendar" class="kk-c-range-icon" />
    <x-kk.icon name="chevron-down" size="16" class="kk-c-range-chev" />
</button>
