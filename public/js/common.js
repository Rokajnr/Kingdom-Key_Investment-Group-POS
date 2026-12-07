//This file contains all common functionality for the application
$(document).on('submit', 'form', function (e) {
    if (!__is_online()) {
        e.preventDefault();
        toastr.error(LANG.not_connected_to_a_network);
        return false;
    }

    $(this).find('button[type="submit"]').attr('disabled', true);
});
$(document).ready(function () {
    window.addEventListener('online', updateOnlineStatus);
    window.addEventListener('offline', updateOnlineStatus);

    $.ajaxSetup({
        beforeSend: function (jqXHR, settings) {
            if (!__is_online()) {
                toastr.error(LANG.not_connected_to_a_network);
                return false;
            }
            if (settings.url.indexOf('http') === -1) {
                settings.url = base_path + settings.url;
            }
        },
    });

    update_font_size();
    if ($('#status_span').length) {
        var status = $('#status_span').attr('data-status');
        if (status === '1') {
            toastr.success($('#status_span').attr('data-msg'));
        } else if (status == '' || status === '0') {
            toastr.error($('#status_span').attr('data-msg'));
        }
    }

    //Default setting for select2
    $.fn.select2.defaults.set('minimumResultsForSearch', 6);
    if ($('html').attr('dir') == 'rtl') {
        $.fn.select2.defaults.set('dir', 'rtl');
    }
    $.fn.datepicker.defaults.todayHighlight = true;
    $.fn.datepicker.defaults.autoclose = true;
    $.fn.datepicker.defaults.format = datepicker_date_format;

    //Toastr setting
    toastr.options.preventDuplicates = true;
    toastr.options.timeOut = '3000';

    //Play notification sound on success, error and warning
    toastr.options.onShown = function () {
        if ($(this).hasClass('toast-success')) {
            var audio = $('#success-audio')[0];
            if (audio !== undefined) {
                //audio.play();
            }
        } else if ($(this).hasClass('toast-error')) {
            var audio = $('#error-audio')[0];
            if (audio !== undefined) {
                //audio.play();
            }
        } else if ($(this).hasClass('toast-warning')) {
            var audio = $('#warning-audio')[0];
            if (audio !== undefined) {
                //audio.play();
            }
        }
    };

    //Default setting for jQuey validator
    jQuery.validator.setDefaults({
        errorPlacement: function (error, element) {
            if (element.hasClass('select2') && element.parent().hasClass('input-group')) {
                error.insertAfter(element.parent());
            } else if (element.hasClass('select2')) {
                error.insertAfter(element.next('span.select2-container'));
            } else if (element.parent().hasClass('input-group')) {
                error.insertAfter(element.parent());
            } else if (element.parent().hasClass('multi-input')) {
                error.insertAfter(element.closest('.multi-input'));
            } else if (element.parent().hasClass('input_inline')) {
                error.insertAfter(element.parent());
            } else if (element.hasClass('upload-element')) {
                error.insertAfter(element.closest('.input-group'));
            } else {
                error.insertAfter(element);
            }
        },

        invalidHandler: function () {
            toastr.error(LANG.some_error_in_input_field);
        },
    });

    jQuery.validator.addMethod(
        'max-value',
        function (value, element, param) {
            var is_draft = false;
            if (
                $(element).hasClass('pos_quantity') &&
                $('select#status').length &&
                $('select#status').val() !== 'final'
            ) {
                is_draft = true;
            }
            return is_draft || this.optional(element) || !(param < __number_uf(value));
        },
        function (params, element) {
            return $(element).data('msg-max-value');
        }
    );

    jQuery.validator.addMethod('abs_digit', function (value, element) {
        return this.optional(element) || Number.isInteger(Math.abs(__number_uf(value)));
    });

    //Set global currency to be used in the application
    __currency_symbol = $('input#__symbol').val();
    __currency_thousand_separator = $('input#__thousand').val();
    __currency_decimal_separator = $('input#__decimal').val();
    __currency_symbol_placement = $('input#__symbol_placement').val();
    if ($('input#__precision').length > 0) {
        __currency_precision = $('input#__precision').val();
    } else {
        __currency_precision = 2;
    }

    if ($('input#__quantity_precision').length > 0) {
        __quantity_precision = $('input#__quantity_precision').val();
    } else {
        __quantity_precision = 2;
    }

    //Set page level currency to be used for some pages. (Purchase page)
    if ($('input#p_symbol').length > 0) {
        __p_currency_symbol = $('input#p_symbol').val();
        __p_currency_thousand_separator = $('input#p_thousand').val();
        __p_currency_decimal_separator = $('input#p_decimal').val();
    }

    __currency_convert_recursively($(document), $('input#p_symbol').length);

    // Simple function to remove currency symbol and HTML tags from string
    function __remove_currency_symbol(str) {
        // DataTables can pass numbers, objects, null - convert all to string
        if (typeof str !== 'string') {
            str = String(str);
        }
        
        // HTML REMOVAL: Simple regex to remove HTML tags
        str = str.replace(/<[^>]*>/g, ''); 
        
        // Check 1: Variable exists, Check 2: Has value, Check 3: Symbol present in string
        if (typeof __currency_symbol !== 'undefined' && __currency_symbol && str.includes(__currency_symbol)) {
            // SIMPLE REPLACEMENT: Replace all occurrences of currency symbol with empty string
            str = str.split(__currency_symbol).join('');  
        }
        
        return str.trim();
    }

    var buttons = [
        // {
        //     extend: 'copy',
        //     text: '<i class="fa fa-files-o" aria-hidden="true"></i> ' + LANG.copy,
        //     className: 'btn-sm',
        //     exportOptions: {
        //         columns: ':visible',
        //     },
        //     footer: true,
        // },
        {
            extend: 'csv',
            text: '<i class="fa fa-file-csv" aria-hidden="true"></i> ' + LANG.export_to_csv,
            className: 'tw-dw-btn-xs  tw-dw-btn tw-dw-btn-outline tw-my-2',
            exportOptions: {
                columns: ':visible',
                format: {
                    body: function(data, row, column, node) {
                        // Check if the node or its children have data-is_quantity="true"
                        var $node = $(node);
                        var $quantityElement = $node.find('[data-is_quantity="true"]');
                        
                        if ($quantityElement.length > 0) {
                            return $quantityElement.attr('data-orig-value');
                        }
                        // Remove currency symbol from the cell data
                        return __remove_currency_symbol(data);
                    },
                    footer: function(data, row, column, node) {
                        // Remove currency symbol from the footer data
                        return __remove_currency_symbol(data);
                    }
                }
            },
            footer: true,
            // Tables marked `hide-footer` (e.g. product list) skip the footer in CSV.
            action: function(e, dt, button, config) {
                if ($(dt.table().node()).hasClass('hide-footer')) config.footer = false;
                $.fn.dataTable.ext.buttons.csvHtml5.action.call(this, e, dt, button, config);
            },
        },
        {
            extend: 'excel',
            text: '<i class="fa fa-file-excel" aria-hidden="true"></i> ' + LANG.export_to_excel,
            className: 'tw-dw-btn-xs  tw-dw-btn tw-dw-btn-outline tw-my-2',
            exportOptions: {
                columns: ':visible',
                format: {
                    body: function(data, row, column, node) {
                        // Check if the node or its children have data-is_quantity="true"
                        var $node = $(node);
                        var $quantityElement = $node.find('[data-is_quantity="true"]');
                        if ($quantityElement.length > 0) {
                            return $quantityElement.attr('data-orig-value');
                        }
                        // Remove currency symbol from the cell data
                        return __remove_currency_symbol(data);
                    },
                    footer: function(data, row, column, node) {
                        // Remove currency symbol from the footer data
                        return __remove_currency_symbol(data);
                    }
                }
            },
            footer: true,
            // Tables marked `hide-footer` (e.g. product list) skip the footer in Excel.
            action: function(e, dt, button, config) {
                if ($(dt.table().node()).hasClass('hide-footer')) config.footer = false;
                $.fn.dataTable.ext.buttons.excelHtml5.action.call(this, e, dt, button, config);
            },
        },
        {
            extend: 'print',
            text: '<i class="fa fa-print" aria-hidden="true"></i> ' + LANG.print,
            className: 'tw-dw-btn-xs  tw-dw-btn tw-dw-btn-outline tw-my-2',
            exportOptions: {
                columns: ':visible',
                stripHtml: true,
            },
            footer: true,
            customize: function (win) {
                if ($('.print_table_part').length > 0) {
                    $($('.print_table_part').html()).insertBefore(
                        $(win.document.body).find('table')
                    );
                }
                if ($(win.document.body).find('table.hide-footer').length) {
                    $(win.document.body).find('table.hide-footer tfoot').remove();
                }
                __currency_convert_recursively($(win.document.body).find('table'));
            },
        },
        {
            extend: 'colvis',
            text: '<i class="fa fa-columns" aria-hidden="true"></i> ' + LANG.col_vis,
            className: 'tw-dw-btn-xs  tw-dw-btn tw-dw-btn-outline tw-my-2',
        },
    ];

    // PDF export button (portrait). To show images in PDF, add `data-pdf-include` to the column's <th>.
    var pdf_btn = {
        extend: 'pdf',
        text: '<i class="fa fa-file-pdf" aria-hidden="true"></i> ' + LANG.export_to_pdf,
        className: 'tw-dw-btn-xs  tw-dw-btn tw-dw-btn-outline tw-my-2',
        exportOptions: {
            // Skip hidden columns. Skip "not-export" columns unless they have data-pdf-include.
            columns: function (idx, data, node) {
                return $(node).is(':visible') && (!$(node).hasClass('not-export') || $(node).data('pdfInclude'));
            },
            format: {
                // Use the cached image for image cells, plain text for everything else.
                body: function(data, row, column, node) {
                    var img = $(node).find('img')[0];
                    var cached = img && window._pdfImageCache && window._pdfImageCache[img.src];
                    return cached || $(node).text().trim();
                }
            }
        },
        footer: true,
        // Tables marked `hide-footer` (e.g. product list) skip the footer in PDF.
        action: function(e, dt, button, config) {
            if ($(dt.table().node()).hasClass('hide-footer')) config.footer = false;
            $.fn.dataTable.ext.buttons.pdfHtml5.action.call(this, e, dt, button, config);
        },
        // Turn the image data into real images in the PDF.
        customize: function(doc) {
            // Smaller font + tighter margins so wide tables fit on the page.
            doc.defaultStyle.fontSize = 8;
            doc.pageMargins = [20, 20, 20, 20];
            doc.content.forEach(function(b) {
                if (!b.table) return;
                b.table.widths = b.table.body[0].map(function() { return '*'; });
                b.table.body.forEach(function(row) {
                    row.forEach(function(c, j) {
                        var v = typeof c === 'string' ? c : (c && c.text);
                        if (v && v.indexOf('data:image') === 0) row[j] = { image: v, width: 40, height: 40 };
                    });
                });
            });
        }
    };

    // PDF dropdown — Portrait / Landscape choices, styled to match the toolbar's outline button.
    if (!document.getElementById('pdf-dropdown-style')) {
        var pdfDropdownStyle = document.createElement('style');
        pdfDropdownStyle.id = 'pdf-dropdown-style';
        pdfDropdownStyle.textContent =
            // Panel — vertical stack, white background (kills AdminLTE's #00c0ef cyan).
            '.dt-button-collection.pdf-orient-collection{' +
            'display:flex !important;flex-direction:column !important;gap:6px !important;padding:6px !important;' +
            'background:#fff !important;border:1px solid rgba(0,0,0,.15) !important;border-radius:.375rem !important;' +
            'box-shadow:0 4px 6px -1px rgba(0,0,0,.1) !important;min-width:160px !important;' +
            'margin:0 !important;list-style:none !important;column-count:1 !important}' +
            '.pdf-orient-collection,.pdf-orient-collection *{outline:0 !important}' +
            '.pdf-orient-collection>li{all:unset !important;display:block !important}' +
            // Items — only direct <a>/<button> of <li>, never the <li> itself.
            '.pdf-orient-collection>li>a,.pdf-orient-collection>li>button{' +
            'all:unset !important;box-sizing:border-box !important;display:flex !important;align-items:center !important;' +
            'width:100% !important;height:1.5rem !important;padding:0 .5rem !important;' +
            'font-size:.75rem !important;font-weight:600 !important;color:#000 !important;' +
            'background:#fff !important;border:1px solid #000 !important;border-radius:.375rem !important;' +
            'cursor:pointer !important;text-align:left !important}' +
            '.pdf-orient-collection>li>a:hover,.pdf-orient-collection>li>a:focus,' +
            '.pdf-orient-collection>li>a:active,.pdf-orient-collection>li>a.active,' +
            '.pdf-orient-collection>li>button:hover,.pdf-orient-collection>li>button:focus,' +
            '.pdf-orient-collection>li>button:active,.pdf-orient-collection>li>button.active{' +
            'background:#1f2937 !important;color:#fff !important;border-color:#1f2937 !important;' +
            'box-shadow:none !important;text-shadow:none !important}' +
            '.pdf-orient-collection>li>a>*,.pdf-orient-collection>li>button>*{' +
            'background:transparent !important;color:inherit !important;box-shadow:none !important}';
        document.head.appendChild(pdfDropdownStyle);
    }

    var pdf_item_class = 'tw-dw-btn-xs tw-dw-btn tw-dw-btn-outline';

    var pdf_dropdown = {
        extend: 'collection',
        text: '<i class="fa fa-file-pdf" aria-hidden="true"></i> ' + LANG.export_to_pdf + ' <i class="fa fa-caret-down" aria-hidden="true"></i>',
        className: 'tw-dw-btn-xs tw-dw-btn tw-dw-btn-outline tw-my-2',
        collectionLayout: 'pdf-orient-collection',
        autoClose: true,
        buttons: [
            $.extend(true, {}, pdf_btn, {
                text: LANG.portrait,
                className: pdf_item_class
            }),
            $.extend(true, {}, pdf_btn, {
                text: LANG.landscape,
                className: pdf_item_class,
                orientation: 'landscape',
                pageSize: 'A4',
            })
        ]
    };

    // One Export menu (CSV, Excel, PDF, Print) and a Columns button, instead of a row of
    // five buttons. Each item keeps its UltimatePOS export options.
    var kk_label = function(key, fallback) { return (typeof LANG !== 'undefined' && LANG[key]) || fallback; };
    var kk_item = function(btn, key, icon) {
        return $.extend(true, {}, btn, {
            text: '<i class="fa ' + icon + '" aria-hidden="true"></i> ' + kk_label(key, $('<div>').html(btn.text).text().trim()),
            className: 'kk-dt-menu-item',
        });
    };
    var kk_find = function(type) { return buttons.filter(function(b) { return b.extend === type; })[0]; };
    var kk_export_items = [];
    if (kk_find('csv')) kk_export_items.push(kk_item(kk_find('csv'), 'export_menu_csv', 'fa-file-csv'));
    if (kk_find('excel')) kk_export_items.push(kk_item(kk_find('excel'), 'export_menu_excel', 'fa-file-excel'));
    if (non_utf8_languages.indexOf(app_locale) == -1) {
        kk_export_items.push(kk_item(pdf_btn, 'export_menu_pdf_portrait', 'fa-file-pdf'));
        kk_export_items.push(kk_item($.extend(true, {}, pdf_btn, { orientation: 'landscape', pageSize: 'A4' }), 'export_menu_pdf_landscape', 'fa-file-pdf'));
    }
    if (kk_find('print')) kk_export_items.push(kk_item(kk_find('print'), 'print', 'fa-print'));
    var kk_colvis = kk_find('colvis');
    buttons = [{
        extend: 'collection',
        text: '<i class="fa fa-download" aria-hidden="true"></i> ' + kk_label('export', 'Export') + ' <i class="fa fa-caret-down" aria-hidden="true"></i>',
        className: 'kk-dt-btn kk-dt-export',
        collectionLayout: 'kk-dt-menu',
        autoClose: true,
        buttons: kk_export_items,
    }];
    if (kk_colvis) {
        buttons.push($.extend(true, {}, kk_colvis, {
            text: '<i class="fa fa-columns" aria-hidden="true"></i> ' + kk_label('columns', LANG.col_vis),
            className: 'kk-dt-btn kk-dt-colvis',
            collectionLayout: 'kk-dt-menu kk-dt-menu--cols',
        }));
    }

    if ($('#view_export_buttons').length < 1) {
        buttons = [];
    }
    //Datables
    jQuery.extend($.fn.dataTable.defaults, {
        //Uncomment below line to enable save state of datatable.
        //stateSave: true,
        fixedHeader: true,
        // Toolbar: search on the left; page size, Export and Columns on the right (kk-admin.css)
        dom: '<"kk-dt-toolbar"<"kk-dt-search"f><"kk-dt-tools"lB>>rt<"kk-dt-foot"ip>',
        buttons: buttons,
        aLengthMenu: [
            [25, 50, 100, 200, 500, 1000, -1],
            [25, 50, 100, 200, 500, 1000, LANG.all],
        ],
        iDisplayLength: __default_datatable_page_entries,
        language: {
            searchPlaceholder: LANG.search + ' ...',
            search: '',
            lengthMenu: LANG.show + ' _MENU_ ' + LANG.entries,
            emptyTable: LANG.table_emptyTable,
            info: LANG.table_info,
            infoEmpty: LANG.table_infoEmpty,
            loadingRecords: LANG.table_loadingRecords,
            processing: LANG.table_processing,
            zeroRecords: LANG.table_zeroRecords,
            paginate: {
                first: LANG.first,
                last: LANG.last,
                next: LANG.next,
                previous: LANG.previous,
            },
        },
    });
    /* ---------- Tables that fit (kk-admin.css, Sprint 2) ----------------------
       Every list: no fixed-height scroll box inside the card (the page scrolls),
       and the Responsive extension folds the less important columns into an
       expandable row when the screen is narrow. A table keeps its own scrolling
       if it is set up with kkKeepScroll: true or uses fixedColumns. */
    // How important a column is (1 = keep longest, 6 = fold first), from a column key
    // such as "invoice_no", "final_total" or "transaction_date". A list keeps, in order:
    // what the row is (invoice, reference, name), then who, when and how much, then its
    // status and actions; contact details, counts and secondary money fold first.
    // Columns with no match fold before all of these. Order of the tests matters.
    var kkPriority = function(text) {
        text = (text || '').toLowerCase().replace(/[_.\-]+/g, ' ').trim();
        if (/image|photo|picture/.test(text)) return 6;
        if (/note|details|custom field|staff|waiter|table name|service|recur|so qty|mass delete/.test(text)) return 6;
        if (/\baction\b/.test(text)) return 3; // whole word: not "transaction_date"
        if (/invoice|\bref( no)?\b|reference|sku|^products? name$|^product$|^name$|contact id/.test(text)) return 1;
        if (/return/.test(text)) return 5;
        if (/items|added by|user|payment method|location|category|brand|unit|^type$|mobile|phone|email|landline|tax number|address|pay term/.test(text)) return 5;
        if (/shipping/.test(text)) return 4;
        if (/status/.test(text)) return 3;
        if (/date/.test(text)) return 2;
        // "conatct" is deliberate: UltimatePOS names the sales list's customer column conatct_name
        if (/customer|supplier|contact|conatct|business name|payment to/.test(text)) return 2;
        if (/final total|grand total|total amount|^amount$|payable|^total$/.test(text)) return 2;
        if (/paid|due|remaining|balance|price|stock|qty|quantity|total|amount/.test(text)) return 4;
        return null;
    };
    // Code columns (invoice, reference, SKU, contact ID) never wrap: "KK-24254" would break after the hyphen
    var kkIsCode = function(text) {
        return /invoice|\bref( no)?\b|reference|sku|contact id/.test((text || '').toLowerCase().replace(/[_.\-]+/g, ' '));
    };
    // The key for column i: its DataTables name or data field, which are the same in every
    // language. Header text (English only) is the fallback for tables without either.
    var kkColumnKey = function(options, i, th) {
        var col = (options.columns || options.aoColumns || [])[i] || {};
        var name = col.name || col.sName;
        var data = col.data !== undefined ? col.data : col.mData;
        if (typeof name === 'string' && /[a-z]/i.test(name)) return name;
        if (typeof data === 'string' && /[a-z]/i.test(data)) return data;
        return $(th).text().trim();
    };
    var kkWrap = function(original) {
        var wrapped = function(options) {
            if (this.length && $('body').hasClass('kk-admin') && options && typeof options === 'object' &&
                !options.kkKeepScroll && !options.fixedColumns && !$.fn.dataTable.isDataTable(this[0])) {
                delete options.scrollY;
                delete options.scrollX;
                delete options.scrollCollapse;
                delete options.sScrollY;
                delete options.sScrollX;
                delete options.bScrollCollapse;
                if (options.responsive === undefined) {
                    // The row toggle goes on a lead column that never folds away: the
                    // first key column (invoice, SKU, name...), else the first that is not Action.
                    var $ths = this.first().find('thead tr:first > th');
                    var lead = -1;
                    $ths.each(function(i) {
                        var own = parseInt(this.getAttribute('data-priority'), 10);
                        if (lead < 0 && (own === 1 || (!own && kkPriority(kkColumnKey(options, i, this)) === 1))) lead = i;
                    });
                    $ths.each(function(i) {
                        if (lead < 0 && !/action/i.test(kkColumnKey(options, i, this))) lead = i;
                    });
                    if (lead < 0) lead = 0;
                    $ths.eq(lead).addClass('all');
                    options.kkLead = lead;
                    options.responsive = { details: { type: 'column', target: 'td.dtr-control' } };
                }
                var kkCodes = [];
                this.first().find('thead tr:first > th').each(function(i) {
                    if (kkIsCode(kkColumnKey(options, i, this))) kkCodes.push(i);
                });
                if (kkCodes.length) {
                    options.columnDefs = (options.columnDefs || options.aoColumnDefs || []).concat([{ targets: kkCodes, className: 'kk-code' }]);
                    delete options.aoColumnDefs;
                }
                this.each(function() {
                    $(this).find('thead tr:first > th').each(function(i) {
                        if (this.hasAttribute('data-priority')) return;
                        var p = kkPriority(kkColumnKey(options, i, this));
                        if (p) this.setAttribute('data-priority', p);
                    });
                    $(this).css('width', '100%');
                });
            }
            return original.apply(this, arguments);
        };
        return $.extend(wrapped, original);
    };
    // Responsive 2.2 measures footer cells and fails when the footer has merged
    // (colspan) cells, as most totals rows here do: measure those tables without it.
    var kkResponsive = $.fn.dataTable && $.fn.dataTable.Responsive;
    if (kkResponsive && !kkResponsive.prototype.kkSafe) {
        var kkResizeAuto = kkResponsive.prototype._resizeAuto;
        kkResponsive.prototype._resizeAuto = function() {
            var settings = this.s.dt.settings()[0];
            var foot = settings.nTFoot;
            var merged = foot && this.s.dt.columns().footer().toArray().some(function(n) { return !n; });
            if (merged) settings.nTFoot = null;
            try {
                return kkResizeAuto.apply(this, arguments);
            } finally {
                if (merged) settings.nTFoot = foot;
            }
        };
        kkResponsive.prototype.kkSafe = true;
    }
    if ($.fn.DataTable && !$.fn.DataTable.kkWrapped) {
        $.fn.DataTable = kkWrap($.fn.DataTable);
        $.fn.dataTable = kkWrap($.fn.dataTable);
        $.fn.DataTable.kkWrapped = $.fn.dataTable.kkWrapped = true;
    }

    // After each draw: right-align money columns, and show an empty state
    $(document).on('draw.dt', function(e, settings) {
        if (!$('body').hasClass('kk-admin')) return;
        var api = new $.fn.dataTable.Api(settings);
        var $table = $(api.table().node());
        api.columns().every(function(i) {
            var nodes = this.nodes().to$();
            if (!nodes.length) return;
            var money = nodes.filter(function() { return $(this).find('.display_currency, [data-orig-value]').length > 0; }).length;
            if (money >= Math.ceil(nodes.length / 2)) {
                nodes.addClass('kk-num');
                $(this.header()).addClass('kk-num');
                $(this.footer()).addClass('kk-num');
            }
        });
        var $empty = $table.find('td.dataTables_empty');
        if ($empty.length && !$empty.find('.kk-dt-empty').length) {
            $empty.html('<span class="kk-dt-empty"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.5 13.5 6 5h12l2.5 8.5V19a1.5 1.5 0 0 1-1.5 1.5H5A1.5 1.5 0 0 1 3.5 19z"/><path d="M3.5 13.5H8l1.5 2.5h5l1.5-2.5h4.5"/></svg><span>' + $('<div>').text($empty.text()).html() + '</span></span>');
        }
        $table.closest('.dataTables_wrapper').toggleClass('kk-dt-is-empty', settings.fnRecordsTotal() === 0);
        if (settings.oInit.kkLead !== undefined && settings.responsive) {
            api.column(settings.oInit.kkLead).nodes().to$().addClass('dtr-control');
            if (!settings.kkToggleBound) {
                settings.kkToggleBound = true;
                // On a folded table the lead cell opens the row's details, not the row's own click action
                $(api.table().body()).on('click', 'td.dtr-control', function(ev) {
                    if ($table.hasClass('collapsed')) ev.stopPropagation();
                });
            }
            // Measure again now that the page has formatted the money (it widens columns)
            api.responsive.recalc();
        }
    });
    // Expanded rows: hide fields that have nothing to show (kk-admin.css "Expanded row")
    var kkMarkEmptyDetails = function(root) {
        $(root).find('ul.dtr-details > li').each(function() {
            var $data = $(this).find('.dtr-data');
            var empty = !$.trim($data.text()) && !$data.find('img, input, select, button, a, svg').length;
            $(this).toggleClass('kk-dtr-empty', empty);
        });
    };
    // Totals rows on folded tables. The footer merges cells ("Total:" spans several columns) and
    // Responsive hides footer cells by position, so once columns fold the figures land under the
    // wrong column or vanish. While a table is folded, its footer is hidden and the figures are
    // shown under the table instead, each named after the column it belongs to (kk-admin.css
    // "Totals summary"). Footers with buttons or fields (bulk actions) are left as they are.
    var kkFooterSummary = function(table) {
        var $t = $(table);
        var $foot = $t.children('tfoot');
        if (!$foot.length || !$.fn.dataTable.isDataTable(table)) return;
        var api = $t.DataTable();
        var $box = $t.data('kkFootBox');
        var collapsed = $t.hasClass('collapsed') && !$foot.find('button, input, select, form').length;
        var items = [];
        var title = '';
        if (collapsed) {
            $foot.children('tr').each(function() {
                var col = 0;
                $(this).children('td, th').each(function() {
                    var start = col;
                    col += parseInt(this.getAttribute('colspan'), 10) || 1;
                    var text = $.trim($(this).text());
                    if (!text) return;
                    if (col - start > 1 || start === 0) {
                        if (!title) title = text;
                        return;
                    }
                    var header = api.column(start).header();
                    var $copy = $(this).clone();
                    $copy.find('[id]').addBack().removeAttr('id');
                    items.push({ label: header ? $.trim($(header).text()) : '', nodes: $copy.contents() });
                });
            });
        }
        if (!items.length) {
            $t.removeClass('kk-foot-folded');
            if ($box) $box.prop('hidden', true);
            return;
        }
        if (!$box) {
            $box = $('<div class="kk-foot-summary" role="group"></div>').insertAfter($t);
            $t.data('kkFootBox', $box);
        }
        $box.empty().prop('hidden', false).attr('aria-label', title);
        if (title) $('<p class="kk-foot-title"></p>').text(title).appendTo($box);
        var $list = $('<dl class="kk-foot-list"></dl>').appendTo($box);
        $.each(items, function(i, item) {
            var $item = $('<div class="kk-foot-item"></div>').appendTo($list);
            $('<dt></dt>').text(item.label).appendTo($item);
            $('<dd></dd>').append(item.nodes).appendTo($item);
        });
        $t.addClass('kk-foot-folded');
    };
    // Responsive fires responsive-display with triggerHandler (it does not bubble), so listen on each table.
    var kkWatchDetails = function(table) {
        var $t = $(table);
        if (!$('body').hasClass('kk-admin') || $t.data('kkDetails')) return;
        $t.data('kkDetails', true).on('responsive-display.dt', function(e, api, row, shown) {
            if (shown) kkMarkEmptyDetails(row.node().nextSibling || row.node());
        });
        // Footer figures are filled in on draw (footerCallback); folding changes on resize
        $t.on('draw.dt responsive-resize.dt', function() {
            setTimeout(function() { kkFooterSummary(table); }, 0);
        });
        kkFooterSummary(table);
    };
    $(document).on('init.dt', function(e, settings) { kkWatchDetails(settings.nTable); });
    $(function() { $('table.dataTable').each(function() { kkWatchDetails(this); }); });

    // Tables in tabs and collapsed panels measure 0 wide while hidden: refit them when shown
    $(document).on('shown.bs.tab shown.bs.modal shown.bs.collapse', function() {
        $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
        if ($.fn.dataTable.tables({ visible: true, api: true }).responsive) {
            $.fn.dataTable.tables({ visible: true, api: true }).responsive.recalc();
        }
    });

    /* ---------- Required labels (kk-admin.css "Forms", Sprint 4) ---------------
       Labels end in ":*" in the views; show a red star instead and drop the colon.
       The field keeps its own required attribute. */
    var kkMarkRequired = function(root) {
        if (!$('body').hasClass('kk-admin')) return;
        $(root).find('label').each(function() {
            var label = this;
            if (label.getAttribute('data-kk-req')) return;
            var last = label.lastChild;
            while (last && last.nodeType === 3 && !last.nodeValue.trim()) last = last.previousSibling;
            if (!last || last.nodeType !== 3) return;
            var m = last.nodeValue.match(/^([\s\S]*?):?\s*\*\s*$/);
            if (!m) return;
            label.setAttribute('data-kk-req', '1');
            last.nodeValue = m[1];
            var star = document.createElement('span');
            star.className = 'kk-req';
            star.setAttribute('aria-hidden', 'true');
            star.textContent = '*';
            label.insertBefore(star, last.nextSibling);
        });
    };
    kkMarkRequired('#scrollable-container');
    $(document).on('shown.bs.modal', '.modal', function() { kkMarkRequired(this); });

    /* ---------- Report pages (kit report-header, Sprint 4) ----------------------
       Subline and print line repeat location and range; Filters opens the page's
       filter panel (components/filters); active filters show as chips that clear
       their field; ledger "Details" buttons open their sub rows. */
    var $kkReport = $('[data-kk-report]').first();
    if ($kkReport.length) {
        var kkRep = $kkReport[0];
        var kkLabelText = function(el) {
            var lab = el.id ? document.querySelector('label[for="' + el.id + '"]') : null;
            if (!lab) lab = $(el).closest('label')[0] || $(el).closest('.form-group').find('label').first()[0];
            if (!lab) return '';
            var clone = lab.cloneNode(true);
            $(clone).find('.kk-req, input, select').remove();
            return clone.textContent.replace(/[:*]+\s*$/, '').replace(/\s+/g, ' ').trim();
        };
        var kkRangeText = function() {
            var r = kkRep.querySelector('[data-kk-range]');
            return r ? r.textContent.replace(/\s+/g, ' ').trim() : '';
        };
        var kkLocText = function() {
            var s = kkRep.querySelector('[data-kk-report-loc] select');
            return s && s.selectedIndex > -1 ? s.options[s.selectedIndex].text.trim() : '';
        };
        var kkUpdateSub = function() {
            var text = [kkLocText(), kkRangeText()].filter(Boolean).join(' · ');
            if (!text) return;
            $kkReport.find('.kk-c-page-sub').text(text);
            $kkReport.find('[data-kk-print-meta]').text(text);
        };
        $kkReport.on('change', '[data-kk-report-loc] select', kkUpdateSub);
        var kkRangeEl = kkRep.querySelector('[data-kk-range]');
        if (kkRangeEl && window.MutationObserver) {
            new MutationObserver(kkUpdateSub).observe(kkRangeEl, { childList: true, characterData: true, subtree: true });
        }
        kkUpdateSub();
        // The range pill starts as "Filter by date" though the figures use the picker's default range: show it
        setTimeout(function() {
            var $btn = $(kkRangeEl).closest('button');
            var picker = $btn.data('daterangepicker');
            if (picker && picker.startDate && typeof moment_date_format !== 'undefined') {
                kkRangeEl.textContent = picker.startDate.format(moment_date_format) + ' ~ ' + picker.endDate.format(moment_date_format);
            }
        }, 0);

        // Filters panel and chips
        var $panel = $('#scrollable-container [id^="pf_"]').first();
        var $toggle = $kkReport.find('[data-kk-filters-toggle]');
        var $chips = $kkReport.find('[data-kk-chips]');
        // No Filters button (header without `filters`): leave the panel with its own toggle bar
        if (!$panel.length || !$toggle.length) {
            $toggle.remove();
        } else {
            $panel.addClass('kk-c-filter-panel');
            $toggle.attr('aria-controls', $panel.attr('id') + '_body');
            $toggle.on('click', function() {
                if (typeof pfToggle === 'function') pfToggle($panel.attr('id'));
                $toggle.attr('aria-expanded', $panel.hasClass('pf-open') ? 'true' : 'false');
            });
            var kkFields = function() {
                return $panel.find('select, input').filter(function() {
                    return !$(this).is('[type="hidden"], [type="button"], [type="submit"], [data-kk-no-chip]') && this.name !== '_token';
                });
            };
            var kkChipValue = function(el) {
                if (el.type === 'checkbox' || el.type === 'radio') return el.checked ? '✓' : '';
                if (el.tagName === 'SELECT') {
                    if (el.multiple) {
                        return $(el).find('option:selected').map(function() { return this.value !== '' ? this.text.trim() : null; }).get().join(', ');
                    }
                    if (el.value === '' || el.selectedIndex < 0) return '';
                    return el.options[el.selectedIndex].text.trim();
                }
                return (el.value || '').trim();
            };
            var kkClearField = function(el) {
                var $el = $(el);
                if (el.type === 'checkbox' || el.type === 'radio') {
                    if ($el.data('iCheck')) { $el.iCheck('uncheck'); } else { $el.prop('checked', false).trigger('change'); }
                } else if ($el.data('daterangepicker')) {
                    $el.val('').trigger('cancel.daterangepicker', [$el.data('daterangepicker')]).trigger('change');
                } else {
                    $el.val(el.multiple ? [] : (el.getAttribute('data-kk-reset') || '')).trigger('change');
                }
            };
            // Panels that apply by submitting a GET form (Expenses, Trending): removing a chip applies at once
            var kkApplyForm = function() {
                var form = $panel.find('form').filter(function() { return (this.method || '').toLowerCase() === 'get'; })[0];
                if (!form || !$(form).find('[type="submit"]').length) return false;
                form.submit();
                return true;
            };
            var kkBuildChips = function(focusIndex) {
                var removeLabel = $kkReport.attr('data-kk-remove-label') || '';
                var printParts = [];
                $chips.empty();
                kkFields().each(function() {
                    var el = this;
                    var value = kkChipValue(el);
                    if (!value || el.getAttribute('data-kk-default') === value) return;
                    var key = kkLabelText(el);
                    var chip = document.createElement('span');
                    chip.className = 'kk-c-chip';
                    var text = document.createElement('span');
                    text.className = 'kk-c-chip-text';
                    text.title = key ? key + ': ' + value : value;
                    if (key && value !== '✓') {
                        var k = document.createElement('span');
                        k.className = 'kk-c-chip-key';
                        k.textContent = key + ':';
                        text.appendChild(k);
                        text.appendChild(document.createTextNode(' '));
                    }
                    var v = document.createElement('span');
                    v.className = 'kk-c-chip-val';
                    v.textContent = value === '✓' ? key : value;
                    text.appendChild(v);
                    var x = document.createElement('button');
                    x.type = 'button';
                    x.className = 'kk-c-chip-x';
                    x.setAttribute('aria-label', removeLabel.replace('__NAME__', key || value));
                    x.innerHTML = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18"/></svg>';
                    x.addEventListener('click', function() {
                        var idx = $chips.find('.kk-c-chip-x').index(x);
                        kkClearField(el);
                        if (kkApplyForm()) return;
                        kkBuildChips(idx);
                    });
                    chip.appendChild(text);
                    chip.appendChild(x);
                    $chips[0].appendChild(chip);
                    printParts.push(text.title);
                });
                var n = $chips.children().length;
                if (n >= 2) {
                    var all = document.createElement('button');
                    all.type = 'button';
                    all.className = 'kk-link kk-c-chips-clear';
                    all.textContent = $kkReport.attr('data-kk-clear-label') || '';
                    all.addEventListener('click', function() {
                        kkFields().each(function() { if (kkChipValue(this)) kkClearField(this); });
                        if (kkApplyForm()) return;
                        kkBuildChips(-1);
                    });
                    $chips[0].appendChild(all);
                }
                $chips.prop('hidden', n === 0);
                $kkReport.find('[data-kk-filter-count]').text(n).prop('hidden', n === 0);
                $kkReport.find('[data-kk-print-filters]').text(printParts.join(' · '));
                if (typeof focusIndex === 'number') {
                    var $xs = $chips.find('.kk-c-chip-x');
                    if (focusIndex >= 0 && $xs.length) {
                        $xs.eq(Math.min(focusIndex, $xs.length - 1)).trigger('focus');
                    } else {
                        $toggle.trigger('focus');
                    }
                }
            };
            var kkChipTimer;
            $panel.on('change ifChanged apply.daterangepicker cancel.daterangepicker', 'select, input', function() {
                clearTimeout(kkChipTimer);
                kkChipTimer = setTimeout(function() { kkBuildChips(); }, 0);
            });
            // Fields that load their options or values late (select2, date pickers)
            kkBuildChips();
            setTimeout(function() { kkBuildChips(); }, 300);
        }

        $(window).on('beforeprint', function() {
            var label = $kkReport.attr('data-kk-printed-label') || '';
            var meta = [kkLocText(), kkRangeText()].filter(Boolean).join(' · ');
            var when = typeof moment === 'function' && typeof moment_date_format !== 'undefined'
                ? moment().format(moment_date_format + ' ' + (typeof moment_time_format !== 'undefined' ? moment_time_format : 'HH:mm'))
                : new Date().toLocaleString();
            $kkReport.find('[data-kk-print-meta]').text([meta, label.replace('__DATE__', when)].filter(Boolean).join(' · '));
        });
    }
    // Ledger "Details": open or close the sub rows of one group (P&L loads by ajax, so delegated)
    $(document).on('click', '[data-kk-ledger-toggle]', function() {
        var open = this.getAttribute('aria-expanded') !== 'true';
        this.setAttribute('aria-expanded', open ? 'true' : 'false');
        $('[data-kk-ledger-group="' + this.getAttribute('data-kk-ledger-toggle') + '"]').prop('hidden', !open);
    });


   

    if ($('input#iraqi_selling_price_adjustment').length > 0) {
        iraqi_selling_price_adjustment = true;
    } else {
        iraqi_selling_price_adjustment = false;
    }

    //Input number
    $(document).on(
        'click',
        '.input-number .quantity-up, .input-number .quantity-down',
        function () {
            var input = $(this).closest('.input-number').find('input');
            var qty = __read_number(input);
            var step = 1;
            if (input.data('step')) {
                step = input.data('step');
            }
            var min = parseFloat(input.data('min'));
            var max = parseFloat(input.data('max'));

            if ($(this).hasClass('quantity-up')) {
                //if max reached return false
                if (typeof max != 'undefined' && qty + step > max) {
                    return false;
                }

                __write_number(input, qty + step);
                input.change();
            } else if ($(this).hasClass('quantity-down')) {
                //if max reached return false
                if (typeof min != 'undefined' && qty - step < min) {
                    return false;
                }

                __write_number(input, qty - step);
                input.change();
            }
        }
    );

    $('div.pos-tab-menu>div.list-group>a').click(function (e) {
        e.preventDefault();
        $(this).siblings('a.active').removeClass('active');
        $(this).addClass('active');
        var index = $(this).index();
        $('div.pos-tab>div.pos-tab-content').removeClass('active');
        $('div.pos-tab>div.pos-tab-content').eq(index).addClass('active');
    });

    $('.scroll-top-bottom').each(function () {
        $(this).topScrollbar();
    });

    $('.datetimepicker').datetimepicker({
        format: moment_date_format + ' ' + moment_time_format,
        ignoreReadonly: true,
    });
});

