{{--
    Empty state: an icon, one line that says what is (not) here, an optional hint and action.
    <x-kk.empty icon="inbox" title="No payments due" text="Everything is paid up." />
--}}
@props(['icon' => 'inbox', 'title', 'text' => null, 'compact' => false])
<div {{ $attributes->class(['kk-c-empty', 'kk-c-empty--compact' => $compact]) }}>
    <span class="kk-c-empty-art"><x-kk.icon :name="$icon" size="22" /></span>
    <p class="kk-c-empty-title">{{ $title }}</p>
    @if ($text)<p class="kk-c-empty-text">{{ $text }}</p>@endif
    @if (trim($slot))<div class="kk-c-empty-actions">{{ $slot }}</div>@endif
</div>
