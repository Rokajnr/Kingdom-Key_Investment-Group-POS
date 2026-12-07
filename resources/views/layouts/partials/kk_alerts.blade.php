{{--
    Pop-up alerts on any page (back office and till) while the app or a tab is open, even
    in the background: every 20 seconds new discount alerts are fetched
    (DiscountApprovalController@alerts) and each one is shown once per browser:
    - as a system notification through the service worker (sw.js opens its link on click),
      when this device allowed notifications ("Turn on pop-up alerts" in the bell list);
    - otherwise, while the page is in view, as a toast with a sound.
    On the till the cashier's answers already toast from sale_pos.partials.kk_approval.
--}}
@auth
<script type="text/javascript">
    (function() {
        if (!window.jQuery) return;
        var URL = @json(action([\App\Http\Controllers\DiscountApprovalController::class, 'alerts']));
        var SEEN = 'kkAlertsSeen';
        var T = {
            testTitle: @json(__('lang_v1.kk_alerts_test_title')),
            testBody: @json(__('lang_v1.kk_alerts_test_body')),
            afterSale: @json(__('lang_v1.kk_alerts_after_sale')),
            openNow: @json(__('lang_v1.kk_alerts_open_now'))
        };
        var ICON = @json(asset('icon-192x192.png'));
        var supported = 'Notification' in window && 'serviceWorker' in navigator;
        var onTill = document.body.classList.contains('kk-pos') || !!document.getElementById('add_pos_sell_form') || !!document.getElementById('edit_pos_sell_form');

        function esc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }
        function seen() {
            try { return JSON.parse(localStorage.getItem(SEEN) || '[]') || []; } catch (e) { return []; }
        }
        function markSeen(id) {
            var s = seen();
            s.push(id);
            try { localStorage.setItem(SEEN, JSON.stringify(s.slice(-60))); } catch (e) {}
        }
        function allowed() { return supported && Notification.permission === 'granted'; }

        function systemAlert(title, body, url, tag) {
            var opts = { body: body, tag: tag, icon: ICON, badge: ICON, data: { url: url } };
            return navigator.serviceWorker.getRegistration().then(function(reg) {
                if (reg) return reg.showNotification(title, opts);
                var n = new Notification(title, opts);
                n.onclick = function() { window.focus(); openLink(url); };
            });
        }

        function show(item) {
            if (allowed()) {
                systemAlert(item.title, item.body, item.link, 'kk-alert-' + item.id).catch(function() {});
                return;
            }
            if (document.hidden || typeof toastr === 'undefined') return;
            if (onTill && item.state !== 'requested') return;
            toastr.info(esc(item.body).replace(/\n/g, '<br>'), esc(item.title), {
                timeOut: 12000,
                extendedTimeOut: 4000,
                closeButton: true,
                onclick: function() { if (item.link) window.location.href = item.link; }
            });
            var audio = document.getElementById(item.state === 'declined' ? 'error-audio' : (item.state === 'approved' ? 'success-audio' : 'warning-audio'));
            if (audio && audio.play) { try { audio.play().catch(function() {}); } catch (e) {} }
        }

        function poll() {
            $.ajax({ url: URL, cache: false, dataType: 'json', global: false }).done(function(r) {
                var s = seen();
                (r && r.items || []).forEach(function(item) {
                    if (s.indexOf(item.id) !== -1) return;
                    markSeen(item.id);
                    show(item);
                });
                if (r && r.unread > 0) $('span.notifications_count').text(r.unread);
            });
        }

        /* ---------- Turning pop-up alerts on (bell list, till requests) ------------ */
        function renderState() {
            var state = !supported ? 'unsupported' : Notification.permission; // default | granted | denied
            $('[data-kk-alerts-state]').each(function() {
                this.hidden = this.getAttribute('data-kk-alerts-state') !== state;
            });
        }
        function enable(e) {
            e.preventDefault();
            if (!supported) return;
            Notification.requestPermission().then(function(p) {
                renderState();
                if (p === 'granted') systemAlert(T.testTitle, T.testBody, window.location.href, 'kk-alert-test').catch(function() {});
            });
        }

        // A click on a pop-up while the app is open (sw.js): open its page here, unless a sale
        // is in progress on this till, then offer the link instead
        function openLink(url) {
            if (!url) return;
            if (document.querySelector('#pos_table tbody tr.product_row')) {
                if (typeof toastr !== 'undefined') {
                    toastr.info('<a href="' + esc(url) + '">' + esc(T.openNow) + '</a>', esc(T.afterSale), { timeOut: 15000, closeButton: true });
                }
                return;
            }
            window.location.href = url;
        }
        if (supported) {
            navigator.serviceWorker.addEventListener('message', function(e) {
                if (e.data && e.data.type === 'kk-alert-open') openLink(e.data.url);
            });
        }

        $(function() {
            // Bound on the elements: Bootstrap closes the bell list on clicks that reach the page
            $('[data-kk-alerts-enable]').on('click', enable);
            $('.kk-notif-menu').on('click', function(e) {
                if (!$(e.target).closest('a').length) e.stopPropagation();
            });
            renderState();
            setTimeout(poll, 2500);
            setInterval(poll, 20000);
            document.addEventListener('visibilitychange', function() { if (!document.hidden) { renderState(); poll(); } });
        });
    })();
</script>
@endauth
