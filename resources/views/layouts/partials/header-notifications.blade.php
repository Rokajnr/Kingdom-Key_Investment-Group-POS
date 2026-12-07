@php
    $all_notifications = auth()->user()->notifications;
    $unread_notifications = $all_notifications->where('read_at', null);
    $total_unread = count($unread_notifications);
    $is_rtl = in_array(session()->get('user.language', config('app.locale')), config('constants.langs_rtl'));
@endphp
<!-- Notifications: style can be found in dropdown.less -->
<li class="dropdown notifications-menu tw-list-none">
    <a type="button"
        class="dropdown-toggle load_notifications tw-inline-flex tw-items-center tw-ring-1 tw-ring-white/10 tw-justify-center tw-text-sm tw-font-medium tw-text-white hover:tw-text-white tw-transition-all tw-duration-200 theme-btn-bg tw-p-1.5 tw-rounded-lg"
        data-toggle="dropdown" id="show_unread_notifications" data-loaded="false">
        <span class="tw-sr-only">
            @lang('lang_v1.kk_alerts_title')
        </span>
        <svg aria-hidden="true" class="tw-size-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" stroke-width="1.5"
            stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
            <path stroke="none" d="M0 0h24v24H0z" fill="none" />
            <path d="M10 5a2 2 0 1 1 4 0a7 7 0 0 1 4 6v3a4 4 0 0 0 2 3h-16a4 4 0 0 0 2 -3v-3a7 7 0 0 1 4 -6" />
            <path d="M9 17v1a3 3 0 0 0 6 0v-1" />
        </svg>
        <span class="label label-warning notifications_count">@if (!empty($total_unread)){{$total_unread}}@endif</span>
    </a>
    {{-- Alerts list (kk-admin.css .kk-notif-*): a header with the pop-up alerts switch
         (layouts.partials.kk_alerts), the list app.js fills, and "Load more" --}}
    <ul class="dropdown-menu kk-notif-menu {{ $is_rtl ? 'kk-notif-menu--rtl' : '' }}" aria-labelledby="show_unread_notifications">
        <li class="kk-notif-head">
            <p class="kk-notif-heading">@lang('lang_v1.kk_alerts_title')</p>
            <button type="button" class="kk-notif-enable" data-kk-alerts-enable data-kk-alerts-state="default" hidden>
                <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 5a2 2 0 1 1 4 0a7 7 0 0 1 4 6v3a4 4 0 0 0 2 3h-16a4 4 0 0 0 2-3v-3a7 7 0 0 1 4-6"/><path d="M9 17v1a3 3 0 0 0 6 0v-1"/></svg>
                <span><strong>@lang('lang_v1.kk_alerts_enable')</strong><small>@lang('lang_v1.kk_alerts_enable_hint')</small></span>
                <span class="kk-alerts-cta" aria-hidden="true">@lang('lang_v1.kk_alerts_turn_on')</span>
            </button>
            <p class="kk-notif-status kk-notif-status--on" data-kk-alerts-state="granted" hidden>@lang('lang_v1.kk_alerts_on')</p>
            <p class="kk-notif-status" data-kk-alerts-state="denied" hidden>@lang('lang_v1.kk_alerts_blocked')</p>
            <p class="kk-notif-status" data-kk-alerts-state="unsupported" hidden>@lang('lang_v1.kk_alerts_unsupported')</p>
        </li>
        <li class="kk-notif-scroll">
            <ul class="menu" id="notifications_list">
            </ul>
        </li>

        @if (count($all_notifications) > 10)
            <li class="footer load_more_li kk-notif-foot">
                <a href="#" class="load_more_notifications">@lang('lang_v1.load_more')</a>
            </li>
        @endif
    </ul>
</li>

<input type="hidden" id="notification_page" value="1">
