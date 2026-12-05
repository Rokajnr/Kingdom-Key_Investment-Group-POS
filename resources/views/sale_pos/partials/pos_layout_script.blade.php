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
    var SHEET_QUERY = window.matchMedia('(max-width: 1023.98px)');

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

    /* ---------- Current sale summary ---------------------------------------- */
    var lastRowCount = null;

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

        // Big pay button: "Pay K 43,000" / "Cash · K 43,000"
        $all('[data-kk-pay-label]').forEach(function(el) {
            el.textContent = count === 0 ? el.getAttribute('data-label-empty') : el.getAttribute('data-label') + ' ' + total;
            var btn = el.closest('button');
            if (btn) btn.classList.toggle('is-empty', count === 0);
        });

        // Pay bar on phones and tablets
        if (payBar) {
            payBar.querySelector('[data-kk-bar-label]').textContent = count === 0
                ? payBar.getAttribute('data-label-empty')
                : itemsLabel() + ' · ' + payBar.getAttribute('data-label-review');
            payBar.querySelector('[data-kk-bar-total]').textContent = total;
            payBar.classList.toggle('is-empty', count === 0);
            payBar.querySelector('[data-kk-bar-pay]').disabled = count === 0;
        }

        // In-cart quantity on the product cards
        var inCart = {};
        rows.forEach(function(row) {
            var idEl = row.querySelector('.row_variation_id');
            var qtyEl = row.querySelector('.pos_quantity');
            if (!idEl) return;
            inCart[idEl.value] = (inCart[idEl.value] || 0) + (qtyEl ? readQty(qtyEl) : 1);
        });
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

        if (lastRowCount !== null && count > lastRowCount && payBar) {
            payBar.classList.remove('is-bumped');
            void payBar.offsetWidth;
            payBar.classList.add('is-bumped');
        }
        if (lastRowCount > 0 && count === 0) setCartOpen(false);
        lastRowCount = count;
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
        var grid = document.getElementById('product_list_items');
        if (grid) new MutationObserver(updateSummarySoon).observe(grid, { childList: true });
        var featured = document.getElementById('featured_products_box');
        if (featured) new MutationObserver(updateSummarySoon).observe(featured, { childList: true });
        $(document).on('change', '#customer_id', updateSummarySoon);
        $(document).on('change keyup', '#pos_table .pos_quantity', updateSummarySoon);
        $(document).on('click', '#pos_table .quantity-up, #pos_table .quantity-down', updateSummarySoon);
        updateSummary();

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
        // Pay bar: the payment dialog opens straight away; express cash finishes
        // the sale at once, so for that the sheet opens first for a last look.
        $(document).on('click', '[data-kk-bar-pay]', function() {
            var primary = cartPanel && cartPanel.querySelector('[data-kk-primary-pay]');
            if (primary && primary.classList.contains('pos-finalize')) {
                $(primary).trigger('click');
            } else {
                setCartOpen(true);
            }
        });
    });
})();
</script>
