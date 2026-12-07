@php
    $pos_form_id = $form_id ?? 'add_pos_sell_form';
@endphp
{{--
    Behaviour for the Kingdom Key POS layout (create.blade.php / edit.blade.php).
    pos.js does the selling; this script only keeps the new layout in step with
    it: the category chips, the Current sale summary, the Pay label, the in-cart
    badges on product cards, and the cart sheet on phones and tablets.
--}}
<script>
(function() {
    var POS_FORM_ID = @json($pos_form_id);
    var body = document.body;
    var form = document.getElementById(POS_FORM_ID);
    var cartPanel = document.getElementById('kk_cart_panel');
    var payBar = document.getElementById('kk_cart_bar');
    // One-shot animations clean up after themselves so the next one can play
    document.addEventListener('animationend', function(e) {
        var el = e.target;
        if (!el.classList) return;
        if (el === payBar) el.classList.remove('is-bumped');
        el.classList.remove('kk-row-in', 'kk-row-tint');
    });
    var SHEET_QUERY = window.matchMedia('(max-width: 1023.98px)');

    // The POS page never scrolls itself; keep the phone's pull-to-refresh and
    // scroll bounce off it (kk-pos.css does the same where :has() is supported)
    document.documentElement.style.overscrollBehavior = 'none';

    function $all(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }

    /* ---------- Optional form rows ----------------------------------------
       pos_form has rows of optional fields (price group, service staff...).
       Hide a row when every field in it is switched off, so the card stays tight. */
    function collapseHiddenFormRows() {
        if (!form) return;
        $all('.kk-cart-body > .row', form).forEach(function(row) {
            if (row.querySelector('.pos_product_div')) return;
            var cols = $all(':scope > [class*="col-"]', row);
            if (!cols.length) return;
            var allHidden = true;
            cols.forEach(function(col) {
                if (colHasVisibleContent(col)) {
                    allHidden = false;
                    col.style.display = '';
                } else {
                    col.style.display = 'none';
                }
            });
            row.style.display = allHidden ? 'none' : '';
        });
    }

    function colHasVisibleContent(el) {
        if (el.classList.contains('hide') || el.style.display === 'none') return false;
        for (var i = 0; i < el.children.length; i++) {
            var child = el.children[i];
            if (child.tagName === 'INPUT' && child.type === 'hidden') continue;
            if (child.classList.contains('hide') || child.style.display === 'none') continue;
            return true;
        }
        return !!(el.innerText && el.innerText.trim().length);
    }

    /* ---------- Sheet mode (below 1024px) ---------------------------------- */
    function isSheetMode() { return body.classList.contains('kk-sheet'); }

    function applySheetMode() {
        var on = SHEET_QUERY.matches && !!cartPanel && !!payBar && !!document.getElementById('product_list_body');
        body.classList.toggle('kk-sheet', on);
        if (!on) setCartOpen(false, false);
        syncCartInert();
    }

    // A closed sheet is off screen: keep keyboard focus out of it.
    function syncCartInert() {
        if (!cartPanel) return;
        cartPanel.inert = isSheetMode() && !body.classList.contains('kk-cart-open');
    }

    function setCartOpen(open, moveFocus) {
        if (!cartPanel) return;
        var wasOpen = body.classList.contains('kk-cart-open');
        open = !!open && isSheetMode();
        body.classList.toggle('kk-cart-open', open);
        $all('[data-kk-cart-open]').forEach(function(b) { b.setAttribute('aria-expanded', open ? 'true' : 'false'); });
        if (open) {
            cartPanel.setAttribute('role', 'dialog');
            cartPanel.setAttribute('aria-modal', 'true');
        } else {
            cartPanel.removeAttribute('role');
            cartPanel.removeAttribute('aria-modal');
        }
        $all('.kk-sheet-backdrop').forEach(function(b) { b.hidden = !open; });
        syncCartInert();
        if (moveFocus === false) return;
        if (open && !wasOpen) {
            var closeBtn = cartPanel.querySelector('.kk-cart-close');
            if (closeBtn) setTimeout(function() { closeBtn.focus(); }, 40);
        } else if (!open && wasOpen && cartPanel.contains(document.activeElement)) {
            var summary = payBar && payBar.querySelector('[data-kk-cart-open]');
            if (summary) summary.focus();
        }
    }

    function openCart() {
        if (isSheetMode()) {
            setCartOpen(true);
            return;
        }
        // Desktop: the card is always on screen; take the cashier to the pay button.
        var pay = cartPanel && cartPanel.querySelector('[data-kk-primary-pay]');
        if (pay) pay.focus();
    }

    /* ---------- "Added to the sale" toast ----------------------------------
       pos.js adds every product through pos_product_row() (tap, search, barcode,
       weighing scale). Mark that an add is on its way; when the cart next shows
       more of a product, name it in a short toast. Typing a quantity in the cart
       does not go through pos_product_row, so it stays quiet. */
    var toastEl = document.getElementById('kk_toast');
    var toastTimer = null;
    var addPendingUntil = 0;
    var lastInCart = null;

    if (typeof window.pos_product_row === 'function') {
        var origPosProductRow = window.pos_product_row;
        window.pos_product_row = function() {
            // Nothing to add (e.g. the "No match" row in search results): ignore
            if (arguments[0] == null && arguments[2] == null) return;
            addPendingUntil = Date.now() + 10000;
            return origPosProductRow.apply(this, arguments);
        };
    }

    // Already showing (a scanner adding items in a burst): swap the words in place
    // with a quick fade and restart the timer, rather than replaying the entrance
    function showToast(text) {
        if (!toastEl) return;
        var textEl = toastEl.querySelector('[data-kk-toast-text]');
        var showing = toastEl.classList.contains('is-visible');
        textEl.textContent = text;
        if (showing) {
            if (textEl.animate) textEl.animate([{ opacity: 0.35 }, { opacity: 1 }], { duration: 160, easing: 'ease-out' });
        } else {
            toastEl.classList.add('is-visible');
        }
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function() { toastEl.classList.remove('is-visible'); }, 2400);
    }

    // Replay a one-shot CSS animation class on an element
    function replay(el, cls) {
        el.classList.remove(cls);
        void el.offsetWidth;
        el.classList.add(cls);
    }

    function announceAdds(rows, inCart) {
        var previous = lastInCart;
        lastInCart = inCart;
        if (!previous || !toastEl || Date.now() > addPendingUntil) return;
        var addedId = null;
        Object.keys(inCart).forEach(function(id) {
            if (inCart[id] > (previous[id] || 0)) addedId = id;
        });
        if (!addedId) return;
        addPendingUntil = 0;
        var name = '';
        var wasInCart = (previous[addedId] || 0) > 0;
        rows.forEach(function(row) {
            var idEl = row.querySelector('.row_variation_id');
            var nameEl = row.querySelector('td .tw-font-semibold');
            // Same product added again: a short tint on its line shows where the quantity went up
            if (wasInCart && idEl && idEl.value === addedId) replay(row, 'kk-row-tint');
            if (idEl && idEl.value === addedId && nameEl && !name) {
                var copy = nameEl.cloneNode(true);
                $(copy).find('i').remove();
                name = copy.textContent.replace(/\s+/g, ' ').trim();
            }
        });
        if (!name) return;
        var qty = Math.round(inCart[addedId] * 100) / 100;
        var label = qty > 1 ? toastEl.getAttribute('data-label-more') : toastEl.getAttribute('data-label-added');
        showToast(label.replace(':name', name).replace(':qty', qty));
    }

    /* ---------- Current sale summary ---------------------------------------- */
    var lastRowCount = null;
    // Lines already on screen; a line not in here is new and fades in (not on first load)
    var seenRows = typeof WeakSet === 'function' ? new WeakSet() : null;

    function readQty(input) {
        if (typeof __read_number === 'function') return __read_number($(input)) || 0;
        return parseFloat(String(input.value).replace(/[^0-9.\-]/g, '')) || 0;
    }

    function updateSummary() {
        var rows = $all('#pos_table tbody tr.product_row');
        var count = rows.length;
        var totalEl = document.getElementById('total_payable');
        var total = totalEl ? totalEl.textContent.trim() : '';
        // #total_payable is a bare number; show it with the business currency
        if (total && typeof __currency_trans_from_en === 'function' && typeof __number_uf === 'function') {
            total = __currency_trans_from_en(__number_uf(total), true);
        }
        var labels = payBar || document.querySelector('[data-kk-cart-count]');

        function itemsLabel() {
            if (!payBar) return count + '';
            return payBar.getAttribute(count === 1 ? 'data-label-one' : 'data-label-many').replace(':count', count);
        }

        // Card header: "2 items · Walk-In Customer"
        var customer = $('#customer_id option:selected').text().trim();
        $all('[data-kk-cart-count]').forEach(function(el) {
            el.textContent = count === 0 ? el.getAttribute('data-label-empty') : itemsLabel() + (customer ? ' · ' + customer : '');
        });

        // Big pay button: "Pay" and, beside it, "K 43,000"
        $all('[data-kk-pay-label]').forEach(function(el) {
            var btn = el.closest('button');
            var amount = btn && btn.querySelector('[data-kk-btn-amount]');
            if (amount) {
                el.textContent = count === 0 ? el.getAttribute('data-label-empty') : el.getAttribute('data-label');
                amount.textContent = count === 0 ? '' : total;
            } else {
                el.textContent = count === 0 ? el.getAttribute('data-label-empty') : el.getAttribute('data-label') + ' ' + total;
            }
            if (btn) btn.classList.toggle('is-empty', count === 0);
        });

        // Pay bar on phones and tablets: cart tile with the line count, "5 items", the total
        if (payBar) {
            payBar.querySelector('[data-kk-bar-label]').textContent = count === 0
                ? payBar.getAttribute('data-label-empty')
                : itemsLabel();
            var barTotal = payBar.querySelector('[data-kk-bar-total]');
            barTotal.textContent = total;
            // Very long amounts: step the size down until the whole figure fits (never cut a total)
            barTotal.style.fontSize = '';
            if (barTotal.clientWidth) {
                var size = parseFloat(getComputedStyle(barTotal).fontSize);
                while (barTotal.scrollWidth > barTotal.clientWidth && size > 13) {
                    size -= 1;
                    barTotal.style.fontSize = size + 'px';
                }
            }
            var badge = payBar.querySelector('[data-kk-bar-count]');
            if (badge) {
                badge.textContent = count > 99 ? '99+' : String(count);
                badge.hidden = count === 0;
            }
            var summaryBtn = payBar.querySelector('[data-kk-cart-open]');
            if (summaryBtn) {
                if (count === 0) summaryBtn.removeAttribute('aria-label');
                else summaryBtn.setAttribute('aria-label', itemsLabel() + ', ' + total + ' - ' + payBar.getAttribute('data-label-review'));
            }
            payBar.classList.toggle('is-empty', count === 0);
            payBar.querySelector('[data-kk-bar-pay]').disabled = count === 0;
        }

        // Cart lines: "K 24,500 / bag", as in the prototype
        rows.forEach(function(row) {
            var priceEl = row.querySelector('.kk-line-price');
            var unitPrice = row.querySelector('input.pos_unit_price_inc_tax');
            if (!priceEl || !unitPrice || typeof __currency_trans_from_en !== 'function') return;
            var unitSel = row.querySelector('select.sub_unit');
            var unit = unitSel && unitSel.selectedIndex >= 0 ? unitSel.options[unitSel.selectedIndex].text.trim() : priceEl.getAttribute('data-unit');
            var text = __currency_trans_from_en(readQty(unitPrice), true) + (unit ? ' / ' + unit : '');
            if (priceEl.textContent !== text) priceEl.textContent = text;
            row.classList.add('kk-has-line-price');

            // Offer price (Sell > Discounts): tag it and show the normal price crossed out,
            // as long as the line still carries the offer's discount unchanged
            var offerTag = row.querySelector('.kk-line-offer');
            var wasEl = row.querySelector('.kk-line-was');
            if (offerTag && wasEl) {
                var discEl = row.querySelector('input.row_discount_amount');
                var discType = row.querySelector('select.row_discount_type');
                var off = parseFloat(offerTag.getAttribute('data-kk-offer-off')) || 0;
                var onOffer = !!discEl && (!discType || discType.value === 'fixed')
                    && Math.abs(readQty(discEl) - off) < 0.005;
                offerTag.hidden = !onOffer;
                wasEl.hidden = !onOffer;
                if (onOffer && !wasEl.textContent) {
                    wasEl.textContent = __currency_trans_from_en(parseFloat(wasEl.getAttribute('data-kk-offer-normal')) || 0, true);
                }
            }
        });

        updateTotals();

        // In-cart quantity on the product cards
        var inCart = {};
        rows.forEach(function(row) {
            var idEl = row.querySelector('.row_variation_id');
            var qtyEl = row.querySelector('.pos_quantity');
            if (!idEl) return;
            inCart[idEl.value] = (inCart[idEl.value] || 0) + (qtyEl ? readQty(qtyEl) : 1);
        });
        announceAdds(rows, inCart);
        $all('.kk-card[data-variation_id]').forEach(function(card) {
            var qty = inCart[card.getAttribute('data-variation_id')] || 0;
            card.classList.toggle('is-in-cart', qty > 0);
            var add = card.querySelector('.kk-card-add');
            if (!add) return;
            var shown = add.getAttribute('data-qty');
            var next = qty > 0 ? String(Math.round(qty * 100) / 100) : '';
            if (shown === next) return;
            add.setAttribute('data-qty', next);
            add.innerHTML = qty > 0
                ? '<span class="kk-card-count">' + next + '</span>'
                : '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M12 5v14"/><path d="M5 12h14"/></svg>';
        });

        // New lines fade in; lines present at page load (edit sale) do not
        if (seenRows) {
            rows.forEach(function(row) {
                if (seenRows.has(row)) return;
                seenRows.add(row);
                if (lastRowCount !== null) replay(row, 'kk-row-in');
            });
        }

        // Pay bar bump on add; skipped while one is still playing so a burst of
        // scans does not restart it from zero each time
        if (lastRowCount !== null && count > lastRowCount && payBar && !payBar.classList.contains('is-bumped')) {
            payBar.classList.add('is-bumped');
        }
        if (lastRowCount > 0 && count === 0) setCartOpen(false);
        lastRowCount = count;
    }

    /* ---------- Totals ------------------------------------------------------
       As in the prototype, only amounts that apply are listed. Discount, order
       tax and shipping at zero shrink to small buttons that open their editors. */
    // The total itself is not listed: Pay shows it. Subtotal shows only when a
    // discount, tax, delivery or other charge changes it, as the breakdown.
    // A discount in use is a chip ("Discount 10%  -7,120.00  x") that opens its
    // editor, with x to remove it; tax and delivery rows open theirs too.
    function updateTotals() {
        var subtotalCell = null;
        var adjusted = false;
        $all('.kk-cart .pos_totals_cell').forEach(function(cell) {
            var value = cell.querySelector('.pos_totals_value');
            var edit = cell.querySelector('.pos_totals_edit');
            var isItems = value && value.classList.contains('total_quantity');
            var isSubtotal = value && value.classList.contains('price_total');
            var zero = value && !(Math.abs(typeof __number_uf === 'function' ? __number_uf(value.textContent) : parseFloat(value.textContent)) > 0);
            if (isSubtotal) subtotalCell = cell;
            else if (!isItems && !zero && !cell.classList.contains('hide')) adjusted = true;
            cell.classList.toggle('kk-total-items', !!isItems);
            cell.classList.toggle('kk-total-zero', !isItems && !!zero && !!edit);
            cell.classList.toggle('kk-total-quiet', !isItems && !!zero && !edit && !isSubtotal);
            cell.classList.toggle('kk-total-set', !isItems && !zero && !!edit);

            // Discount chip: the rate when it is a percentage
            if (value && value.id === 'total_discount') {
                cell.classList.toggle('kk-total-discount', !zero);
                var label = cell.querySelector('.pos_totals_label .desktop-only');
                var rate = cell.querySelector('.kk-total-rate');
                if (label && !rate) {
                    rate = document.createElement('span');
                    rate.className = 'kk-total-rate';
                    label.insertBefore(rate, label.querySelector('.kk-total-sign'));
                }
                if (rate) {
                    var type = $('#discount_type').val();
                    var amount = typeof __read_number === 'function' ? __read_number($('#discount_amount')) : 0;
                    var rateText = !zero && type === 'percentage' && amount
                        ? ' ' + (typeof __number_f === 'function' ? __number_f(amount, false, false, Math.round(amount) === amount ? 0 : __currency_precision) : amount) + '%'
                        : '';
                    // Only write on change: the totals box is watched for changes
                    if (rate.textContent !== rateText) rate.textContent = rateText;
                }
            }

            // Discount, tax and delivery open their editor from the whole row or chip
            var opens = cell.classList.contains('kk-total-zero') || cell.classList.contains('kk-total-set');
            if (opens) {
                cell.setAttribute('tabindex', '0');
                cell.setAttribute('role', 'button');
            } else {
                cell.removeAttribute('tabindex');
                cell.removeAttribute('role');
            }
        });
        if (subtotalCell) subtotalCell.classList.toggle('kk-total-quiet', !adjusted);
    }

    var _summaryTimer = null;
    function updateSummarySoon() {
        clearTimeout(_summaryTimer);
        _summaryTimer = setTimeout(updateSummary, 60);
    }

    /* ---------- Category and brand chips ------------------------------------
       pos.js keeps the active filters in global_p_category_id / global_brand_id
       and loads tiles with get_product_suggestion_list(). */
    function reloadProducts() {
        if (typeof get_product_suggestion_list !== 'function') return;
        $('input#suggestion_page').val(1);
        var isEnabledStock = $('#is_enabled_stock').length ? $('#is_enabled_stock').val() : null;
        get_product_suggestion_list(global_p_category_id, global_brand_id, $('input#location_id').val(), null, isEnabledStock);
        if (typeof get_featured_products === 'function') get_featured_products();
    }

    function setActiveChip(strip, chip) {
        $all('.kk-chip[data-kk-cat], .kk-chip[data-kk-sub]', strip).forEach(function(c) {
            var active = c === chip;
            c.classList.toggle('is-active', active);
            c.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
    }

    // A chip's name without its product count
    function chipName(chip) {
        var copy = chip.cloneNode(true);
        $(copy).find('.kk-chip-count').remove();
        return copy.textContent.trim();
    }

    function setFilterLabel(text) {
        var label = document.querySelector('[data-kk-filter-label]');
        if (label) label.textContent = text;
    }

    function showSubcategories(parentChip) {
        var strip = document.getElementById('kk_subcat_strip');
        if (!strip) return;
        var source = parentChip && document.querySelector('#kk_subcat_source [data-kk-parent="' + parentChip.getAttribute('data-kk-cat') + '"]');
        if (!source) {
            strip.hidden = true;
            strip.innerHTML = '';
            return;
        }
        var html = '<button type="button" class="kk-chip kk-chip--sub is-active" aria-pressed="true" data-kk-sub="' +
            parentChip.getAttribute('data-kk-cat') + '">' + $('<span>').text(chipName(parentChip)).html() + '</button>';
        $all('[data-kk-sub]', source).forEach(function(s) {
            html += '<button type="button" class="kk-chip kk-chip--sub" aria-pressed="false" data-kk-sub="' + s.getAttribute('data-kk-sub') + '">' +
                $('<span>').text(s.textContent.trim()).html() + '</button>';
        });
        strip.innerHTML = html;
        strip.hidden = false;
    }

    /* ---------- Page height -------------------------------------------------
       The product grid and the cart fill the screen under the top bar. */
    function measureTopBar() {
        var header = document.querySelector('.pos-header');
        if (header) body.style.setProperty('--kk-top', header.offsetHeight + 'px');
    }

    /* ---------- Start -------------------------------------------------------- */
    measureTopBar();
    window.addEventListener('resize', function() {
        clearTimeout(window._kkTopTimer);
        window._kkTopTimer = setTimeout(measureTopBar, 100);
    });
    applySheetMode();
    if (SHEET_QUERY.addEventListener) {
        SHEET_QUERY.addEventListener('change', applySheetMode);
    } else if (SHEET_QUERY.addListener) {
        SHEET_QUERY.addListener(applySheetMode);
    }

    /* ---------- Search placeholder ------------------------------------------
       The full wording is cut off on phones; use the short one below 480px. */
    var searchInput = document.getElementById('search_product');
    var NARROW_QUERY = window.matchMedia('(max-width: 479.98px)');
    function applySearchPlaceholder() {
        if (!searchInput) return;
        var text = searchInput.getAttribute(NARROW_QUERY.matches ? 'data-placeholder-short' : 'data-placeholder-full');
        if (text) searchInput.setAttribute('placeholder', text);
    }
    applySearchPlaceholder();
    if (NARROW_QUERY.addEventListener) NARROW_QUERY.addEventListener('change', applySearchPlaceholder);
    else if (NARROW_QUERY.addListener) NARROW_QUERY.addListener(applySearchPlaceholder);

    $(document).ready(function() {
        setTimeout(collapseHiddenFormRows, 300);
        setTimeout(collapseHiddenFormRows, 800);
        if (form) {
            new MutationObserver(function() {
                clearTimeout(form._kkCollapse);
                form._kkCollapse = setTimeout(collapseHiddenFormRows, 80);
            }).observe(form.querySelector('.kk-cart-body') || form, { childList: true, subtree: true, attributes: true, attributeFilter: ['style', 'class'] });
        }

        // Keep the summary in step with pos.js
        var cartBody = document.querySelector('#pos_table tbody');
        if (cartBody) new MutationObserver(updateSummarySoon).observe(cartBody, { childList: true });
        var payable = document.getElementById('total_payable');
        if (payable) new MutationObserver(updateSummarySoon).observe(payable, { childList: true, characterData: true, subtree: true });
        var totalsBox = document.querySelector('.kk-cart .pos_totals_left');
        if (totalsBox) new MutationObserver(updateSummarySoon).observe(totalsBox, { childList: true, characterData: true, subtree: true });
        $(document).on('change', '#pos_table .pos_unit_price_inc_tax, #pos_table .sub_unit', updateSummarySoon);

        // Discount, tax and delivery (zero chip or set row) open their editor
        var totalsOpeners = '.kk-cart .pos_totals_cell.kk-total-zero, .kk-cart .pos_totals_cell.kk-total-set';
        $(document).on('click', totalsOpeners, function(e) {
            if ($(e.target).closest('.pos_totals_edit, [data-toggle="tooltip"], .fa-info-circle, [data-kk-remove-discount]').length) return;
            $(this).find('.pos_totals_edit').first().trigger('click');
        });
        $(document).on('keydown', totalsOpeners, function(e) {
            if (e.target !== this) return;
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); $(this).find('.pos_totals_edit').first().trigger('click'); }
        });
        // x on the discount chip: set the discount to 0 through its own dialog's Update,
        // so pos.js validates, rechecks reward points and recalculates as usual
        $(document).on('click', '[data-kk-remove-discount]', function(e) {
            e.preventDefault();
            e.stopPropagation();
            var modalAmount = $('#discount_amount_modal');
            var update = $('#posEditDiscountModalUpdate');
            if (!modalAmount.length || !update.length || typeof __write_number !== 'function') return;
            __write_number(modalAmount, 0);
            update.trigger('click');
        });

        /* ---------- Register menu in the top bar (desktop) ----------------
           Opens below its toggle; closes on a choice, Escape or a click outside.
           On phones the toggle is hidden and the buttons sit in the Menu list. */
        var regMenu = document.querySelector('[data-kk-reg-menu]');
        if (regMenu) {
            var regToggle = regMenu.querySelector('[data-kk-reg-toggle]');
            var setRegOpen = function(open) {
                regMenu.classList.toggle('is-open', open);
                regToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            };
            regToggle.addEventListener('click', function(e) {
                e.stopPropagation();
                setRegOpen(!regMenu.classList.contains('is-open'));
                if (regMenu.classList.contains('is-open')) {
                    var first = regMenu.querySelector('[data-kk-reg-list] button, [data-kk-reg-list] a');
                    if (first && e.detail === 0) first.focus();
                }
            });
            regMenu.querySelector('[data-kk-reg-list]').addEventListener('click', function() { setRegOpen(false); });
            document.addEventListener('click', function(e) {
                if (regMenu.classList.contains('is-open') && !regMenu.contains(e.target)) setRegOpen(false);
            });
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && regMenu.classList.contains('is-open')) {
                    setRegOpen(false);
                    regToggle.focus();
                }
            });
        }

        /* ---------- Category chips: fade the edge that has more ------------ */
        var chipStrip = document.querySelector('.kk-chip-strip');
        if (chipStrip) {
            var chipWrap = chipStrip.parentNode;
            var updateChipFade = function() {
                var max = chipStrip.scrollWidth - chipStrip.clientWidth;
                chipWrap.classList.toggle('kk-fade-start', chipStrip.scrollLeft > 2);
                chipWrap.classList.toggle('kk-fade-end', max - chipStrip.scrollLeft > 2);
            };
            chipStrip.addEventListener('scroll', updateChipFade, { passive: true });
            window.addEventListener('resize', updateChipFade);
            new MutationObserver(updateChipFade).observe(chipStrip, { childList: true, subtree: true });
            updateChipFade();
        }

        /* ---------- Search results ----------------------------------------
           pos.js owns the search (source, auto-add, select); only the look of
           the results is replaced here: a row per product with name, SKU,
           a stock pill and the price. Sellable products come first and the
           first one is highlighted, so Enter adds it. No results shows
           "No match" with Add product instead of an error popup. */
        var $search = $('#search_product');
        var searchAc = $search.length ? $search.data('ui-autocomplete') : null;
        if (searchAc) {
            var srLabels = {
                out: $search.attr('data-label-out') || '',
                none: $search.attr('data-label-none') || '',
                add: $search.attr('data-label-add') || ''
            };
            // Same rules pos.js uses to allow selling with no stock
            var canSellWithoutStock = function() {
                return $('input#is_overselling_allowed').length > 0 ||
                    ($('#sale_type').length && $('#sale_type').val() == 'sales_order') ||
                    ($('#status').length && ($('#status').val() == 'quotation' || $('#status').val() == 'draft'));
            };
            var isUnavailable = function(item) {
                return item.enable_stock == 1 && item.qty_available <= 0 && !canSellWithoutStock();
            };
            // Prices with the currency; stock as "74 Bgs", keeping decimals only when it has them
            var fmt = function(value, symbol) {
                var n = parseFloat(value) || 0;
                if (typeof __currency_trans_from_en !== 'function') return String(n);
                if (!symbol && Math.round(n) === n) return __currency_trans_from_en(n, false, false, 0);
                return __currency_trans_from_en(n, symbol, false, __currency_precision, !symbol);
            };

            // Runs before pos.js's own response handler
            $search.on('autocompleteresponse', function(e, ui) {
                var list = ui.content;
                if (list.length === 1 && list[0].auto_added) return;
                if (list.length === 0) {
                    // auto_added makes pos.js skip its error popup; value keeps the typed text
                    list.push({ auto_added: true, kk_empty: true, label: '', value: $search.val() });
                    searchAc.options.autoFocus = false;
                    if (!$('#__is_mobile').length) $search.select();
                    return;
                }
                list.forEach(function(item, i) { item._kkOrder = i; });
                list.sort(function(a, b) {
                    return (isUnavailable(a) - isUnavailable(b)) || (a._kkOrder - b._kkOrder);
                });
                searchAc.options.autoFocus = !isUnavailable(list[0]);
            });

            searchAc._renderMenu = function(ul, items) {
                var self = this;
                $(ul).addClass('kk-search-menu');
                $.each(items, function(i, item) { self._renderItemData(ul, item); });
            };

            searchAc._renderItem = function(ul, item) {
                if (item.kk_empty) {
                    var empty = $('<div class="kk-sr kk-sr--empty">')
                        .append($('<span class="kk-sr-none">').text(srLabels.none.replace(':term', item.value || '')));
                    var addBtn = $('button.pos_add_quick_product').first();
                    if (addBtn.length) {
                        $('<button type="button" class="kk-sr-add">').text(srLabels.add)
                            .on('mousedown', function(ev) { ev.preventDefault(); })
                            .on('click', function(ev) {
                                // Keep the click away from the menu, which would "select" this row
                                ev.preventDefault();
                                ev.stopPropagation();
                                searchAc.close();
                                addBtn.trigger('click');
                            })
                            .appendTo(empty);
                    }
                    return $('<li class="ui-state-disabled kk-sr-item">').append(empty).appendTo(ul);
                }
                if (item.auto_added) return $('<li style="display:none;">').appendTo(ul);

                var out = isUnavailable(item);
                var name = item.name + (item.type == 'variable' && item.variation ? ' - ' + item.variation : '');
                var price = item.variation_group_price ? item.variation_group_price : item.selling_price;
                var row = $('<div class="kk-sr">');
                $('<span class="kk-sr-main">')
                    .append($('<span class="kk-sr-name">').text(name))
                    .append($('<span class="kk-sr-sku">').text(item.sub_sku || ''))
                    .appendTo(row);
                if (item.enable_stock == 1) {
                    $('<span class="kk-sr-stock">')
                        .toggleClass('is-out', item.qty_available <= 0)
                        .text(item.qty_available <= 0 ? srLabels.out : fmt(item.qty_available, false) + (item.unit ? ' ' + item.unit : ''))
                        .appendTo(row);
                }
                $('<span class="kk-sr-price">').text(fmt(price, true)).appendTo(row);
                return $('<li class="kk-sr-item">').toggleClass('ui-state-disabled', out).append(row).appendTo(ul);
            };
        }

        // More options menu beside Pay
        function setMoreOpen(open) {
            var wrap = document.querySelector('[data-kk-more]');
            if (!wrap) return;
            var menu = wrap.querySelector('.kk-more-menu');
            var toggle = wrap.querySelector('[data-kk-more-toggle]');
            menu.hidden = !open;
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            wrap.classList.toggle('is-open', open);
            if (open) {
                var first = menu.querySelector('button:not(.hide):not([disabled])');
                if (first) setTimeout(function() { first.focus(); }, 20);
            }
        }
        $(document).on('click', '[data-kk-more-toggle]', function(e) {
            e.stopPropagation();
            setMoreOpen(this.getAttribute('aria-expanded') !== 'true');
        });
        $(document).on('click', function(e) {
            if (!$(e.target).closest('[data-kk-more-toggle]').length) setMoreOpen(false);
        });
        $(document).on('keydown', '.kk-more-menu', function(e) {
            var items = $all('.kk-more-menu button').filter(function(b) { return !b.classList.contains('hide') && !b.disabled; });
            var i = items.indexOf(document.activeElement);
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                var next = items[(i + (e.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length];
                if (next) next.focus();
            } else if (e.key === 'Escape') {
                e.stopPropagation();
                setMoreOpen(false);
                var t = document.querySelector('[data-kk-more-toggle]');
                if (t) t.focus();
            } else if (e.key === 'Tab') {
                setMoreOpen(false);
            }
        });
        var grid = document.getElementById('product_list_items');
        if (grid) new MutationObserver(updateSummarySoon).observe(grid, { childList: true });
        var featured = document.getElementById('featured_products_box');
        if (featured) new MutationObserver(updateSummarySoon).observe(featured, { childList: true });
        $(document).on('change', '#customer_id', updateSummarySoon);
        $(document).on('change keyup', '#pos_table .pos_quantity', updateSummarySoon);
        $(document).on('click', '#pos_table .quantity-up, #pos_table .quantity-down', updateSummarySoon);
        updateSummary();
        // Start-up is done: show the page (app.blade.php marked it kk-booting)
        requestAnimationFrame(function() { body.classList.remove('kk-booting'); });

        // Category chips
        $(document).on('click', '.kk-chip[data-kk-cat]', function() {
            var value = this.getAttribute('data-kk-cat');
            setActiveChip(this.parentNode, this);
            global_p_category_id = value === 'all' ? null : value;
            setFilterLabel(chipName(this));
            showSubcategories(this.hasAttribute('data-kk-has-sub') ? this : null);
            reloadProducts();
        });
        $(document).on('click', '.kk-chip[data-kk-sub]', function() {
            setActiveChip(this.parentNode, this);
            global_p_category_id = this.getAttribute('data-kk-sub');
            setFilterLabel(chipName(this));
            reloadProducts();
        });
        $(document).on('change', '#kk_brand_filter', function() {
            global_brand_id = this.value || null;
            this.closest('.kk-chip').classList.toggle('is-active', !!this.value);
            reloadProducts();
        });
        // pos.js shows or hides the featured box; mirror that on the chip
        $(document).on('click', '#show_featured_products', function() {
            var chip = this;
            setTimeout(function() {
                var box = document.getElementById('featured_products_box');
                var shown = box && box.style.display !== 'none';
                chip.classList.toggle('is-active', !!shown);
                chip.setAttribute('aria-pressed', shown ? 'true' : 'false');
            }, 450);
        });

        // Product cards are focusable; Enter or Space adds the product like a click.
        $(document).on('keydown', 'div.product_box', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                $(this).trigger('click');
            }
        });

        // Pop-ups inside the cart (the per-line price editor) open from the sheet;
        // the sheet is its own stacking layer, so lift it above the page backdrop meanwhile.
        $(document).on('show.bs.modal', '.modal', function() {
            if (cartPanel && cartPanel.contains(this)) body.classList.add('kk-sheet-modal');
        });
        $(document).on('hidden.bs.modal', '.modal', function() {
            if (cartPanel && !$(cartPanel).find('.modal.in').length) body.classList.remove('kk-sheet-modal');
        });

        // Top bar menu (below 1024px): close on a click outside it, on a pick, or Escape
        function closeTopMenu() {
            var header = document.querySelector('.pos-header.kk-menu-open');
            if (!header) return;
            header.classList.remove('kk-menu-open');
            var toggle = header.querySelector('.kk-topbar-menu');
            if (toggle) toggle.setAttribute('aria-expanded', 'false');
        }
        $(document).on('click', function(e) {
            if (!$(e.target).closest('.kk-topbar-menu').length &&
                (!$(e.target).closest('#pos_header_more_options').length || $(e.target).closest('#pos_header_more_options > a, #pos_header_more_options > button').not('[data-toggle="popover"]').length)) {
                closeTopMenu();
            }
        });
        $(document).on('keydown', function(e) { if (e.key === 'Escape') closeTopMenu(); });

        // Cart sheet
        $(document).on('click', '[data-kk-cart-open]', function() { openCart(); });
        $(document).on('click', '[data-kk-cart-close]', function() { setCartOpen(false); });
        $(document).on('keydown', function(e) {
            if (e.key === 'Escape' && body.classList.contains('kk-cart-open') && !$('.modal.in').length) {
                setCartOpen(false);
            }
        });
        // Pay bar: opens the payment dialog straight away
        $(document).on('click', '[data-kk-bar-pay]', function() {
            if (typeof window.kkOpenPayment === 'function') window.kkOpenPayment();
        });
    });
})();
</script>
@include('sale_pos.partials.kk_pay_script')
