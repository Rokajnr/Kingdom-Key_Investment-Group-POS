@inject('request', 'Illuminate\Http\Request')

@if (
    $request->segment(1) == 'pos' &&
        ($request->segment(2) == 'create' || $request->segment(3) == 'edit' || $request->segment(2) == 'payment'))
    @php
        $pos_layout = true;
    @endphp
@else
    @php
        $pos_layout = false;
    @endphp
@endif

@php
    $whitelist = ['127.0.0.1', '::1'];
@endphp

<!DOCTYPE html>
<html class="tw-bg-white tw-scroll-smooth" lang="{{ app()->getLocale() }}"
    dir="{{ in_array(session()->get('user.language', config('app.locale')), config('constants.langs_rtl')) ? 'rtl' : 'ltr' }}">
<head>
    <!-- Tell the browser to be responsive to screen width -->
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no"
        name="viewport">
    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    <title>@yield('title') - {{ Session::get('business.name') }}</title>

    @include('layouts.partials.css')
    

    @include('layouts.partials.extracss')

    @yield('css')

    @if ($pos_layout)
        {{-- Kingdom Key POS skin, scoped to body.kk-pos --}}
        <link rel="stylesheet" href="{{ asset('css/kk-pos.css?v=' . $asset_v . '-' . @filemtime(public_path('css/kk-pos.css'))) }}">
    @else
        {{-- Shared back-office skin (tables, buttons, cards), scoped to body.kk-admin --}}
        <link rel="stylesheet" href="{{ asset('css/kk-admin.css?v=' . $asset_v . '-' . @filemtime(public_path('css/kk-admin.css'))) }}">
    @endif

    @PwaHead
</head>
<body
    class="tw-font-sans tw-antialiased tw-text-gray-900 tw-bg-gray-100 @if ($pos_layout) hold-transition lockscreen kk-pos @else kk-admin hold-transition skin-@if (!empty(session('business.theme_color'))){{ session('business.theme_color') }}@else{{ 'blue-light' }} @endif sidebar-mini @endif" >
    @if ($pos_layout)
        {{-- Kingdom Key POS: before any other script runs, pick the phone or desktop layout
             and mark the page as starting up, so it never paints half-built (kk-pos.css) --}}
        <script>
            (function (b) {
                b.classList.add("kk-booting");
                if (window.matchMedia && window.matchMedia("(max-width: 1023.98px)").matches) b.classList.add("kk-sheet");

                // Phones and tablets: a script may not put the cursor in a text field (it would
                // pop up the on-screen keyboard over the page); the cashier taps the field instead.
                if (!window.matchMedia) return;
                var touch = function () {
                    return matchMedia("(pointer: coarse)").matches || matchMedia("(max-width: 1023.98px)").matches;
                };
                var noKeyboard = /^(button|checkbox|radio|hidden|range|color|file|submit|reset|image)$/i;
                var typesText = function (el) {
                    if (el.isContentEditable) return true;
                    if (el.readOnly || el.disabled) return false;
                    if (el.tagName === "TEXTAREA") return true;
                    return el.tagName === "INPUT" && !noKeyboard.test(el.type || "");
                };
                var tap = { el: null, at: 0 };
                document.addEventListener("pointerdown", function (e) { tap.el = e.target; tap.at = Date.now(); }, true);
                var tapped = function (el) {
                    if (!tap.el || Date.now() - tap.at > 1000) return false;
                    if (el === tap.el || el.contains(tap.el)) return true;
                    var label = tap.el.closest && tap.el.closest("label");
                    return !!(label && label.control === el);
                };
                var focus = HTMLElement.prototype.focus;
                HTMLElement.prototype.focus = function () {
                    if (touch() && typesText(this) && !tapped(this) &&
                        !(this.classList && this.classList.contains("select2-search__field"))) return;
                    return focus.apply(this, arguments);
                };
                // select() also puts the cursor in the field, so it gets the same check
                [HTMLInputElement, HTMLTextAreaElement].forEach(function (Type) {
                    var select = Type.prototype.select;
                    Type.prototype.select = function () {
                        if (touch() && typesText(this) && document.activeElement !== this && !tapped(this)) return;
                        return select.apply(this, arguments);
                    };
                });
            })(document.body);
        </script>
    @endif
    <div class="tw-flex thetop tw-h-screen tw-overflow-hidden">
        <script type="text/javascript">
            if (localStorage.getItem("upos_sidebar_collapse") == 'true') {
                var body = document.getElementsByTagName("body")[0];
                body.className += " sidebar-collapse";
            }
        </script>
        @if (!$pos_layout && $request->segment(1) != 'customer-display')
            @include('layouts.partials.sidebar')
        @endif

        @if (in_array($_SERVER['REMOTE_ADDR'], $whitelist))
            <input type="hidden" id="__is_localhost" value="true">
        @endif

        <!-- Add currency related field-->
        <input type="hidden" id="__code" value="{{ session('currency')['code'] }}">
        <input type="hidden" id="__symbol" value="{{ session('currency')['symbol'] }}">
        <input type="hidden" id="__thousand" value="{{ session('currency')['thousand_separator'] }}">
        <input type="hidden" id="__decimal" value="{{ session('currency')['decimal_separator'] }}">
        <input type="hidden" id="__symbol_placement" value="{{ session('business.currency_symbol_placement') }}">
        <input type="hidden" id="__precision" value="{{ session('business.currency_precision', 2) }}">
        <input type="hidden" id="__quantity_precision" value="{{ session('business.quantity_precision', 2) }}">
        <!-- End of currency related field-->
        @can('view_export_buttons')
            <input type="hidden" id="view_export_buttons">
        @endcan
        @if (isMobile())
            <input type="hidden" id="__is_mobile">
        @endif
        @if (session('status'))
            <input type="hidden" id="status_span" data-status="{{ session('status.success') }}"
                data-msg="{{ session('status.msg') }}">
        @endif
        <main class="tw-flex tw-flex-col tw-flex-1 tw-h-full tw-min-w-0 tw-bg-gray-100">
            @if($request->segment(1) != 'customer-display' && !$pos_layout)
                @include('layouts.partials.header')
            @elseif($request->segment(1) != 'customer-display')
                @include('layouts.partials.header-pos')
            @endif
            <!-- empty div for vuejs -->
            <div id="app">
                @yield('vue')
            </div>
            <div class="tw-flex-1 tw-overflow-y-auto tw-h-screen" id="scrollable-container">
                @yield('content')
                @if (!$pos_layout)
                
                    @include('layouts.partials.footer')
                @else
                    @include('layouts.partials.footer_pos')
                @endif
            </div>
            <div class='scrolltop no-print'>
                <div class='scroll icon'><i class="fas fa-angle-up"></i></div>
            </div>

            @if (config('constants.iraqi_selling_price_adjustment'))
                <input type="hidden" id="iraqi_selling_price_adjustment">
            @endif

            <!-- This will be printed -->
            <section class="invoice print_section" id="receipt_section">
            </section>
        </main>

        @include('home.todays_profit_modal')
        <!-- /.content-wrapper -->



        <audio id="success-audio">
            <source src="{{ asset('/audio/success.ogg?v=' . $asset_v) }}" type="audio/ogg">
            <source src="{{ asset('/audio/success.mp3?v=' . $asset_v) }}" type="audio/mpeg">
        </audio>
        <audio id="error-audio">
            <source src="{{ asset('/audio/error.ogg?v=' . $asset_v) }}" type="audio/ogg">
            <source src="{{ asset('/audio/error.mp3?v=' . $asset_v) }}" type="audio/mpeg">
        </audio>
        <audio id="warning-audio">
            <source src="{{ asset('/audio/warning.ogg?v=' . $asset_v) }}" type="audio/ogg">
            <source src="{{ asset('/audio/warning.mp3?v=' . $asset_v) }}" type="audio/mpeg">
        </audio>

        @if (!empty($__additional_html))
            {!! $__additional_html !!}
        @endif

        @include('layouts.partials.javascripts')
        @include('layouts.partials.kk_alerts')
        
        {{-- Module JS --}}
        @include('layouts.module-assets')
        <div class="modal fade view_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel"></div>

        @if (!empty($__additional_views) && is_array($__additional_views))
            @foreach ($__additional_views as $additional_view)
                @includeIf($additional_view)
            @endforeach
        @endif
        <div>

            <div class="overlay tw-hidden"></div>
        </div>
    @RegisterServiceWorkerScript
