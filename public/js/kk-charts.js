/*
 * KKCharts: shared ApexCharts setup for the back office, the dashboard sales chart and the
 * ranked bars of the Expense and Trending reports (report/partials/kk-rank-chart.blade.php).
 * Needs: jQuery, moment, ApexCharts (public/js/vendor/apexcharts), and from common.js / functions.js
 * the currency globals and __currency_trans_from_en. Page markup: home/partials/kk-sales-chart.blade.php.
 * No colour, name or currency is fixed here: colours come from CSS variables, money from the business settings.
 */
(function (window, $) {
    'use strict';

    var PALETTE = {
        light: ['#f47230', '#6a4ce2', '#00b894', '#f2a600', '#ee7fac', '#ec4647'],
        dark: ['#e76624', '#9887ef', '#00a888', '#d28e05', '#ee7fac', '#ec4647']
    };
    var GREY = '#8a8f98';
    var MAX_SERIES = 4;

    /* ---------- reading the theme ---------- */

    function cssVar(name, fallback) {
        var el = document.body || document.documentElement;
        var v = window.getComputedStyle(el).getPropertyValue(name);
        v = v ? String(v).trim() : '';
        return v || fallback;
    }

    // Turns any CSS colour string into {r,g,b} by letting the browser resolve it.
    function parseColor(str) {
        var probe = document.createElement('span');
        probe.style.color = '#000';
        probe.style.color = str;
        probe.style.display = 'none';
        document.body.appendChild(probe);
        var rgb = window.getComputedStyle(probe).color;
        document.body.removeChild(probe);
        var m = /rgba?\(\s*(\d+)[ ,]+(\d+)[ ,]+(\d+)/.exec(rgb);
        return m ? { r: +m[1], g: +m[2], b: +m[3] } : { r: 0, g: 0, b: 0 };
    }

    function toHsl(c) {
        var r = c.r / 255, g = c.g / 255, b = c.b / 255;
        var max = Math.max(r, g, b), min = Math.min(r, g, b), d = max - min;
        var l = (max + min) / 2, h = 0, s = 0;
        if (d) {
            s = d / (1 - Math.abs(2 * l - 1));
            if (max === r) { h = ((g - b) / d) % 6; }
            else if (max === g) { h = (b - r) / d + 2; }
            else { h = (r - g) / d + 4; }
            h *= 60;
            if (h < 0) { h += 360; }
        }
        return { h: h, s: s, l: l };
    }

    function hueGap(a, b) {
        var d = Math.abs(a - b) % 360;
        return d > 180 ? 360 - d : d;
    }

    function isDark() {
        return document.documentElement.getAttribute('data-mode') === 'dark' ||
            document.body.getAttribute('data-mode') === 'dark';
    }

    // Series 1 colour: the theme colour; its brighter step when the theme is very dark or grey.
    function brand() {
        var main = cssVar('--brand', '#085d3a');
        var hsl = toHsl(parseColor(main));
        if (hsl.l < 0.3 || hsl.s < 0.15) {
            var bright = cssVar('--brand-bright', '');
            if (bright) { return bright; }
        }
        return main;
    }

    // Palette slots after the brand, skipping any slot whose hue sits next to the brand's.
    function slots(brandColor) {
        var list = isDark() ? PALETTE.dark : PALETTE.light;
        var b = toHsl(parseColor(brandColor));
        if (b.s < 0.25) { return list.slice(); }
        var kept = list.filter(function (hex) {
            return hueGap(toHsl(parseColor(hex)).h, b.h) >= 25;
        });
        return kept.length ? kept : list.slice();
    }

    // Colour of the n-th location (0 = brand). Follows position, not rank, so filters do not repaint.
    function colorAt(index, brandColor, slotList) {
        return index === 0 ? brandColor : slotList[(index - 1) % slotList.length];
    }

    /* ---------- numbers and dates ---------- */

    function money(v) {
        v = Number(v) || 0;
        if (typeof window.__currency_trans_from_en === 'function') {
            return window.__currency_trans_from_en(v, true);
        }
        return v.toFixed(2);
    }

    function compact(v, text) {
        v = Number(v) || 0;
        text = text || {};
        var dec = (typeof window.__currency_decimal_separator === 'string' && window.__currency_decimal_separator) || '.';
        var abs = Math.abs(v), sign = v < 0 ? '-' : '';
        function one(n) { return String(Math.round(n * 10) / 10).replace('.', dec); }
        if (abs >= 1e6) { return sign + one(abs / 1e6) + (text.m || 'm'); }
        if (abs >= 1e3) { return sign + one(abs / 1e3) + (text.k || 'k'); }
        return sign + String(Math.round(abs));
    }

    function dateFormat() {
        return typeof window.moment_date_format === 'string' && window.moment_date_format
            ? window.moment_date_format : 'YYYY-MM-DD';
    }

    function fmtDate(value) {
        if (!value || typeof window.moment !== 'function') { return value || ''; }
        var m = window.moment(value, 'YYYY-MM-DD');
        return m.isValid() ? m.format(dateFormat()) : value;
    }

    function esc(s) {
        return String(s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function reducedMotion() {
        return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    }

    function isPhone() {
        return window.innerWidth < 768;
    }

    /* ---------- shared ApexCharts defaults ---------- */

    function defaults(opts) {
        opts = opts || {};
        var ink3 = cssVar('--ink-3', '#5c6a62');
        return {
            chart: {
                fontFamily: window.getComputedStyle(document.body).fontFamily,
                foreColor: ink3,
                background: 'transparent',
                height: isPhone() ? 260 : (opts.height || 320),
                toolbar: { show: false },
                zoom: { enabled: false },
                parentHeightOffset: 0,
                animations: { enabled: !reducedMotion(), speed: 200 }
            },
            dataLabels: { enabled: false },
            grid: {
                borderColor: cssVar('--line-soft', '#e9ede8'),
                strokeDashArray: 0,
                xaxis: { lines: { show: false } },
                yaxis: { lines: { show: true } },
                padding: { left: 4, right: 8 }
            },
            legend: {
                position: 'bottom',
                horizontalAlign: 'left',
                fontSize: '13px',
                labels: { colors: cssVar('--ink-2', '#45524b') },
                markers: { size: 6, shape: 'square' },
                itemMargin: { horizontal: 10, vertical: 4 }
            },
            states: { active: { filter: { type: 'none' } } }
        };
    }

    /* ---------- sales chart: data shaping ---------- */

    function sumOf(arr) {
        return arr.reduce(function (a, b) { return a + b; }, 0);
    }

    // Rows to draw: locations by total (largest first), more than MAX_SERIES folded into "Other".
    function shape(data, viewKey, text) {
        var src = data[viewKey] || { series: [], dates: [], labels: [] };
        var all = src.series || [];
        var hasTotal = all.length > 1;
        var locs = (hasTotal ? all.slice(0, -1) : all).map(function (s, i) {
            return { name: s.name, values: s.values, index: i };
        });
        var n = (src.labels || []).length || (locs[0] ? locs[0].values.length : 0);
        var total = hasTotal ? all[all.length - 1].values.slice() : (locs[0] ? locs[0].values.slice() : []);
        var empty = locs.every(function (l) { return sumOf(l.values) === 0; });

        var b = brand(), sl = slots(b);
        var rows = locs.slice().sort(function (a, c) { return sumOf(c.values) - sumOf(a.values); });
        rows.forEach(function (r) { r.color = colorAt(r.index, b, sl); });

        if (rows.length > MAX_SERIES) {
            var rest = rows.slice(MAX_SERIES), other = [];
            for (var i = 0; i < n; i++) {
                other.push(rest.reduce(function (a, r) { return a + (r.values[i] || 0); }, 0));
            }
            rows = rows.slice(0, MAX_SERIES);
            rows.push({ name: text.other, values: other, color: GREY, index: -1 });
        }

        var dates = src.dates || [], cats = [], tips = [];
        var sameYear = true;
        if (viewKey === 'months') {
            var y0 = null;
            dates.forEach(function (d) {
                var y = String(d).slice(-4);
                if (y0 === null) { y0 = y; } else if (y !== y0) { sameYear = false; }
            });
        }
        for (var k = 0; k < n; k++) {
            var raw = dates[k], label = (src.labels || [])[k] || '';
            var mo = (raw && typeof window.moment === 'function')
                ? window.moment(raw, viewKey === 'days' ? 'YYYY-MM-DD' : 'MM-YYYY') : null;
            if (mo && mo.isValid()) {
                cats.push(mo.format(viewKey === 'days' ? 'D MMM' : (sameYear ? 'MMM' : 'MMM YY')));
                tips.push(viewKey === 'days' ? mo.format(dateFormat()) : mo.format('MMMM YYYY'));
            } else {
                cats.push(label);
                tips.push(label);
            }
        }

        var nonNegative = rows.every(function (r) {
            return r.values.every(function (v) { return v >= 0; });
        });

        return { rows: rows, total: total, n: n, cats: cats, tips: tips, empty: empty, nonNegative: nonNegative };
    }

    /* ---------- sales chart: pieces ---------- */

    function tooltipHtml(vm, text) {
        return function (ctx) {
            var i = ctx.dataPointIndex, multi = vm.rows.length > 1, html = '<div class="kk-ch-tip">';
            html += '<div class="kk-ch-tip-head">' + esc(vm.tips[i] || '') + '</div>';
            vm.rows.slice().reverse().forEach(function (r) {
                var v = r.values[i] || 0;
                if (multi && v === 0) { return; }
                html += '<div class="kk-ch-tip-row"><span class="kk-ch-tip-swatch" style="background:' + esc(r.color) + '"></span>' +
                    '<span class="kk-ch-tip-name">' + esc(r.name) + '</span>' +
                    '<span class="kk-ch-tip-val">' + esc(money(v)) + '</span></div>';
            });
            if (multi) {
                html += '<div class="kk-ch-tip-row kk-ch-tip-total"><span class="kk-ch-tip-name">' + esc(text.total) +
                    '</span><span class="kk-ch-tip-val">' + esc(money(vm.total[i] || 0)) + '</span></div>';
            }
            return html + '</div>';
        };
    }

    function tableHtml(vm, viewKey, text) {
        var multi = vm.rows.length > 1;
        var html = '<table class="kk-ch-table"><thead><tr><th scope="col">' +
            esc(viewKey === 'days' ? text.date : text.month) + '</th>';
        vm.rows.forEach(function (r) { html += '<th scope="col">' + esc(r.name) + '</th>'; });
        if (multi) { html += '<th scope="col">' + esc(text.total) + '</th>'; }
        html += '</tr></thead><tbody>';
        for (var i = 0; i < vm.n; i++) {
            html += '<tr><td>' + esc(vm.tips[i] || '') + '</td>';
            vm.rows.forEach(function (r) { html += '<td>' + esc(money(r.values[i] || 0)) + '</td>'; });
            if (multi) { html += '<td>' + esc(money(vm.total[i] || 0)) + '</td>'; }
            html += '</tr>';
        }
        return html + '</tbody></table>';
    }

    function options(vm, viewKey, text) {
        var multi = vm.rows.length > 1;
        var area = !multi && viewKey === 'days';
        var surface = cssVar('--surface', '#ffffff');
        var o = defaults();

        o.chart.type = area ? 'area' : 'bar';
        o.chart.stacked = multi;
        o.series = vm.rows.map(function (r) { return { name: r.name, data: r.values }; });
        o.colors = vm.rows.map(function (r) { return r.color; });

        if (area) {
            o.stroke = { show: true, width: 2.5, curve: 'smooth' };
            o.fill = { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.22, opacityTo: 0.02, stops: [0, 95] } };
            o.markers = { size: 0, hover: { size: 5 } };
        } else {
            o.stroke = { show: true, width: 2, colors: [surface] };
            o.fill = { opacity: 1 };
            o.plotOptions = { bar: { columnWidth: viewKey === 'days' ? '85%' : '60%', borderRadius: 0 } };
        }

        o.xaxis = {
            categories: vm.cats,
            tickAmount: viewKey === 'days' ? 6 : undefined,
            tooltip: { enabled: false },
            axisBorder: { show: false },
            axisTicks: { show: false },
            labels: { rotate: 0, trim: false, hideOverlappingLabels: true, style: { fontSize: '12px' } }
        };
        o.yaxis = {
            min: vm.nonNegative ? 0 : undefined,
            forceNiceScale: true,
            labels: { formatter: function (v) { return compact(v, text); }, style: { fontSize: '12px' } }
        };
        o.legend.show = multi;
        o.tooltip = { shared: true, intersect: false, custom: tooltipHtml(vm, text), fixed: { enabled: false } };
        o.responsive = [{
            breakpoint: 767,
            options: {
                chart: { height: 260 },
                xaxis: { tickAmount: viewKey === 'days' ? 4 : undefined },
                plotOptions: { bar: { columnWidth: viewKey === 'days' ? '92%' : '70%' } },
                tooltip: { fixed: { enabled: true, position: 'topLeft', offsetX: 0, offsetY: 0 } }
            }
        }];
        return o;
    }

    function subtitle(data, viewKey, text) {
        var from, to;
        if (viewKey === 'days') {
            var d = (data.days && data.days.dates) || [];
            from = fmtDate(d[0]); to = fmtDate(d[d.length - 1]);
        } else {
            from = fmtDate(data.fy && data.fy.start); to = fmtDate(data.fy && data.fy.end);
        }
        var s = (viewKey === 'days' ? text.sub_days : text.sub_months).replace(':from', from).replace(':to', to);
        var code = $('#__code').val();
        return code ? s + ' · ' + code : s;
    }

    /* ---------- sales chart: one card ---------- */

    function SalesChart($root) {
        var raw = $root.find('script[data-kk-chart-data]').first().text();
        var data;
        try { data = JSON.parse(raw); } catch (e) { return; }
        var text = data.text || {};
        var $plot = $root.find('[data-kk-plot]');
        var $empty = $root.find('[data-kk-empty]');
        var $sub = $root.find('[data-kk-sub]');
        var $details = $root.find('[data-kk-details]');
        var $table = $root.find('[data-kk-table]');
        var chart = null, viewKey = 'days';

        function destroy() {
            if (chart) { try { chart.destroy(); } catch (e) { /* already gone */ } chart = null; }
        }

        function render() {
            destroy();
            var vm = shape(data, viewKey, text);
            $sub.text(subtitle(data, viewKey, text));

            if (vm.empty || !vm.n) {
                $plot.attr('hidden', true).empty();
                $details.attr('hidden', true);
                $empty.html('<div class="kk-c-empty kk-c-empty--compact"><p class="kk-c-empty-title">' +
                    esc(viewKey === 'days' ? text.empty_days : text.empty_months) + '</p><p class="kk-c-empty-text">' +
                    esc(text.empty_text) + '</p></div>').removeAttr('hidden');
                return;
            }

            $empty.attr('hidden', true).empty();
            $details.removeAttr('hidden');
            $table.html(tableHtml(vm, viewKey, text));
            $plot.removeAttr('hidden').empty();

            if (typeof window.ApexCharts !== 'function') {
                // Library missing: the table carries the figures.
                $plot.attr('hidden', true);
                $details.attr('open', 'open');
                return;
            }
            $plot.attr({ role: 'img', 'aria-label': text.aria || '' });
            chart = new window.ApexCharts($plot[0], options(vm, viewKey, text));
            chart.render();
        }

        $root.on('click', '[data-kk-view]', function () {
            var next = $(this).attr('data-kk-view');
            if (next === viewKey) { return; }
            viewKey = next;
            $root.find('[data-kk-view]').each(function () {
                var on = $(this).attr('data-kk-view') === viewKey;
                $(this).toggleClass('is-on', on).attr('aria-pressed', on ? 'true' : 'false');
            });
            render();
        });

        render();
    }

    /* ---------- ranked horizontal bars (Expense report, Trending products) ----------
       Markup: report/partials/kk-rank-chart.blade.php. One series, largest first, brand colour;
       "Other" grey; a negative bar red with its minus sign. Value at each bar end; x axis hidden. */

    var RED = '#ec4647';

    function quantity(v, unit) {
        v = Number(v) || 0;
        var s = typeof window.__currency_trans_from_en === 'function'
            ? window.__currency_trans_from_en(v, false, false, undefined, true)
            : String(v);
        return unit ? s + ' ' + unit : s;
    }

    function pct(part, whole) {
        if (!whole) { return ''; }
        var dec = (typeof window.__currency_decimal_separator === 'string' && window.__currency_decimal_separator) || '.';
        return String(Math.round((part / whole) * 1000) / 10).replace('.', dec) + '%';
    }

    function RankBars($root) {
        var data;
        try { data = JSON.parse($root.find('script[data-kk-chart-data]').first().text()); } catch (e) { return; }
        var text = data.text || {};
        var isMoney = data.kind === 'money';
        var rows = (data.rows || []).slice().sort(function (a, b) {
            if (a.other) { return 1; }
            if (b.other) { return -1; }
            return (Number(b.value) || 0) - (Number(a.value) || 0);
        });
        var $plot = $root.find('[data-kk-plot]');
        var $empty = $root.find('[data-kk-empty]');
        var $details = $root.find('[data-kk-details]');
        var $table = $root.find('[data-kk-table]');
        var total = rows.reduce(function (s, r) { return s + Math.abs(Number(r.value) || 0); }, 0);
        var chart = null;

        function fmt(r) { return isMoney ? money(r.value) : quantity(r.value, r.unit); }

        if (!rows.length) {
            $plot.attr('hidden', true);
            $details.attr('hidden', true);
            $empty.html('<div class="kk-c-empty kk-c-empty--compact"><p class="kk-c-empty-title">' + esc(text.empty || '') +
                '</p><p class="kk-c-empty-text">' + esc(text.empty_text || '') + '</p></div>').removeAttr('hidden');
            return;
        }

        if ($table.length) {
            var html = '<table class="kk-ch-table"><thead><tr><th scope="col">' + esc(text.rank) + '</th><th scope="col">' +
                esc(isMoney ? text.category : text.product) + '</th>' + (isMoney ? '' : '<th scope="col">' + esc(text.sku) + '</th>') +
                '<th scope="col">' + esc(isMoney ? text.total : text.units) + '</th><th scope="col">' + esc(text.share) + '</th></tr></thead><tbody>';
            rows.forEach(function (r, i) {
                html += '<tr><td>' + (r.other ? '' : (i + 1)) + '</td><td>' + esc(r.label) + '</td>' +
                    (isMoney ? '' : '<td>' + esc(r.sub || '') + '</td>') + '<td>' + esc(fmt(r)) + '</td><td>' +
                    esc(pct(Math.abs(Number(r.value) || 0), total)) + '</td></tr>';
            });
            $table.html(html + '</tbody></table>');
        }

        if (typeof window.ApexCharts !== 'function') {
            $plot.attr('hidden', true);
            $details.attr('open', 'open');
            return;
        }

        function render() {
            if (chart) { try { chart.destroy(); } catch (e) { /* gone */ } chart = null; }
            var b = brand();
            var phone = isPhone();
            var o = defaults({ height: Math.max(160, rows.length * 38 + 24) });
            o.chart.type = 'bar';
            o.chart.height = Math.max(160, rows.length * 38 + 24);
            o.series = [{ name: isMoney ? text.total : text.units, data: rows.map(function (r) { return Number(r.value) || 0; }) }];
            o.colors = rows.map(function (r) { return r.other ? GREY : ((Number(r.value) || 0) < 0 ? RED : b); });
            o.plotOptions = { bar: { horizontal: true, distributed: true, barHeight: '62%', borderRadius: 3, borderRadiusApplication: 'end',
                dataLabels: { position: 'top' } } };
            o.dataLabels = {
                enabled: true,
                textAnchor: 'start',
                offsetX: 6,
                style: { fontSize: '12px', fontWeight: 650, colors: [cssVar('--ink', '#14211b')] },
                formatter: function (v, ctx) {
                    var r = rows[ctx.dataPointIndex];
                    return isMoney ? (phone ? compact(v, text) : money(v)) : quantity(v, r && r.unit);
                }
            };
            o.legend.show = false;
            o.grid.yaxis = { lines: { show: false } };
            o.grid.xaxis = { lines: { show: false } };
            o.grid.padding = { left: 4, right: phone ? 64 : 110 };
            o.xaxis = {
                categories: rows.map(function (r) { return r.label; }),
                // Headroom past the longest bar so its value label sits outside the bar
                max: (function () { var m = Math.max.apply(null, rows.map(function (r) { return Number(r.value) || 0; })); return m > 0 ? m * (phone ? 1.45 : 1.25) : undefined; })(),
                labels: { show: false },
                axisBorder: { show: false },
                axisTicks: { show: false }
            };
            o.yaxis = { labels: { maxWidth: phone ? 120 : 220, style: { fontSize: '12.5px', colors: [cssVar('--ink-2', '#45524b')] } } };
            if (rows.some(function (r) { return (Number(r.value) || 0) < 0; })) {
                o.annotations = { xaxis: [{ x: 0, borderColor: cssVar('--line-strong', '#c9d1c8'), strokeDashArray: 0 }] };
            }
            o.tooltip = {
                custom: function (ctx) {
                    var r = rows[ctx.dataPointIndex] || {};
                    var h = '<div class="kk-ch-tip"><div class="kk-ch-tip-head">' + esc(r.label || '') + '</div>';
                    if (r.sub) { h += '<div class="kk-ch-tip-row"><span class="kk-ch-tip-name">' + esc(text.sku) + '</span><span class="kk-ch-tip-val">' + esc(r.sub) + '</span></div>'; }
                    h += '<div class="kk-ch-tip-row"><span class="kk-ch-tip-name">' + esc(isMoney ? text.total : text.units) + '</span><span class="kk-ch-tip-val">' + esc(fmt(r)) + '</span></div>';
                    h += '<div class="kk-ch-tip-row"><span class="kk-ch-tip-name">' + esc(text.share) + '</span><span class="kk-ch-tip-val">' + esc(pct(Math.abs(Number(r.value) || 0), total)) + '</span></div>';
                    return h + '</div>';
                },
                fixed: { enabled: phone, position: 'topLeft', offsetX: 0, offsetY: 0 }
            };
            $plot.attr({ role: 'img', 'aria-label': text.aria || '' }).removeAttr('hidden').empty();
            chart = new window.ApexCharts($plot[0], o);
            chart.render();
        }

        render();
        var wasPhone = isPhone();
        $(window).on('resize', function () {
            if (isPhone() !== wasPhone) { wasPhone = isPhone(); render(); }
        });
        // Print: the table disclosure prints open
        $(window).on('beforeprint', function () {
            $details.each(function () { $(this).data('kkWasOpen', this.open); this.open = true; });
        }).on('afterprint', function () {
            $details.each(function () { this.open = !!$(this).data('kkWasOpen'); });
        });
    }

    function init() {
        $('[data-kk-rank-chart]').each(function () {
            var $el = $(this);
            if ($el.data('kkChartReady')) { return; }
            $el.data('kkChartReady', true);
            RankBars($el);
        });
        $('[data-kk-sales-chart]').each(function () {
            var $el = $(this);
            if ($el.data('kkChartReady')) { return; }
            $el.data('kkChartReady', true);
            SalesChart($el);
        });
    }

    window.KKCharts = {
        brand: brand,
        colors: function (n) {
            var b = brand(), sl = slots(b), out = [];
            for (var i = 0; i < n; i++) { out.push(colorAt(i, b, sl)); }
            return out;
        },
        defaults: defaults,
        money: money,
        compact: compact,
        quantity: quantity,
        date: fmtDate,
        rankBars: RankBars,
        init: init
    };

    $(init);
})(window, window.jQuery);
