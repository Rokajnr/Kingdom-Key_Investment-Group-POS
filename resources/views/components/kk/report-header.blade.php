{{--
    Report header (Sprint 4): title, a muted line repeating location and range,
    then the page's controls (location, range pill) and actions (Filters, Print).
    Also renders the print-only head and the filter chip row.
    <x-kk.report-header :title="__('report.profit_loss')" filters print>
        <x-slot:controls>
            <x-kk.report-location id="profit_loss_location_filter" :locations="$business_locations" />
            <x-kk.range-button id="profit_loss_date_filter" />
        </x-slot:controls>
    </x-kk.report-header>
    info slot and subtitleId: as on page-header.
    filters: show a Filters button that opens the page's filter panel (components/filters).
    print: show a Print button. Extra buttons go in the actions slot.
    Behaviour (subline, chips, count, print line): public/js/common.js "Report pages".
--}}
@props(['title', 'subtitle' => null, 'subtitleId' => null, 'filters' => false, 'print' => true])
@php
    // Tells components/filters (rendered after this) to start without its own bar
    if ($filters) request()->attributes->set('kk_filters_in_header', true);
@endphp
<div {{ $attributes->class(['kk-c-report-head']) }} data-kk-report
    data-kk-remove-label="{{ __('lang_v1.kk_rep_remove_filter', ['name' => '__NAME__']) }}"
    data-kk-clear-label="{{ __('lang_v1.kk_rep_clear_all') }}"
    data-kk-printed-label="{{ __('lang_v1.kk_rep_printed', ['date' => '__DATE__']) }}">
    <div class="kk-c-report-print" aria-hidden="true">
        <p class="kk-c-report-print-biz">{{ session('business.name') }}</p>
        <p class="kk-c-report-print-title">{{ $title }}</p>
        <p class="kk-c-report-print-meta" data-kk-print-meta>{{ $subtitle }}</p>
        <p class="kk-c-report-print-filters" data-kk-print-filters></p>
    </div>
    <x-kk.page-header :title="$title" :subtitle="$subtitle ?? ' '" :subtitle-id="$subtitleId" class="kk-c-report-titles" data-kk-report-sub-wrap>
        @isset($info)
            <x-slot:info>{{ $info }}</x-slot:info>
        @endisset
        <x-slot:actions>
            @isset($controls)
                <div class="kk-c-report-controls">{{ $controls }}</div>
            @endisset
            <div class="kk-c-report-actions">
                @if ($filters)
                    <button type="button" class="tw-dw-btn tw-dw-btn-outline kk-btn-page kk-c-filters-btn" data-kk-filters-toggle aria-expanded="false">
                        <x-kk.icon name="filter" />
                        <span>@lang('report.filters')</span>
                        <span class="kk-c-count" data-kk-filter-count hidden></span>
                    </button>
                @endif
                {{ $actions ?? '' }}
                @if ($print)
                    <button type="button" class="tw-dw-btn tw-dw-btn-outline kk-btn-page kk-c-icon-btn" onclick="window.print();" aria-label="@lang('messages.print')">
                        <x-kk.icon name="printer" />
                        <span class="kk-c-btn-text">@lang('messages.print')</span>
                    </button>
                @endif
            </div>
        </x-slot:actions>
    </x-kk.page-header>
    <div class="kk-c-chips" data-kk-chips hidden></div>
</div>