</body>
<style>
    @media print {
        #scrollable-container {
            overflow: visible !important;
            height: auto !important;
        }

        /* The viewport lock used on screen must not clip the printout */
        .thetop,
        .thetop > main {
            height: auto !important;
            max-height: none !important;
            overflow: visible !important;
        }

        /* Hide side menu */
        .side-bar,
        .thetop > aside {
            display: none !important;
        }
    }
</style>
<style>
    .small-view-side-active {
        display: flex !important;
        flex-direction: column;
        z-index: 1000;
        position: fixed;
        top: 0;
        left: 0;
        height: 100vh;
    }
    .overlay {
        width: 100vw;
        height: 100vh;
        background: rgba(0, 0, 0, 0.8);
        position: fixed;
        top: 0;
        left: 0;
        display: none;
        z-index: 20;
    }

    .tw-dw-btn.tw-dw-btn-xs.tw-dw-btn-outline {
        width: max-content;
        margin: 2px;
    }

    #scrollable-container{
        position:relative;
    }

    /*
     * Viewport-locked shell: the window itself never scrolls. The sidebar menu and
     * the content area each own their own scrollbar, so reaching the bottom menu
     * items only moves the sidebar.
     */
    .thetop {
        height: 100vh;
        height: 100dvh;
        overflow: hidden;
    }

    .side-bar {
        height: 100vh;
        height: 100dvh;
    }

    /*
     * The help tour releases the lock so its popovers are not clipped by the
     * scroll containers - that restores the plain full page scroll.
     */
    .thetop.tour-unlock-scroll,
    .thetop.tour-unlock-scroll > main,
    .thetop.tour-unlock-scroll > .side-bar {
        height: auto;
        overflow: visible;
    }

    /* Only the menu list scrolls - logo and search stay pinned. */
    #side-bar {
        overscroll-behavior: contain;
        scrollbar-width: thin;
        scrollbar-color: #cdd5df transparent;
    }

    /*
     * Keeps a stray horizontal scrollbar away, but only while the menu is the
     * scroll container - overflow-x alone would force overflow-y back to auto
     * and re-clip the tour popovers.
     */
    #side-bar.tw-overflow-y-auto {
        overflow-x: hidden;
    }

    #side-bar::-webkit-scrollbar {
        width: 6px;
    }

    #side-bar::-webkit-scrollbar-track {
        background: transparent;
    }

    #side-bar::-webkit-scrollbar-thumb {
        background-color: #cdd5df;
        border-radius: 9999px;
    }

    #side-bar::-webkit-scrollbar-thumb:hover {
        background-color: #9aa4b2;
    }




</style>

</html>