//Default settings for daterangePicker
var ranges = {};
ranges[LANG.today] = [moment(), moment()];
ranges[LANG.yesterday] = [moment().subtract(1, 'days'), moment().subtract(1, 'days')];
ranges[LANG.last_7_days] = [moment().subtract(6, 'days'), moment()];
ranges[LANG.last_30_days] = [moment().subtract(29, 'days'), moment()];
ranges[LANG.this_month] = [moment().startOf('month'), moment().endOf('month')];
ranges[LANG.last_month] = [
    moment().subtract(1, 'month').startOf('month'),
    moment().subtract(1, 'month').endOf('month'),
];
ranges[LANG.this_month_last_year] = [
    moment().subtract(1, 'year').startOf('month'),
    moment().subtract(1, 'year').endOf('month'),
];
ranges[LANG.this_year] = [moment().startOf('year'), moment().endOf('year')];
ranges[LANG.last_year] = [
    moment().startOf('year').subtract(1, 'year'),
    moment().endOf('year').subtract(1, 'year'),
];
ranges[LANG.this_financial_year] = [financial_year.start, financial_year.end];
ranges[LANG.last_financial_year] = [
    moment(financial_year.start._i).subtract(1, 'year'),
    moment(financial_year.end._i).subtract(1, 'year'),
];

