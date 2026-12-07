{{--
    Discount approvals: the cards on the approvers' page (DiscountApprovalController@index).
    The page reloads this partial every 15 seconds (?partial=1).
    $cards: from DiscountApprovalController::card(); $pending_count.
--}}
@php
    $kk_u = app(\App\Utils\Util::class);
    $kk_pending = array_values(array_filter($cards, fn($c) => $c['state'] == \App\Utils\DiscountApprovalUtil::PENDING));
    $kk_answered = array_values(array_filter($cards, fn($c) => $c['state'] != \App\Utils\DiscountApprovalUtil::PENDING));
@endphp
<div class="kk-appr-list" data-kk-appr-pending="{{ $pending_count }}">
    <h2 class="kk-appr-section">@lang('lang_v1.kk_appr_waiting') <span class="kk-appr-count">{{ count($kk_pending) }}</span></h2>
    @forelse ($kk_pending as $card)
        @include('discount_approval.partials.card', ['card' => $card])
    @empty
        <x-kk.empty icon="check" :title="__('lang_v1.kk_appr_none')" compact />
    @endforelse

    <h2 class="kk-appr-section kk-appr-section--answered">@lang('lang_v1.kk_appr_answered')</h2>
    @forelse ($kk_answered as $card)
        @include('discount_approval.partials.card', ['card' => $card])
    @empty
        <p class="kk-appr-quiet">@lang('lang_v1.kk_appr_none_answered')</p>
    @endforelse
</div>
