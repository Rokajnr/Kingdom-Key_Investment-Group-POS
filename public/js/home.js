/* Dashboard (/home). Spec: docs/design/dashboard.md. Styles: "Dashboard (Sprint 3)" in kk-admin.css.
   Every visible word comes from the page (data-kk-text-* attributes rendered with __()) or LANG. */

// Shared options for the dashboard lists: 5 rows, no toolbar or pager ("View all" opens the full page).
// The inline tables in home/index.blade.php extend this too.
var kkDashList = {
    pageLength: 5,
    lengthChange: false,
    fixedHeader: false,
    dom: 'rt',
};

var kkTotalsRequest = 0;
var kkTotalsXhr = [];
var kkLastRange = null;

$(document).ready(function() {
    var $dash = $('.kk-dash');

    // A list that fails to load shows its own message (below) instead of a browser alert
    if ($dash.length && $.fn.dataTable) {
        $.fn.dataTable.ext.errMode = 'none';
    }

    if ($('#dashboard_date_filter').length == 1) {
        dateRangeSettings.startDate = moment();
        dateRangeSettings.endDate = moment();
        $('#dashboard_date_filter').daterangepicker(dateRangeSettings, function(start, end, label) {
            // The button always names the active range: the preset's name, else the dates
            var text = label && label !== LANG.custom_range
                ? label
                : start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format);
            $('#dashboard_date_filter [data-kk-range]').text(text);
            update_statistics(start.format('YYYY-MM-DD'), end.format('YYYY-MM-DD'));
            if ($('#quotation_table').length && $('#dashboard_location').length) {
                quotation_datatable.ajax.reload();
            }
        });

        update_statistics(moment().format('YYYY-MM-DD'), moment().format('YYYY-MM-DD'));
    }

    $('#dashboard_location').change(function(e) {
        // Subtitle names the scope: the chosen location, or all of the user's locations
        var $header = $('.kk-dash-header');
        var text = $(this).val()
            ? String($header.attr('data-kk-sub-location') || '').replace('__LOCATION__', $(this).find('option:selected').text())
            : $header.attr('data-kk-sub-all');
        if (text) {
            $header.find('.kk-c-page-sub').text(text);
        }

        var picker = $('#dashboard_date_filter').data('daterangepicker');
        if (!picker) {
            return;
        }
        update_statistics(picker.startDate.format('YYYY-MM-DD'), picker.endDate.format('YYYY-MM-DD'));
    });

    //stock alert datatables
    var stock_alert_table = $('#stock_alert_table').DataTable($.extend({}, kkDashList, {
        processing: true,
        serverSide: true,
        ordering: false,
        searching: false,
        ajax: {
            "url": '/home/product-stock-alert',
            "data": function ( d ) {
                if ($('#stock_alert_location').length > 0) {
                    d.location_id = $('#stock_alert_location').val();
                }
            }
        },
        fnDrawCallback: function(oSettings) {
            __currency_convert_recursively($('#stock_alert_table'));
        },
    }));

    $('#stock_alert_location').change( function(){
        stock_alert_table.ajax.reload();
    });
    //payment dues datatables
    purchase_payment_dues_table = $('#purchase_payment_dues_table').DataTable($.extend({}, kkDashList, {
        processing: true,
        serverSide: true,
        ordering: false,
        searching: false,
        ajax: {
            "url": '/home/purchase-payment-dues',
            "data": function ( d ) {
                if ($('#purchase_payment_dues_location').length > 0) {
                    d.location_id = $('#purchase_payment_dues_location').val();
                }
            }
        },
        fnDrawCallback: function(oSettings) {
            __currency_convert_recursively($('#purchase_payment_dues_table'));
        },
    }));

    $('#purchase_payment_dues_location').change( function(){
        purchase_payment_dues_table.ajax.reload();
    });

    //Sales dues datatables
    sales_payment_dues_table = $('#sales_payment_dues_table').DataTable($.extend({}, kkDashList, {
        processing: true,
        serverSide: true,
        ordering: false,
        searching: false,
        ajax: {
            "url": '/home/sales-payment-dues',
            "data": function ( d ) {
                if ($('#sales_payment_dues_location').length > 0) {
                    d.location_id = $('#sales_payment_dues_location').val();
                }
            }
        },
        fnDrawCallback: function(oSettings) {
            __currency_convert_recursively($('#sales_payment_dues_table'));
        },
    }));

    $('#sales_payment_dues_location').change( function(){
        sales_payment_dues_table.ajax.reload();
    });

    //Stock expiry report table
    stock_expiry_alert_table = $('#stock_expiry_alert_table').DataTable($.extend({}, kkDashList, {
        processing: true,
        serverSide: true,
        searching: false,
        ajax: {
            url: '/reports/stock-expiry',
            data: function(d) {
                d.exp_date_filter = $('#stock_expiry_alert_days').val();
            },
        },
        order: [[3, 'asc']],
        columns: [
            { data: 'product', name: 'p.name' },
            { data: 'location', name: 'l.name' },
            { data: 'stock_left', name: 'stock_left' },
            { data: 'exp_date', name: 'exp_date' },
        ],
        fnDrawCallback: function(oSettings) {
            __show_date_diff_for_human($('#stock_expiry_alert_table'));
            __currency_convert_recursively($('#stock_expiry_alert_table'));
        },
    }));

    if ($('#quotation_table').length) {
        quotation_datatable = $('#quotation_table').DataTable({
            processing: true,
            serverSide: true,
            fixedHeader:false,
            aaSorting: [[0, 'desc']],
            "ajax": {
                "url": '/sells/draft-dt?is_quotation=1',
                "data": function ( d ) {
                    if ($('#dashboard_location').length > 0) {
                        d.location_id = $('#dashboard_location').val();
                    }
                }
            },
            columnDefs: [ {
                "targets": 4,
                "orderable": false,
                "searchable": false
            } ],
            columns: [
                { data: 'transaction_date', name: 'transaction_date'  },
                { data: 'invoice_no', name: 'invoice_no'},
                { data: 'name', name: 'contacts.name'},
                { data: 'business_location', name: 'bl.name'},
                { data: 'action', name: 'action'}
            ]
        });
    }

    // ---------- Figures: interactions ----------

    // Figures that failed to load: try again with the same range
    $(document).on('click', '[data-kk-totals-retry]', function() {
        if (kkLastRange) {
            update_statistics(kkLastRange[0], kkLastRange[1]);
        }
    });

    // Tap (or click) a tile to show its exact figure under the short one. Phones have no hover tooltip.
    $(document).on('click', '.kk-dash-tile', function(e) {
        if ($(e.target).closest('.kk-dash-info').length) {
            return;
        }
        var $btn = $(this).find('.kk-dash-val-btn');
        if (!$btn.length) {
            return;
        }
        var open = $btn.attr('aria-expanded') !== 'true';
        $btn.attr('aria-expanded', open ? 'true' : 'false');
        $(this).toggleClass('is-exact-open', open).find('.kk-dash-exact').prop('hidden', !open);
    });

    // The info buttons (Net, returns) also open their explanation from the keyboard
    $(document)
        .on('focus', '.kk-dash-info', function() {
            $(this).popover('show');
        })
        .on('blur', '.kk-dash-info', function() {
            $(this).popover('hide');
        })
        .on('keydown', '.kk-dash-info', function(e) {
            if (e.key === 'Escape') {
                $(this).popover('hide');
            }
        });

    // Phones: the secondary tiles sit behind "More figures"
    $(document).on('click', '.kk-dash-more-btn', function() {
        var open = $(this).attr('aria-expanded') !== 'true';
        $(this).attr('aria-expanded', open ? 'true' : 'false');
        $(this).find('[data-kk-more-label]').text(open ? $(this).attr('data-kk-fewer') : $(this).attr('data-kk-more'));
        $('#' + $(this).attr('aria-controls')).toggleClass('is-open', open);
    });

    // ---------- Lists: empty state, error state, counts for "Needs attention" ----------

    $(document).on('draw.dt', function(e, settings) {
        var $table = $(settings.nTable);
        var $card = $table.closest('.kk-dash-list');
        if (!$card.length) {
            return;
        }
        var count = settings.fnRecordsDisplay();
        var $body = $card.find('[data-kk-list-body]');
        var wasHidden = $body.prop('hidden') || $card.hasClass('is-empty');
        // An empty list hides its whole card ("Needs attention" already says it is clear), unless the
        // card's own location filter is set: then it stays, so the filter can be changed back.
        var filtered = $card.find('select').filter(function() { return !!$(this).val(); }).length > 0;
        $card.toggleClass('is-empty', count === 0 && !filtered);
        $card.removeClass('is-loading-error').find('.kk-dash-list-error').prop('hidden', true);
        $body.prop('hidden', count === 0);
        $card.find('.kk-dash-list-empty').prop('hidden', count !== 0);
        // Measured while hidden, the table needs its columns fitted again once shown
        if (wasHidden && count > 0) {
            var api = new $.fn.dataTable.Api(settings);
            api.columns.adjust();
            if (api.responsive) {
                api.responsive.recalc();
            }
        }
        kkAttentionCount($table.attr('id'), count);
    });

    $(document).on('error.dt', function(e, settings) {
        var $table = $(settings.nTable);
        var $card = $table.closest('.kk-dash-list');
        if (!$card.length) {
            return;
        }
        $table.closest('.dataTables_wrapper').find('.dataTables_processing').hide();
        $card.addClass('is-loading-error').removeClass('is-empty');
        $card.find('[data-kk-list-body]').prop('hidden', true);
        $card.find('.kk-dash-list-empty').prop('hidden', true);
        $card.find('.kk-dash-list-error').prop('hidden', false);
        kkAttentionCount($table.attr('id'), null);
    });

    $(document).on('click', '[data-kk-list-retry]', function() {
        var $card = $(this).closest('.kk-dash-list');
        var $table = $card.find('table').filter(function() {
            return $.fn.dataTable.isDataTable(this);
        }).first();
        if (!$table.length) {
            return;
        }
        $card.find('.kk-dash-list-error').prop('hidden', true);
        $card.find('[data-kk-list-body]').prop('hidden', false);
        $table.DataTable().ajax.reload();
    });

    // "Needs attention": a row takes you to its list and puts focus on it
    $(document).on('click', '[data-kk-att-target]', function(e) {
        var card = document.getElementById($(this).attr('data-kk-att-target'));
        if (!card) {
            return;
        }
        e.preventDefault();
        var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        card.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'start' });
        try {
            card.focus({ preventScroll: true });
        } catch (err) {
            card.focus();
        }
    });
});