var dateRangeSettings = {
    showDropdowns : true,
    linkedCalendars : false,
    ranges: ranges,
    startDate: financial_year.start,
    endDate: financial_year.end,
    locale: {
        cancelLabel: LANG.clear,
        applyLabel: LANG.apply,
        customRangeLabel: LANG.custom_range,
        format: moment_date_format,
        toLabel: '~',
    },
};

//Check for number string in input field, if data-decimal is 0 then don't allow decimal symbol and if no_neg then don't allow  negative value
$(document).on('keypress', 'input.input_number', function (event) {
    var is_decimal = $(this).data('decimal');

    if (is_decimal == 0) {
        if (__currency_decimal_separator == '.') {
            var regex = new RegExp(/^[0-9,-]+$/);
        } else {
            var regex = new RegExp(/^[0-9.-]+$/);
        }
    } else {
        var regex = new RegExp(/^[0-9.,-]+$/);
    }

    // Check for no negative values
    if(is_decimal == 'no_neg'){
        var regex = new RegExp(/^[0-9.,]+$/);
    }

    var key = String.fromCharCode(!event.charCode ? event.which : event.charCode);
    if (!regex.test(key)) {
        event.preventDefault();
        return false;
    }
});

//Select all input values on click
$(document).on('click', 'input', function (event) {
    $(this).select();
});

