{{--
    Kingdom Key sign-in layout: a brand panel (the logo uploaded in Business
    Settings, the business name, the business theme colour) beside the form.
    On phones the panel becomes a band above the form. Styles: public/css/kk-login.css
--}}
@inject('request', 'Illuminate\Http\Request')
{{-- $kk_name, $kk_logo, $kk_tc and $kk_initials come from the page (auth/login.blade.php) --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}"
    dir="{{ in_array(app()->getLocale(), config('constants.langs_rtl')) ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $kk_tc['900'] }}">
    <title>@yield('title') - {{ $kk_name }}</title>

    @include('layouts.partials.css')
    <style>
        :root {
            --theme-700: {{ $kk_tc['700'] }};
            --theme-800: {{ $kk_tc['800'] }};
            --theme-900: {{ $kk_tc['900'] }};
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/kk-login.css?v=' . $asset_v . '-' . @filemtime(public_path('css/kk-login.css'))) }}">
    @if (config('constants.enable_recaptcha'))
        <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    @endif
</head>

<body class="kk-login">
    @if (session('status') && session('status.success'))
        <input type="hidden" id="status_span" data-status="{{ session('status.success') }}"
            data-msg="{{ session('status.msg') }}">
    @endif

    <div class="kk-login-shell">
        <aside class="kk-login-brand">
            <div class="kk-login-brand-top">
                <span class="kk-login-logo @if (!$kk_logo) is-initials @endif">
                    @if ($kk_logo)
                        <img src="{{ $kk_logo }}" alt="{{ $kk_name }}">
                    @else
                        <span aria-hidden="true">{{ $kk_initials }}</span>
                    @endif
                </span>
                <span class="kk-login-brand-name">{{ $kk_name }}</span>
            </div>
            <div class="kk-login-brand-copy">
                <p class="kk-login-eyebrow">@lang('lang_v1.login_brand_eyebrow')</p>
                <p class="kk-login-headline">@lang('lang_v1.login_brand_headline')</p>
                <ul class="kk-login-points">
                    <li>@lang('lang_v1.login_point_sell')</li>
                    <li>@lang('lang_v1.login_point_stock')</li>
                    <li>@lang('lang_v1.login_point_reports')</li>
                </ul>
            </div>
            <p class="kk-login-brand-foot">&copy; {{ date('Y') }} {{ $kk_name }}</p>
        </aside>

        <main class="kk-login-main">
            <div class="kk-login-topbar">
                @if (config('constants.SHOW_REPAIR_STATUS_LOGIN_SCREEN') && Route::has('repair-status'))
                    <a class="kk-login-toplink"
                        href="{{ action([\Modules\Repair\Http\Controllers\CustomerRepairStatusController::class, 'index']) }}">@lang('repair::lang.repair_status')</a>
                @endif
                <div class="kk-login-lang">@include('layouts.partials.language_btn')</div>
            </div>
            <div class="kk-login-panel">
                @yield('content')
            </div>
        </main>
    </div>

    @include('layouts.partials.javascripts')
    <script src="{{ asset('js/login.js?v=' . $asset_v) }}"></script>
    @yield('javascript')
</body>
</html>
