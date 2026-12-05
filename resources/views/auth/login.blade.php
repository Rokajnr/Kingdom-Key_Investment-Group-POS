@extends('layouts.auth_login')
@section('title', __('lang_v1.login'))
@inject('request', 'Illuminate\Http\Request')
{{-- Brand for the sign-in layout, from settings: with one business, its name, the logo uploaded
     in Business Settings and its theme colour; with several (nobody has signed in yet, so the
     business is unknown), the app's own name from APP_NAME and the default theme colour --}}
@php
    $kk_business = \App\Business::query()->select('name', 'logo', 'theme_color')->limit(2)->get();
    $kk_business = $kk_business->count() === 1 ? $kk_business->first() : null;
    $kk_name = $kk_business->name ?? config('app.name', 'POS');
    $kk_logo = !empty($kk_business->logo) && file_exists(public_path('uploads/business_logos/' . $kk_business->logo))
        ? asset('uploads/business_logos/' . $kk_business->logo)
        : null;
    $kk_colors = config('theme_colors.colors');
    $kk_tc = $kk_colors[$kk_business->theme_color ?? ''] ?? $kk_colors[config('theme_colors.default', 'green')];
    $kk_initials = collect(preg_split('/\s+/', trim($kk_name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
@endphp
@section('content')
    @php
        $is_rtl = in_array(app()->getLocale(), config('constants.langs_rtl'));
    @endphp
    <div class="kk-login-card">
        <div class="kk-login-head">
            <h1>@lang('lang_v1.login_title')</h1>
            <p>@lang('lang_v1.login_subtitle', ['name' => $kk_name ?? config('app.name', 'POS')])</p>
        </div>

        <form method="POST" action="{{ route('login') }}" id="login-form" class="kk-login-form" novalidate>
            {{ csrf_field() }}

            <div class="kk-field {{ $errors->has('username') ? 'has-error' : '' }}">
                <label for="username">@lang('lang_v1.username')</label>
                <div class="kk-input-wrap">
                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                    <input id="username" type="text" name="username" value="{{ old('username') }}" required
                        autocomplete="username" autocapitalize="none" spellcheck="false"
                        placeholder="@lang('lang_v1.username')"
                        @if ($errors->has('username')) aria-invalid="true" aria-describedby="username_error" @endif>
                </div>
                @if ($errors->has('username'))
                    <p class="kk-field-error" id="username_error">{{ $errors->first('username') }}</p>
                @endif
            </div>

            <div class="kk-field {{ $errors->has('password') ? 'has-error' : '' }}">
                <div class="kk-field-label-row">
                    <label for="password">@lang('lang_v1.password')</label>
                    @if (config('app.env') != 'demo')
                        <a href="{{ route('password.request') }}" class="kk-login-link">@lang('lang_v1.forgot_your_password')</a>
                    @endif
                </div>
                <div class="kk-input-wrap">
                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="10.5" width="16" height="10" rx="2.5"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/></svg>
                    <input id="password" type="password" name="password" required autocomplete="current-password"
                        placeholder="@lang('lang_v1.password')"
                        @if ($errors->has('password')) aria-invalid="true" aria-describedby="password_error" @endif>
                    <button type="button" class="kk-reveal" id="show_hide_icon" aria-pressed="false"
                        aria-label="@lang('lang_v1.login_show_password')"
                        data-label-show="@lang('lang_v1.login_show_password')" data-label-hide="@lang('lang_v1.login_hide_password')">
                        <svg class="kk-eye" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.8"/></svg>
                        <svg class="kk-eye-off" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3l18 18"/><path d="M10.6 5.6A9.6 9.6 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a17 17 0 0 1-2.6 3.4"/><path d="M6.4 6.5C3.9 8.2 2.5 12 2.5 12S6 18.5 12 18.5a9 9 0 0 0 4.1-1"/><path d="M9.9 9.9a2.8 2.8 0 0 0 4 4"/></svg>
                    </button>
                </div>
                @if ($errors->has('password'))
                    <p class="kk-field-error" id="password_error">{{ $errors->first('password') }}</p>
                @endif
            </div>

            <label class="kk-check">
                <input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}>
                <span>@lang('lang_v1.remember_me')</span>
            </label>

            @if (config('constants.enable_recaptcha'))
                <div class="kk-field">
                    <div class="g-recaptcha" data-sitekey="{{ config('constants.google_recaptcha_key') }}"></div>
                    @if ($errors->has('g-recaptcha-response'))
                        <p class="kk-field-error">{{ $errors->first('g-recaptcha-response') }}</p>
                    @endif
                </div>
            @endif

            <button type="submit" class="kk-login-submit">
                <span>@lang('lang_v1.login')</span>
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M13 6l6 6-6 6"/></svg>
            </button>
        </form>

        @if (config('constants.allow_registration') && !($request->segment(1) == 'business' && $request->segment(2) == 'register'))
            <p class="kk-login-alt">
                {{ __('business.not_yet_registered') }}
                <a class="kk-login-link" href="{{ route('business.getRegister') }}@if (!empty(request()->lang)){{ '?lang=' . request()->lang }}@endif">{{ __('business.register_now') }}</a>
            </p>
        @endif
    </div>
@stop

@section('javascript')
    <script type="text/javascript">
        $(document).ready(function() {
            $('.change_lang').on('click', function() {
                window.location = "{{ route('login') }}?lang=" + $(this).attr('value');
            });

            // Show or hide the password
            $('#show_hide_icon').off('click').on('click', function(e) {
                e.preventDefault();
                var input = document.getElementById('password');
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                this.setAttribute('aria-pressed', show ? 'true' : 'false');
                this.setAttribute('aria-label', this.getAttribute(show ? 'data-label-hide' : 'data-label-show'));
            });

            // Put the cursor in the first empty or wrong field on desktop only; on phones the keyboard waits for a tap
            if (!window.matchMedia('(pointer: coarse)').matches) {
                var u = document.getElementById('username');
                var target = document.querySelector('.kk-field.has-error input') || (u.value ? document.getElementById('password') : u);
                if (target) target.focus();
            }

            // Busy state while signing in
            $('#login-form').on('submit', function() {
                $(this).find('.kk-login-submit').attr('aria-busy', 'true').prop('disabled', true);
            });
        });
    </script>
@endsection
