{{--
    Behaviour for the Kingdom Key payment dialog (kk_pay_dialog) and the
    customer card in the Current sale.

    The dialog never saves anything itself. On Complete sale it fills
    UltimatePOS's first payment row (method, amount, reference, note) or sets
    #is_credit_sale, then submits the POS form: pos.js validates, saves, shows
    its toast, resets the sale and prints the receipt as before. This script
    watches that request to show step 3 with the result.
--}}
<script>
(function() {
    var $modal = $('#kk_pay_modal');
    if (!$modal.length) return;

    var S = $('#kk_pay_strings').data();
    var $customer = $('select#customer_id');
    var customerInfo = {}; // id -> data from the customer search (mobile, balance...)

    var state = null;

    function reset() {
        state = {
            step: 1,
            method: null,
            provider: null,
            busy: false,
            awaiting: false,
            sent: false,
            error: '',
            done: null
        };
    }
    reset();

    /* ---------- Helpers --------------------------------------------------- */
    function fmt(n) { return __currency_trans_from_en(n, true); }
    function fmtPlain(n) { return __currency_trans_from_en(n, false); }
    function totalPayable() { return __read_number($('input#final_total_input')) || 0; }
    function productRows() { return $('#pos_table tbody tr.product_row').length; }
    function cashReceived() { return __number_uf($('#kk_cash_input').val() || '') || 0; }
    function find(sel) { return $modal.find(sel); }
    function formObj() { return typeof pos_form_obj !== 'undefined' ? pos_form_obj : $('form#add_pos_sell_form, form#edit_pos_sell_form').first(); }

    function itemsText() {
        var bar = document.getElementById('kk_cart_bar');
        var count = productRows();
        var items = bar
            ? bar.getAttribute(count === 1 ? 'data-label-one' : 'data-label-many').replace(':count', count)
            : String(count);
        var tpl = find('[data-kk-pay-items]').attr('data-template') || ':items';
        return tpl.replace(':items', items);
    }

    function initials(name) {
        var parts = String(name || '').replace(/\(.*?\)/g, '').trim().split(/\s+/).filter(Boolean);
        if (!parts.length) return '?';
        return (parts[0].charAt(0) + (parts.length > 1 ? parts[parts.length - 1].charAt(0) : '')).toUpperCase();
    }

    // UltimatePOS sends "Name (CONTACT-ID)"; a contact saved without a name comes as " (ID)"
    function customerLabel(d) {
        var text = String(d.text || '');
        var code = (text.match(/\(([^)]*)\)\s*$/) || [])[1] || null;
        var name = text.replace(/\s*\([^)]*\)\s*$/, '').trim();
        if (!name) { name = code || d.mobile || text.trim(); code = null; }
        return { name: name, code: code };
    }

    // The sale's customer, as the cart's customer select has it
    function currentCustomer() {
        var id = $customer.val();
        var walkIn = !id || String(id) === String($('#default_customer_id').val());
        var name = $.trim($customer.find('option:selected').text()) || $.trim($('#default_customer_name').val());
        var info = customerInfo[id] || {};
        return { id: id, walkIn: walkIn, name: name, mobile: info.mobile || '' };
    }
    window.kkCurrentCustomer = currentCustomer;

    $customer.on('select2:select', function(e) {
        var d = e.params && e.params.data;
        if (d && d.id) customerInfo[d.id] = d;
    });

    /* ---------- Customer card in the Current sale --------------------------
       The select2 box is styled as the prototype's card; the hint and the
       Add / Change label come from these attributes. */
    function renderCartCustomer() {
        var c = currentCustomer();
        var $sel = $('.kk-customer-col .select2-selection--single');
        $sel.attr('data-kk-hint', c.walkIn ? S.walkInHint : (c.mobile || ''));
        $sel.attr('data-kk-action', c.walkIn ? S.add : S.change);
        $('.kk-customer-col').toggleClass('is-walk-in', c.walkIn);
        $('.kk-customer-col .input-group-addon').attr('data-kk-initials', c.walkIn ? '' : initials(c.name));
    }
    $(document).on('change', 'select#customer_id', function() {
        renderCartCustomer();
        if ($modal.hasClass('in')) renderCustomer();
    });
    setTimeout(renderCartCustomer, 200);
    setTimeout(renderCartCustomer, 1200);

    /* ---------- Customer in the dialog ------------------------------------ */
    function renderCustomer() {
        var c = currentCustomer();
        find('[data-kk-cust-avatar]').text(c.walkIn ? '' : initials(c.name)).toggleClass('is-walk-in', c.walkIn);
        find('[data-kk-cust-name]').text(c.name);
        find('[data-kk-cust-hint]').each(function() {
            $(this).text(c.walkIn ? this.getAttribute('data-walk-in') : (c.mobile || this.getAttribute('data-account')));
        });
        find('[data-kk-cust-action]').each(function() {
            $(this).text(c.walkIn ? this.getAttribute('data-add') : this.getAttribute('data-change'));
        });
        if (state.step === 2) renderTender();
    }

    /* ---------- Choose customer (kk_customer_dialog) ----------------------
       Opened from the cart's customer card and from the payment dialog. */
    var $cm = $('#kk_customer_modal');
    var custTimer = null;
    var custXhr = null;
    var custResults = [];

    function pickCustomer(d) {
        // A contact saved without a name would read " (ID)" in the card and header
        var label = customerLabel(d);
        if (!/\S/.test(String(d.text || '').replace(/\([^)]*\)\s*$/, ''))) d.text = label.name;
        customerInfo[d.id] = d;
        var $opt = $customer.find('option[value="' + d.id + '"]');
        if ($opt.length) $opt.text(d.text);
        else $customer.append(new Option(d.text, d.id, false, false));
        $customer.val(d.id).trigger('change');
        // pos.js updates pay terms, price group, advance balance and dues on this event
        $customer.trigger({ type: 'select2:select', params: { data: d } });
        $cm.modal('hide');
    }

    function walkInEntry() {
        return { id: $('#default_customer_id').val(), text: $('#default_customer_name').val(), walkIn: true,
            balance: $('#default_customer_balance').val() };
    }

    function renderCustomerList(list, statusKey) {
        var cur = String($customer.val());
        var $list = $cm.find('#kk_cust_list').empty();
        custResults = list;
        list.forEach(function(d, i) {
            var walk = d.walkIn || String(d.id) === String($('#default_customer_id').val());
            var selected = String(d.id) === cur;
            var $b = $('<button type="button" class="kk-cust-option" role="option">')
                .attr('aria-selected', selected ? 'true' : 'false')
                .attr('data-index', i)
                .toggleClass('is-selected', selected);
            var label = customerLabel(d), name = label.name, code = label.code;
            $('<span class="kk-avatar" aria-hidden="true">').toggleClass('is-walk-in', walk).text(walk ? '' : initials(name)).appendTo($b);
            var $copy = $('<span class="kk-copy">').appendTo($b);
            $('<strong>').text(name).appendTo($copy);
            var sub = walk ? S.walkInHint : [d.mobile, d.supplier_business_name, code].filter(Boolean).join(' · ');
            $('<span>').text(sub).appendTo($copy);
            if (selected) {
                $('<span class="kk-cust-tick" aria-hidden="true">').html('<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>').appendTo($b);
            }
            $b.appendTo($list);
        });
        var $status = $cm.find('[data-kk-cust-status]');
        $status.text(statusKey ? $status.attr('data-' + statusKey) : '').prop('hidden', !statusKey);
        var c = currentCustomer();
        $cm.find('[data-kk-cust-receive]').prop('hidden', c.walkIn);
    }

    // With no search: walk-in and the current customer
    function defaultCustomerList() {
        var list = [walkInEntry()];
        var c = currentCustomer();
        if (!c.walkIn) list.push($.extend({ id: c.id, text: c.name, mobile: c.mobile }, customerInfo[c.id] || {}));
        renderCustomerList(list, 'hint');
    }

    function searchCustomers(term) {
        clearTimeout(custTimer);
        if (custXhr) custXhr.abort();
        if (!term) { defaultCustomerList(); return; }
        renderCustomerList(custResults.length ? custResults : [], 'searching');
        custTimer = setTimeout(function() {
            custXhr = $.ajax({ url: '/contacts/customers', dataType: 'json', data: { q: term } })
                .done(function(data) {
                    renderCustomerList(data || [], data && data.length ? '' : 'none');
                });
        }, 250);
    }

    function openCustomerDialog() {
        $cm.find('#kk_cust_search').val('');
        defaultCustomerList();
        $cm.toggleClass('kk-stacked', $modal.hasClass('in'));
        $cm.modal('show');
    }
    window.kkOpenCustomers = openCustomerDialog;

    $cm.on('shown.bs.modal', function(e) {
        if (e.target !== this) return;
        if ($cm.hasClass('kk-stacked')) $('.modal-backdrop').last().addClass('kk-stacked-backdrop');
        $('#kk_cust_search').trigger('focus');
    });
    $cm.on('input', '#kk_cust_search', function() { searchCustomers($.trim(this.value)); });
    $cm.on('keydown', '#kk_cust_search', function(e) {
        if (e.key === 'ArrowDown') { e.preventDefault(); $cm.find('.kk-cust-option').first().focus(); }
        if (e.key === 'Enter') { e.preventDefault(); $cm.find('.kk-cust-option').first().trigger('click'); }
    });
    $cm.on('keydown', '.kk-cust-option', function(e) {
        var $all = $cm.find('.kk-cust-option'), i = $all.index(this);
        if (e.key === 'ArrowDown') { e.preventDefault(); $all.eq(Math.min(i + 1, $all.length - 1)).focus(); }
        if (e.key === 'ArrowUp') { e.preventDefault(); i === 0 ? $('#kk_cust_search').focus() : $all.eq(i - 1).focus(); }
    });
    $cm.on('click', '.kk-cust-option', function() {
        var d = custResults[+this.getAttribute('data-index')];
        if (d) pickCustomer(d);
    });
    // UltimatePOS's own buttons do the work; they stay in the cart markup, out of sight
    $cm.on('click', '[data-kk-cust-new]', function() {
        var term = $.trim($('#kk_cust_search').val());
        $cm.one('hidden.bs.modal', function() {
            var $b = $('.kk-customer-col .add_new_customer').first();
            $b.attr('data-name', term).data('name', term).trigger('click');
            // pos.js fills input#name, which this contact form doesn't have: put the
            // search into the phone or the first / last name fields instead
            var $f = $('.contact_modal');
            if (/^\+?[\d\s-]{6,}$/.test(term)) {
                $f.find('input[name="mobile"]').val(term);
            } else if (term) {
                var words = term.split(/\s+/);
                $f.find('input[name="first_name"]').val(words.shift());
                $f.find('input[name="last_name"]').val(words.join(' '));
            }
        });
        $cm.modal('hide');
    });
    $cm.on('click', '[data-kk-cust-receive]', function() {
        $cm.one('hidden.bs.modal', function() { $('#pos-receive-customer-payment').trigger('click'); });
        $cm.modal('hide');
    });

    // The cart's customer card opens this dialog instead of a dropdown
    $customer.on('select2:opening', function(e) {
        e.preventDefault();
        openCustomerDialog();
    });
    $(document).on('click', '.kk-customer-col .input-group-addon', openCustomerDialog);

    /* ---------- Rendering ------------------------------------------------- */
    function setTitle(title, sub) {
        find('[data-kk-pay-title]').text(title);
        find('[data-kk-pay-sub]').text(sub);
    }

    function render() {
        var step = state.step;
        find('[data-kk-step]').each(function() { this.hidden = String(step) !== this.getAttribute('data-kk-step'); });
        find('[data-kk-foot]').each(function() { this.hidden = String(step) !== this.getAttribute('data-kk-foot'); });
        find('.kk-pay-head [data-kk-pay-back]').prop('hidden', step !== 2);
        find('.kk-pay-progress span').each(function(i) { $(this).toggleClass('is-done', i < step); });
        find('[data-kk-pay-amount]').prop('hidden', step === 3);
        find('[data-kk-pay-total]').text(fmt(totalPayable()));
        find('[data-kk-pay-items]').text(itemsText());
        $modal.attr('aria-busy', state.busy ? 'true' : 'false');
        find('.kk-pay-close').prop('disabled', state.busy);

        if (step === 1) {
            setTitle(S.takeTitle, S.step1);
            renderCustomer();
            find('[data-kk-method]').each(function() {
                var on = this.getAttribute('data-kk-method') === state.method;
                $(this).toggleClass('is-selected', on).attr('aria-checked', on ? 'true' : 'false');
                this.tabIndex = on || (!state.method && this === find('[data-kk-method]')[0]) ? 0 : -1;
            });
            var $sel = find('[data-kk-method].is-selected');
            find('[data-kk-method-note]').text($sel.attr('data-note') || '').prop('hidden', !$sel.length);
            find('[data-kk-pay-next]').prop('disabled', !state.method);
        } else if (step === 2) {
            setTitle(S[state.method + 'Title'] || S.takeTitle, state.method === 'credit' ? S.step2Credit : S.step2);
            renderTender();
        } else {
            setTitle(S.doneTitle, S.step3);
            renderDone();
        }
    }

    function renderTender() {
        find('[data-kk-tender]').each(function() { this.hidden = this.getAttribute('data-kk-tender') !== state.method; });
        if (state.method === 'cash') {
            renderQuickCash();
            updateChange();
        }
        if (state.method === 'mobile') {
            find('[data-kk-provider]').each(function() {
                var on = this.getAttribute('data-kk-provider') === state.provider;
                $(this).toggleClass('is-selected', on).attr('aria-checked', on ? 'true' : 'false');
            });
        }
        if (state.method === 'credit') {
            find('[data-kk-credit-warning]').prop('hidden', !currentCustomer().walkIn);
        }
        var $err = find('[data-kk-pay-error]');
        $err.text(state.error).prop('hidden', !state.error);

        var $complete = find('[data-kk-pay-complete]');
        $complete.prop('disabled', state.busy || !canComplete());
        $complete.find('[data-kk-complete-label]').text(state.busy ? $complete.attr('data-busy') : $complete.attr('data-label'));
        find('.kk-pay-foot [data-kk-pay-back], .kk-pay-head [data-kk-pay-back]').prop('disabled', state.busy);
    }

    function canComplete() {
        if (state.method === 'cash') return cashReceived() >= totalPayable() - 0.004;
        if (state.method === 'credit') return !currentCustomer().walkIn;
        if (state.method === 'mobile') return !!state.provider;
        return true;
    }

    function cashSuggestions(total) {
        var values = [total];
        [1000, 5000, 10000, 20000, 50000].forEach(function(step) {
            var v = Math.ceil(total / step) * step;
            if (v > total && v <= total + 150000) values.push(v);
        });
        [50000, 100000, 200000].forEach(function(v) { if (v >= total) values.push(v); });
        var unique = [];
        values.forEach(function(v) {
            if (v >= total && unique.indexOf(v) === -1) unique.push(v);
        });
        unique.sort(function(a, b) { return a - b; });
        return unique.slice(0, 4);
    }

    function renderQuickCash() {
        var total = totalPayable();
        var $wrap = find('[data-kk-quick-cash]');
        var exact = $wrap.attr('data-exact');
        $wrap.empty();
        cashSuggestions(total).forEach(function(v) {
            $('<button type="button">')
                .attr('data-kk-quick', v)
                .text((v === total ? exact + ' · ' : '') + fmt(v))
                .appendTo($wrap);
        });
    }

    function updateChange() {
        var total = totalPayable();
        var cash = cashReceived();
        var $box = find('[data-kk-change-box]');
        var label, value;
        if (cash >= total - 0.004) {
            label = $box.attr('data-due');
            value = cash - total;
        } else {
            label = cash > 0 ? $box.attr('data-short') : $box.attr('data-none');
            value = total - cash;
        }
        $box.toggleClass('is-short', cash > 0 && cash < total - 0.004).toggleClass('is-neutral', cash <= 0);
        find('[data-kk-change-label]').text(label);
        find('[data-kk-change-value]').text(fmt(Math.max(value, 0)));
        find('[data-kk-pay-complete]').prop('disabled', state.busy || !canComplete());
    }

    function renderDone() {
        var d = state.done || {};
        var $title = find('[data-kk-done-title]');
        $title.text(d.credit ? $title.attr('data-credit') : $title.attr('data-paid'));
        find('[data-kk-done-meta]').text([d.customer, d.methodLabel].filter(Boolean).join(' · '));
        find('[data-kk-done-amount]').text(fmt(d.total || 0));
        var $chips = find('[data-kk-done-chips]').empty();
        $('<span class="kk-pill kk-pill--paid">').text(d.credit ? $chips.attr('data-credit') : $chips.attr('data-paid')).appendTo($chips);
        if (d.change > 0.004) {
            $('<span class="kk-pill">').text($chips.attr('data-change').replace(':amount', fmt(d.change))).appendTo($chips);
        }
        if (d.reference) $('<span class="kk-pill">').text(d.reference).appendTo($chips);

        var receipt = d.receipt;
        var canPrint = receipt && (receipt.print_type === 'printer' || receipt.html_content);
        find('[data-kk-print]').prop('hidden', !canPrint);
        var $preview = find('[data-kk-receipt-preview]');
        if (receipt && receipt.print_type !== 'printer' && receipt.html_content) {
            $preview.html(receipt.html_content).prop('hidden', false);
            if (typeof __currency_convert_recursively === 'function') __currency_convert_recursively($preview);
        } else {
            $preview.empty().prop('hidden', true);
        }
    }

    function focusStep() {
        setTimeout(function() {
            var el;
            if (state.step === 1) el = find('[data-kk-method].is-selected')[0] || find('[data-kk-method]')[0];
            if (state.step === 2) {
                if (state.method === 'cash') el = document.getElementById('kk_cash_input');
                else if (state.method === 'mobile') el = find('[data-kk-provider].is-selected')[0] || find('[data-kk-provider]')[0];
                else if (state.method === 'card') el = document.getElementById('kk_pay_ref_card');
                else el = find('[data-kk-pay-complete]:not(:disabled)')[0] || find('.kk-pay-foot [data-kk-pay-back]')[0];
            }
            if (state.step === 3) el = find('[data-kk-new-sale]')[0];
            if (el) el.focus();
        }, 60);
    }

    /* ---------- Opening ---------------------------------------------------- */
    function canUseDialog() {
        // A sale already paid in several parts (or by advance) is edited in UltimatePOS's own dialog
        var $rows = $('#payment_rows_div .payment_row');
        if ($rows.length > 1) return false;
        var method = $rows.first().find('.payment_types_dropdown').first().val();
        return method !== 'advance';
    }

    function openClassic() {
        $('.pos-form-actions button.pos-finalize').first().trigger('click');
    }

    function open() {
        if (productRows() <= 0) {
            toastr.warning(LANG.no_products_added);
            return;
        }
        if ($('#reward_point_enabled').length && typeof isValidatRewardPoint === 'function') {
            var rp = isValidatRewardPoint();
            if (!rp['is_valid']) {
                toastr.error(rp['msg']);
                return;
            }
        }
        // Counter discount approvals (kk_approval): a discount beyond the offers needs an OK first
        if (typeof window.kkDiscountGate === 'function' && !open.gatePassed) {
            window.kkDiscountGate(function() {
                open.gatePassed = true;
                try { open(); } finally { open.gatePassed = false; }
            });
            return;
        }
        if (!canUseDialog()) {
            openClassic();
            return;
        }
        reset();
        var $first = find('[data-kk-method]').first();
        state.method = find('[data-kk-method="cash"]').length ? 'cash' : ($first.attr('data-kk-method') || null);
        state.provider = find('[data-kk-provider]').first().attr('data-kk-provider') || null;
        $('#kk_cash_input, #kk_pay_ref_mobile, #kk_pay_ref_card').val('');
        $('#kk_pay_phone').val(currentCustomer().walkIn ? '' : currentCustomer().mobile);
        render();
        $modal.modal('show');
    }
    window.kkOpenPayment = open;

    $(document).on('click', '[data-kk-pay-open]', function(e) {
        e.preventDefault();
        open();
    });

    $modal.on('shown.bs.modal', focusStep);
    $modal.on('hide.bs.modal', function(e) {
        if (e.target !== this) return; // a select2 or tooltip inside
        if (state.busy) e.preventDefault();
    });
    $modal.on('hidden.bs.modal', function(e) {
        if (e.target !== this) return;
        if (state.step === 3) reset();
    });
    // Bootstrap 3 drops body.modal-open when a dialog opened on top (new customer) closes
    $(document).on('hidden.bs.modal', '.modal', function() {
        if ($modal.hasClass('in') || $cm.hasClass('in')) $('body').addClass('modal-open');
    });

    /* ---------- Step 1 ----------------------------------------------------- */
    $modal.on('click', '[data-kk-customer-toggle]', openCustomerDialog);

    $modal.on('click', '[data-kk-method]', function() {
        state.method = this.getAttribute('data-kk-method');
        render();
    });
    $modal.on('dblclick', '[data-kk-method]', function() { goToTender(); });

    // Arrow keys move between the method cards, as in a radio group
    $modal.on('keydown', '[data-kk-method], [data-kk-provider]', function(e) {
        var keys = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 };
        if (!keys[e.key]) return;
        e.preventDefault();
        var attr = this.hasAttribute('data-kk-method') ? 'data-kk-method' : 'data-kk-provider';
        var $all = find('[' + attr + ']');
        var next = $all.eq(($all.index(this) + keys[e.key] + $all.length) % $all.length);
        next.trigger('click').focus();
    });

    function goToTender() {
        if (!state.method) return;
        state.step = 2;
        state.error = '';
        render();
        focusStep();
    }
    $modal.on('click', '[data-kk-pay-next]', goToTender);

    $modal.on('click', '[data-kk-pay-split]', function() {
        $modal.one('hidden.bs.modal', openClassic);
        $modal.modal('hide');
    });

    /* ---------- Step 2 ----------------------------------------------------- */
    $modal.on('click', '[data-kk-pay-back]', function() {
        if (state.busy) return;
        state.step = 1;
        state.error = '';
        render();
        focusStep();
    });

    $modal.on('input', '#kk_cash_input', updateChange);
    $modal.on('click', '[data-kk-quick]', function() {
        $('#kk_cash_input').val(fmtPlain(parseFloat(this.getAttribute('data-kk-quick'))));
        updateChange();
        $('#kk_cash_input').focus();
    });
    $modal.on('click', '[data-kk-cash-exact]', function() {
        $('#kk_cash_input').val(fmtPlain(totalPayable()));
        updateChange();
        $('#kk_cash_input').focus();
    });
    $modal.on('click', '[data-kk-provider]', function() {
        state.provider = this.getAttribute('data-kk-provider');
        renderTender();
    });
    // Enter completes the sale from any field on step 2
    $modal.on('keydown', '[data-kk-step="2"] input', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            find('[data-kk-pay-complete]:not(:disabled)').trigger('click');
        }
    });

    function methodLabel() {
        if (state.method === 'mobile') return find('[data-kk-provider="' + state.provider + '"] strong').text();
        return $.trim(find('[data-kk-method="' + state.method + '"] .kk-method-copy strong').text());
    }

    // Fill UltimatePOS's first payment row the way its own dialog would
    function fillPaymentRow() {
        var total = totalPayable();
        var $row = $('#payment_rows_div .payment_row').first();
        var idx = $row.find('.payment_row_index').val();
        var $amount = $row.find('input.payment-amount').first();
        var $method = $row.find('select.payment_types_dropdown').first();
        function field(name) { return $row.find('[name="payment[' + idx + '][' + name + ']"]'); }

        if ($('#is_credit_sale').length) $('#is_credit_sale').val(state.method === 'credit' ? 1 : 0);

        var summary = { total: total, credit: state.method === 'credit', methodLabel: methodLabel(), customer: currentCustomer().name, change: 0, reference: '' };

        if (state.method === 'credit') {
            // Payments are ignored for a credit sale; keep the row from asking about a balance due
            __write_number($amount, total);
            $amount.trigger('change');
            return summary;
        }

        // Drop a customer number this dialog put in the note for an earlier mobile money attempt
        var notePrefix = String(S.phoneNote).split(':number')[0];
        var $oldNote = field('note');
        if (state.method !== 'mobile' && notePrefix && String($oldNote.val() || '').indexOf(notePrefix) === 0) $oldNote.val('');

        var method = state.method === 'mobile' ? state.provider : state.method;
        $method.val(method).trigger('change');

        var amount = total;
        if (state.method === 'cash') {
            amount = cashReceived();
            summary.change = Math.max(amount - total, 0);
        }
        __write_number($amount, amount);
        $amount.trigger('change');

        if (state.method === 'card') {
            summary.reference = $.trim($('#kk_pay_ref_card').val());
            field('card_transaction_number').val(summary.reference);
        }
        if (state.method === 'mobile') {
            var n = String(state.provider).replace('custom_pay_', '');
            summary.reference = $.trim($('#kk_pay_ref_mobile').val());
            field('transaction_no_' + n).val(summary.reference);
            var phone = $.trim($('#kk_pay_phone').val());
            var $note = field('note');
            if (phone && $note.length) $note.val(String(S.phoneNote).replace(':number', phone));
        }
        return summary;
    }

    var sendTimer = null;

    function finish(busyError) {
        clearTimeout(sendTimer);
        state.busy = false;
        state.awaiting = false;
        state.error = busyError || '';
        if (state.step === 2) renderTender();
        if (busyError) find('[data-kk-pay-error]')[0] && find('[data-kk-pay-error]')[0].scrollIntoView({ block: 'nearest' });
    }

    $modal.on('click', '[data-kk-pay-complete]', function() {
        if (state.busy || !canComplete()) return;
        state.error = '';
        var summary = fillPaymentRow();
        var $form = formObj();

        if (!$form.valid()) {
            finish(S.checkDetails);
            return;
        }

        state.busy = true;
        state.awaiting = true;
        state.sent = false;
        state.pending = summary;
        renderTender();

        // pos.js may stop before sending (a question it asks, or a price check); if nothing is sent, unlock
        sendTimer = setTimeout(function() {
            if (state.awaiting && !state.sent) finish('');
        }, 1500);
        $form.submit();
    });

    function isSaleRequest(settings) {
        return state.awaiting && settings && String(settings.type).toUpperCase() === 'POST' &&
            settings.url === formObj().attr('action') && /(^|&)status=final(&|$)/.test(String(settings.data || ''));
    }

    $(document).ajaxSend(function(e, xhr, settings) {
        if (isSaleRequest(settings)) state.sent = true;
    });

    $(document).ajaxComplete(function(e, xhr, settings) {
        if (!isSaleRequest(settings)) return;
        var result = xhr.responseJSON;
        if (!result && xhr.responseText) {
            try { result = JSON.parse(xhr.responseText); } catch (err) { result = null; }
        }
        if (result && result.success == 1) {
            clearTimeout(sendTimer);
            state.busy = false;
            state.awaiting = false;
            state.done = $.extend({}, state.pending, { receipt: result.receipt || null });
            state.step = 3;
            render();
            if (!$modal.hasClass('in')) $modal.modal('show');
            focusStep();
        } else {
            finish(result && result.msg ? $('<div>').html(result.msg).text() : S.notSaved);
        }
    });

    /* ---------- Step 3 ----------------------------------------------------- */
    $modal.on('click', '[data-kk-print]', function() {
        var receipt = state.done && state.done.receipt;
        if (receipt && typeof pos_print === 'function') pos_print(receipt);
    });

    $modal.on('click', '[data-kk-new-sale]', function() {
        $modal.one('hidden.bs.modal', function() {
            var search = document.getElementById('search_product');
            if (search && !$('body').hasClass('kk-sheet')) search.focus();
        });
        $modal.modal('hide');
    });
})();
</script>