$(document).on('click', '.toggle-font-size', function (event) {
    localStorage.setItem('upos_font_size', $(this).data('size'));
    update_font_size();
});
$(document).on('click', '.sidebar-toggle', function () {
    var sidebar_collapse = localStorage.getItem('upos_sidebar_collapse');
    if ($('body').hasClass('sidebar-collapse')) {
        localStorage.setItem('upos_sidebar_collapse', 'false');
    } else {
        localStorage.setItem('upos_sidebar_collapse', 'true');
    }
});

//Ask for confirmation for links
$(document).on('click', 'a.link_confirmation', function (e) {
    e.preventDefault();
    swal({
        title: LANG.sure,
        icon: 'warning',
        buttons: true,
        dangerMode: true,
    }).then((confirmed) => {
        if (confirmed) {
            window.location.href = $(this).attr('href');
        }
    });
});

//Change max quantity rule if lot number changes
$('table#stock_adjustment_product_table tbody').on('change', 'select.lot_number', function () {
    var tr = $(this).closest('tr');
    var qty_element = tr.find('input.product_quantity');
    var qty_available_el = tr.find('.qty_available_text');

    var multiplier = 1;
    var unit_name = '';
    var sub_unit_length = tr.find('select.sub_unit').length;
    if (sub_unit_length > 0) {
        var select = tr.find('select.sub_unit');
        multiplier = parseFloat(select.find(':selected').data('multiplier'));
        unit_name = select.find(':selected').data('unit_name');
    }

    if ($(this).val()) {
        var lot_qty = $('option:selected', $(this)).data('qty_available');
        var max_err_msg = $('option:selected', $(this)).data('msg-max');

        if (sub_unit_length > 0) {
            lot_qty = lot_qty / multiplier;
            var lot_qty_formated = __number_f(lot_qty, false);
            max_err_msg = __translate('lot_max_qty_error', {
                max_val: lot_qty_formated,
                unit_name: unit_name,
            });
        }

        qty_element.attr('data-rule-max-value', lot_qty);
        qty_element.attr('data-msg-max-value', max_err_msg);

        qty_element.rules('add', {
            'max-value': lot_qty,
            messages: {
                'max-value': max_err_msg,
            },
        });
        if (qty_available_el.length) {
            qty_available_el.text(__currency_trans_from_en(lot_qty, false));
        }
    } else {
        var default_qty = qty_element.data('qty_available');
        var default_err_msg = qty_element.data('msg_max_default');

        if (sub_unit_length > 0) {
            default_qty = default_qty / multiplier;
            var lot_qty_formated = __number_f(default_qty, false);
            default_err_msg = __translate('pos_max_qty_error', {
                max_val: lot_qty_formated,
                unit_name: unit_name,
            });
        }

        qty_element.attr('data-rule-max-value', default_qty);
        qty_element.attr('data-msg-max-value', default_err_msg);

        qty_element.rules('add', {
            'max-value': default_qty,
            messages: {
                'max-value': default_err_msg,
            },
        });

        if (qty_available_el.length) {
            qty_available_el.text(__currency_trans_from_en(default_qty, false));
        }
    }
    qty_element.trigger('change');
});
//POS header: same bootstrap tooltip on every action button, instead of the
//native title tooltip most of them were falling back to.
//Bound on body, not document: the popover handler in app.js returns false for
//.popover-default buttons, which stops the event before it reaches document.
var pos_header_tooltips = '.pos-header a[title], .pos-header button[title]';
$('body').on('mouseenter', pos_header_tooltips, function () {
    var el = $(this);
    if (!el.data('bs.tooltip')) {
        el.tooltip({
            container: 'body',
            placement: el.data('placement') || 'bottom',
            trigger: 'manual',
        });
    }
    el.tooltip('show');
});
$('body').on('mouseleave click', pos_header_tooltips, function () {
    $(this).tooltip('hide');
});
$('button#return_sale').click(function () {
    $(this).popover('toggle');
});
$('button#service_staff_replacement').click(function () {
    $(this).popover('toggle');
});

