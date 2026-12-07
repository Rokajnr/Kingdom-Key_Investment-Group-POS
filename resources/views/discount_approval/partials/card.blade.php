{{--
    One discount request. Waiting: who asks, how much (and what share of the sale), why,
    the items at normal price and a breakdown, then Approve / Approve less / Decline.
    Answered: the outcome first; items and prices fold away under "Items and prices".
--}}
@php
    $kk_u = app(\App\Utils\Util::class);
    $t = $card['transaction'];
    $state = str_replace('discount_', '', $card['state']);
    $req = $card['request'];
    $dec = $card['decision'];
    $asked = (float) ($req['amount'] ?? 0);
    $approved = (float) ($dec['amount'] ?? 0);
    $tone = ['pending' => 'warning', 'approved' => 'success', 'declined' => 'danger', 'expired' => 'neutral'][$state] ?? 'neutral';
    $is_pending = $state == 'pending';
    $cashier = $card['cashier'] ?: '—';
    $initials = collect(preg_split('/\s+/', trim($card['cashier'])))->filter()->take(2)->map(fn($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');

    $lines = (array) ($req['lines'] ?? []);
    $normal_total = 0;
    $offers_total = 0;
    foreach ($lines as $line) {
        $normal_total += (float) ($line['normal'] ?? 0) * (float) ($line['quantity'] ?? 0);
        $offers_total += (float) ($line['allowed'] ?? 0) * (float) ($line['quantity'] ?? 0);
    }
    $share = $normal_total > 0 ? round($asked / $normal_total * 100) : null;
    // What the customer pays: with the approved amount once approved for less (the draft still carries the amount asked)
    $pays = (float) $t->final_total + ($state == 'approved' ? max(0, $asked - $approved) : 0);
@endphp
<article class="kk-appr-card kk-appr-card--{{ $state }}" data-kk-appr-id="{{ $t->id }}">
    <header class="kk-appr-head">
        <span class="kk-appr-avatar" aria-hidden="true">{{ $initials ?: '?' }}</span>
        <div class="kk-appr-head-main">
            <p class="kk-appr-who"><strong>{{ $cashier }}</strong></p>
            <p class="kk-appr-where">
                {{ optional($t->location)->name ?: '—' }}
                @if ($card['requested_at'])
                    <span aria-hidden="true">·</span> <time datetime="{{ $card['requested_at']->toIso8601String() }}">{{ $card['requested_at']->diffForHumans() }}</time>
                @endif
            </p>
        </div>
        <x-kk.badge :tone="$tone" dot>@lang('lang_v1.kk_appr_state_' . $state)</x-kk.badge>
    </header>

    <div class="kk-appr-hero">
        @if ($state == 'approved')
            <p class="kk-appr-label">@lang('lang_v1.kk_appr_hero_approved')</p>
            <p class="kk-appr-amount">{{ $kk_u->num_f($approved, true) }}</p>
            @if ($approved + 0.001 < $asked)
                <p class="kk-appr-share">{{ __('lang_v1.kk_appr_hero_of_asked', ['amount' => $kk_u->num_f($asked, true)]) }}</p>
            @endif
        @else
            <p class="kk-appr-label">@lang('lang_v1.kk_appr_hero_asked')</p>
            <p class="kk-appr-amount @if ($state != 'pending') is-struck @endif">{{ $kk_u->num_f($asked, true) }}</p>
            @if ($share !== null)
                <p class="kk-appr-share">{{ __('lang_v1.kk_appr_hero_share', ['percent' => $share, 'amount' => $kk_u->num_f($normal_total, true)]) }}</p>
            @endif
        @endif
    </div>

    <dl class="kk-appr-facts">
        <div><dt>@lang('lang_v1.kk_appr_customer')</dt><dd>{{ optional($t->contact)->name ?: '—' }}</dd></div>
        <div><dt>@lang('lang_v1.kk_appr_customer_pays')</dt><dd>{{ $kk_u->num_f($pays, true) }}</dd></div>
    </dl>
    @if (!empty($req['reason']))
        <blockquote class="kk-appr-reason"><span class="sr-only">@lang('lang_v1.kk_appr_reason'):</span>{{ $req['reason'] }}</blockquote>
    @endif

    @if (count($lines))
        <details class="kk-appr-details" @if ($is_pending) open @endif>
            <summary>{{ trans_choice('lang_v1.kk_appr_items_count', count($lines), ['count' => count($lines)]) }}</summary>
            {{-- Each item at its normal price, so nobody has to remember it; struck through when cut --}}
            <ul class="kk-appr-items">
                @foreach ($lines as $line)
                    @php
                        $qty = (float) ($line['quantity'] ?? 0);
                        $normal = (float) ($line['normal'] ?? 0);
                        $paid = (float) ($line['paid'] ?? 0);
                        $allowed = (float) ($line['allowed'] ?? 0);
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
                @if ($state == 'approved' && $approved + 0.001 < $asked)
                    <div class="kk-appr-sum-asked"><dt>@lang('lang_v1.kk_appr_hero_approved')</dt><dd>− {{ $kk_u->num_f($approved, true) }}</dd></div>
                @else
                    <div class="kk-appr-sum-asked"><dt>@lang('lang_v1.kk_appr_discount_asked')</dt><dd>− {{ $kk_u->num_f($asked, true) }}</dd></div>
                @endif
                <div class="kk-appr-sum-total"><dt>@lang('lang_v1.kk_appr_customer_pays')</dt><dd>{{ $kk_u->num_f($pays, true) }}</dd></div>
            </dl>
        </details>
    @endif

    @if ($is_pending)
        @if ($card['own'])
            <p class="kk-appr-own">@lang('lang_v1.kk_appr_own_request')</p>
        @else
            <div class="kk-appr-actions" data-kk-appr-actions>
                <button type="button" class="tw-dw-btn tw-dw-btn-primary tw-text-white kk-appr-approve" data-kk-appr-approve>
                    <x-kk.icon name="check" size="18" /> {{ __('lang_v1.kk_appr_approve_amount', ['amount' => $kk_u->num_f($asked, true)]) }}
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
                    <p class="help-block">{{ __('lang_v1.kk_appr_amount_help', ['amount' => $kk_u->num_f($asked, true)]) }}</p>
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
            <p class="kk-appr-expires"><x-kk.icon name="clock" size="14" /> {{ __('lang_v1.kk_appr_expires', ['time' => \Carbon\Carbon::parse($req['expires_at'])->diffForHumans()]) }}</p>
        @endif
    @elseif ($state != 'expired')
        <div class="kk-appr-outcome">
            <p>{{ __('lang_v1.kk_appr_answered_by', [
                'state' => __('lang_v1.kk_appr_state_' . $state),
                'name' => $card['decided_by'] ?: '—',
                'time' => $card['decided_at'] ? $card['decided_at']->diffForHumans() : '',
            ]) }}</p>
            @if (!empty($dec['note']))
                <p class="kk-appr-note">“{{ $dec['note'] }}”</p>
            @endif
        </div>
    @else
        <div class="kk-appr-outcome"><p>@lang('lang_v1.kk_appr_expired_note')</p></div>
    @endif
</article>
