@php
    $pos_form_id = $form_id ?? 'add_pos_sell_form';
@endphp
<script>
(function() {
    var POS_FORM_ID = @json($pos_form_id);

    function collapseHiddenFormRows() {
        var form = document.getElementById(POS_FORM_ID);
        if (!form) return;
        var rows = form.querySelectorAll('.box-body > .row');
        rows.forEach(function(row) {
            if (row.querySelector('.pos_product_div')) return;
            var cols = row.querySelectorAll('[class*="col-"]');
            if (cols.length === 0) return;
            var allHidden = true;
            cols.forEach(function(col) {
                if (col.parentElement !== row) return;
                if (colHasVisibleContent(col)) {
                    allHidden = false;
                    col.style.display = '';
                    col.style.padding = '';
                    col.style.margin = '';
                } else {
                    col.style.display = 'none';
                }
            });
            row.style.display = allHidden ? 'none' : '';
        });
    }

    function colHasVisibleContent(el) {
        if (el.classList.contains('hide') || el.style.display === 'none') return false;
        var children = el.children;
        for (var i = 0; i < children.length; i++) {
            var child = children[i];
            if (child.tagName === 'INPUT' && child.type === 'hidden') continue;
            if (child.classList.contains('hide') || child.style.display === 'none') continue;
            return true;
        }
        if (el.innerText && el.innerText.trim().length > 0) return true;
        return false;
    }

    /*
     * Phones and tablets (below 1024px): the product grid fills the screen, the
     * search moves above it, and the cart opens as a sheet from a bottom bar.
     * Elements are only moved and restyled, never renamed, so pos.js keeps working.
     * Turned on only when the product grid is on the page.
     */
    var SHEET_QUERY = window.matchMedia('(max-width: 1023.98px)');
    var body = document.body;
    var cartPanel = document.getElementById('kk_cart_panel');
    var cartBar = document.getElementById('kk_cart_bar');
    var searchSlot = document.getElementById('kk_search_slot');
    var searchCol = document.querySelector('#' + POS_FORM_ID + ' .kk-search-col');
    var searchHome = null;
    var lastRowCount = 0;

    function isSheetMode() {
        return body.classList.contains('kk-sheet');
    }

    function applySheetMode() {
        var on = SHEET_QUERY.matches && !!document.getElementById('pos_sidebar_wrap') && !!cartPanel && !!cartBar;
        body.classList.toggle('kk-sheet', on);

        if (searchCol && searchSlot) {
            if (!searchHome) {
                searchHome = document.createComment('kk-search-home');
                searchCol.parentNode.insertBefore(searchHome, searchCol);
            }
            if (on && searchCol.parentNode !== searchSlot) {
                searchSlot.appendChild(searchCol);
            } else if (!on && searchCol.parentNode === searchSlot) {
                searchHome.parentNode.insertBefore(searchCol, searchHome.nextSibling);
            }
        }
        if (!on) setCartOpen(false, false);
        syncCartInert();
    }

    function setCartOpen(open, moveFocus) {
        if (!cartBar) return;
        var wasOpen = body.classList.contains('kk-cart-open');
        open = open && isSheetMode();
        body.classList.toggle('kk-cart-open', open);
        cartBar.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (cartPanel) {
            if (open) {
                cartPanel.setAttribute('role', 'dialog');
                cartPanel.setAttribute('aria-modal', 'true');
                cartPanel.setAttribute('aria-labelledby', 'kk_cart_sheet_title');
            } else {
                cartPanel.removeAttribute('role');
                cartPanel.removeAttribute('aria-modal');
                cartPanel.removeAttribute('aria-labelledby');
            }
        }
        document.querySelectorAll('.kk-sheet-backdrop').forEach(function(b) { b.hidden = !open; });
        syncCartInert();
        if (moveFocus !== false) {
            if (open && !wasOpen) {
                var closeBtn = cartPanel && cartPanel.querySelector('.kk-sheet-close');
                if (closeBtn) closeBtn.focus();
            } else if (!open && wasOpen && cartPanel && cartPanel.contains(document.activeElement)) {
                cartBar.focus();
            }
        }
        adjustPosHeightsDebounced();
    }

    // A closed sheet is off screen: keep keyboard focus out of it, except while
    // one of its pop-ups (payment, suspend note) is open.
    function syncCartInert() {
        if (!cartPanel) return;
        cartPanel.inert = isSheetMode()
            && !body.classList.contains('kk-cart-open')
            && !body.classList.contains('kk-sheet-modal');
    }

    function updateCartBar() {
        if (!cartBar) return;
        var rows = document.querySelectorAll('#pos_table tbody tr.product_row').length;
        var totalEl = document.getElementById('total_payable');
        var total = totalEl ? totalEl.textContent.trim() : '';
        var label = rows === 0
            ? cartBar.getAttribute('data-label-empty')
            : cartBar.getAttribute(rows === 1 ? 'data-label-one' : 'data-label-many').replace(':count', rows);

        cartBar.querySelector('[data-kk-cart-label]').textContent = label;
        cartBar.querySelector('[data-kk-cart-total]').textContent = rows === 0 ? '' : total;
        cartBar.querySelector('[data-kk-cart-badge]').textContent = rows;
        cartBar.classList.toggle('is-empty', rows === 0);
        document.querySelectorAll('[data-kk-cart-count]').forEach(function(el) {
            el.textContent = rows === 0 ? '' : '· ' + label;
        });

        if (rows > lastRowCount) {
            cartBar.classList.remove('is-bumped');
            void cartBar.offsetWidth;
            cartBar.classList.add('is-bumped');
        }
        if (rows === 0 && lastRowCount > 0) setCartOpen(false);
        lastRowCount = rows;
    }

    var _adjustPosTimer = null;
    function adjustPosHeights() {
        var actionBar = document.querySelector('.pos-form-actions');
        if (!actionBar) return;
        var gap = 10;
        var sheet = isSheetMode();
        var isMobileView = sheet || window.innerWidth <= 767;
        // In sheet mode the action bar lives in the cart sheet; the grid stops at the cart bar.
        var bottomRef = sheet && cartBar ? cartBar : actionBar;
        if (sheet && body.classList.contains('kk-cart-open')) {
            body.style.setProperty('--kk-actions-h', actionBar.offsetHeight + 'px');
        }
        var actionTop = bottomRef.getBoundingClientRect().top;

        var cartTable = document.querySelector('.pos_product_div');
        if (cartTable) {
            if (isMobileView) {
                cartTable.style.height = '';
                cartTable.style.maxHeight = '';
                cartTable.style.overflowY = '';
                cartTable.style.overflowX = '';
            } else {
                var cartTop = cartTable.getBoundingClientRect().top;
                var totals = document.querySelector('.pos_form_totals');
                var totalsH = totals ? totals.offsetHeight : 0;
                var h = actionTop - cartTop - totalsH - gap;
                cartTable.style.height = Math.max(h, 100) + 'px';
                cartTable.style.maxHeight = '';
                cartTable.style.overflowY = 'auto';
                cartTable.style.overflowX = 'hidden';
            }
        }

        var productGrid = document.getElementById('product_list_body');
        if (productGrid) {
            var gridTop = productGrid.getBoundingClientRect().top;
            var h = actionTop - gridTop - gap;
            productGrid.style.maxHeight = Math.max(h, 100) + 'px';
            if (sheet) body.style.setProperty('--kk-grid-h', Math.max(h, 100) + 'px');
            productGrid.style.overflowY = 'auto';
            productGrid.style.overflowX = 'hidden';
        }
    }

    function adjustPosHeightsDebounced() {
        clearTimeout(_adjustPosTimer);
        _adjustPosTimer = setTimeout(function() {
            collapseHiddenFormRows();
            adjustPosHeights();
        }, 80);
    }

    // Run before first paint so phones never flash the desktop layout.
    applySheetMode();
    if (SHEET_QUERY.addEventListener) {
        SHEET_QUERY.addEventListener('change', applySheetMode);
    } else if (SHEET_QUERY.addListener) {
        SHEET_QUERY.addListener(applySheetMode);
    }

    $(document).ready(function() {
        setTimeout(function() { collapseHiddenFormRows(); adjustPosHeights(); }, 300);
        setTimeout(function() { collapseHiddenFormRows(); adjustPosHeights(); }, 800);
        $(window).on('resize', adjustPosHeightsDebounced);

        var formArea = document.getElementById(POS_FORM_ID);
        if (formArea) {
            var formObserver = new MutationObserver(adjustPosHeightsDebounced);
            formObserver.observe(formArea, { childList: true, subtree: true, attributes: true, attributeFilter: ['style', 'class'] });
        }

        var cartBody = document.querySelector('#pos_table tbody');
        if (cartBody) {
            var cartObserver = new MutationObserver(adjustPosHeightsDebounced);
            cartObserver.observe(cartBody, { childList: true });
        }

        var totalsEl = document.querySelector('.pos_form_totals');
        if (totalsEl) {
            var totalsObserver = new ResizeObserver(adjustPosHeightsDebounced);
            totalsObserver.observe(totalsEl);
        }

        // Cart sheet (phones and tablets)
        if (cartBar) {
            cartBar.addEventListener('click', function() { setCartOpen(!body.classList.contains('kk-cart-open')); });
            $(document).on('click', '[data-kk-cart-close]', function() { setCartOpen(false); });
            $(document).on('keydown', function(e) {
                if (e.key === 'Escape' && body.classList.contains('kk-cart-open') && !$('.modal.in').length) {
                    setCartOpen(false);
                }
            });

            // Pop-ups inside the cart (payment, suspend note...) must sit above the
            // page backdrop, so the sheet is lifted while one of them is open.
            $(document).on('show.bs.modal', '.kk-cart-panel .modal', function() {
                body.classList.add('kk-sheet-modal');
                syncCartInert();
            });
            $(document).on('hidden.bs.modal', '.kk-cart-panel .modal', function() {
                if (!$('.kk-cart-panel .modal.in').length) body.classList.remove('kk-sheet-modal');
                syncCartInert();
            });

            if (cartBody) {
                new MutationObserver(updateCartBar).observe(cartBody, { childList: true });
            }
            var payable = document.getElementById('total_payable');
            if (payable) {
                new MutationObserver(updateCartBar).observe(payable, { childList: true, characterData: true, subtree: true });
            }
            updateCartBar();
        }

        // Product tiles are focusable; Enter or Space adds the product like a click.
        $(document).on('keydown', 'div.product_box', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                $(this).trigger('click');
            }
        });
    });
})();
</script>
