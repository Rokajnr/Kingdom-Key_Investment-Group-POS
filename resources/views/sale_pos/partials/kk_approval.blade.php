{{--
    Counter discount approvals on the till (DiscountApprovalUtil), for users who cannot
    approve discounts themselves. Approvers get nothing here: they give discounts outright.

    - Before payment (Pay, the pay bar, "Split the payment", express buttons) the cart is
      checked; a discount beyond the running offers opens "This discount needs approval",
      which saves the sale as a draft waiting for an approver.
    - "Approvals" in the top bar lists the cashier's requests of the last day, polled
      every 20 seconds, with a toast when one is answered; "Open sale" opens the draft.
    - On an opened draft, a line above the Pay button says where its approval stands.
    The server checks all of this again when the sale is saved (SellPosController).
--}}
@php
    $kk_appr_on = !app(\App\Utils\DiscountApprovalUtil::class)->canApprove();
@endphp
@if ($kk_appr_on && ($part ?? 'markup') == 'markup')
    <div class="modal fade kk-pay-modal kk-appr-modal no-print" id="kk_appr_modal" tabindex="-1" role="dialog" aria-labelledby="kk_appr_title">
        <div class="modal-dialog" role="document">
            <div class="modal-content kk-pay-dialog">
                <div class="kk-pay-head">
                    <div class="kk-pay-head-top">
                        <div class="kk-pay-titles">
                            <h2 id="kk_appr_title">@lang('lang_v1.kk_appr_dialog_title')</h2>
                        </div>
                        <button type="button" class="kk-icon-btn kk-pay-close" data-dismiss="modal" aria-label="@lang('lang_v1.pos_close')">
                            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                        </button>
                    </div>
                </div>
                <div class="kk-pay-body">
                    <div class="kk-pay-amount">
                        <span>@lang('lang_v1.kk_appr_dialog_amount')</span>
                        <strong data-kk-appr-amount></strong>
                    </div>
                    <p class="kk-notice kk-notice--warn" data-kk-appr-msg role="status"></p>
                    <div class="kk-pay-section" data-kk-appr-ask>
                        <div class="kk-pay-section-head">
                            <h3><label for="kk_appr_reason">@lang('lang_v1.kk_appr_dialog_reason')</label></h3>
                        </div>
                        <textarea class="kk-input kk-appr-reason" id="kk_appr_reason" rows="3" maxlength="190"
                            placeholder="@lang('lang_v1.kk_appr_dialog_reason_ph')"></textarea>
                    </div>
                    <p class="kk-pay-note" data-kk-appr-ask>@lang('lang_v1.kk_appr_dialog_text')</p>
                    <p class="kk-pay-note" data-kk-appr-pending hidden>@lang('lang_v1.kk_appr_waiting_pending')</p>
                </div>
                <div class="kk-pay-foot">
                    <button type="button" class="kk-btn kk-btn--secondary kk-pay-foot-side" data-dismiss="modal">@lang('lang_v1.kk_appr_back')</button>
                    <button type="button" class="kk-btn kk-btn--primary" data-kk-appr-send>@lang('lang_v1.kk_appr_send')</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade kk-pay-modal kk-appr-modal no-print" id="kk_appr_mine_modal" tabindex="-1" role="dialog" aria-labelledby="kk_appr_mine_title">
        <div class="modal-dialog" role="document">
            <div class="modal-content kk-pay-dialog">
                <div class="kk-pay-head">
                    <div class="kk-pay-head-top">
                        <div class="kk-pay-titles">
                            <h2 id="kk_appr_mine_title">@lang('lang_v1.kk_appr_mine_title')</h2>
                            <p class="kk-pay-sub">@lang('lang_v1.kk_appr_mine_sub')</p>
                        </div>
                        <button type="button" class="kk-icon-btn kk-pay-close" data-dismiss="modal" aria-label="@lang('lang_v1.pos_close')">
                            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                        </button>
                    </div>
                </div>
                <div class="kk-pay-body">
                    {{-- Pop-up alerts on this device (layouts.partials.kk_alerts) --}}
                    <button type="button" class="kk-appr-alerts" data-kk-alerts-enable data-kk-alerts-state="default" hidden>
                        <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 5a2 2 0 1 1 4 0a7 7 0 0 1 4 6v3a4 4 0 0 0 2 3h-16a4 4 0 0 0 2-3v-3a7 7 0 0 1 4-6"/><path d="M9 17v1a3 3 0 0 0 6 0v-1"/></svg>
                        <span><strong>@lang('lang_v1.kk_alerts_enable')</strong><small>@lang('lang_v1.kk_alerts_enable_hint')</small></span>
                        <span class="kk-alerts-cta" aria-hidden="true">@lang('lang_v1.kk_alerts_turn_on')</span>
                    </button>
                    <p class="kk-appr-alerts-on" data-kk-alerts-state="granted" hidden>@lang('lang_v1.kk_alerts_on')</p>
                    <ul class="kk-appr-mine" data-kk-appr-mine aria-live="polite"></ul>
                    <p class="kk-appr-mine-none" data-kk-appr-mine-none hidden>@lang('lang_v1.kk_appr_mine_none')</p>
                </div>
            </div>
        </div>
    </div>

    <div class="kk-appr-banner no-print" data-kk-appr-banner role="status" hidden></div>
