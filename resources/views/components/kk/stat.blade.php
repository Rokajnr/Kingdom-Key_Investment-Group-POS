{{--
    KPI tile: icon, label, a big value, then a change or a hint.
    <x-kk.stat label="Total sales" value="K 248.5k" full="K 248,500.00" icon="cart"
        tone="brand" delta="+12.4%" trend="up" hint="vs last week" />
    tone: brand | amber | red | blue | violet | neutral (tints the icon chip)
    trend: up | down | flat (colours the change; up is good unless inverse is set)
    full: the exact value, shown as a tooltip and read by screen readers.
    Slot: optional sparkline or extra content under the value.
    size="compact": the smaller report tile. lead: brand-tinted (the figure the page is about).
    money: a raw number shown in the business currency (display_currency) instead of value;
    below zero it turns red. valueId / valueClass: on the value, for figures a script fills in
    later; with neither value nor money the tile shows a loading bar until then.
--}}
@props([
    'label',
    'value' => null,
    'money' => null,
    'size' => null,
    'lead' => false,
    'valueId' => null,
    'valueClass' => null,
    'full' => null,
    'icon' => 'chart',
    'tone' => 'brand',
    'delta' => null,
    'trend' => null,
    'inverse' => false,
    'hint' => null,
    'href' => null,
])
@php
    $good = $trend === 'flat' || $trend === null ? null : (($trend === 'up') xor $inverse);
    $tag = $href ? 'a' : 'div';
    $negative = is_numeric($money) && $money < 0;
@endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class(['kk-c-stat', 'kk-tone-' . $tone, 'kk-c-stat--compact' => $size === 'compact', 'kk-c-stat--lead' => $lead]) }}>
    <div class="kk-c-stat-top">
        <span class="kk-c-stat-icon"><x-kk.icon :name="$icon" size="18" /></span>
        <span class="kk-c-stat-label">{{ $label }}</span>
    </div>
    <div class="kk-c-stat-value {{ $valueClass }} {{ $negative ? 'is-negative' : '' }}" @if ($valueId) id="{{ $valueId }}" @endif @if ($full) title="{{ $full }}" @endif>
        @if ($money !== null)<span class="display_currency" data-currency_symbol="true">{{ $money }}</span>@elseif ($full)<span aria-hidden="true">{{ $value }}</span><span class="sr-only">{{ $full }}</span>@elseif ($value === null)<span class="kk-skel kk-skel--val" aria-hidden="true"></span>@else{{ $value }}@endif
    </div>
    @if (trim($slot))
        <div class="kk-c-stat-extra">{{ $slot }}</div>
    @endif
    @if ($delta || $hint)
        <div class="kk-c-stat-foot">
            @if ($delta)
                <span class="kk-c-stat-delta {{ $good === null ? '' : ($good ? 'is-good' : 'is-bad') }}">
                    @if ($trend === 'up')<x-kk.icon name="trend-up" size="14" />@elseif ($trend === 'down')<x-kk.icon name="trend-down" size="14" />@endif
                    {{ $delta }}
                </span>
            @endif
            @if ($hint)<span class="kk-c-stat-hint">{{ $hint }}</span>@endif
        </div>
    @endif
</{{ $tag }}>
