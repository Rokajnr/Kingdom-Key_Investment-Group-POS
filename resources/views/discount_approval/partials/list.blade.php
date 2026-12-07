{{--
    Discount approvals: the cards on the approvers' page (DiscountApprovalController@index).
    The page reloads this partial every 15 seconds (?partial=1).
    Phones and tablets: one column, waiting first. Wide screens: waiting | answered.
    $cards: from DiscountApprovalController::card(); $pending_count.
--}}
@php
    $kk_pending = array_values(array_filter($cards, fn($c) => $c['state'] == \App\Utils\DiscountApprovalUtil::PENDING));
    $kk_answered = array_values(array_filter($cards, fn($c) => $c['state'] != \App\Utils\DiscountApprovalUtil::PENDING));
@endphp
<div class="kk-appr-list" data-kk-appr-pending="{{ $pending_count }}">
    <section class="kk-appr-col kk-appr-col--waiting" aria-labelledby="kk_appr_h_waiting">
        <h2 class="kk-appr-section" id="kk_appr_h_waiting">
            @lang('lang_v1.kk_appr_waiting')
            <span class="kk-appr-count @if (count($kk_pending)) is-live @endif">{{ count($kk_pending) }}</span>
        </h2>
        @forelse ($kk_pending as $card)
            @include('discount_approval.partials.card', ['card' => $card])
        @empty
            <div class="kk-appr-empty">
                <x-kk.empty icon="check" :title="__('lang_v1.kk_appr_none')" :text="__('lang_v1.kk_appr_none_hint')" compact />
            </div>
        @endforelse
    </section>

    <section class="kk-appr-col kk-appr-col--answered" aria-labelledby="kk_appr_h_answered">
        <h2 class="kk-appr-section" id="kk_appr_h_answered">@lang('lang_v1.kk_appr_answered')</h2>
        @forelse ($kk_answered as $card)
            @include('discount_approval.partials.card', ['card' => $card])
        @empty
            <p class="kk-appr-quiet">@lang('lang_v1.kk_appr_none_answered')</p>
        @endforelse
    </section>
</div>
