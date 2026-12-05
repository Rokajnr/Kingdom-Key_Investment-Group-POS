<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-mode="light" data-mode-choice="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="theme-color" content="{{ $themeColors['800'] }}">
  <meta name="color-scheme" content="light dark">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="description" content="{{ $posData['STORE']['name'] }} point of sale: checkout, payments, dashboard and inventory.">
  <title>{{ $posData['STORE']['name'] }} — POS</title>
  @php $posAssetV = filemtime(public_path('pos-redesign/js/app.js')); @endphp
  <link rel="stylesheet" href="{{ asset('pos-redesign/css/base.css') }}?v={{ $posAssetV }}">
  <link rel="stylesheet" href="{{ asset('pos-redesign/css/views.css') }}?v={{ $posAssetV }}">
  <link rel="stylesheet" href="{{ asset('pos-redesign/css/responsive.css') }}?v={{ $posAssetV }}">
  <style>
    :root {
      --theme-700: {{ $themeColors['700'] }};
      --theme-800: {{ $themeColors['800'] }};
      --theme-900: {{ $themeColors['900'] }};
    }
  </style>
  <script>
    window.KK_SERVER_THEME = @json($themeColor);
    window.KK_SALE_URL = @json(route('pos.app.sale'));
    window.KK_DATA = {!! json_encode($posData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
  </script>
  <script src="{{ asset('pos-redesign/js/theme.js') }}?v={{ $posAssetV }}"></script>
</head>
<body data-view="overview">
  <a class="skip-link" href="#view" data-skip>Skip to content</a>

  @php
    $nameParts = preg_split('/\s+/', trim($posData['STORE']['cashier']));
    $initials = strtoupper(substr($nameParts[0] ?? '', 0, 1) . substr($nameParts[1] ?? '', 0, 1));
  @endphp

  <div class="app-shell" id="app-shell">
    <aside class="sidebar" id="sidebar" aria-label="Sidebar">
      <div class="sidebar-top">
        <a class="brand" href="#/overview" aria-label="{{ $posData['STORE']['name'] }} home">
          <span class="brand-mark" aria-hidden="true">
            <svg viewBox="0 0 40 40"><rect x="1" y="1" width="38" height="38" rx="12" fill="currentColor"/><path d="M14 10.5v19M26 10.5 15.8 20 26 29.5" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" fill="none"/><circle cx="29.5" cy="11.5" r="2.6" fill="#E7B34A"/></svg>
          </span>
          <span class="brand-text"><strong>{{ $posData['STORE']['name'] }}</strong><small>Point of sale</small></span>
        </a>
        <button class="icon-btn sidebar-close" data-action="close-menu" aria-label="Close menu" type="button">
          <svg class="ic" aria-hidden="true"><use href="#i-x"></use></svg>
        </button>
      </div>

      <button class="store-switch" type="button" data-route="settings" aria-label="Store settings, {{ $posData['STORE']['branch'] }}, {{ $posData['STORE']['register'] }}">
        <span class="store-icon"><svg class="ic" aria-hidden="true"><use href="#i-store"></use></svg></span>
        <span class="store-copy"><strong>{{ $posData['STORE']['branch'] }}</strong><small><span class="online-dot" aria-hidden="true"></span>{{ $posData['STORE']['register'] }} · Online</small></span>
        <svg class="ic store-chevron" aria-hidden="true"><use href="#i-chevron-down"></use></svg>
      </button>

      <nav class="side-nav" aria-label="Main navigation">
        <p class="nav-label">Workspace</p>
        <a class="nav-item" href="#/overview" data-nav="overview">
          <svg class="ic" aria-hidden="true"><use href="#i-grid"></use></svg><span>Overview</span>
        </a>
        <a class="nav-item" href="#/pos" data-nav="pos">
          <svg class="ic" aria-hidden="true"><use href="#i-cart"></use></svg><span>New sale</span>
          <span class="nav-badge" id="nav-cart-count" hidden>0</span>
        </a>
        <a class="nav-item" href="#/inventory" data-nav="inventory">
          <svg class="ic" aria-hidden="true"><use href="#i-box"></use></svg><span>Inventory</span>
          <span class="nav-badge nav-badge--warn" id="nav-low-count" hidden>0</span>
        </a>
        <a class="nav-item" href="#/orders" data-nav="orders">
          <svg class="ic" aria-hidden="true"><use href="#i-receipt"></use></svg><span>Orders</span>
        </a>
        <p class="nav-label nav-label--second">Manage</p>
        <a class="nav-item" href="#/settings" data-nav="settings">
          <svg class="ic" aria-hidden="true"><use href="#i-settings"></use></svg><span>Settings</span>
        </a>
        <a class="nav-item" href="{{ url('/home') }}">
          <svg class="ic" aria-hidden="true"><use href="#i-chevron-right"></use></svg><span>UltimatePOS home</span>
        </a>
      </nav>

      <div class="sidebar-note">
        <span class="sidebar-note-icon"><svg class="ic" aria-hidden="true"><use href="#i-sparkles"></use></svg></span>
        <div><strong>Live workspace</strong><p>Catalogue, stock and orders load from UltimatePOS.</p></div>
      </div>

      <button class="user-row" type="button" data-route="settings">
        <span class="avatar avatar--sm">{{ $initials }}</span>
        <span class="user-copy"><strong>{{ $posData['STORE']['cashier'] }}</strong><small>Signed in</small></span>
        <svg class="ic" aria-hidden="true"><use href="#i-more"></use></svg>
      </button>
    </aside>

    <div class="sidebar-scrim" data-action="close-menu" hidden></div>

    <div class="app-main">
      <header class="topbar">
        <button class="icon-btn topbar-menu" type="button" data-action="open-menu" aria-label="Open menu" aria-controls="sidebar" aria-expanded="false">
          <svg class="ic" aria-hidden="true"><use href="#i-menu"></use></svg>
        </button>
        <div class="topbar-heading">
          <h1 id="page-title">Overview</h1>
        </div>
        <div class="topbar-actions">
          <button class="branch-btn" type="button" data-route="settings">
            <svg class="ic" aria-hidden="true"><use href="#i-map-pin"></use></svg>
            <span>{{ $posData['STORE']['branch'] }}</span>
            <svg class="ic ic--sm" aria-hidden="true"><use href="#i-chevron-down"></use></svg>
          </button>
          <button class="icon-btn has-dot" type="button" data-action="notifications" aria-label="Notifications">
            <svg class="ic" aria-hidden="true"><use href="#i-bell"></use></svg>
            <span class="dot" aria-hidden="true"></span>
          </button>
          <button class="topbar-avatar" type="button" data-route="settings">
            <span class="avatar avatar--sm" aria-hidden="true">{{ $initials }}</span>
            <span class="sr-only">Open settings for {{ $posData['STORE']['cashier'] }}</span>
          </button>
        </div>
      </header>

      <main class="view-root" id="view" tabindex="-1"></main>
    </div>

    <nav class="bottom-nav" aria-label="Primary navigation">
      <a href="#/overview" data-nav="overview" class="bottom-item">
        <svg class="ic" aria-hidden="true"><use href="#i-grid"></use></svg><span>Overview</span>
      </a>
      <a href="#/inventory" data-nav="inventory" class="bottom-item">
        <svg class="ic" aria-hidden="true"><use href="#i-box"></use></svg><span>Stock</span>
      </a>
      <a href="#/pos" data-nav="pos" class="bottom-item bottom-sell">
        <span class="sell-orb"><svg class="ic" aria-hidden="true"><use href="#i-cart"></use></svg><span class="sell-count" id="bottom-cart-count" hidden>0</span></span>
        <span>Sell</span>
      </a>
      <a href="#/orders" data-nav="orders" class="bottom-item">
        <svg class="ic" aria-hidden="true"><use href="#i-receipt"></use></svg><span>Orders</span>
      </a>
      <a href="#/settings" data-nav="settings" class="bottom-item">
        <svg class="ic" aria-hidden="true"><use href="#i-settings"></use></svg><span>Settings</span>
      </a>
    </nav>
  </div>

  <div id="modal-root"></div>
  <div class="toast" id="toast" role="status" aria-live="polite" aria-atomic="true"></div>

  <script src="{{ asset('pos-redesign/js/icons.js') }}?v={{ $posAssetV }}"></script>
  <script src="{{ asset('pos-redesign/js/app.js') }}?v={{ $posAssetV }}"></script>
</body>
</html>