@endif

{{-- In the page's javascript section, after jQuery and pos.js --}}
@if ($kk_appr_on && ($part ?? '') == 'script')
    <script type="text/javascript">
        (function() {
            var T = {
                checking: @json(__('lang_v1.kk_appr_checking')),
                states: {
                    pending: @json(__('lang_v1.kk_appr_state_pending')),
                    approved: @json(__('lang_v1.kk_appr_state_approved')),
                    declined: @json(__('lang_v1.kk_appr_state_declined')),
                    expired: @json(__('lang_v1.kk_appr_state_expired'))
                },
                asked: @json(__('lang_v1.kk_appr_mine_asked')),
                approvedBy: @json(__('lang_v1.kk_appr_mine_approved')),
                approvedLess: @json(__('lang_v1.kk_appr_mine_less')),
                declinedBy: @json(__('lang_v1.kk_appr_mine_declined')),
                open: @json(__('lang_v1.kk_appr_open')),
                takePayment: @json(__('lang_v1.kk_appr_take_payment')),
                toastApproved: @json(__('lang_v1.kk_appr_toast_approved')),
                toastDeclined: @json(__('lang_v1.kk_appr_toast_declined')),
                toastLess: @json(__('lang_v1.kk_appr_toast_less')),
                bannerApproved: @json(__('lang_v1.kk_appr_banner_approved')),
                bannerLess: @json(__('lang_v1.kk_appr_banner_less')),
                bannerPending: @json(__('lang_v1.kk_appr_banner_pending')),
                bannerDeclined: @json(__('lang_v1.kk_appr_banner_declined')),
                bannerExpired: @json(__('lang_v1.kk_appr_banner_expired')),
                bannerRanOut: @json(__('lang_v1.kk_appr_banner_ran_out')),
                byNote: @json(__('lang_v1.kk_appr_by_note')),
                reason: @json(__('lang_v1.kk_appr_err_reason'))
            };
            var URLS = {
                check: @json(action([\App\Http\Controllers\DiscountApprovalController::class, 'check'])),
                mine: @json(action([\App\Http\Controllers\DiscountApprovalController::class, 'mine']))
            };
            var SEEN_KEY = 'kkApprSeen';
            // Opened from an approved request ("Take payment", the alert): go straight to payment
            var wantPay = /[?&]kk_pay=1(&|$)/.test(window.location.search);
            if (wantPay && window.history && history.replaceState) history.replaceState(null, '', window.location.pathname);

            function esc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }
            function fill(text, map) {
                return String(text).replace(/:([a-z_]+)/g, function(m, k) { return map.hasOwnProperty(k) ? map[k] : m; });
            }
            function $form() { return $('#add_pos_sell_form, #edit_pos_sell_form').first(); }
            function editingId() {
                var $f = $('#edit_pos_sell_form');
                if (!$f.length) return null;
                var m = String($f.attr('action') || '').match(/\/pos\/(\d+)/);
                return m ? m[1] : null;
            }

            /* ---------- Before payment ------------------------------------------- */
            var $modal = $('#kk_appr_modal');
            var checking = false;

            function gate(proceed) {
                if (checking) return;
                if (!$('#pos_table tbody .product_row').length) { proceed(); return; }
                checking = true;
                var $pay = $('[data-kk-pay-open], [data-kk-bar-pay]').attr('aria-busy', 'true');
                // Without the edit form's _method=PUT, which would turn this into a PUT
                var data = $form().find(':input').not('[name="_method"]').serialize();
                var id = editingId();
                if (id) data += '&kk_transaction_id=' + encodeURIComponent(id);
                function finish() {
                    checking = false;
                    $pay.removeAttr('aria-busy');
                }
                $.ajax({ method: 'POST', url: URLS.check, data: data, dataType: 'json' })
                    .done(function(r) {
                        finish();
                        if (r && r.needs_approval == 1) {
                            showDialog(r);
                        } else {
                            proceedChecked(proceed);
                        }
                    })
                    // The server checks again when the sale is saved
                    .fail(function() {
                        finish();
                        proceedChecked(proceed);
                    });
            }
            // What proceed() opens may land on another gated button ("Split the payment"):
            // that one goes straight through
            var passed = false;
            function proceedChecked(proceed) {
                passed = true;
                try { proceed(); } finally { passed = false; }
            }
            window.kkDiscountGate = gate;

            function showDialog(r) {
                $modal.find('[data-kk-appr-amount]').text(r.amount || '');
                $modal.find('[data-kk-appr-msg]').text(r.msg || '');
                var canAsk = r.can_request == 1;
                $modal.find('[data-kk-appr-ask]').prop('hidden', !canAsk);
                $modal.find('[data-kk-appr-pending]').prop('hidden', canAsk);
                $modal.find('[data-kk-appr-send]').prop('hidden', !canAsk).prop('disabled', false);
                $('#kk_appr_reason').val('');
                $modal.modal('show');
            }
            $modal.on('shown.bs.modal', function() {
                if (!$('#kk_appr_reason').closest('[hidden]').length) $('#kk_appr_reason').trigger('focus');
            });

            $modal.on('click', '[data-kk-appr-send]', function() {
                var reason = $.trim($('#kk_appr_reason').val());
                if (!reason) {
                    toastr.warning(T.reason);
                    $('#kk_appr_reason').trigger('focus');
                    return;
                }
                if (typeof isValidPosForm === 'function' && isValidPosForm() !== true) return;
                var $btn = $(this).prop('disabled', true);
                var data = $form().serialize() + '&status=draft&kk_discount_request=1&kk_discount_reason=' + encodeURIComponent(reason);
                if (typeof disable_pos_form_actions === 'function') disable_pos_form_actions();
                $.ajax({ method: 'POST', url: $form().attr('action'), data: data, dataType: 'json' })
                    .done(function(result) {
                        if (result.success == 1) {
                            if (result.kk_request_id) remember(result.kk_request_id, 'pending');
                            $modal.modal('hide');
                            toastr.success(result.msg);
                            reset_pos_form();
                            poll();
                        } else {
                            toastr.error(result.msg);
                        }
                    })
                    .fail(function() { toastr.error(LANG.something_went_wrong); })
                    .always(function() {
                        $btn.prop('disabled', false);
                        if (typeof enable_pos_form_actions === 'function') enable_pos_form_actions();
                    });
            });

            // "Split the payment" and the express buttons (credit sale…); suspending needs no check
            var passing = false;
            document.addEventListener('click', function(e) {
                if (passing || passed) return;
                var b = e.target.closest && e.target.closest('button.pos-finalize, button.pos-express-finalize');
                if (!b || b.disabled || b.getAttribute('data-pay_method') === 'suspend') return;
                e.preventDefault();
                e.stopImmediatePropagation();
                gate(function() {
                    passing = true;
                    try { $(b).trigger('click'); } finally { passing = false; }
                });
            }, true);

            // A save refused by the server for approval reasons opens the dialog too
            $(document).ajaxSuccess(function(ev, xhr, settings) {
                var r = xhr.responseJSON;
                if (r && r.kk_needs_approval == 1 && settings.url !== URLS.check) {
                    $('.modal.in').not($modal).modal('hide');
                    gate(function() {});
                }
            });

            /* ---------- My requests ---------------------------------------------- */
            var $mine = $('#kk_appr_mine_modal');
            var items = [];

            function seen() {
                try { return JSON.parse(localStorage.getItem(SEEN_KEY) || '{}') || {}; } catch (e) { return {}; }
            }
            function remember(id, state) {
                var s = seen();
                s[id] = state;
                try { localStorage.setItem(SEEN_KEY, JSON.stringify(s)); } catch (e) {}
            }

            function renderMine() {
                var html = items.map(function(it) {
                    var tone = it.approved_less ? 'warn' : ({ pending: 'warn', approved: 'ok', declined: 'danger', expired: 'muted' }[it.state] || 'muted');
                    var ready = it.state === 'approved' && !it.approved_less;
                    var line = it.state === 'approved'
                        ? fill(it.approved_less ? T.approvedLess : T.approvedBy, { amount: esc(it.approved), asked: esc(it.asked), name: esc(it.by) })
                        : (it.state === 'declined' ? fill(T.declinedBy, { name: esc(it.by) }) : fill(T.asked, { amount: esc(it.asked), time: esc(it.at) }));
                    return '<li class="kk-appr-mine-item">' +
                        '<div class="kk-appr-mine-main">' +
                            '<p class="kk-appr-mine-top"><strong>' + esc(it.customer) + '</strong><span class="kk-appr-pill kk-appr-pill--' + tone + '">' + esc(it.state_label) + '</span></p>' +
                            '<p class="kk-appr-mine-line">' + esc(it.total) + ' · ' + line + '</p>' +
                            (it.note ? '<p class="kk-appr-mine-note">' + fill(T.byNote, { name: esc(it.by), note: esc(it.note) }) + '</p>' : '') +
                        '</div>' +
                        '<a class="kk-btn kk-btn--' + (ready ? 'primary' : 'secondary') + ' kk-btn--sm" href="' + esc(it.open_url) + '">' + esc(ready ? T.takePayment : T.open) + '</a>' +
                    '</li>';
                }).join('');
                $mine.find('[data-kk-appr-mine]').html(html);
                $mine.find('[data-kk-appr-mine-none]').prop('hidden', items.length > 0);

                var ready = items.filter(function(it) { return it.state === 'approved'; }).length;
                var waiting = items.filter(function(it) { return it.state === 'pending'; }).length;
                var $count = $('[data-kk-appr-count]');
                $count.text(ready || waiting).prop('hidden', !(ready || waiting));
                $count.toggleClass('is-ready', ready > 0);
            }

            function renderBanner() {
                var id = editingId();
                var $b = $('[data-kk-appr-banner]');
                var it = null;
                items.forEach(function(x) { if (String(x.id) === String(id)) it = x; });
                if (!it) { $b.prop('hidden', true); return; }
                var text = {
                    pending: T.bannerPending,
                    approved: fill(it.approved_less ? T.bannerLess : T.bannerApproved, { amount: esc(it.approved) }),
                    declined: T.bannerDeclined,
                    expired: it.ran_out ? T.bannerRanOut : T.bannerExpired
                }[it.state] || '';
                if (it.note) text += '<span class="kk-appr-banner-note">' + fill(T.byNote, { name: esc(it.by), note: esc(it.note) }) + '</span>';
                $b.attr('class', 'kk-appr-banner no-print kk-appr-banner--' + it.state).html(text).prop('hidden', !text);
            }

            function payIfApproved() {
                if (!wantPay) return;
                wantPay = false;
                var id = editingId();
                var it = null;
                items.forEach(function(x) { if (String(x.id) === String(id)) it = x; });
                // Approved for less: the cashier lowers the discount first (the status line says so)
                if (!it || it.state !== 'approved' || it.approved_less) return;
                setTimeout(function() {
                    if (typeof window.kkOpenPayment === 'function' && !$('.modal.in').length) window.kkOpenPayment();
                }, 300);
            }

            function poll() {
                $.ajax({ url: URLS.mine, cache: false, dataType: 'json' }).done(function(r) {
                    items = (r && r.items) || [];
                    var s = seen();
                    items.forEach(function(it) {
                        if (s[it.id] === 'pending' && it.state !== 'pending') {
                            if (it.state === 'approved' && it.approved_less) toastr.warning(fill(T.toastLess, { customer: esc(it.customer), amount: esc(it.approved), asked: esc(it.asked) }));
                            else if (it.state === 'approved') toastr.success(fill(T.toastApproved, { customer: esc(it.customer) }));
                            if (it.state === 'declined') toastr.warning(fill(T.toastDeclined, { customer: esc(it.customer) }));
                        }
                        remember(it.id, it.state);
                    });
                    renderMine();
                    renderBanner();
                    payIfApproved();
                });
            }

            $(function() {
                // The status line sits just above the Pay button
                $('[data-kk-appr-banner]').insertBefore($('.pos-form-actions').first());
                poll();
                setInterval(function() { if (!document.hidden) poll(); }, 20000);
                document.addEventListener('visibilitychange', function() { if (!document.hidden) poll(); });
            });
            $(document).on('click', '[data-kk-appr-mine-open]', function() {
                $mine.modal('show');
                poll();
            });
        })();
    </script>
@endif
