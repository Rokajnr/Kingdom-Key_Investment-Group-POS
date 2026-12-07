{{--
    One discount request. Waiting ones carry Approve / Approve less / Decline;
    answered ones say who answered, when, and for how much.
--}}
@php
    $kk_u = app(\App\Utils\Util::class);
    $t = $card['transaction'];
    $state = str_replace('discount_', '', $card['state']);
    $req = $card['request'];
    $dec = $card['decision'];
    $asked = (float) ($req['amount'] ?? 0);
    $tone = ['pending' => 'warning', 'approved' => 'success', 'declined' => 'danger', 'expired' => 'neutral'][$state] ?? 'neutral';
    $is_pending = $state == 'pending';
@endphp
<article class="kk-appr-card kk-appr-card--{{ $state }}" data-kk-appr-id="{{ $t->id }}">
    <header class="kk-appr-head">
        <div class="kk-appr-head-main">
            <p class="kk-appr-label">@lang('lang_v1.kk_appr_discount_asked')</p>
            <p class="kk-appr-amount">{{ $kk_u->num_f($asked, true) }}</p>
            <p class="kk-appr-who">
                {{ __('lang_v1.kk_appr_asked_by', ['name' => $card['cashier'] ?: '—', 'shop' => optional($t->location)->name ?: '—']) }}
                @if ($card['requested_at'])
                    <span aria-hidden="true">·</span> @lang('lang_v1.kk_appr_asked_ago', ['time' => $card['requested_at']->diffForHumans()])
                @endif
            </p>
        </div>
        <x-kk.badge :tone="$tone" dot>@lang('lang_v1.kk_appr_state_' . $state)</x-kk.badge>
    </header>

    <dl class="kk-appr-facts">
        <div><dt>@lang('lang_v1.kk_appr_customer')</dt><dd>{{ optional($t->contact)->name ?: '—' }}</dd></div>
        @if (!empty($req['reason']))
            <div class="kk-appr-facts-wide"><dt>@lang('lang_v1.kk_appr_reason')</dt><dd>{{ $req['reason'] }}</dd></div>
        @endif
    </dl>

    @if (!empty($req['lines']))
        @php
            $normal_total = 0;
            $offers_total = 0;
        @endphp
        {{-- Each item at its normal price, so nobody has to remember it; struck through when cut --}}
        <ul class="kk-appr-items" aria-label="@lang('lang_v1.kk_appr_items')">
            @foreach ($req['lines'] as $line)
                @php
                    $qty = (float) ($line['quantity'] ?? 0);
                    $normal = (float) ($line['normal'] ?? 0);
                    $paid = (float) ($line['paid'] ?? 0);
                    $allowed = (float) ($line['allowed'] ?? 0);
                    $normal_total += $normal * $qty;
                    $offers_total += $allowed * $qty;
                    $lower = $paid + 0.001 < $normal;
                @endphp
                <li class="{{ $paid + 0.001 < $normal - $allowed ? 'is-cut' : '' }}">
                    <div class="kk-appr-item-main">
                        <span class="kk-appr-item-name">{{ $line['name'] ?: '—' }}</span>
                        <span class="kk-appr-item-unit">
                            {{ $kk_u->num_f($qty) }} × {{ __('lang_v1.kk_appr_each', ['price' => $kk_u->num_f($normal, true)]) }}
                            @if ($allowed > 0)
                                <span class="kk-appr-offer">{{ __('lang_v1.kk_appr_offer_note', ['price' => $kk_u->num_f($normal - $allowed, true)]) }}</span>
                            @endif
                        </span>
                    </div>
                    <span class="kk-appr-item-price">
                        @if ($lower)
                            <s class="kk-appr-was">{{ $kk_u->num_f($normal * $qty, true) }}</s>
                            <span>{{ $kk_u->num_f($paid * $qty, true) }}</span>
                        @else
                            <span>{{ $kk_u->num_f($normal * $qty, true) }}</span>
                        @endif
                    </span>
                </li>
            @endforeach
        </ul>

        {{-- Normal price, what offers already take off, the discount asked, what the customer pays --}}
        <dl class="kk-appr-sum">
            <div><dt>@lang('lang_v1.kk_appr_normal_total')</dt><dd>{{ $kk_u->num_f($normal_total, true) }}</dd></div>
            @if ($offers_total > 0.001)
                <div><dt>@lang('lang_v1.kk_appr_offers_total')</dt><dd>− {{ $kk_u->num_f($offers_total, true) }}</dd></div>
            @endif
            <div class="kk-appr-sum-asked"><dt>@lang('lang_v1.kk_appr_discount_asked')</dt><dd>− {{ $kk_u->num_f($asked, true) }}</dd></div>
            <div class="kk-appr-sum-total"><dt>@lang('lang_v1.kk_appr_customer_pays')</dt><dd>{{ $kk_u->num_f($t->final_total, true) }}</dd></div>
        </dl>
    @endif

    @if ($is_pending)
        @if ($card['own'])
            <p class="kk-appr-own">@lang('lang_v1.kk_appr_own_request')</p>
        @else
            <div class="kk-appr-actions" data-kk-appr-actions>
                <button type="button" class="tw-dw-btn tw-dw-btn-primary tw-text-white" data-kk-appr-approve>
                    <x-kk.icon name="check" size="18" /> @lang('lang_v1.kk_appr_approve')
                </button>
                <button type="button" class="tw-dw-btn tw-dw-btn-outline" data-kk-appr-show="less">@lang('lang_v1.kk_appr_approve_less')</button>
                <button type="button" class="tw-dw-btn tw-dw-btn-outline tw-dw-btn-error" data-kk-appr-show="decline">@lang('lang_v1.kk_appr_decline')</button>
            </div>

            <form class="kk-appr-form" data-kk-appr-form="less" hidden>
                <div class="form-group">
                    <label for="kk_appr_amount_{{ $t->id }}">@lang('lang_v1.kk_appr_amount_label')</label>
                    <div class="input-group">
                        <span class="input-group-addon">{{ session('currency')['symbol'] ?? '' }}</span>
                        <input type="text" inputmode="decimal" class="form-control input_number" id="kk_appr_amount_{{ $t->id }}" name="amount"
                            value="{{ $kk_u->num_f($asked) }}" required autocomplete="off">
                    </div>
                </div>
                <div class="form-group">
                    <label for="kk_appr_note_less_{{ $t->id }}">@lang('lang_v1.kk_appr_note_label')</label>
                    <input type="text" class="form-control" id="kk_appr_note_less_{{ $t->id }}" name="note" maxlength="190" autocomplete="off">
                </div>
                <div class="kk-appr-form-actions">
                    <button type="submit" class="tw-dw-btn tw-dw-btn-primary tw-text-white">@lang('lang_v1.kk_appr_confirm_less')</button>
                    <button type="button" class="tw-dw-btn tw-dw-btn-ghost" data-kk-appr-cancel>@lang('lang_v1.kk_appr_cancel')</button>
                </div>
            </form>

            <form class="kk-appr-form" data-kk-appr-form="decline" hidden>
                <div class="form-group">
                    <label for="kk_appr_note_decline_{{ $t->id }}">@lang('lang_v1.kk_appr_note_label')</label>
                    <input type="text" class="form-control" id="kk_appr_note_decline_{{ $t->id }}" name="note" maxlength="190" autocomplete="off">
                </div>
                <div class="kk-appr-form-actions">
                    <button type="submit" class="tw-dw-btn tw-dw-btn-error tw-text-white">@lang('lang_v1.kk_appr_confirm_decline')</button>
                    <button type="button" class="tw-dw-btn tw-dw-btn-ghost" data-kk-appr-cancel>@lang('lang_v1.kk_appr_cancel')</button>
                </div>
            </form>
        @endif
        @if (!empty($req['expires_at']))
            <p class="kk-appr-quiet">@lang('lang_v1.kk_appr_expires', ['time' => \Carbon\Carbon::parse($req['expires_at'])->diffForHumans()])</p>
        @endif
    @elseif ($state != 'expired')
        <p class="kk-appr-outcome">
            {{ __('lang_v1.kk_appr_answered_by', [
                'state' => __('lang_v1.kk_appr_state_' . $state),
                'name' => $card['decided_by'] ?: '—',
                'time' => $card['decided_at'] ? $card['decided_at']->diffForHumans() : '',
            ]) }}
            @if ($state == 'approved')
                <span aria-hidden="true">·</span> @lang('lang_v1.kk_appr_approved_amount', ['amount' => $kk_u->num_f($dec['amount'] ?? 0, true)])
            @endif
        </p>
        @if (!empty($dec['note']))
            <p class="kk-appr-note">“{{ $dec['note'] }}”</p>
        @endif
    @endif
</article>