jQuery.validator.addMethod(
    'min-value',
    function (value, element, param) {
        return this.optional(element) || !(param > __number_uf(value));
    },
    function (params, element) {
        return $(element).data('min-value');
    }
);

$(document).on('click', '.view_uploaded_document', function (e) {
    e.preventDefault();
    var src = $(this).data('href');
    var html =
        '<div class="modal-dialog" role="document"><div class="modal-content"><div class="modal-header"><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div><div class="modal-body"><img src="' +
        src +
        '" class="img-responsive" alt="Uploaded Document"></div><div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Close</button> <a href="' +
        src +
        '" class="btn btn-success" download=""><i class="fa fa-download"></i> Download</a></div></div></div>';
    $('div.view_modal').html(html).modal('show');
});

$(document).on('click', '#accordion .box-header', function (e) {
    if (e.target.tagName == 'A' || e.target.tagName == 'I') {
        return false;
    }
    $(this).find('.box-title a').click();
});

$(document).on('shown.bs.modal', '.contains_select2, .view_modal', function () {
    $(this)
        .find('.select2')
        .each(function () {
            var $p = $(this).parent();
            $(this).select2({ dropdownParent: $p });
        });
});

//common configuration : tinyMCE editor

tinymce.overrideDefaults({
    height: 300,
    language: app_locale, // Set language dynamically
    language_url: base_path + '/js/lang/tiny/' + app_locale + '.js', // Dynamic URL
    theme: 'silver',
    plugins: [
        'advlist autolink link image lists charmap print preview hr anchor pagebreak',
        'searchreplace wordcount visualblocks visualchars code fullscreen insertdatetime media nonbreaking',
        'table template paste help',
    ],
    toolbar:
        'undo redo | styleselect | bold italic | alignleft aligncenter alignright alignjustify |' +
        ' bullist numlist outdent indent | link image | print preview media fullpage | ' +
        'forecolor backcolor',
    menu: {
        favs: { title: 'My Favorites', items: 'code | searchreplace' },
    },
    menubar: 'favs file edit view insert format tools table help',
});

