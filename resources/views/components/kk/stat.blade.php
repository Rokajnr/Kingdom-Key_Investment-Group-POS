{{--
    KPI tile: icon, label, a big value, then a change or a hint.
    <x-kk.stat label="Total sales" value="K 248.5k" full="K 248,500.00" icon="cart"
        tone="brand" delta="+12.4%" trend="up" hint="vs last week" />
    tone: brand | amber | red | blue | violet | neutral (tints the icon chip)
    trend: up | down | flat (colours the change; up is good unless inverse is set)
    full: the exact value, shown as a tooltip and read by screen readers.
    Slot: optional sparkline or extra content under the value.
--}}
@props([
    'label',
    'value',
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
@endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class(['kk-c-stat', 'kk-tone-' . $tone]) }}>
    <div class="kk-c-stat-top">
        <span class="kk-c-stat-icon"><x-kk.icon :name="$icon" size="18" /></span>
        <span class="kk-c-stat-label">{{ $label }}</span>
    </div>
    <div class="kk-c-stat-value" @if ($full) title="{{ $full }}" @endif>
        @if ($full)<span aria-hidden="true">{{ $value }}</span><span class="sr-only">{{ $full }}</span>@else{{ $value }}@endif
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
