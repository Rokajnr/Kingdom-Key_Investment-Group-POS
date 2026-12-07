{{-- Rows of the alerts list (header-notifications); app.js loads them page by page --}}
@if(!empty($notifications_data))
  @foreach($notifications_data as $notification_data)
    <li class="notification-li kk-notif-item @if(empty($notification_data['read_at'])) unread is-unread @endif">
      <a href="{{$notification_data['link'] ?? '#'}}" class="kk-notif-link @if(isset($notification_data['show_popup'])) show-notification-in-popup @endif">
        <span class="kk-notif-icon" aria-hidden="true"><i class="notif-icon {{$notification_data['icon_class'] ?? 'fas fa-bell'}}"></i></span>
        <span class="kk-notif-text">
          <span class="notif-info kk-notif-msg">{!! $notification_data['msg'] ?? '' !!}</span>
          <span class="time kk-notif-time">{{$notification_data['created_at']}}</span>
        </span>
      </a>
    </li>
  @endforeach
@else
  <li class="no-notification notification-li kk-notif-empty">
    <span class="kk-notif-empty-art" aria-hidden="true">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10 5a2 2 0 1 1 4 0a7 7 0 0 1 4 6v3a4 4 0 0 0 2 3h-16a4 4 0 0 0 2-3v-3a7 7 0 0 1 4-6"/><path d="M9 17v1a3 3 0 0 0 6 0v-1"/></svg>
    </span>
    <p class="kk-notif-empty-title">@lang('lang_v1.kk_alerts_none')</p>
    <p class="kk-notif-empty-text">@lang('lang_v1.kk_alerts_none_hint')</p>
  </li>
@endif