// ---------- Helpers ----------

function kkEsc(text) {
    return $('<div>').text(text == null ? '' : String(text)).html().replace(/"/g, '&quot;');
}

function kkText(name) {
    return $('.kk-dash-figures').attr('data-kk-text-' + name) || '';
}

// Short money for tiles from 100,000 up ("K 248.5k", "K 1.2m"), in the business's own symbol,
// separators and symbol placement. Returns null below that: the full figure is shown instead.
function kkCompactMoney(value) {
    var abs = Math.abs(value);
    if (!(abs >= 100000)) {
        return null;
    }
    var big = abs >= 1000000 || Math.round(abs / 100) / 10 >= 1000;
    var n = big ? abs / 1000000 : abs / 1000;
    // Millions keep two decimals (1.01m), thousands one (248.5k); trailing zeros are dropped
    var precision = big ? 2 : 1;
    while (precision > 0 && Math.round(n * Math.pow(10, precision)) % 10 === 0) {
        precision--;
    }
    var number = __currency_trans_from_en(n, false, false, precision);
    var body = (kkText(big ? 'm' : 'k') || '__N__').replace('__N__', number);
    var text = __currency_symbol_placement == 'after' ? body + ' ' + __currency_symbol : __currency_symbol + ' ' + body;
    return (value < 0 ? '-' : '') + text;
}

var kkIcons = {
    up: '<svg class="kk-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/></svg>',
    down: '<svg class="kk-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 7l6 6 4-4 8 8"/><path d="M15 17h6v-6"/></svg>',
};

// The period each tile is compared with: one day against the same day last week; a longer range
// against the period of the same length just before it.
function kkPreviousRange(start, end) {
    var s = moment(start, 'YYYY-MM-DD');
    var e = moment(end, 'YYYY-MM-DD');
    var days = e.diff(s, 'days') + 1;
    var range = {};
    if (days <= 1) {
        // Today is still in progress, and totals only filter by whole dates, so comparing it with
        // a full day would always look like a fall: tiles say "so far today" instead.
        range.inProgress = s.isSame(moment(), 'day');
        range.start = s.clone().subtract(7, 'days');
        range.end = range.start.clone();
        range.label = kkText('same-day');
        range.dates = range.start.format(moment_date_format);
    } else {
        var today = moment().startOf('day');
        var elapsed = today.isBefore(e) ? today.diff(s, 'days') + 1 : days;
        if (elapsed > 0 && elapsed < days) {
            // The period has not ended (this month, this year): a few days against a whole period
            // always looks like a fall, so compare the days so far with the same days of the
            // previous period (1-6 Dec against 1-6 Nov).
            var wholeMonths = s.date() === 1 && e.isSame(e.clone().endOf('month'), 'day');
            range.start = wholeMonths
                ? s.clone().subtract(e.diff(s, 'months') + 1, 'months')
                : s.clone().subtract(days, 'days');
            range.end = range.start.clone().add(elapsed - 1, 'days');
            range.label = kkText('same-span').replace('__N__', elapsed);
        } else {
            range.end = s.clone().subtract(1, 'days');
            range.start = range.end.clone().subtract(days - 1, 'days');
            range.label = kkText('previous').replace('__N__', days);
        }
        range.dates = range.start.format(moment_date_format) + ' ~ ' + range.end.format(moment_date_format);
    }
    range.start = range.start.format('YYYY-MM-DD');
    range.end = range.end.format('YYYY-MM-DD');
    return range;
}

function kkTilesLoading() {
    $('.kk-dash-figures [data-kk-totals-error]').prop('hidden', true);
    $('.kk-dash-figures [data-kk-stats]').attr('aria-busy', 'true');
    $('.kk-dash-figures [data-kk-live]').text(kkText('loading'));
    $('.kk-dash-tile').removeClass('is-exact-open has-exact').find('.kk-dash-exact').prop('hidden', true);
    $('.kk-dash-tile [data-kk-val]').removeClass('is-negative').html('<span class="kk-skel kk-skel--val"></span>');
    $('.kk-dash-tile [data-kk-cmp]').html('<span class="kk-skel kk-skel--line"></span>');
}

function kkTilesDone() {
    $('.kk-dash-figures [data-kk-stats]').attr('aria-busy', 'false');
    $('.kk-dash-figures [data-kk-live]').text('');
}

function kkSetTile(key, value) {
    var $val = $('.kk-dash-val.' + key);
    var $tile = $val.closest('.kk-dash-tile');
    var $exact = $tile.find('.kk-dash-exact');
    value = parseFloat(value) || 0;
    var exact = __currency_trans_from_en(value, true);
    var compact = kkCompactMoney(value);
    $exact.text(exact).prop('hidden', true);
    $tile.removeClass('is-exact-open').toggleClass('has-exact', !!compact);
    if (compact) {
        $val.html(
            '<button type="button" class="kk-dash-val-btn" aria-expanded="false" aria-controls="' + kkEsc($exact.attr('id')) +
                '" title="' + kkEsc(exact) + '"><span aria-hidden="true">' + kkEsc(compact) +
                '</span><span class="sr-only">' + kkEsc(exact) + '</span></button>'
        );
    } else {
        $val.text(exact);
    }
    $val.toggleClass('is-negative', value < 0);
}

function kkReturnsPopover(selector, total, paid) {
    var $info = $(selector);
    if (!$info.length) {
        return;
    }
    $info.attr(
        'data-content',
        "<p class='mb-0 text-muted fs-10'>" + kkEsc($info.attr('data-label-total')) + ': <span>' + kkEsc(__currency_trans_from_en(total, true)) +
            '</span><br>' + kkEsc($info.attr('data-label-paid')) + ': <span>' + kkEsc(__currency_trans_from_en(paid, true)) + '</span></p>'
    );
}

function kkRenderComparison(now, before, range) {
    $('.kk-dash-tile[data-kk-good]').each(function() {
        var key = $(this).attr('data-kk-tile');
        var good = $(this).attr('data-kk-good');
        var $cmp = $(this).find('[data-kk-cmp]');
        var cur = parseFloat(now[key]) || 0;
        var hint = '<span class="kk-c-stat-hint" title="' + kkEsc(kkText('compared').replace('__R__', range.dates)) + '">' + kkEsc(range.label) + '</span>';

        if (range.inProgress) {
            $cmp.html('<span class="kk-c-stat-hint">' + kkEsc(kkText('so-far')) + '</span>');
            return;
        }
        if (!before) {
            // The comparison could not load: show the figure without a change rather than a wrong one
            $cmp.html(key === 'total_sell' && cur === 0 ? '<span class="kk-c-stat-hint">' + kkEsc(kkText('no-sales')) + '</span>' : '');
            return;
        }
        var old = parseFloat(before[key]) || 0;
        if (cur === 0 && old === 0) {
            $cmp.html(key === 'total_sell' ? '<span class="kk-c-stat-hint">' + kkEsc(kkText('no-sales')) + '</span>' : '');
            return;
        }

        var diff = cur - old;
        var label;
        if (key === 'net' && old <= 0) {
            // Net can be negative: a percentage of a negative base means nothing, so show the amount
            label = (diff > 0 ? '+' : diff < 0 ? '-' : '') + (kkCompactMoney(Math.abs(diff)) || __currency_trans_from_en(Math.abs(diff), true));
        } else if (old === 0) {
            $cmp.html('<span class="kk-c-stat-hint">' + kkEsc(kkText('new')) + '</span>' + hint);
            return;
        } else {
            var pct = (diff / Math.abs(old)) * 100;
            if (Math.abs(pct) < 0.05) {
                diff = 0;
            }
            label = (diff > 0 ? '+' : diff < 0 ? '-' : '') + __currency_trans_from_en(Math.abs(pct), false, false, 1) + '%';
        }

        var trend = diff > 0 ? 'up' : diff < 0 ? 'down' : 'flat';
        var state = '';
        var sr = '';
        if (good !== 'none' && trend !== 'flat') {
            var isGood = (trend === 'up') === (good === 'up');
            state = isGood ? 'is-good' : 'is-bad';
            sr = '<span class="sr-only">' + kkEsc(kkText(isGood ? 'better' : 'worse')) + '</span>';
        }
        $cmp.html(
            '<span class="kk-c-stat-delta ' + state + '">' + (kkIcons[trend] || '') + kkEsc(label) + '</span>' + hint + sr
        );
    });
}

function update_statistics(start, end) {
    kkLastRange = [start, end];
    var request = ++kkTotalsRequest;
    $.each(kkTotalsXhr, function(i, xhr) {
        if (xhr && xhr.abort) {
            xhr.abort();
        }
    });

    var location_id = '';
    if ($('#dashboard_location').length > 0) {
        location_id = $('#dashboard_location').val();
    }
    var range = kkPreviousRange(start, end);
    kkTilesLoading();

    var current = $.ajax({
        method: 'get',
        url: '/home/get-totals',
        dataType: 'json',
        data: { start: start, end: end, location_id: location_id },
    });
    // Second call for the comparison period (same endpoint, earlier dates)
    var previous = $.ajax({
        method: 'get',
        url: '/home/get-totals',
        dataType: 'json',
        data: { start: range.start, end: range.end, location_id: location_id },
    });
    kkTotalsXhr = [current, previous];

    current
        .done(function(data) {
            if (request !== kkTotalsRequest) {
                return;
            }
            kkTilesDone();
            kkSetTile('total_sell', data.total_sell);
            kkSetTile('invoice_due', data.invoice_due);
            kkSetTile('total_expense', data.total_expense);
            kkSetTile('net', data.net);
            kkSetTile('total_purchase', data.total_purchase);
            kkSetTile('purchase_due', data.purchase_due);
            kkSetTile('total_sell_return', data.total_sell_return - data.total_sell_return_paid);
            kkSetTile('total_purchase_return', data.total_purchase_return - data.total_purchase_return_paid);
            kkReturnsPopover('#total_srp', data.total_sell_return, data.total_sell_return_paid);
            kkReturnsPopover('#total_prp', data.total_purchase_return, data.total_purchase_return_paid);

            previous
                .done(function(before) {
                    if (request === kkTotalsRequest) {
                        kkRenderComparison(data, before, range);
                    }
                })
                .fail(function() {
                    if (request === kkTotalsRequest) {
                        kkRenderComparison(data, null, range);
                    }
                });
        })
        .fail(function() {
            if (request !== kkTotalsRequest) {
                return;
            }
            // Never spin forever: a dash in each figure and one message with "Try again"
            kkTilesDone();
            $('.kk-dash-tile').removeClass('is-exact-open has-exact').find('.kk-dash-exact').prop('hidden', true);
            $('.kk-dash-tile [data-kk-val]').removeClass('is-negative').text('—');
            $('.kk-dash-tile [data-kk-cmp]').empty();
            $('.kk-dash-figures [data-kk-totals-error]').prop('hidden', false);
        });
}

// Counts on the "Needs attention" card come from each list's first draw (null: the list failed).
function kkAttentionCount(tableId, count) {
    var $row = $('[data-kk-att="' + tableId + '"]');
    if (!$row.length) {
        return;
    }
    var tone = $row.attr('data-kk-badge');
    var $badge = $row.find('[data-kk-att-count]');
    $badge
        .removeClass('kk-c-badge--' + tone + ' kk-c-badge--neutral')
        .addClass(count ? 'kk-c-badge--' + tone : 'kk-c-badge--neutral')
        .text(count === null ? '—' : __currency_trans_from_en(count, false, false, 0));
    $row.attr('data-kk-count', count === null ? 'error' : count).toggleClass('is-zero', count === 0);

    var $rows = $('[data-kk-att]');
    var known = $rows.filter('[data-kk-count]').length === $rows.length;
    var allZero = known && $rows.filter('[data-kk-count="0"]').length === $rows.length;
    var $card = $row.closest('.kk-dash-attention');
    $card.find('[data-kk-att-list]').prop('hidden', allZero);
    $card.find('.kk-dash-att-clear').prop('hidden', !allZero);

    // Rows with nothing waiting are hidden (CSS, .is-zero) and named on one quiet line instead
    var $none = $card.find('[data-kk-att-none]');
    var clear = $rows.filter('[data-kk-count="0"]').map(function() {
        return $.trim($(this).find('.kk-dash-att-label').text());
    }).get();
    $none.find('[data-kk-att-none-text]').text(String($none.attr('data-kk-template') || '').replace('__ITEMS__', clear.join(', ')));
    $none.prop('hidden', allZero || clear.length === 0);
}
