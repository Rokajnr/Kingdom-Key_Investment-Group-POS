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
        <div><dt>@lang('lang_v1.kk_appr_sale_total')</dt><dd>{{ $kk_u->num_f($t->final_total, true) }}</dd></div>
        @if (!empty($req['reason']))
            <div class="kk-appr-facts-wide"><dt>@lang('lang_v1.kk_appr_reason')</dt><dd>{{ $req['reason'] }}</dd></div>
        @endif
    </dl>

    @if (!empty($req['lines']))
        <ul class="kk-appr-items" aria-label="@lang('lang_v1.kk_appr_items')">
            @foreach ($req['lines'] as $line)
                @php
                    $normal = (float) ($line['normal'] ?? 0);
                    $paid = (float) ($line['paid'] ?? 0);
                    $allowed = (float) ($line['allowed'] ?? 0);
                    $cut = $paid + 0.001 < $normal - $allowed;
                @endphp
                <li class="{{ $cut ? 'is-cut' : '' }}">
                    <span class="kk-appr-item-name">{{ $line['name'] ?: '—' }} <span class="kk-appr-qty">× {{ $kk_u->num_f($line['quantity'] ?? 0) }}</span></span>
                    <span class="kk-appr-item-price">
                        @lang('lang_v1.kk_appr_selling_at', ['price' => $kk_u->num_f($paid, true)])
                        @if ($paid + 0.001 < $normal)
                            <span class="kk-appr-was">@lang('lang_v1.kk_appr_normal', ['price' => $kk_u->num_f($normal, true)])</span>
                        @endif
                        @if ($allowed > 0)
                            <span class="kk-appr-was">@lang('lang_v1.kk_appr_offer_note', ['price' => $kk_u->num_f($normal - $allowed, true)])</span>
                        @endif
                    </span>
                </li>
            @endforeach
        </ul>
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