// Prevent Bootstrap dialog from blocking focusin
$(document).on('focusin', function (e) {
    if ($(e.target).closest('.tox-tinymce-aux, .moxman-window, .tam-assetmanager-root, .select2-container').length) {
        e.stopImmediatePropagation();
    }
});

//search parameter in url
function urlSearchParam(param) {
    var results = new RegExp('[?&]' + param + '=([^&#]*)').exec(window.location.href);
    if (results == null) {
        return null;
    } else {
        return results[1];
    }
}

// For dropdown hidden issue
// (function() {
//   var dropdownMenu;
//   $('table').on('show.bs.dropdown', function(e) {
//     dropdownMenu = $(e.target).find('.dropdown-menu');
//     $('body').append(dropdownMenu.detach());
//     var eOffset = $(e.target).offset();
//     if(dropdownMenu.hasClass('dropdown-menu-right')) {
//         dropdownMenu.css({
//             'display': 'block',
//             'top': eOffset.top + $(e.target).outerHeight(),
//             'left': 'auto',
//             'right': 0
//         });
//     } else {
//         dropdownMenu.css({
//             'display': 'block',
//             'top': eOffset.top + $(e.target).outerHeight(),
//             'left': eOffset.left
//         });
//     }
//   });
//   $('table').on('hide.bs.dropdown', function(e) {
//     $(e.target).append(dropdownMenu.detach());
//     dropdownMenu.hide();
//   });
// })();

