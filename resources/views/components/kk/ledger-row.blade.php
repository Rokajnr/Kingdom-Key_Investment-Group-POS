{{--
    One ledger line. The amount is a raw number, shown in the business currency
    by __currency_convert_recursively (display_currency), so it follows settings.
    <x-kk.ledger-row label="Total expense" :amount="$total" />
    variant: default | sub (detail line) | total | brand | grand
    note: a muted line under the label. badge: text in a pill beside the label.
    help: the formula, in small text under the row (always shown, prints).
    group: sub rows with a group are hidden until a "Details" button with
      data-kk-ledger-toggle="<group>" opens them (common.js "Report pages").
    Below zero, total/brand/grand rows turn red (is-loss) and keep the minus sign;
    signed=false turns that off (a figure that may be negative without being a loss).
    Slot: replaces the amount (for figures that load later). Slot "extra": after the label.
--}}
@props(['label', 'note' => null, 'amount' => null, 'variant' => 'default', 'badge' => null, 'help' => null, 'group' => null, 'signed' => true])
@php
    $loss = $signed && in_array($variant, ['total', 'brand', 'grand']) && is_numeric($amount) && $amount < 0;
@endphp
<div {{ $attributes->class(['kk-c-ledger-row', 'kk-c-ledger-row--' . $variant => $variant !== 'default', 'is-loss' => $loss]) }}
    @if ($group) data-kk-ledger-group="{{ $group }}" hidden @endif>
    <dt>
        <span class="kk-c-ledger-label">{{ $label }}</span>
        @if ($badge)<x-kk.badge :tone="$loss ? 'danger' : 'brand'">{{ $badge }}</x-kk.badge>@endif
        @if ($note)<span class="kk-c-ledger-note">{{ $note }}</span>@endif
        @isset($extra){{ $extra }}@endisset
    </dt>
    <dd class="kk-c-ledger-amount">
        @if (trim($slot) !== ''){{ $slot }}@else<span class="display_currency" data-currency_symbol="true">{{ $amount }}</span>@endif
    </dd>
    @if ($help)<dd class="kk-c-ledger-help">{{ $help }}</dd>@endif
</div>
