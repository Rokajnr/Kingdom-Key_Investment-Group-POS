{{--
    Status badge: a tinted pill with a text label (never colour alone).
    <x-kk.badge tone="success">Paid</x-kk.badge>   <x-kk.badge tone="warning" dot>Due</x-kk.badge>
    tone: success | warning | danger | info | neutral | brand
--}}
@props(['tone' => 'neutral', 'dot' => false])
<span {{ $attributes->class(['kk-c-badge', 'kk-c-badge--' . $tone, 'kk-c-badge--dot' => $dot]) }}>{{ $slot }}</span>