function updateOnlineStatus() {
    if (!__is_online()) {
        $('#online_indicator').removeClass('text-success');
        $('#online_indicator').addClass('text-danger');
    } else {
        $('#online_indicator').removeClass('text-danger');
        $('#online_indicator').addClass('text-success');
    }
}

$(document).on('change', '.cash_denomination', function () {
    var total = 0;
    var table = $(this).closest('table');
    table.find('tbody tr').each(function () {
        var denomination = parseFloat($(this).find('.cash_denomination').attr('data-denomination'));
        var count = $(this).find('.cash_denomination').val()
            ? parseInt($(this).find('.cash_denomination').val())
            : 0;
        var subtotal = denomination * count;
        total = total + subtotal;
        $(this).find('span.denomination_subtotal').text(__currency_trans_from_en(subtotal, true));
    });

    table.find('span.denomination_total').text(__currency_trans_from_en(total, true));
    table.find('input.denomination_total_amount').val(total);
});

//autofocus select2 search input
let forceFocusFn = function () {
    // Gets the search input of the opened select2
    var searchInput = document.querySelector('.select2-container--open .select2-search__field');
    // If exists
    if (searchInput) searchInput.focus(); // focus
};

// Every time a select2 is opened
$(document).on('select2:open', () => {
    // We use a timeout because when a select2 is already opened and you open a new one, it has to wait to find the appropiate
    setTimeout(() => forceFocusFn(), 200);
});

