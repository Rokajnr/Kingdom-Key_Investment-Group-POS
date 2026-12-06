{{--
    Back-office sidebar (the "rail"): theme colour from Business Settings, brand, menu search, menu.
    Styles: public/css/kk-admin.css, section "Sidebar". Menu markup: app/Http/AdminlteCustomPresenter.php.
--}}
<aside class="side-bar kk-rail tw-relative tw-hidden tw-h-full tw-w-64 xl:tw-w-64 lg:tw-flex lg:tw-flex-col tw-shrink-0">

    {{-- Brand: the logo uploaded in Business Settings (initials when there is none) beside the business name --}}
    @php
        $kk_side_name = Session::get('business.name');
        $kk_side_logo = Session::get('business.logo_url');
    @endphp
    <a href="{{route('home')}}" class="kk-side-brand"
        aria-label="@lang('lang_v1.kk_sidebar_home', ['name' => $kk_side_name])">
        <span class="kk-side-brand-logo @if (!$kk_side_logo) is-initials @endif" aria-hidden="true">
            @if ($kk_side_logo)
                <img src="{{ $kk_side_logo }}" alt="">
            @else
                {{ \App\Business::initialsFor($kk_side_name) }}
            @endif
        </span>
        <span class="kk-side-brand-text">
            <span class="kk-side-brand-name side-bar-heading" title="{{ $kk_side_name }}">{{ $kk_side_name }}</span>
        </span>
    </a>

    {{-- Menu search (common.js filters #side-bar) --}}
    <div class="kk-rail-search" role="search">
        <svg class="kk-rail-search-icon" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
            <path d="M10 10m-7 0a7 7 0 1 0 14 0a7 7 0 1 0 -14 0"/>
            <path d="M21 21l-6 -6"/>
        </svg>
        <input type="text" id="sidebar-search" placeholder="@lang('lang_v1.kk_sidebar_search')"
            aria-label="@lang('lang_v1.kk_sidebar_search')" autocomplete="off" />
        <button id="sidebar-search-clear" type="button" class="tw-hidden" aria-label="@lang('lang_v1.kk_sidebar_clear')">
            <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                <path d="M18 6l-12 12"/>
                <path d="M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <p id="sidebar-no-results" class="kk-rail-empty tw-hidden" role="status">@lang('lang_v1.kk_sidebar_no_results')</p>

    {!! Menu::render('admin-sidebar-menu', 'adminltecustom') !!}
</aside>