function copyToClipboard(element_id) {
    var temp = $('<input>');
    $('body').append(temp);
    temp.val($('#' + element_id).text()).select();
    document.execCommand('copy');
    temp.remove();
    toastr.success(LANG.copied_to_clipboard);
}

// This function escapes HTML characters in a given string to prevent XSS attacks.
function escapeHtml(str) {
    if (typeof str !== 'string') return '';
    return str
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

// Sidebar interactions (search, dropdowns, mobile toggle, collapse)
$(function () {
    // --- Sidebar menu search filter ---
    function filterSidebar(q) {
        q = q.trim().toLowerCase();
        var anyVisible = false;

        $('#side-bar').children().each(function () {
            // Section labels show only when the whole menu does. A class, not .toggle(): CSS also
            // hides labels that have no items under them, and .show() would override that.
            if ($(this).hasClass('kk-nav-label')) {
                $(this).toggleClass('is-search-hidden', !!q);
                return;
            }
            if (!q) {
                $(this).show();
                anyVisible = true;
            } else {
                var match = $(this).text().toLowerCase().indexOf(q) !== -1;
                $(this).toggle(match);
                if (match) anyVisible = true;
            }
        });

        $('#sidebar-no-results').toggleClass('tw-hidden', anyVisible || !q);
        $('#sidebar-search-clear').toggleClass('tw-hidden', !q);
    }

    $('#sidebar-search').on('input', function () {
        filterSidebar($(this).val());
    });

    $('#sidebar-search-clear').on('click', function () {
        $('#sidebar-search').val('').focus();
        filterSidebar('');
    });

    // --- Sidebar dropdown toggle ---
    // Open/closed is a class: kk-admin.css animates the height and turns the chevron with
    // transitions, so a second click mid-way reverses smoothly instead of queueing.
    $(document).on('click', '.drop_down', function (event) {
        event.preventDefault();
        var $group = $(this).closest('.kk-nav-group');
        var open = !$group.hasClass('is-open');
        $('.kk-nav-group.is-open').not($group).removeClass('is-open')
            .children('.drop_down').attr('aria-expanded', 'false');
        $group.toggleClass('is-open', open);
        $(this).attr('aria-expanded', open ? 'true' : 'false');
    });

    // --- Sidebar mobile open / overlay close ---
    $(document).on('click', '.small-view-button', function () {
        // The drawer slides in with CSS (kk-admin.css); the scrim fades in step with it
        $('.side-bar').addClass('small-view-side-active');
        $('.overlay').stop(true).fadeIn(300);
    });

    $(document).on('click', '.overlay', function () {
        $('.overlay').stop(true).fadeOut(150);
        $('.side-bar').removeClass('small-view-side-active');
    });

    // --- Sidebar responsive resize ---
    $(window).on('resize', function () {
        // 1024 = Tailwind lg, where the rail is always shown
        if ($(window).width() >= 1024) {
            $('.overlay').stop(true).fadeOut(150);
            $('.side-bar').removeClass('small-view-side-active');
        }
        if ($('.side-bar').hasClass('small-view-side-active')) {
            $('.overlay').stop(true).fadeIn(300);
        }
    });

    // --- Sidebar collapse toggle ---
    $(document).on('click', '.side-bar-collapse', function () {
        // Instant: animating the rail's width reflows the whole page every frame
        $('.side-bar').toggle();
    });
});

/**
 * Keep body attached dropdowns glued to their input while the content scrolls.
 *
 * daterangepicker appends its calendar to <body>, positions it once from
 * element.offset() and only re-runs move() on window resize. The content area
 * scrolls inside #scrollable-container rather than the window, so without this
 * the calendar stays put while its input scrolls away.
 *
 * select2 walks its own scroll parents, and datetimepicker places its widget
 * next to the input, so neither needs help here.
 */
$(function () {
    var $scroll_area = $('#scrollable-container');

    if (!$scroll_area.length) {
        return;
    }

    var open_pickers = [];

    $(document).on('show.daterangepicker', function (e, picker) {
        if (picker && $.inArray(picker, open_pickers) === -1) {
            open_pickers.push(picker);
        }
    });

    $(document).on('hide.daterangepicker', function (e, picker) {
        open_pickers = $.grep(open_pickers, function (open_picker) {
            return open_picker !== picker;
        });
    });

    $scroll_area.on('scroll', function () {
        if (!open_pickers.length) {
            return;
        }

        //remove() destroys a picker without firing hide or clearing isShowing,
        //so drop the ones whose input or calendar has left the page
        open_pickers = $.grep(open_pickers, function (picker) {
            return picker.element && $.contains(document.documentElement, picker.element[0])
                && picker.container && $.contains(document.documentElement, picker.container[0]);
        });

        var area_rect = $scroll_area[0].getBoundingClientRect();

        $.each(open_pickers, function (index, picker) {
            if (!picker.isShowing) {
                return;
            }

            var input_rect = picker.element[0].getBoundingClientRect();
            //Where the top of the calendar lands once it follows the input
            var calendar_top = picker.drops == 'up'
                ? input_rect.top - picker.container.outerHeight()
                : input_rect.bottom;

            //The top navbar is a static block, so the calendar (absolute, z-index
            //3001) paints straight over it. Close instead of letting it ride up.
            if (calendar_top < area_rect.top || input_rect.top > area_rect.bottom) {
                picker.hide();

                return;
            }

            picker.move();
        });
    });
});

// Blank field addons: @show_tooltip prints nothing when tooltips are off, leaving an empty box stuck to the field. Remove them.
(function() {
    var kkDropBlankAddons = function(root) {
        $(root).find('.input-group-addon').each(function() {
            if (!this.children.length && !$.trim(this.textContent)) $(this).remove();
        });
    };
    $(function() { kkDropBlankAddons(document); });
    $(document).on('shown.bs.modal', function(e) { kkDropBlankAddons(e.target); });
})();
